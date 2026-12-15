<?php
// E: ringkasan admin.
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$n = db_one('SELECT (SELECT COUNT(*) FROM users) u, (SELECT COUNT(*) FROM recipes) r, (SELECT COUNT(*) FROM ingredients) i');
$title = 'Admin';
include __DIR__ . '/../includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Admin</h1>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <section class="panel grid">
    <div><p class="muted">User</p><p class="stat"><?= (int)$n['u'] ?></p></div>
    <div><p class="muted">Resep</p><p class="stat"><?= (int)$n['r'] ?></p></div>
    <div><p class="muted">Bahan</p><p class="stat"><?= (int)$n['i'] ?></p></div>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php';
