<!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(t('install.title')) ?> — IlmiyJurnal</title>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="install-body">
<main class="auth-wrap wide">
  <div class="card auth-card">
    <div class="auth-head">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="56" height="56">
      <h1><?= e(t('install.title')) ?></h1>
      <p class="meta"><?= e(t('install.intro')) ?></p>
      <p class="lang-inline"><?php foreach (LOCALES as $loc): ?><a href="?lang=<?= $loc ?>" class="<?= $loc === locale() ? 'current' : '' ?>"><?= strtoupper($loc) ?></a> <?php endforeach; ?></p>
    </div>

    <h2 class="h4"><?= e(t('install.requirements_title')) ?></h2>
    <ul class="checklist">
      <?php foreach ($checks as $name => $ok): ?>
        <li class="<?= $ok ? 'ok' : 'fail' ?>"><?= $ok ? '✔' : '✖' ?> <?= e($name) ?></li>
      <?php endforeach; ?>
    </ul>

    <?php if ($errors): ?>
      <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="form" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="lang" value="<?= e(locale()) ?>">
      <fieldset>
        <legend><?= e(t('install.database')) ?></legend>
        <label class="radio"><input type="radio" name="driver" value="sqlite" <?= old('driver', 'sqlite') === 'sqlite' ? 'checked' : '' ?> data-toggle-target="#mysql-fields" data-toggle-show="mysql"> SQLite — <?= e(t('install.sqlite_hint')) ?></label>
        <label class="radio"><input type="radio" name="driver" value="mysql" <?= old('driver') === 'mysql' ? 'checked' : '' ?>> MySQL / MariaDB</label>
        <div id="mysql-fields" class="grid-2 <?= old('driver') === 'mysql' ? '' : 'hidden' ?>">
          <label><?= e(t('install.db_host')) ?><input name="db_host" value="<?= e(old('db_host', 'localhost')) ?>"></label>
          <label><?= e(t('install.db_port')) ?><input name="db_port" value="<?= e(old('db_port', '3306')) ?>"></label>
          <label><?= e(t('install.db_name')) ?><input name="db_name" value="<?= e(old('db_name')) ?>"></label>
          <label><?= e(t('install.db_user')) ?><input name="db_user" value="<?= e(old('db_user')) ?>"></label>
          <label><?= e(t('install.db_pass')) ?><input type="password" name="db_pass"></label>
        </div>
      </fieldset>
      <fieldset>
        <legend><?= e(t('install.admin')) ?></legend>
        <label><?= e(t('field.full_name')) ?><input name="admin_name" value="<?= e(old('admin_name')) ?>" required></label>
        <label>Email<input type="email" name="admin_email" value="<?= e(old('admin_email')) ?>" required></label>
        <label><?= e(t('field.password')) ?><input type="password" name="admin_password" minlength="8" required></label>
      </fieldset>
      <label class="checkbox"><input type="checkbox" name="demo" value="1" checked> <?= e(t('install.demo')) ?></label>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('install.submit')) ?></button>
    </form>
  </div>
</main>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
