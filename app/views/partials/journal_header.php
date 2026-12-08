<?php /** @var array $journal @var string $tab */ ?>
<section class="journal-hero">
  <div class="container journal-hero-inner">
    <div class="journal-hero-cover">
      <?php if (!empty($journal['cover'])): ?>
        <img src="<?= e(asset($journal['cover'])) ?>" alt="<?= e(tr($journal, 'title')) ?>">
      <?php else: ?>
        <span class="cover-placeholder"><?= icon('book', 48) ?></span>
      <?php endif; ?>
    </div>
    <div>
      <nav class="breadcrumbs" aria-label="breadcrumb">
        <a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a> / <a href="<?= e(url('/journals')) ?>"><?= e(t('nav.journals')) ?></a>
      </nav>
      <h1><?= e(tr($journal, 'title')) ?></h1>
      <ul class="journal-facts light">
        <?php if ($journal['issn_print']): ?><li>ISSN <?= e($journal['issn_print']) ?></li><?php endif; ?>
        <?php if ($journal['issn_online']): ?><li>e-ISSN <?= e($journal['issn_online']) ?></li><?php endif; ?>
        <?php if ($journal['frequency']): ?><li><?= e(t('journal.frequency')) ?>: <?= e($journal['frequency']) ?></li><?php endif; ?>
        <?php if ($journal['languages']): ?><li><?= e(t('journal.languages')) ?>: <?= e($journal['languages']) ?></li><?php endif; ?>
        <?php if ($journal['founded']): ?><li><?= e(t('journal.founded')) ?>: <?= e($journal['founded']) ?></li><?php endif; ?>
      </ul>
      <a class="btn btn-accent" href="<?= e(url('/submit', ['journal' => $journal['id']])) ?>"><?= icon('upload', 16) ?> <?= e(t('submit.title')) ?></a>
    </div>
  </div>
  <div class="container">
    <nav class="tabs" aria-label="<?= e(tr($journal, 'title')) ?>">
      <?php foreach (['home' => '/journal/' . $journal['slug'], 'archive' => '/journal/' . $journal['slug'] . '/archive',
          'about' => '/journal/' . $journal['slug'] . '/info/about', 'guidelines' => '/journal/' . $journal['slug'] . '/info/guidelines',
          'board' => '/journal/' . $journal['slug'] . '/info/board'] as $key => $href): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $tab === $key ? 'active' : '' ?>"><?= e(t('journal.tab.' . $key)) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>
