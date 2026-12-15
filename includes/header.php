<?php
// Header + navbar bersama. Set $title (string) dan $css (array CSS tambahan) sebelum include.
require_once __DIR__ . '/auth.php';
$u = current_user();
$title = $title ?? 'PanganKoe';
$css = $css ?? [];
$self = basename($_SERVER['SCRIPT_NAME']);
$inAdmin = strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false;
$links = $u ? [
    'dashboard.php' => 'Dashboard', 'members.php' => 'Keluarga', 'preferences.php' => 'Preferensi',
    'calculator.php' => 'Kalori', 'mealplan.php' => 'Meal Plan', 'shopping.php' => 'Belanja',
    'report.php' => 'Laporan', 'chat.php' => 'Chat Gizi',
] : ['index.php' => 'Home', 'register.php' => 'Registration', 'index.php#about' => 'About Us'];
if ($u && $u['role'] === 'admin') { $links['admin/index.php'] = 'Admin'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#2a8232">
  <title><?= e($title) ?> | PanganKoe</title>
  <link rel="stylesheet" href="<?= url('assets/css/base.css') ?>">
  <?php foreach ($css as $c): ?><link rel="stylesheet" href="<?= url('assets/css/' . $c) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
  <link rel="icon" type="image/png" href="<?= url('assets/img/logo.png') ?>">
</head>
<body>
<header class="site-header">
  <div class="header-inner container">
    <a class="brand" href="<?= url($u ? 'dashboard.php' : 'index.php') ?>" aria-label="PanganKoe">
      <img class="brand-logo" src="<?= url('assets/img/logo.png') ?>" alt="" width="46" height="46">
      <span class="title1">Pangan</span><span class="title2">Koe</span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
        <path d="M4 7h16M4 12h16M4 17h16"/>
      </svg>
    </button>
    <nav class="navbar1" aria-label="Menu utama">
      <?php foreach ($links as $href => $label):
        $cur = ($href === $self || ($inAdmin && str_starts_with($href, 'admin/'))) ? ' aria-current="page"' : ''; ?>
        <a href="<?= url($href) ?>"<?= $cur ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($u): ?>
        <a class="nav-signin" href="<?= url('logout.php') ?>">Keluar</a>
      <?php else: ?>
        <a class="nav-signin" href="<?= url('login.php') ?>"<?= $self === 'login.php' ? ' aria-current="page"' : '' ?>>Sign In</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<?php if ($flashMsg = flash()): ?>
  <div class="container"><p class="flash <?= e($flashMsg['type']) ?>" role="status"><?= e($flashMsg['msg']) ?></p></div>
<?php endif; ?>
