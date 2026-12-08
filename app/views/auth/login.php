<section class="auth-wrap">
  <div class="card auth-card">
    <div class="auth-head">
      <span class="auth-icon"><?= icon('lock', 26) ?></span>
      <h1><?= e(t('auth.login')) ?></h1>
      <p class="meta"><?= e(t('auth.login_intro')) ?></p>
    </div>
    <?php partial('errors', ['errors' => $errors]); ?>
    <form method="post" action="<?= e(url('/login')) ?>" class="form">
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="username" autofocus></label>
      <label><?= e(t('field.password')) ?><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('auth.login')) ?></button>
    </form>
    <p class="auth-foot"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('/register')) ?>"><?= e(t('auth.register')) ?></a></p>
    <p class="auth-foot meta"><?= e(t('auth.forgot_hint')) ?></p>
  </div>
</section>
