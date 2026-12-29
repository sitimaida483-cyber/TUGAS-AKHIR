<?php $flashes = pull_flashes(); ?>
<?php foreach ($flashes as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>">
    <span><?= e($f['message']) ?></span>
    <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
  </div>
<?php endforeach; ?>
