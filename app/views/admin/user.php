<form method="post" action="<?= e(url('/admin/users/' . $user['id'])) ?>" class="form card admin-form">
  <?= csrf_field() ?>
  <p class="meta">Email: <strong><?= e($user['email']) ?></strong> · <?= e(t('field.date')) ?>: <?= e(fmt_date($user['created_at'])) ?> · <?= e(t('admin.submissions')) ?>: <?= $submissionCount ?><?= $user['orcid'] ? ' · ORCID: ' . e($user['orcid']) : '' ?></p>
  <label><?= e(t('field.full_name')) ?><input name="name" value="<?= e($user['name']) ?>"></label>
  <div class="grid-2">
    <label><?= e(t('field.affiliation')) ?><input name="affiliation" value="<?= e($user['affiliation']) ?>"></label>
    <label><?= e(t('field.degree')) ?><input name="degree" value="<?= e($user['degree']) ?>"></label>
  </div>
  <label><?= e(t('field.phone')) ?><input name="phone" value="<?= e($user['phone']) ?>"></label>
  <fieldset>
    <legend><?= e(t('admin.roles')) ?></legend>
    <label class="checkbox"><input type="checkbox" name="is_admin" value="1" <?= $user['is_admin'] ? 'checked' : '' ?>> <?= e(t('role.admin')) ?> — <small><?= e(t('role.admin_hint')) ?></small></label>
    <label class="checkbox"><input type="checkbox" name="is_editor" value="1" <?= $user['is_editor'] ? 'checked' : '' ?> data-toggle="#editor-journals"> <?= e(t('role.editor')) ?> — <small><?= e(t('role.editor_hint')) ?></small></label>
    <div id="editor-journals" class="indent">
      <?php foreach ($journals as $j): ?>
        <label class="checkbox"><input type="checkbox" name="journals[]" value="<?= (int)$j['id'] ?>" <?= in_array((int)$j['id'], $assigned, true) ? 'checked' : '' ?>> <?= e(tr($j, 'title')) ?></label>
      <?php endforeach; ?>
    </div>
    <label class="checkbox"><input type="checkbox" name="is_reviewer" value="1" <?= $user['is_reviewer'] ? 'checked' : '' ?>> <?= e(t('role.reviewer')) ?> — <small><?= e(t('role.reviewer_hint')) ?></small></label>
    <label class="checkbox"><input type="checkbox" name="active" value="1" <?= $user['active'] ? 'checked' : '' ?>> <?= e(t('admin.active_user')) ?></label>
  </fieldset>
  <label><?= e(t('admin.set_password')) ?><input type="password" name="new_password" minlength="8" autocomplete="new-password"><small><?= e(t('admin.set_password_hint')) ?></small></label>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
    <a class="btn btn-ghost" href="<?= e(url('/admin/users')) ?>"><?= e(t('common.back')) ?></a>
  </div>
</form>
