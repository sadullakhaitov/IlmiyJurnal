<?php
/** @var string $content */
$siteName = setting_tr('site_name', 'IlmiyJurnal');
$pageTitle = !empty($title) ? $title . ' — ' . $siteName : $siteName . ' — ' . setting_tr('site_tagline');
$description = $metaDescription ?? setting_tr('site_description');
$canonical = abs_url($GLOBALS['current_path'] ?? '/');
$menuPages = DB::all('SELECT slug, title_uz, title_ru, title_en FROM pages WHERE in_menu = 1 ORDER BY sort, id');
$user = Auth::user();
$unread = $user ? (int)DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]) : 0;
$path = $GLOBALS['current_path'] ?? '/';
$active = fn(string $prefix) => ($prefix === '/' ? $path === '/' : str_starts_with($path, $prefix)) ? ' active' : '';
?><!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e(excerpt($description, 160)) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach (LOCALES as $loc): ?>
<link rel="alternate" hreflang="<?= $loc ?>" href="<?= e(abs_url($path, [], $loc)) ?>">
<?php endforeach; ?>
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e(!empty($title) ? $title : $siteName) ?>">
<meta property="og:description" content="<?= e(excerpt($description, 200)) ?>">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= e(['uz' => 'uz_UZ', 'ru' => 'ru_RU', 'en' => 'en_US'][locale()]) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<?= $headExtra ?? '' ?>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('a11y.skip')) ?></a>
<div class="topbar">
  <div class="container topbar-inner">
    <span><?= icon('pin', 14) ?> <?= e(setting_tr('contact_address')) ?></span>
    <span class="topbar-right">
      <?php if (setting('contact_email')): ?><a href="mailto:<?= e(setting('contact_email')) ?>"><?= icon('mail', 14) ?> <?= e(setting('contact_email')) ?></a><?php endif; ?>
      <span class="lang-switch" aria-label="<?= e(t('nav.language')) ?>">
        <?php foreach (LOCALES as $loc): ?>
          <a href="<?= e(lang_url($loc)) ?>" class="<?= $loc === locale() ? 'current' : '' ?>" hreflang="<?= $loc ?>" lang="<?= $loc ?>"><?= strtoupper($loc) ?></a>
        <?php endforeach; ?>
      </span>
    </span>
  </div>
</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('/')) ?>">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="44" height="44">
      <span><strong>IlmiyJurnal</strong><small><?= e(t('brand.university')) ?></small></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu') ?></button>
    <nav id="main-nav" class="main-nav">
      <a class="<?= $active('/') ?>" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
      <a class="<?= $active('/journal') ?>" href="<?= e(url('/journals')) ?>"><?= e(t('nav.journals')) ?></a>
      <a class="<?= $active('/services') ?>" href="<?= e(url('/services')) ?>"><?= e(t('nav.services')) ?></a>
      <?php foreach ($menuPages as $mp): ?>
        <a class="<?= $active('/page/' . $mp['slug']) ?>" href="<?= e(url('/page/' . $mp['slug'])) ?>"><?= e(tr($mp, 'title')) ?></a>
      <?php endforeach; ?>
      <a class="<?= $active('/search') ?>" href="<?= e(url('/search')) ?>" aria-label="<?= e(t('search.title')) ?>"><?= icon('search', 18) ?></a>
      <span class="nav-sep"></span>
      <?php if ($user): ?>
        <a class="nav-bell" href="<?= e(url('/notifications')) ?>" aria-label="<?= e(t('nav.notifications')) ?>"><?= icon('bell', 18) ?><?php if ($unread): ?><span class="dot"><?= $unread ?></span><?php endif; ?></a>
        <a class="btn btn-sm btn-primary" href="<?= e(url('/dashboard')) ?>"><?= icon('user', 16) ?> <?= e(t('nav.dashboard')) ?></a>
      <?php else: ?>
        <a href="<?= e(url('/login')) ?>"><?= e(t('auth.login')) ?></a>
        <a class="btn btn-sm btn-primary" href="<?= e(url('/register')) ?>"><?= e(t('auth.register')) ?></a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main id="main">
  <?php partial('flashes'); ?>
  <?= $content ?>
</main>

<?php partial('footer'); ?>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
