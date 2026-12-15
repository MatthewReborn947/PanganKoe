<?php
// A: login. Pesan error sengaja umum agar tidak membocorkan email yang terdaftar.
require_once __DIR__ . '/includes/auth.php';
require_guest();

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $row = db_one('SELECT id,password_hash FROM users WHERE email=?', 's', [$email]);
    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true); // cegah session fixation
        $_SESSION['uid'] = (int)$row['id'];
        redirect('dashboard.php');
    }
    $error = 'Email atau password salah.';
}

$title = 'Masuk';
$css = ['signin.css'];
include __DIR__ . '/includes/header.php';
?>
<div class="signin-layout container">
  <section class="form-container">
    <form class="pangankoe-form" method="POST" novalidate>
      <?= csrf_field() ?>
      <div class="form-header">
        <img class="form-logo" src="<?= url('assets/img/logo.png') ?>" alt="" width="56" height="56">
        <h1 class="form-title">Selamat Datang!</h1>
        <p class="form-subtitle">Masuk ke akunmu untuk melanjutkan</p>
      </div>
      <div class="form-divider"></div>
      <section class="form-content">
        <div class="field">
          <label for="email">Email</label>
          <input class="normal-input<?= $error ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="normal-input<?= $error ? ' is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="current-password" required>
          <small class="error" role="alert"><?= e($error) ?></small>
        </div>
        <button class="submit-button" type="submit">Masuk</button>
        <p class="account-link">Belum punya akun? <a href="<?= url('register.php') ?>" class="account-link-action">Daftar</a></p>
      </section>
    </form>
  </section>
  <section class="for-image-1 mascot-stage">
    <img class="image-mascot" src="<?= url('assets/img/mascot.png') ?>" alt="Maskot PanganKoe" width="1254" height="1254">
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php';
