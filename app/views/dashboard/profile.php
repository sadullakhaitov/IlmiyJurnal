<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <h1><?= e(t('nav.profile')) ?></h1>
    <?php partial('errors', ['errors' => $errors]); ?>
    <form method="post" action="<?= e(url('/profile')) ?>" class="form card">
      <?= csrf_field() ?>
      <label><?= e(t('field.full_name')) ?><input name="name" value="<?= e($user['name']) ?>" required></label>
      <div class="grid-2">
        <label>Email<input value="<?= e($user['email']) ?>" disabled></label>
        <label><?= e(t('field.phone')) ?><input name="phone" value="<?= e($user['phone']) ?>"></label>
      </div>
      <label><?= e(t('field.affiliation')) ?><input name="affiliation" value="<?= e($user['affiliation']) ?>"></label>
      <div class="grid-2">
        <label><?= e(t('field.degree')) ?><input name="degree" value="<?= e($user['degree']) ?>"></label>
        <label>ORCID<input name="orcid" value="<?= e($user['orcid']) ?>" placeholder="0000-0000-0000-0000"></label>
      </div>
      <fieldset>
        <legend><?= e(t('profile.change_password')) ?></legend>
        <div class="grid-2">
          <label><?= e(t('profile.current_password')) ?><input type="password" name="current_password" autocomplete="current-password"></label>
          <label><?= e(t('profile.new_password')) ?><input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
        </div>
      </fieldset>
      <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
    </form>
  </div>
</div>
