<?php
/** @var string $content */
$path = $GLOBALS['current_path'] ?? '';
$items = Auth::isAdmin() ? [
    ['/admin', 'home', 'admin.dashboard'],
    ['/editor', 'book', 'nav.editor'],
    ['/admin/journals', 'book', 'admin.journals'],
    ['/admin/issues', 'layout', 'admin.issues'],
    ['/admin/users', 'users', 'admin.users'],
    ['/admin/payments', 'card', 'admin.payments'],
    ['/admin/orders', 'list', 'admin.orders'],
    ['/admin/services', 'star', 'admin.services'],
    ['/admin/pages', 'file', 'admin.pages'],
    ['/admin/settings', 'settings', 'admin.settings'],
] : [
    ['/editor', 'book', 'nav.editor'],
    ['/admin/issues', 'layout', 'admin.issues'],
];
$pendingPayments = Auth::isAdmin() ? (int)DB::val("SELECT COUNT(*) FROM payments WHERE status = 'pending'") : 0;
$newOrders = Auth::isAdmin() ? (int)DB::val("SELECT COUNT(*) FROM orders WHERE status = 'new'") : 0;
?><!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title ?? '') ?> — <?= e(t('admin.title')) ?></title>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin-body">
<div class="admin">
  <aside class="admin-side" id="admin-side">
    <a class="brand brand-light" href="<?= e(url('/')) ?>"><img src="<?= asset('img/logo.svg') ?>" alt="" width="36" height="36"><span><strong>IlmiyJurnal</strong><small><?= e(t('admin.title')) ?></small></span></a>
    <nav>
      <?php foreach ($items as [$href, $ic, $label]): ?>
        <?php $isActive = $href === '/admin' ? $path === '/admin' : str_starts_with($path, $href); ?>
        <a href="<?= e(url($href)) ?>" class="<?= $isActive ? 'active' : '' ?>"><?= icon($ic, 18) ?> <?= e(t($label)) ?>
          <?php if ($href === '/admin/payments' && $pendingPayments): ?><span class="count"><?= $pendingPayments ?></span><?php endif; ?>
          <?php if ($href === '/admin/orders' && $newOrders): ?><span class="count"><?= $newOrders ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-side-foot">
      <a href="<?= e(url('/dashboard')) ?>"><?= icon('user', 16) ?> <?= e(t('nav.dashboard')) ?></a>
      <span class="lang-switch"><?php foreach (LOCALES as $loc): ?><a href="<?= e(lang_url($loc)) ?>" class="<?= $loc === locale() ? 'current' : '' ?>"><?= strtoupper($loc) ?></a><?php endforeach; ?></span>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <button class="nav-toggle admin-toggle" type="button" aria-controls="admin-side" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu') ?></button>
      <h1 class="h3"><?= e($title ?? '') ?></h1>
      <span class="admin-user"><?= e(Auth::user()['name']) ?></span>
    </header>
    <?php partial('flashes'); ?>
    <div class="admin-content"><?= $content ?></div>
  </div>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
