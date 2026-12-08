<section class="auth-wrap wide">
  <div class="card auth-card">
    <div class="auth-head">
      <span class="auth-icon"><?= icon('user', 26) ?></span>
      <h1><?= e(t('auth.register')) ?></h1>
      <p class="meta"><?= e(t('auth.register_intro')) ?></p>
    </div>
    <?php partial('errors', ['errors' => $errors]); ?>
    <form method="post" action="<?= e(url('/register')) ?>" class="form">
      <?= csrf_field() ?>
      <label><?= e(t('field.full_name')) ?> *<input name="name" value="<?= e(old('name')) ?>" required minlength="3" autocomplete="name"></label>
      <div class="grid-2">
        <label>Email *<input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"></label>
        <label><?= e(t('field.phone')) ?><input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel" placeholder="+998"></label>
      </div>
      <label><?= e(t('field.affiliation')) ?><input name="affiliation" value="<?= e(old('affiliation')) ?>" placeholder="<?= e(t('field.affiliation_ph')) ?>"></label>
      <div class="grid-2">
        <label><?= e(t('field.degree')) ?><input name="degree" value="<?= e(old('degree')) ?>" placeholder="<?= e(t('field.degree_ph')) ?>"></label>
        <label>ORCID<input name="orcid" value="<?= e(old('orcid')) ?>" placeholder="0000-0000-0000-0000" pattern="\d{4}-\d{4}-\d{4}-\d{3}[\dX]"></label>
      </div>
      <div class="grid-2">
        <label><?= e(t('field.password')) ?> *<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label><?= e(t('field.password_confirm')) ?> *<input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
      </div>
      <label class="checkbox"><input type="checkbox" name="agree" value="1" <?= old('agree') ? 'checked' : '' ?> required>
        <span><?= e(t('auth.agree')) ?> <a href="<?= e(url('/page/ethics')) ?>" target="_blank"><?= e(t('journal.ethics')) ?></a></span></label>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('auth.register')) ?></button>
    </form>
    <p class="auth-foot"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('auth.login')) ?></a></p>
  </div>
</section>
