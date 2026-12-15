<?php
// E: CRUD resep + bahan per porsi. Harga per porsi dihitung otomatis dari bahan.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mealplan_lib.php';
require_admin();

$err = '';
$ings = db_all('SELECT id,name,unit FROM ingredients ORDER BY name');
$edit = isset($_GET['edit']) ? db_one('SELECT * FROM recipes WHERE id=?', 'i', [(int)$_GET['edit']]) : null;
$qty = [];
if ($edit) { foreach (db_all('SELECT ingredient_id,qty FROM recipe_ingredients WHERE recipe_id=?', 'i', [$edit['id']]) as $r) { $qty[$r['ingredient_id']] = $r['qty']; } }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        db_exec('DELETE FROM recipes WHERE id=?', 'i', [$id]);
        flash('Resep dihapus.');
        redirect('admin/recipes.php');
    }
    $t = trim($_POST['title'] ?? ''); $mt = $_POST['meal_type'] ?? ''; $tag = $_POST['diet_tag'] ?? '';
    $kcal = post_int('calories', 1, 3000); $pr = post_int('protein', 0, 500); $cb = post_int('carbs', 0, 800); $ft = post_int('fat', 0, 300);
    $qty = [];
    foreach ((array)($_POST['qty'] ?? []) as $iid => $q) {
        $q = filter_var($q, FILTER_VALIDATE_FLOAT);
        if ($q !== false && $q > 0) $qty[(int)$iid] = $q;
    }
    $edit = ['id' => $id, 'title' => $t, 'meal_type' => $mt, 'diet_tag' => $tag, 'calories' => $_POST['calories'] ?? '',
             'protein' => $_POST['protein'] ?? '', 'carbs' => $_POST['carbs'] ?? '', 'fat' => $_POST['fat'] ?? ''];
    if ($t === '' || !isset(MEAL_TYPES[$mt]) || !in_array($tag, ['halal', 'vegetarian', 'vegan'], true) || in_array(null, [$kcal, $pr, $cb, $ft], true) || !$qty) {
        $err = 'Lengkapi judul, jenis, diet, nilai gizi (angka valid), dan minimal satu bahan.';
    } else {
        $conn->begin_transaction();
        try {
            if ($act === 'update') {
                db_exec('UPDATE recipes SET title=?,meal_type=?,diet_tag=?,calories=?,protein=?,carbs=?,fat=? WHERE id=?', 'sssiiiii', [$t, $mt, $tag, $kcal, $pr, $cb, $ft, $id]);
                db_exec('DELETE FROM recipe_ingredients WHERE recipe_id=?', 'i', [$id]);
            } else {
                $id = db_exec('INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat) VALUES (?,?,?,?,?,?,?)', 'sssiiii', [$t, $mt, $tag, $kcal, $pr, $cb, $ft]);
            }
            foreach ($qty as $iid => $q) {
                db_exec('INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (?,?,?)', 'iid', [$id, $iid, $q]);
            }
            recalc_recipe_prices($id);
            $conn->commit();
            flash('Resep disimpan.');
            redirect('admin/recipes.php');
        } catch (mysqli_sql_exception $ex) { $conn->rollback(); $err = 'Gagal menyimpan resep (bahan tidak valid).'; }
    }
}
$f = $edit ?? ['id' => 0, 'title' => '', 'meal_type' => 'lunch', 'diet_tag' => 'halal', 'calories' => '', 'protein' => '', 'carbs' => '', 'fat' => ''];
$rows = db_all('SELECT * FROM recipes ORDER BY FIELD(meal_type,"breakfast","lunch","dinner","snack"), title');

$title = 'Admin - Resep';
include __DIR__ . '/../includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Resep</h1>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <form class="panel" method="POST" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $f['id'] ? 'update' : 'create' ?>"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
    <div class="form-grid">
      <div class="field"><label for="title">Judul</label><input class="input" id="title" name="title" value="<?= e($f['title']) ?>" required></div>
      <div class="field"><label for="meal_type">Waktu makan</label><select class="input" id="meal_type" name="meal_type">
        <?php foreach (MEAL_TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $f['meal_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="diet_tag">Diet</label><select class="input" id="diet_tag" name="diet_tag">
        <?php foreach (['halal' => 'Halal', 'vegetarian' => 'Vegetarian', 'vegan' => 'Vegan'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['diet_tag'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="calories">Kalori (kkal)</label><input class="input" type="number" min="1" id="calories" name="calories" value="<?= e($f['calories']) ?>" required></div>
      <div class="field"><label for="protein">Protein (g)</label><input class="input" type="number" min="0" id="protein" name="protein" value="<?= e($f['protein']) ?>"></div>
      <div class="field"><label for="carbs">Karbohidrat (g)</label><input class="input" type="number" min="0" id="carbs" name="carbs" value="<?= e($f['carbs']) ?>"></div>
      <div class="field"><label for="fat">Lemak (g)</label><input class="input" type="number" min="0" id="fat" name="fat" value="<?= e($f['fat']) ?>"></div>
    </div>
    <h2 style="margin-top:1.5rem">Bahan per porsi</h2>
    <p class="muted">Isi jumlah untuk bahan yang dipakai; kosongkan jika tidak dipakai. Harga porsi dihitung otomatis.</p>
    <div class="form-grid" style="margin-top:.75rem">
      <?php foreach ($ings as $i): ?>
        <div class="field"><label for="q<?= (int)$i['id'] ?>"><?= e($i['name']) ?> (<?= e($i['unit']) ?>)</label>
          <input class="input" type="number" min="0" step="0.01" id="q<?= (int)$i['id'] ?>" name="qty[<?= (int)$i['id'] ?>]" value="<?= e(isset($qty[$i['id']]) ? (float)$qty[$i['id']] : '') ?>"></div>
      <?php endforeach; ?>
    </div>
    <?php if ($err): ?><p class="error" role="alert" style="margin-top:1rem"><?= e($err) ?></p><?php endif; ?>
    <p style="margin-top:1.25rem"><button class="submit-button" type="submit">Simpan</button>
      <?php if ($f['id']): ?> <a class="btn" href="<?= url('admin/recipes.php') ?>">Batal</a><?php endif; ?></p>
  </form>
  <section class="panel"><div class="table-wrap"><table>
    <thead><tr><th>Judul</th><th>Waktu</th><th>Diet</th><th>Kkal</th><th>Harga</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['title']) ?></td><td><?= e(MEAL_TYPES[$r['meal_type']]) ?></td><td><?= e($r['diet_tag']) ?></td><td><?= (int)$r['calories'] ?></td><td><?= rupiah($r['price']) ?></td>
        <td><a class="btn" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="POST" onsubmit="return confirm('Hapus resep ini? Item meal plan yang memakainya ikut terhapus.')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn danger" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php';
