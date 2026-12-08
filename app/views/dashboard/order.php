<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <nav class="breadcrumbs dark"><a href="<?= e(url('/services')) ?>">← <?= e(t('nav.services')) ?></a></nav>
    <h1><?= icon($service['icon'] ?: 'file', 26) ?> <?= e(tr($service, 'name')) ?></h1>
    <p><?= e(tr($service, 'description')) ?></p>
    <p><?= e(t('field.price')) ?>: <strong><?= (float)$service['price'] > 0 ? e(money($service['price'])) : e(t('common.free')) ?></strong></p>
    <?php partial('errors', ['errors' => $errors]); ?>
    <form method="post" action="<?= e(url('/services/' . $service['slug'] . '/order')) ?>" enctype="multipart/form-data" class="form card">
      <?= csrf_field() ?>
      <?php if ($submissions): ?>
        <label><?= e(t('order.related_submission')) ?>
          <select name="submission_id">
            <option value=""><?= e(t('common.none')) ?></option>
            <?php foreach ($submissions as $sub): ?><option value="<?= (int)$sub['id'] ?>" <?= old('submission_id') == $sub['id'] ? 'selected' : '' ?>>№<?= (int)$sub['id'] ?> — <?= e(excerpt($sub['title'], 80)) ?></option><?php endforeach; ?>
          </select></label>
      <?php endif; ?>
      <label><?= e(t('order.details')) ?><textarea name="details" rows="5" placeholder="<?= e(t('order.details_ph')) ?>"><?= e(old('details')) ?></textarea></label>
      <label><?= e(t('order.file')) ?><input type="file" name="file" accept=".pdf,.doc,.docx,.odt,.rtf"></label>
      <button class="btn btn-primary" type="submit"><?= e(t('services.order')) ?></button>
    </form>
  </div>
</div>
