<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <span class="eyebrow"><?= e(t('home.eyebrow')) ?></span>
      <h1><?= e(setting_tr('site_tagline')) ?></h1>
      <p class="lead"><?= e(setting_tr('site_description')) ?></p>
      <div class="hero-actions">
        <a class="btn btn-accent btn-lg" href="<?= e(url('/submit')) ?>"><?= icon('upload', 18) ?> <?= e(t('submit.title')) ?></a>
        <a class="btn btn-outline-light btn-lg" href="<?= e(url('/journals')) ?>"><?= e(t('home.browse')) ?></a>
      </div>
      <form class="hero-search" action="<?= e(url('/search')) ?>" method="get" role="search">
        <?= icon('search', 18) ?>
        <input type="search" name="q" placeholder="<?= e(t('search.placeholder')) ?>" aria-label="<?= e(t('search.title')) ?>">
        <button class="btn btn-primary" type="submit"><?= e(t('search.button')) ?></button>
      </form>
    </div>
    <div class="hero-stats">
      <div><strong><?= $stats['journals'] ?></strong><span><?= e(t('stats.journals')) ?></span></div>
      <div><strong><?= $stats['issues'] ?></strong><span><?= e(t('stats.issues')) ?></span></div>
      <div><strong><?= $stats['articles'] ?></strong><span><?= e(t('stats.articles')) ?></span></div>
      <div><strong><?= $stats['authors'] ?></strong><span><?= e(t('stats.authors')) ?></span></div>
    </div>
  </div>
</section>

<section class="features container">
  <?php foreach (['peer' => 'shield', 'oa' => 'globe', 'doi' => 'doi', 'online' => 'upload'] as $k => $ic): ?>
    <div class="feature"><?= icon($ic, 26) ?><div><strong><?= e(t('feature.' . $k)) ?></strong><span><?= e(t('feature.' . $k . '_text')) ?></span></div></div>
  <?php endforeach; ?>
</section>

<section class="section container">
  <div class="section-head">
    <h2><?= e(t('nav.journals')) ?></h2>
    <a href="<?= e(url('/journals')) ?>"><?= e(t('common.all')) ?> <?= icon('arrow', 16) ?></a>
  </div>
  <?php if (!$journals): ?>
    <p class="empty"><?= e(t('journals.empty')) ?></p>
  <?php else: ?>
    <div class="journal-grid">
      <?php foreach (array_slice($journals, 0, 6) as $j) { partial('journal_card', ['j' => $j]); } ?>
    </div>
  <?php endif; ?>
</section>

<?php if ($latest): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head"><h2><?= e(t('home.latest')) ?></h2></div>
    <div class="article-list two-col">
      <?php foreach ($latest as $a) { partial('article_item', ['a' => $a, 'showJournal' => true]); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section container">
  <div class="section-head"><h2><?= e(t('home.process')) ?></h2></div>
  <ol class="process">
    <?php for ($i = 1; $i <= 6; $i++): ?>
      <li><span class="step"><?= $i ?></span><strong><?= e(t('process.' . $i)) ?></strong><small><?= e(t('process.' . $i . '_text')) ?></small></li>
    <?php endfor; ?>
  </ol>
</section>

<?php if ($services): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <h2><?= e(t('nav.services')) ?></h2>
      <a href="<?= e(url('/services')) ?>"><?= e(t('common.all')) ?> <?= icon('arrow', 16) ?></a>
    </div>
    <div class="service-grid">
      <?php foreach ($services as $s): ?>
        <a class="service-card" href="<?= e(url('/services/' . $s['slug'] . '/order')) ?>">
          <?= icon($s['icon'] ?: 'file', 28) ?>
          <strong><?= e(tr($s, 'name')) ?></strong>
          <span><?= e(excerpt(tr($s, 'description'), 90)) ?></span>
          <em><?= (float)$s['price'] > 0 ? e(money($s['price'])) : e(t('common.free')) ?></em>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="cta container">
  <div>
    <h2><?= e(t('home.cta_title')) ?></h2>
    <p><?= e(t('home.cta_text')) ?></p>
  </div>
  <a class="btn btn-accent btn-lg" href="<?= e(url(Auth::check() ? '/submit' : '/register')) ?>"><?= e(Auth::check() ? t('submit.title') : t('auth.register')) ?></a>
</section>
