<?php $footerPages = DB::all('SELECT slug, title_uz, title_ru, title_en FROM pages WHERE in_footer = 1 ORDER BY sort, id'); ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand brand-light" href="<?= e(url('/')) ?>">
        <img src="<?= asset('img/logo.svg') ?>" alt="" width="40" height="40">
        <span><strong>IlmiyJurnal</strong><small><?= e(t('brand.university')) ?></small></span>
      </a>
      <p class="muted-light"><?= e(setting_tr('site_tagline')) ?></p>
    </div>
    <div>
      <h4><?= e(t('footer.navigation')) ?></h4>
      <a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
      <a href="<?= e(url('/journals')) ?>"><?= e(t('nav.journals')) ?></a>
      <a href="<?= e(url('/services')) ?>"><?= e(t('nav.services')) ?></a>
      <a href="<?= e(url('/search')) ?>"><?= e(t('search.title')) ?></a>
      <a href="<?= e(url('/submit')) ?>"><?= e(t('submit.title')) ?></a>
    </div>
    <div>
      <h4><?= e(t('footer.info')) ?></h4>
      <?php foreach ($footerPages as $fp): ?>
        <a href="<?= e(url('/page/' . $fp['slug'])) ?>"><?= e(tr($fp, 'title')) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4><?= e(t('footer.contacts')) ?></h4>
      <p><?= icon('pin', 16) ?> <?= e(setting_tr('contact_address')) ?></p>
      <?php if (setting('contact_phone')): ?><p><?= icon('phone', 16) ?> <a href="tel:<?= e(preg_replace('/[^\d+]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a></p><?php endif; ?>
      <?php if (setting('contact_email')): ?><p><?= icon('mail', 16) ?> <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p><?php endif; ?>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      © <?= date('Y') ?> <?= e(t('brand.university')) ?> · IlmiyJurnal ·
      <a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener" target="_blank">CC BY 4.0</a>
    </div>
  </div>
</footer>
