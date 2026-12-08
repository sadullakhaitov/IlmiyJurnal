<section class="page-head">
  <div class="container">
    <h1><?= e(t('nav.services')) ?></h1>
    <p><?= e(t('services.intro')) ?></p>
  </div>
</section>
<section class="section container">
  <div class="service-list">
    <?php foreach ($services as $s): ?>
      <div class="service-row">
        <span class="service-icon"><?= icon($s['icon'] ?: 'file', 28) ?></span>
        <div>
          <h3><?= e(tr($s, 'name')) ?></h3>
          <p><?= e(tr($s, 'description')) ?></p>
        </div>
        <div class="service-price">
          <strong><?= (float)$s['price'] > 0 ? e(money($s['price'])) : e(t('common.free')) ?></strong>
          <a class="btn btn-sm btn-primary" href="<?= e(url('/services/' . $s['slug'] . '/order')) ?>"><?= e(t('services.order')) ?></a>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$services): ?><p class="empty"><?= e(t('common.no_info')) ?></p><?php endif; ?>
  </div>
</section>
