<?php
// C: meal planner - generate menu 7 hari, tambah menu manual, hapus item, dan tandai selesai makan.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mealplan_lib.php';
$u = require_login();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'generate') {
        $r = generate_plan($uid);
        flash($r['msg'], $r['ok'] ? 'ok' : 'err');
    } elseif ($action === 'add_manual') {
        $r = add_manual_meal_item(
            $uid,
            trim((string)($_POST['day_date'] ?? '')),
            trim((string)($_POST['meal_type'] ?? '')),
            (int)($_POST['recipe_id'] ?? 0)
        );
        flash($r['msg'], $r['ok'] ? 'ok' : 'err');
    } elseif ($action === 'toggle') {
        // Hanya item milik plan user ini yang bisa diubah.
        db_exec('UPDATE meal_plan_items i JOIN meal_plans p ON p.id=i.plan_id SET i.is_done = 1 - i.is_done WHERE i.id=? AND p.user_id=?',
            'ii', [(int)($_POST['item'] ?? 0), $uid]);
    } elseif ($action === 'delete_item') {
        $ok = delete_meal_item($uid, (int)($_POST['item'] ?? 0));
        flash($ok ? 'Menu dihapus dari meal plan.' : 'Menu tidak ditemukan.', $ok ? 'ok' : 'err');
    }
    redirect('mealplan.php');
}

$p = family_profile($uid);
$plan = current_plan($uid);
$recipes = all_recipes_for_picker();
$days = [];
if ($plan) { foreach (plan_items((int)$plan['id']) as $it) { $days[$it['day_date']][] = $it; } }

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$start = week_start();
$weekDates = [];
for ($d = 0; $d < 7; $d++) {
    $dt = date('Y-m-d', strtotime("$start +$d day"));
    $ts = strtotime($dt);
    $weekDates[] = ['date' => $dt, 'label' => $hari[(int)date('w', $ts)] . ', ' . date('d/m', $ts)];
}
$todayDate = date('Y-m-d');
$defaultDate = ($todayDate >= $weekDates[0]['date'] && $todayDate <= $weekDates[6]['date']) ? $todayDate : $weekDates[0]['date'];

$title = 'Meal Plan';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <div class="row">
    <div>
      <h1 class="page-title">Meal Plan 7 Hari</h1>
      <p class="muted">Susun otomatis atau tambahkan menu secara manual untuk <?= $p['size'] ?> anggota keluarga.</p>
    </div>
    <form method="POST"<?= $plan ? ' onsubmit="return confirm(\'Buat ulang meal plan pekan ini? Menu manual dan penanda selesai akan direset.\')"' : '' ?>>
      <?= csrf_field() ?><input type="hidden" name="action" value="generate">
      <button class="submit-button" type="submit"><?= $plan ? 'Buat Ulang Otomatis' : 'Buat Meal Plan Otomatis' ?></button>
    </form>
  </div>

  <!-- Tambah Menu Manual -->
  <section class="panel manual-meal-panel">
    <div class="row" style="margin-bottom:1rem">
      <div>
        <h2 style="margin-bottom:.2rem">Tambah Menu Manual</h2>
        <p class="muted">Pilih hari, waktu makan, dan resep yang diinginkan untuk pekan ini.</p>
      </div>
      <label class="inline-toggle">
        <input type="checkbox" id="showAllRecipes"> Tampilkan semua resep
      </label>
    </div>

    <?php if (!$recipes): ?>
      <p class="muted">Belum ada data resep di database.</p>
    <?php else: ?>
    <form method="POST" class="manual-meal-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_manual">
      <div class="form-grid">
        <div class="field">
          <label for="day_date">Hari &amp; Tanggal</label>
          <select class="input" id="day_date" name="day_date" required>
            <?php foreach ($weekDates as $wd): ?>
              <option value="<?= e($wd['date']) ?>"<?= $wd['date'] === $defaultDate ? ' selected' : '' ?>>
                <?= e($wd['label']) ?><?= $wd['date'] === $todayDate ? ' (Hari ini)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="meal_type">Waktu Makan</label>
          <select class="input" id="meal_type" name="meal_type" required>
            <?php foreach (MEAL_TYPES as $k => $lbl): ?>
              <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="recipe_id">Pilih Resep</label>
          <select class="input" id="recipe_id" name="recipe_id" required>
            <?php foreach ($recipes as $rc): ?>
              <option value="<?= (int)$rc['id'] ?>"
                      data-type="<?= e($rc['meal_type']) ?>"
                      data-kcal="<?= (int)$rc['calories'] ?>"
                      data-protein="<?= (int)$rc['protein'] ?>"
                      data-carbs="<?= (int)$rc['carbs'] ?>"
                      data-fat="<?= (int)$rc['fat'] ?>"
                      data-price="<?= (int)$rc['price'] ?>"
                      data-diet="<?= e($rc['diet_tag']) ?>">
                <?= e($rc['title']) ?> (<?= (int)$rc['calories'] ?> kkal · <?= rupiah($rc['price']) ?>/porsi)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row manual-meal-footer">
        <div class="recipe-preview" id="recipePreview" aria-live="polite"></div>
        <button class="submit-button" type="submit">+ Tambah ke Meal Plan</button>
      </div>
    </form>
    <?php endif; ?>
  </section>

  <?php if (!$days): ?>
    <p class="panel muted">Belum ada menu pada meal plan pekan ini. Klik <strong>Buat Meal Plan Otomatis</strong> atau gunakan form <strong>Tambah Menu Manual</strong> di atas.</p>
  <?php else: ?>
  <div class="grid">
    <?php foreach ($days as $date => $items):
      $ts = strtotime($date); $kcal = array_sum(array_column($items, 'calories')); ?>
      <section class="panel day-card">
        <h2><?= $hari[(int)date('w', $ts)] ?>, <?= date('d/m', $ts) ?></h2>
        <p class="muted"><?= $kcal ?> kkal</p>
        <?php foreach ($items as $it): ?>
          <div class="meal<?= $it['is_done'] ? ' done' : '' ?>">
            <div>
              <span class="meal-title"><?= e($it['title']) ?></span>
              <small><?= e(MEAL_TYPES[$it['meal_type']]) ?> · <?= (int)$it['calories'] ?> kkal</small>
            </div>
            <div class="meal-actions">
              <form method="POST">
                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="item" value="<?= (int)$it['id'] ?>">
                <button class="btn" type="submit"><?= $it['is_done'] ? 'Batal' : 'Selesai' ?></button>
              </form>
              <form method="POST" onsubmit="return confirm('Hapus menu ini dari jadwal?')">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_item"><input type="hidden" name="item" value="<?= (int)$it['id'] ?>">
                <button class="btn danger btn-icon" type="submit" title="Hapus menu" aria-label="Hapus menu">&times;</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const typeSel = document.getElementById('meal_type');
  const recipeSel = document.getElementById('recipe_id');
  const showAll = document.getElementById('showAllRecipes');
  const preview = document.getElementById('recipePreview');
  if (!typeSel || !recipeSel || !preview) return;

  const familySize = <?= (int)$p['size'] ?>;
  const allOptions = Array.from(recipeSel.options).map(opt => ({
    value: opt.value,
    text: opt.text,
    type: opt.dataset.type,
    kcal: Number(opt.dataset.kcal || 0),
    protein: Number(opt.dataset.protein || 0),
    carbs: Number(opt.dataset.carbs || 0),
    fat: Number(opt.dataset.fat || 0),
    price: Number(opt.dataset.price || 0),
    diet: opt.dataset.diet || ''
  }));

  const formatRp = (n) => 'Rp ' + n.toLocaleString('id-ID');

  const updatePreview = () => {
    const sel = allOptions.find(o => o.value === recipeSel.value);
    if (!sel) { preview.innerHTML = ''; return; }
    const totalCost = sel.price * familySize;
    preview.innerHTML =
      `<span class="chip">${sel.kcal} kkal</span>` +
      `<span class="chip">P ${sel.protein}g · K ${sel.carbs}g · L ${sel.fat}g</span>` +
      `<span class="chip chip-accent">Est. ${formatRp(totalCost)} (${familySize} porsi)</span>`;
  };

  const filterRecipes = () => {
    const wantType = typeSel.value;
    const list = (showAll && showAll.checked) ? allOptions : allOptions.filter(o => o.type === wantType);
    const items = list.length ? list : allOptions;
    const prev = recipeSel.value;
    recipeSel.innerHTML = '';
    items.forEach(o => {
      const opt = document.createElement('option');
      opt.value = o.value;
      opt.textContent = o.text;
      recipeSel.appendChild(opt);
    });
    if (items.some(o => o.value === prev)) recipeSel.value = prev;
    updatePreview();
  };

  typeSel.addEventListener('change', filterRecipes);
  if (showAll) showAll.addEventListener('change', filterRecipes);
  recipeSel.addEventListener('change', updatePreview);
  filterRecipes();
});
</script>
<?php include __DIR__ . '/includes/footer.php';
