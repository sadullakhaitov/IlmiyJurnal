<?php
$path = $GLOBALS['current_path'] ?? '';
$items = [
    ['/dashboard', 'home', 'nav.dashboard'],
    ['/submit', 'upload', 'submit.title'],
    ['/payments', 'card', 'nav.payments'],
    ['/orders', 'list', 'nav.orders'],
    ['/notifications', 'bell', 'nav.notifications'],
    ['/profile', 'user', 'nav.profile'],
];
if (Auth::isReviewer()) {
    array_splice($items, 2, 0, [['/reviews', 'pen', 'nav.reviews']]);
}
?>
<aside class="dash-nav">
  <div class="dash-user">
    <span class="avatar"><?= e(mb_strtoupper(mb_substr(Auth::user()['name'] ?? '?', 0, 1))) ?></span>
    <div><strong><?= e(Auth::user()['name'] ?? '') ?></strong><small><?= e(Auth::user()['email'] ?? '') ?></small></div>
  </div>
  <nav>
    <?php foreach ($items as [$href, $ic, $label]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= $path === $href ? 'active' : '' ?>"><?= icon($ic, 18) ?> <?= e(t($label)) ?></a>
    <?php endforeach; ?>
    <?php if (Auth::isEditor()): ?>
      <a href="<?= e(url('/editor')) ?>" class="<?= str_starts_with($path, '/editor') ? 'active' : '' ?>"><?= icon('book', 18) ?> <?= e(t('nav.editor')) ?></a>
      <a href="<?= e(url('/admin/issues')) ?>"><?= icon('layout', 18) ?> <?= e(t('admin.issues')) ?></a>
    <?php endif; ?>
    <?php if (Auth::isAdmin()): ?>
      <a href="<?= e(url('/admin')) ?>"><?= icon('settings', 18) ?> <?= e(t('nav.admin')) ?></a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="linklike"><?= icon('logout', 18) ?> <?= e(t('auth.logout')) ?></button></form>
  </nav>
</aside>
