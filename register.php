<?php
// A: pendaftaran akun. Password disimpan dengan password_hash, query lewat prepared statement.
require_once __DIR__ . '/includes/auth.php';
require_guest();

$err = [];
$v = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v['name'] = trim($_POST['name'] ?? '');
    $v['email'] = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    if ($v['name'] === '' || str_len($v['name']) > 100) $err['name'] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email tidak valid.';
    elseif (db_one('SELECT id FROM users WHERE email=?', 's', [$v['email']])) $err['email'] = 'Email sudah terdaftar.';
    if (strlen($pw) < 8) $err['password'] = 'Password minimal 8 karakter.';
    if ($pw !== ($_POST['confirm'] ?? '')) $err['confirm'] = 'Konfirmasi password tidak sama.';

    if (!$err) {
        $id = db_exec('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)', 'sss',
            [$v['name'], $v['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        db_exec('INSERT INTO preferences (user_id,budget) VALUES (?,?)', 'ii', [$id, BUDGET_DEFAULT]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        flash('Akun berhasil dibuat. Lengkapi data keluargamu.');
        redirect('members.php');
    }
}

$title = 'Daftar';
$css = ['signin.css'];
include __DIR__ . '/includes/header.php';

/** Satu field form dengan pesan error. */
function auth_field(string $id, string $label, string $type, string $val, array $err, string $ac): void { ?>
  <div class="field">
    <label for="<?= $id ?>"><?= e($label) ?></label>
    <input class="normal-input<?= isset($err[$id]) ? ' is-invalid' : '' ?>" type="<?= $type ?>" id="<?= $id ?>" name="<?= $id ?>" value="<?= e($val) ?>" autocomplete="<?= $ac ?>" required>
    <small class="error" role="alert"><?= e($err[$id] ?? '') ?></small>
  </div>
<?php } ?>
<div class="signin-layout container">
  <section class="form-container">
    <form class="pangankoe-form" method="POST" novalidate>
      <?= csrf_field() ?>
      <div class="form-header">
        <img class="form-logo" src="<?= url('assets/img/logo.png') ?>" alt="" width="56" height="56">
        <h1 class="form-title">Daftar</h1>
        <p class="form-subtitle">Buat akun PanganKoe</p>
      </div>
      <div class="form-divider"></div>
      <section class="form-content">
        <?php auth_field('name', 'Nama Lengkap', 'text', $v['name'], $err, 'name');
              auth_field('email', 'Email', 'email', $v['email'], $err, 'email');
              auth_field('password', 'Password', 'password', '', $err, 'new-password');
              auth_field('confirm', 'Konfirmasi Password', 'password', '', $err, 'new-password'); ?>
        <button class="submit-button" type="submit">Daftar</button>
        <p class="account-link">Sudah punya akun? <a href="<?= url('login.php') ?>" class="account-link-action">Masuk</a></p>
      </section>
    </form>
  </section>
  <section class="for-image-1 mascot-stage">
    <img class="image-mascot" src="<?= url('assets/img/mascot.png') ?>" alt="Maskot PanganKoe" width="1254" height="1254">
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php';
