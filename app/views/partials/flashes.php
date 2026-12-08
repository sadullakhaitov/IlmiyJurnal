<?php $flashes = take_flashes(); if ($flashes): ?>
<div class="container flashes">
  <?php foreach ($flashes as [$type, $msg]): ?>
    <div class="alert alert-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
