<?php
// C: daftar belanja otomatis dari meal plan pekan ini.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mealplan_lib.php';
$u = require_login();
$uid = (int)$u['id'];

$plan = current_plan($uid);
$p = family_profile($uid);
$list = $plan ? shopping_list((int)$plan['id'], $p['size']) : [];
$total = array_sum(array_column($list, 'cost'));
$groups = [];
foreach ($list as $row) { $groups[$row['category']][] = $row; }

$title = 'Daftar Belanja';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <h1 class="page-title">Daftar Belanja</h1>
  <?php if (!$list): ?>
    <p class="panel muted">Belum ada meal plan. <a href="<?= url('mealplan.php') ?>">Buat meal plan</a> terlebih dahulu.</p>
  <?php else: ?>
    <p class="muted">Untuk <?= $p['size'] ?> porsi, 7 hari. Harga adalah perkiraan.</p>
    <?php foreach ($groups as $cat => $rows): ?>
    <section class="panel">
      <h2><?= e($cat) ?></h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Bahan</th><th>Jumlah</th><th>Perkiraan Harga</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['name']) ?></td>
              <td><?= e(rtrim(rtrim(number_format((float)$r['qty'], 2, '.', ''), '0'), '.')) ?> <?= e($r['unit']) ?></td>
              <td><?= rupiah($r['cost']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <?php endforeach; ?>
    <section class="panel row"><strong>Total</strong><span class="stat"><?= rupiah($total) ?></span></section>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
