<?php
// D: laporan gizi harian/mingguan dari makanan yang ditandai selesai (grafik batang CSS sederhana).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mealplan_lib.php';
$u = require_login();
$uid = (int)$u['id'];
$mode = ($_GET['mode'] ?? 'daily') === 'weekly' ? 'weekly' : 'daily';
$p = family_profile($uid);
$target = $p['kcal']; // per orang per hari
$plan = current_plan($uid);

$sel = 'SELECT i.day_date, SUM(r.calories) kcal, SUM(r.protein) protein, SUM(r.carbs) carbs, SUM(r.fat) fat
        FROM meal_plan_items i JOIN recipes r ON r.id=i.recipe_id WHERE i.plan_id=? AND i.is_done=1';
$daily = $week = [];
if ($plan) {
    $daily = db_one($sel . ' AND i.day_date=? GROUP BY i.day_date', 'is', [(int)$plan['id'], date('Y-m-d')]) ?? [];
    foreach (db_all($sel . ' GROUP BY i.day_date', 'i', [(int)$plan['id']]) as $r) { $week[$r['day_date']] = $r; }
}
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$days = [];
for ($d = 0; $d < 7; $d++) {
    $date = date('Y-m-d', strtotime(week_start() . " +$d day"));
    $days[] = ['label' => $hari[(int)date('w', strtotime($date))], 'kcal' => (int)($week[$date]['kcal'] ?? 0)];
}
$max = max($target, ...array_column($days, 'kcal'));
$weekTotal = array_sum(array_column($days, 'kcal'));
$activeDays = count(array_filter($days, fn($x) => $x['kcal'] > 0));

$title = 'Laporan Gizi';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <div class="row">
    <h1 class="page-title">Laporan Gizi</h1>
    <div class="tabs">
      <a class="btn" href="?mode=daily" aria-current="<?= $mode === 'daily' ? 'true' : 'false' ?>">Harian</a>
      <a class="btn" href="?mode=weekly" aria-current="<?= $mode === 'weekly' ? 'true' : 'false' ?>">Mingguan</a>
    </div>
  </div>

  <?php if (!$plan): ?>
    <p class="panel muted">Belum ada meal plan. <a href="<?= url('mealplan.php') ?>">Buat meal plan</a> lalu tandai makanan yang sudah dimakan.</p>
  <?php elseif ($mode === 'daily'):
      $k = (int)($daily['kcal'] ?? 0); $pct = min(100, $target ? $k / $target * 100 : 0); ?>
    <section class="panel">
      <h2>Hari ini, <?= date('d/m/Y') ?></h2>
      <p class="stat"><?= $k ?> <small>/ <?= $target ?> kkal</small></p>
      <div class="bar<?= $k > $target ? ' over' : '' ?>"><span style="width:<?= round($pct) ?>%"></span></div>
    </section>
    <section class="panel grid">
      <div><p class="muted">Protein</p><p class="stat"><?= (int)($daily['protein'] ?? 0) ?> g</p></div>
      <div><p class="muted">Karbohidrat</p><p class="stat"><?= (int)($daily['carbs'] ?? 0) ?> g</p></div>
      <div><p class="muted">Lemak</p><p class="stat"><?= (int)($daily['fat'] ?? 0) ?> g</p></div>
    </section>
    <?php if (!$daily): ?><p class="muted">Belum ada makanan yang ditandai selesai hari ini.</p><?php endif; ?>
  <?php else: ?>
    <section class="panel">
      <h2>Kalori per hari (target <?= $target ?> kkal)</h2>
      <div class="chart" role="img" aria-label="Grafik kalori mingguan">
        <?php foreach ($days as $d): ?>
          <div class="chart-col">
            <span class="chart-val"><?= $d['kcal'] ?: '' ?></span>
            <div class="chart-bar<?= $d['kcal'] > $target ? ' over' : '' ?>" style="height:<?= round($d['kcal'] / $max * 85) ?>%"></div>
            <span class="chart-lbl"><?= e($d['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="panel grid">
      <div><p class="muted">Total pekan ini</p><p class="stat"><?= $weekTotal ?> kkal</p></div>
      <div><p class="muted">Rata-rata per hari tercatat</p><p class="stat"><?= $activeDays ? round($weekTotal / $activeDays) : 0 ?> kkal</p></div>
    </section>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
