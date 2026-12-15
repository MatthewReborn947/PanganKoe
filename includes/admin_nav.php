<?php // E: sub-navigasi admin. ?>
<div class="tabs" style="flex-wrap:wrap">
  <?php foreach (['index.php' => 'Ringkasan', 'recipes.php' => 'Resep', 'ingredients.php' => 'Bahan', 'users.php' => 'User'] as $navFile => $navLbl): ?>
    <a class="btn" href="<?= url('admin/' . $navFile) ?>" aria-current="<?= basename($_SERVER['SCRIPT_NAME']) === $navFile ? 'true' : 'false' ?>"><?= e($navLbl) ?></a>
  <?php endforeach; ?>
</div>
