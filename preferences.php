<?php
// B: form preferensi diet, alergi, dan budget (validasi 300rb - 2jt).
require_once __DIR__ . '/includes/auth.php';
$u = require_login();
$uid = (int)$u['id'];

$pref = db_one('SELECT diet,allergies,budget FROM preferences WHERE user_id=?', 'i', [$uid])
    ?? ['diet' => 'halal', 'allergies' => '', 'budget' => BUDGET_DEFAULT];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $diet = $_POST['diet'] ?? '';
    // Hanya terima kode alergi yang ada di whitelist.
    $alg = array_values(array_intersect(array_keys(ALLERGENS), (array)($_POST['allergies'] ?? [])));
    $budget = post_int('budget', BUDGET_MIN, BUDGET_MAX);
    if (!isset(DIETS[$diet])) $err = 'Pilih jenis diet.';
    elseif ($budget === null) $err = 'Budget harus antara ' . rupiah(BUDGET_MIN) . ' dan ' . rupiah(BUDGET_MAX) . '.';
    $pref = ['diet' => $diet, 'allergies' => implode(',', $alg), 'budget' => $_POST['budget'] ?? ''];
    if ($err === '') {
        db_exec('INSERT INTO preferences (user_id,diet,allergies,budget) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE diet=VALUES(diet), allergies=VALUES(allergies), budget=VALUES(budget)',
            'issi', [$uid, $diet, $pref['allergies'], $budget]);
        flash('Preferensi disimpan. Buat ulang meal plan agar menyesuaikan.');
        redirect('preferences.php');
    }
}
$selAlg = array_filter(explode(',', $pref['allergies']));

$title = 'Preferensi';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Preferensi</h1>
  <form class="panel" method="POST" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="diet">Diet</label>
        <select class="input" id="diet" name="diet">
          <?php foreach (DIETS as $k => $lbl): ?><option value="<?= $k ?>" <?= $pref['diet'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="budget">Budget 7 hari (Rp)</label>
        <input class="input<?= $err && strpos($err, 'Budget') === 0 ? ' is-invalid' : '' ?>" type="number" id="budget" name="budget"
               min="<?= BUDGET_MIN ?>" max="<?= BUDGET_MAX ?>" step="50000" value="<?= e($pref['budget']) ?>" required>
        <small class="muted"><?= rupiah(BUDGET_MIN) ?> - <?= rupiah(BUDGET_MAX) ?></small></div>
    </div>
    <fieldset class="field checks" style="margin-top:1.25rem">
      <legend>Alergi</legend>
      <?php foreach (ALLERGENS as $k => $lbl): ?>
        <label><input type="checkbox" name="allergies[]" value="<?= $k ?>" <?= in_array($k, $selAlg, true) ? 'checked' : '' ?>> <?= e($lbl) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <?php if ($err): ?><p class="error" role="alert" style="margin-top:1rem"><?= e($err) ?></p><?php endif; ?>
    <p style="margin-top:1.25rem"><button class="submit-button" type="submit">Simpan</button></p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
