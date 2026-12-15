<?php
// C: logika meal planner (generate menu 7 hari + daftar belanja). Dipakai mealplan.php, shopping.php, dashboard.php.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/** Profil keluarga: jumlah porsi (anggota, min 1) dan target kalori rata-rata per orang. */
function family_profile(int $uid): array
{
    $r = db_one('SELECT COUNT(*) n, AVG(kcal) k FROM family_members WHERE user_id=?', 'i', [$uid]);
    $pref = db_one('SELECT diet,allergies,budget FROM preferences WHERE user_id=?', 'i', [$uid])
        ?? ['diet' => 'halal', 'allergies' => '', 'budget' => BUDGET_DEFAULT];
    return [
        'size' => max(1, (int)$r['n']),
        'kcal' => $r['k'] ? (int)round($r['k']) : DEFAULT_KCAL,
        'diet' => $pref['diet'],
        'allergies' => array_values(array_intersect(array_keys(ALLERGENS), array_filter(explode(',', $pref['allergies'])))),
        'budget' => (int)$pref['budget'],
    ];
}

/** Resep yang lolos filter diet dan alergi, dikelompokkan per jenis makan. */
function eligible_recipes(array $p): array
{
    $tags = match ($p['diet']) { 'vegan' => ['vegan'], 'vegetarian' => ['vegetarian', 'vegan'], default => ['halal', 'vegetarian', 'vegan'] };
    $sql = 'SELECT r.id,r.title,r.meal_type,r.calories,r.price FROM recipes r WHERE r.diet_tag IN (' . implode(',', array_fill(0, count($tags), '?')) . ')';
    $types = str_repeat('s', count($tags));
    $params = $tags;
    if ($p['allergies']) { // buang resep yang punya bahan beralergen terpilih
        $sql .= ' AND NOT EXISTS (SELECT 1 FROM recipe_ingredients ri JOIN ingredients i ON i.id=ri.ingredient_id
                  WHERE ri.recipe_id=r.id AND i.allergen IN (' . implode(',', array_fill(0, count($p['allergies']), '?')) . '))';
        $types .= str_repeat('s', count($p['allergies']));
        $params = array_merge($params, $p['allergies']);
    }
    $out = array_fill_keys(array_keys(MEAL_TYPES), []);
    foreach (db_all($sql, $types, $params) as $r) { $out[$r['meal_type']][] = $r; }
    return $out;
}

/**
 * Generate meal plan 7 hari untuk pekan ini (menggantikan plan lama).
 * Pemilihan: sesuaikan kalori per waktu makan, patuhi batas harga harian, hindari pengulangan.
 * Mengembalikan ['ok'=>bool, 'msg'=>string].
 */
function generate_plan(int $uid): array
{
    global $conn;
    $p = family_profile($uid);
    $pool = eligible_recipes($p);
    foreach ($pool as $type => $list) {
        if (!$list) return ['ok' => false, 'msg' => 'Resep untuk ' . MEAL_TYPES[$type] . ' belum tersedia untuk preferensi dan alergimu.'];
    }
    $share = ['breakfast' => .25, 'lunch' => .35, 'dinner' => .30, 'snack' => .10]; // porsi kalori & anggaran harian
    $dayBudget = $p['budget'] / 7;
    $used = []; $rows = []; $total = 0;
    $start = week_start();

    for ($d = 0; $d < 7; $d++) {
        $date = date('Y-m-d', strtotime("$start +$d day"));
        foreach ($share as $type => $s) {
            $target = $p['kcal'] * $s;
            $cap = $dayBudget * $s;
            $cands = [];
            foreach ($pool[$type] as $r) {
                $cost = $r['price'] * $p['size'];
                // skor: selisih kalori + penalti pengulangan + penalti melebihi anggaran + sedikit acak
                $score = abs($r['calories'] - $target) + (isset($used[$r['id']]) ? 1000 * $used[$r['id']] : 0)
                       + ($cost > $cap ? 5000 + ($cost - $cap) : 0) + mt_rand(0, 40);
                $cands[] = [$score, $r];
            }
            usort($cands, fn($a, $b) => $a[0] <=> $b[0]);
            $pick = $cands[0][1];
            $used[$pick['id']] = ($used[$pick['id']] ?? 0) + 1;
            $total += $pick['price'] * $p['size'];
            $rows[] = [$date, $type, (int)$pick['id']];
        }
    }

    $conn->begin_transaction();
    try {
        db_exec('DELETE FROM meal_plans WHERE user_id=? AND week_start=?', 'is', [$uid, $start]);
        $pid = db_exec('INSERT INTO meal_plans (user_id,week_start) VALUES (?,?)', 'is', [$uid, $start]);
        foreach ($rows as [$date, $type, $rid]) {
            db_exec('INSERT INTO meal_plan_items (plan_id,day_date,meal_type,recipe_id) VALUES (?,?,?,?)', 'issi', [$pid, $date, $type, $rid]);
        }
        $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }

    $msg = 'Meal plan 7 hari dibuat. Perkiraan biaya ' . rupiah($total) . ' dari budget ' . rupiah($p['budget']) . '.';
    if ($total > $p['budget']) $msg .= ' Biaya melebihi budget; naikkan budget atau kurangi anggota.';
    return ['ok' => true, 'msg' => $msg];
}

/** Plan pekan ini (atau null). */
function current_plan(int $uid): ?array
{
    return db_one('SELECT id,week_start FROM meal_plans WHERE user_id=? AND week_start=?', 'is', [$uid, week_start()]);
}

/** Pastikan plan pekan ini ada (buat baru bila belum ada) dan kembalikan plan_id. */
function ensure_current_plan(int $uid): int
{
    $plan = current_plan($uid);
    if ($plan) return (int)$plan['id'];
    return db_exec('INSERT INTO meal_plans (user_id,week_start) VALUES (?,?)', 'is', [$uid, week_start()]);
}

/** Daftar semua resep untuk pemilih menu manual. */
function all_recipes_for_picker(): array
{
    return db_all("SELECT id,title,meal_type,diet_tag,calories,protein,carbs,fat,price
                   FROM recipes
                   ORDER BY FIELD(meal_type,'breakfast','lunch','dinner','snack'), title");
}

/** Tambah satu item menu secara manual ke plan pekan ini. */
function add_manual_meal_item(int $uid, string $dayDate, string $mealType, int $recipeId): array
{
    $start = week_start();
    $end = date('Y-m-d', strtotime("$start +6 day"));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dayDate) || $dayDate < $start || $dayDate > $end) {
        return ['ok' => false, 'msg' => 'Tanggal harus berada dalam pekan ini.'];
    }
    if (!isset(MEAL_TYPES[$mealType])) {
        return ['ok' => false, 'msg' => 'Waktu makan tidak valid.'];
    }
    $recipe = db_one('SELECT id,title FROM recipes WHERE id=?', 'i', [$recipeId]);
    if (!$recipe) {
        return ['ok' => false, 'msg' => 'Resep tidak ditemukan.'];
    }
    $planId = ensure_current_plan($uid);
    db_exec('INSERT INTO meal_plan_items (plan_id,day_date,meal_type,recipe_id) VALUES (?,?,?,?)',
        'issi', [$planId, $dayDate, $mealType, (int)$recipe['id']]);
    return ['ok' => true, 'msg' => 'Menu "' . $recipe['title'] . '" ditambahkan ke ' . MEAL_TYPES[$mealType] . '.'];
}

/** Hapus satu item menu milik user. */
function delete_meal_item(int $uid, int $itemId): bool
{
    return db_exec('DELETE i FROM meal_plan_items i JOIN meal_plans p ON p.id=i.plan_id WHERE i.id=? AND p.user_id=?',
        'ii', [$itemId, $uid]) > 0;
}

/** Item plan beserta data resep, urut hari lalu waktu makan. */
function plan_items(int $planId): array
{
    return db_all("SELECT i.id,i.day_date,i.meal_type,i.is_done,r.id recipe_id,r.title,r.calories,r.protein,r.carbs,r.fat,r.price
                   FROM meal_plan_items i JOIN recipes r ON r.id=i.recipe_id WHERE i.plan_id=?
                   ORDER BY i.day_date, FIELD(i.meal_type,'breakfast','lunch','dinner','snack')", 'i', [$planId]);
}

/** Daftar belanja: total bahan seluruh plan x jumlah porsi, dengan perkiraan harga. */
function shopping_list(int $planId, int $size): array
{
    return db_all("SELECT g.name,g.category,g.unit,SUM(ri.qty)*? AS qty,SUM(ri.qty)*?*g.unit_price AS cost
                   FROM meal_plan_items i
                   JOIN recipe_ingredients ri ON ri.recipe_id=i.recipe_id
                   JOIN ingredients g ON g.id=ri.ingredient_id
                   WHERE i.plan_id=? GROUP BY g.id ORDER BY g.category,g.name", 'iii', [$size, $size, $planId]);
}

/** Hitung ulang harga semua resep dari bahan (dipakai admin setelah ubah bahan/resep). */
function recalc_recipe_prices(?int $recipeId = null): void
{
    $sql = 'UPDATE recipes r SET price = COALESCE((SELECT CEIL(SUM(ri.qty*g.unit_price)/500)*500
            FROM recipe_ingredients ri JOIN ingredients g ON g.id=ri.ingredient_id WHERE ri.recipe_id=r.id),0)';
    if ($recipeId) db_exec($sql . ' WHERE r.id=?', 'i', [$recipeId]); else db_exec($sql);
}
