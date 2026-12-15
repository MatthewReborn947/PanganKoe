<?php
// E: CRUD user (admin tidak dapat menurunkan/menghapus dirinya sendiri).
require_once __DIR__ . '/../includes/auth.php';
$me = require_admin();

$err = '';
$edit = isset($_GET['edit']) ? db_one('SELECT id,name,email,role FROM users WHERE id=?', 'i', [(int)$_GET['edit']]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        if ($id === (int)$me['id']) flash('Tidak dapat menghapus akun sendiri.', 'err');
        else { db_exec('DELETE FROM users WHERE id=?', 'i', [$id]); flash('User dihapus.'); }
        redirect('admin/users.php');
    }
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
    $edit = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role];
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['user', 'admin'], true)) $err = 'Nama, email valid, dan role wajib diisi.';
    elseif ($act === 'create' && strlen($pw) < 8) $err = 'Password minimal 8 karakter.';
    elseif ($act === 'update' && $pw !== '' && strlen($pw) < 8) $err = 'Password baru minimal 8 karakter.';
    elseif ($act === 'update' && $id === (int)$me['id'] && $role !== 'admin') $err = 'Tidak dapat menurunkan role akun sendiri.';
    elseif (db_one('SELECT id FROM users WHERE email=? AND id<>?', 'si', [$email, $id])) $err = 'Email sudah dipakai.';
    else {
        if ($act === 'update') {
            db_exec('UPDATE users SET name=?,email=?,role=? WHERE id=?', 'sssi', [$name, $email, $role, $id]);
            if ($pw !== '') db_exec('UPDATE users SET password_hash=? WHERE id=?', 'si', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        } else {
            $nid = db_exec('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)', 'ssss', [$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
            db_exec('INSERT INTO preferences (user_id,budget) VALUES (?,?)', 'ii', [$nid, BUDGET_DEFAULT]);
        }
        flash('User disimpan.');
        redirect('admin/users.php');
    }
}
$f = $edit ?? ['id' => 0, 'name' => '', 'email' => '', 'role' => 'user'];
$rows = db_all('SELECT id,name,email,role,created_at FROM users ORDER BY id');

$title = 'Admin - User';
include __DIR__ . '/../includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">User</h1>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <form class="panel" method="POST" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $f['id'] ? 'update' : 'create' ?>"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
    <div class="form-grid">
      <div class="field"><label for="name">Nama</label><input class="input" id="name" name="name" value="<?= e($f['name']) ?>" required></div>
      <div class="field"><label for="email">Email</label><input class="input" type="email" id="email" name="email" value="<?= e($f['email']) ?>" required></div>
      <div class="field"><label for="role">Role</label><select class="input" id="role" name="role">
        <option value="user" <?= $f['role'] === 'user' ? 'selected' : '' ?>>User</option>
        <option value="admin" <?= $f['role'] === 'admin' ? 'selected' : '' ?>>Admin</option></select></div>
      <div class="field"><label for="password"><?= $f['id'] ? 'Password baru (opsional)' : 'Password' ?></label>
        <input class="input" type="password" id="password" name="password" autocomplete="new-password"></div>
    </div>
    <?php if ($err): ?><p class="error" role="alert" style="margin-top:1rem"><?= e($err) ?></p><?php endif; ?>
    <p style="margin-top:1.25rem"><button class="submit-button" type="submit">Simpan</button>
      <?php if ($f['id']): ?> <a class="btn" href="<?= url('admin/users.php') ?>">Batal</a><?php endif; ?></p>
  </form>
  <section class="panel"><div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
        <td><a class="btn" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <?php if ((int)$r['id'] !== (int)$me['id']): ?>
          <form method="POST" onsubmit="return confirm('Hapus user ini beserta seluruh datanya?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn danger" type="submit">Hapus</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php';
