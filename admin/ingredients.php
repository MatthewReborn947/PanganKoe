<?php
// E: CRUD bahan. Harga resep dihitung ulang otomatis setelah perubahan.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mealplan_lib.php';
require_admin();

$err = '';
$edit = isset($_GET['edit']) ? db_one('SELECT * FROM ingredients WHERE id=?', 'i', [(int)$_GET['edit']]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        db_exec('DELETE FROM ingredients WHERE id=?', 'i', [$id]);
        recalc_recipe_prices();
        flash('Bahan dihapus.');
        redirect('admin/ingredients.php');
    }
    $name = trim($_POST['name'] ?? ''); $cat = trim($_POST['category'] ?? ''); $unit = trim($_POST['unit'] ?? '');
    $price = post_int('unit_price', 0, 10000000);
    $alg = $_POST['allergen'] ?? '';
    if ($name === '' || $cat === '' || $unit === '' || $price === null || ($alg !== '' && !isset(ALLERGENS[$alg]))) {
        $err = 'Lengkapi nama, kategori, satuan, dan harga (angka bulat 0 atau lebih).';
        $edit = ['id' => $id, 'name' => $name, 'category' => $cat, 'unit' => $unit, 'unit_price' => $_POST['unit_price'] ?? '', 'allergen' => $alg];
    } else {
        $alg = $alg === '' ? null : $alg;
        try {
            if ($act === 'update') {
                db_exec('UPDATE ingredients SET name=?,category=?,unit=?,unit_price=?,allergen=? WHERE id=?', 'sssisi', [$name, $cat, $unit, $price, $alg, $id]);
            } else {
                db_exec('INSERT INTO ingredients (name,category,unit,unit_price,allergen) VALUES (?,?,?,?,?)', 'sssis', [$name, $cat, $unit, $price, $alg]);
            }
            recalc_recipe_prices();
            flash('Bahan disimpan.');
            redirect('admin/ingredients.php');
        } catch (mysqli_sql_exception $ex) {
            $err = $ex->getCode() === 1062 ? 'Nama bahan sudah ada.' : 'Gagal menyimpan bahan.';
            $edit = ['id' => $id, 'name' => $name, 'category' => $cat, 'unit' => $unit, 'unit_price' => $price, 'allergen' => $alg ?? ''];
        }
    }
}
$f = $edit ?? ['id' => 0, 'name' => '', 'category' => '', 'unit' => '', 'unit_price' => '', 'allergen' => ''];
$rows = db_all('SELECT * FROM ingredients ORDER BY category,name');

$title = 'Admin - Bahan';
include __DIR__ . '/../includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Bahan</h1>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <form class="panel" method="POST" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $f['id'] ? 'update' : 'create' ?>"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
    <div class="form-grid">
      <div class="field"><label for="name">Nama</label><input class="input" id="name" name="name" value="<?= e($f['name']) ?>" required></div>
      <div class="field"><label for="category">Kategori</label><input class="input" id="category" name="category" value="<?= e($f['category']) ?>" required></div>
      <div class="field"><label for="unit">Satuan</label><input class="input" id="unit" name="unit" value="<?= e($f['unit']) ?>" required></div>
      <div class="field"><label for="unit_price">Harga per satuan (Rp)</label><input class="input" type="number" min="0" id="unit_price" name="unit_price" value="<?= e($f['unit_price']) ?>" required></div>
      <div class="field"><label for="allergen">Alergen</label>
        <select class="input" id="allergen" name="allergen"><option value="">Tidak ada</option>
          <?php foreach (ALLERGENS as $k => $l): ?><option value="<?= $k ?>" <?= $f['allergen'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <?php if ($err): ?><p class="error" role="alert" style="margin-top:1rem"><?= e($err) ?></p><?php endif; ?>
    <p style="margin-top:1.25rem"><button class="submit-button" type="submit">Simpan</button>
      <?php if ($f['id']): ?> <a class="btn" href="<?= url('admin/ingredients.php') ?>">Batal</a><?php endif; ?></p>
  </form>
  <section class="panel"><div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Kategori</th><th>Satuan</th><th>Harga</th><th>Alergen</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['unit']) ?></td><td><?= rupiah($r['unit_price']) ?></td>
        <td><?= e($r['allergen'] ? ALLERGENS[$r['allergen']] ?? $r['allergen'] : '-') ?></td>
        <td><a class="btn" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="POST" onsubmit="return confirm('Hapus bahan ini? Bahan akan dilepas dari semua resep.')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn danger" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php';
