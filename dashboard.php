<?php
// A: dashboard user - ringkasan hari ini, budget, dan pintasan fitur.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mealplan_lib.php';
$u = require_login();
$uid = (int)$u['id'];
$p = family_profile($uid);
$plan = current_plan($uid);

$today = []; $planCost = 0; $kcalDone = 0;
if ($plan) {
    foreach (plan_items((int)$plan['id']) as $it) {
        $planCost += $it['price'] * $p['size'];
        if ($it['day_date'] === date('Y-m-d')) { $today[] = $it; if ($it['is_done']) $kcalDone += $it['calories']; }
    }
}
$h = (int)date('G');
$sapa = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
$pct = $p['budget'] ? min(100, $planCost / $p['budget'] * 100) : 0;

$title = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <div><h1 class="page-title"><?= $sapa ?>, <?= e(explode(' ', $u['name'])[0]) ?></h1>
    <p class="muted"><?= $p['size'] ?> anggota · <?= e(DIETS[$p['diet']]) ?> · <?= e(budget_label($p['budget'])) ?></p></div>

  <div class="grid">
    <section class="panel"><h2>Kalori hari ini</h2>
      <p class="stat"><?= $kcalDone ?> <small>/ <?= $p['kcal'] ?> kkal</small></p>
      <div class="bar<?= $kcalDone > $p['kcal'] ? ' over' : '' ?>"><span style="width:<?= round(min(100, $kcalDone / max(1, $p['kcal']) * 100)) ?>%"></span></div></section>
    <section class="panel"><h2>Biaya meal plan</h2>
      <p class="stat"><?= rupiah($planCost) ?></p>
      <div class="bar<?= $planCost > $p['budget'] ? ' over' : '' ?>"><span style="width:<?= round($pct) ?>%"></span></div>
      <p class="muted" style="margin-top:.5rem">Budget <?= rupiah($p['budget']) ?></p></section>
  </div>

  <section class="panel">
    <div class="row"><h2>Menu hari ini</h2><a class="btn" href="<?= url('mealplan.php') ?>">Meal Plan</a></div>
    <?php if (!$today): ?>
      <p class="muted">Belum ada meal plan untuk hari ini.</p>
    <?php else: foreach ($today as $it): ?>
      <div class="meal<?= $it['is_done'] ? ' done' : '' ?>"><div><span class="meal-title"><?= e($it['title']) ?></span>
        <small><?= e(MEAL_TYPES[$it['meal_type']]) ?> · <?= (int)$it['calories'] ?> kkal</small></div></div>
    <?php endforeach; endif; ?>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php';
