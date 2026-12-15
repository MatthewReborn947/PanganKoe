<?php
// B: kalkulator BMR & kebutuhan kalori (Mifflin-St Jeor). Hasil bisa disimpan ke anggota.
require_once __DIR__ . '/includes/auth.php';
$u = require_login();
$uid = (int)$u['id'];
$members = db_all('SELECT id,name FROM family_members WHERE user_id=? ORDER BY id', 'i', [$uid]);

$res = null; $err = '';
$in = ['gender' => 'L', 'age' => '', 'height' => '', 'weight' => '', 'activity' => '1.55', 'member' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($in as $k => $_) { $in[$k] = trim((string)($_POST[$k] ?? '')); }
    $age = post_int('age', 1, 100); $h = post_int('height', 100, 220);
    $w = filter_var($in['weight'], FILTER_VALIDATE_FLOAT);
    if (!in_array($in['gender'], ['L', 'P'], true) || $age === null || $h === null || $w === false || $w < 30 || $w > 150 || !isset(ACTIVITY[$in['activity']])) {
        $err = 'Periksa isian: usia 1-100, tinggi 100-220 cm, berat 30-150 kg.';
    } else {
        $bmr = (int)round(calc_bmr($in['gender'], $w, $h, $age));
        $res = ['bmr' => $bmr, 'kcal' => calc_kcal($bmr, (float)$in['activity'])];
        // Simpan ke anggota terpilih (hanya milik user ini).
        if (($_POST['save'] ?? '') === '1' && $in['member'] !== '') {
            $n = db_exec('UPDATE family_members SET gender=?,age=?,height=?,weight=?,activity=?,bmr=?,kcal=? WHERE id=? AND user_id=?',
                'siidd' . 'iiii', [$in['gender'], $age, $h, $w, $in['activity'], $res['bmr'], $res['kcal'], (int)$in['member'], $uid]);
            flash($n ? 'Data anggota diperbarui dengan hasil ini.' : 'Anggota tidak ditemukan.', $n ? 'ok' : 'err');
            redirect('calculator.php');
        }
    }
}

$title = 'Kalkulator Kalori';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Kalkulator Kalori</h1>
  <form class="panel" method="POST" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="gender">Jenis Kelamin</label>
        <select class="input" id="gender" name="gender">
          <option value="L" <?= $in['gender'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= $in['gender'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
      <div class="field"><label for="age">Usia (tahun)</label><input class="input" type="number" id="age" name="age" min="1" max="100" value="<?= e($in['age']) ?>" required></div>
      <div class="field"><label for="height">Tinggi (cm)</label><input class="input" type="number" id="height" name="height" min="100" max="220" value="<?= e($in['height']) ?>" required></div>
      <div class="field"><label for="weight">Berat (kg)</label><input class="input" type="number" id="weight" name="weight" min="30" max="150" step="0.1" value="<?= e($in['weight']) ?>" required></div>
      <div class="field"><label for="activity">Aktivitas</label>
        <select class="input" id="activity" name="activity">
          <?php foreach (ACTIVITY as $k => $lbl): ?><option value="<?= $k ?>" <?= (string)(float)$in['activity'] === (string)(float)$k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select></div>
      <?php if ($members): ?>
      <div class="field"><label for="member">Simpan ke anggota</label>
        <select class="input" id="member" name="member"><option value="">Tidak disimpan</option>
          <?php foreach ($members as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $in['member'] == $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
        </select></div>
      <?php endif; ?>
    </div>
    <?php if ($err): ?><p class="error" role="alert" style="margin-top:1rem"><?= e($err) ?></p><?php endif; ?>
    <p style="margin-top:1.25rem"><button class="submit-button" type="submit">Hitung</button></p>
  </form>

  <?php if ($res): ?>
  <section class="panel grid">
    <div><p class="muted">BMR</p><p class="stat"><?= $res['bmr'] ?> kkal</p></div>
    <div><p class="muted">Kebutuhan kalori harian</p><p class="stat"><?= $res['kcal'] ?> kkal</p></div>
    <?php if ($in['member'] !== ''): ?>
    <form method="POST">
      <?= csrf_field() ?><input type="hidden" name="save" value="1">
      <?php foreach (['gender','age','height','weight','activity','member'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e($in[$k]) ?>"><?php endforeach; ?>
      <button class="btn" type="submit">Simpan ke anggota</button>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
