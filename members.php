<?php
// B: CRUD anggota keluarga. Kalori dihitung otomatis dari BMR x faktor aktivitas.
require_once __DIR__ . '/includes/auth.php';
$u = require_login();
$uid = (int)$u['id'];

$err = [];
$edit = null;
if (isset($_GET['edit'])) { // mode ubah: data milik user ini saja
    $edit = db_one('SELECT * FROM family_members WHERE id=? AND user_id=?', 'ii', [(int)$_GET['edit'], $uid]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($act === 'delete') {
        db_exec('DELETE FROM family_members WHERE id=? AND user_id=?', 'ii', [$id, $uid]);
        flash('Anggota dihapus.');
        redirect('members.php');
    }

    // Validasi input (create/update)
    $name = trim($_POST['name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $age = post_int('age', 1, 100);
    $height = post_int('height', 100, 220);
    $weight = filter_var($_POST['weight'] ?? '', FILTER_VALIDATE_FLOAT);
    $act_f = (string)($_POST['activity'] ?? '');
    if ($name === '' || str_len($name) > 100) $err['name'] = 'Nama wajib diisi.';
    if (!in_array($gender, ['L', 'P'], true)) $err['gender'] = 'Pilih jenis kelamin.';
    if ($age === null) $err['age'] = 'Usia 1-100 tahun.';
    if ($height === null) $err['height'] = 'Tinggi 100-220 cm.';
    if ($weight === false || $weight < 30 || $weight > 150) $err['weight'] = 'Berat 30-150 kg.';
    if (!isset(ACTIVITY[$act_f])) $err['activity'] = 'Pilih tingkat aktivitas.';

    if (!$err) {
        $bmr = (int)round(calc_bmr($gender, $weight, $height, $age));
        $kcal = calc_kcal($bmr, (float)$act_f);
        if ($act === 'update') {
            db_exec('UPDATE family_members SET name=?,gender=?,age=?,height=?,weight=?,activity=?,bmr=?,kcal=? WHERE id=? AND user_id=?',
                'ssiiddiiii', [$name, $gender, $age, $height, $weight, $act_f, $bmr, $kcal, $id, $uid]);
            flash('Data anggota diperbarui.');
        } else {
            db_exec('INSERT INTO family_members (user_id,name,gender,age,height,weight,activity,bmr,kcal) VALUES (?,?,?,?,?,?,?,?,?)',
                'issiiddii', [$uid, $name, $gender, $age, $height, $weight, $act_f, $bmr, $kcal]);
            flash('Anggota ditambahkan.');
        }
        redirect('members.php');
    }
    // Bila validasi gagal, tampilkan kembali isian user.
    $edit = ($act === 'update' ? ['id' => $id] : []) + ['name' => $name, 'gender' => $gender, 'age' => $_POST['age'] ?? '',
        'height' => $_POST['height'] ?? '', 'weight' => $_POST['weight'] ?? '', 'activity' => $act_f];
}

$members = db_all('SELECT * FROM family_members WHERE user_id=? ORDER BY id', 'i', [$uid]);
$f = $edit ?? ['name' => '', 'gender' => '', 'age' => '', 'height' => '', 'weight' => '', 'activity' => '1.55'];
$isEdit = !empty($f['id']);

$title = 'Anggota Keluarga';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Anggota Keluarga</h1>

  <section class="panel">
    <h2><?= $isEdit ? 'Ubah Anggota' : 'Tambah Anggota' ?></h2>
    <form method="POST" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
      <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field"><label for="name">Nama</label>
          <input class="input<?= isset($err['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="100" required>
          <small class="error"><?= e($err['name'] ?? '') ?></small></div>
        <div class="field"><label for="gender">Jenis Kelamin</label>
          <select class="input" id="gender" name="gender" required>
            <option value="">Pilih</option>
            <option value="L" <?= $f['gender'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="P" <?= $f['gender'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
          </select><small class="error"><?= e($err['gender'] ?? '') ?></small></div>
        <div class="field"><label for="age">Usia (tahun)</label>
          <input class="input" type="number" id="age" name="age" min="1" max="100" value="<?= e($f['age']) ?>" required>
          <small class="error"><?= e($err['age'] ?? '') ?></small></div>
        <div class="field"><label for="height">Tinggi (cm)</label>
          <input class="input" type="number" id="height" name="height" min="100" max="220" value="<?= e($f['height']) ?>" required>
          <small class="error"><?= e($err['height'] ?? '') ?></small></div>
        <div class="field"><label for="weight">Berat (kg)</label>
          <input class="input" type="number" id="weight" name="weight" min="30" max="150" step="0.1" value="<?= e($f['weight']) ?>" required>
          <small class="error"><?= e($err['weight'] ?? '') ?></small></div>
        <div class="field"><label for="activity">Aktivitas</label>
          <select class="input" id="activity" name="activity">
            <?php foreach (ACTIVITY as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= (float)$f['activity'] === (float)$k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select><small class="error"><?= e($err['activity'] ?? '') ?></small></div>
      </div>
      <p style="margin-top:1.25rem" class="row" >
        <span><button class="submit-button" type="submit">Simpan</button>
        <?php if ($isEdit): ?> <a class="btn" href="<?= url('members.php') ?>">Batal</a><?php endif; ?></span>
      </p>
    </form>
  </section>

  <section class="panel">
    <h2>Daftar Anggota</h2>
    <?php if (!$members): ?>
      <p class="muted">Belum ada anggota.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Nama</th><th>JK</th><th>Usia</th><th>TB / BB</th><th>BMR</th><th>Kalori/hari</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><?= e($m['name']) ?></td><td><?= e($m['gender']) ?></td><td><?= (int)$m['age'] ?></td>
          <td><?= (int)$m['height'] ?> cm / <?= e(rtrim(rtrim($m['weight'], '0'), '.')) ?> kg</td>
          <td><?= (int)$m['bmr'] ?></td><td><?= (int)$m['kcal'] ?> kkal</td>
          <td>
            <a class="btn" href="<?= url('members.php?edit=' . (int)$m['id']) ?>">Ubah</a>
            <form method="POST" onsubmit="return confirm('Hapus anggota ini?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <button class="btn danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php';
