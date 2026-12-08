<?php
/** @var array $result */
if (($result['pages'] ?? 1) <= 1) {
    return;
}
$query = $_GET;
$link = function (int $p) use ($query) {
    $query['page'] = $p;
    return url($GLOBALS['current_path'] ?? '/', $query);
};
$from = max(1, $result['page'] - 3);
$to = min($result['pages'], $result['page'] + 3);
?>
<nav class="pagination" aria-label="<?= e(t('common.pages')) ?>">
  <?php if ($result['page'] > 1): ?><a href="<?= e($link($result['page'] - 1)) ?>" rel="prev">‹</a><?php endif; ?>
  <?php for ($p = $from; $p <= $to; $p++): ?>
    <?php if ($p === $result['page']): ?><span class="current" aria-current="page"><?= $p ?></span>
    <?php else: ?><a href="<?= e($link($p)) ?>"><?= $p ?></a><?php endif; ?>
  <?php endfor; ?>
  <?php if ($result['page'] < $result['pages']): ?><a href="<?= e($link($result['page'] + 1)) ?>" rel="next">›</a><?php endif; ?>
</nav>
