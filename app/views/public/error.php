<section class="section container narrow error-page">
  <div class="error-code"><?= (int)$code ?></div>
  <h1><?= e(t('error.' . $code) !== 'error.' . $code ? t('error.' . $code) : t('error.generic')) ?></h1>
  <?php if ($message !== ''): ?><p><?= e($message) ?></p><?php endif; ?>
  <p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></p>
</section>
