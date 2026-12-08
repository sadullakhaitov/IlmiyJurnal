<?php /** @var array $journal */ ?>
<aside class="sidebar">
  <div class="card">
    <h4><?= e(t('journal.for_authors')) ?></h4>
    <a class="btn btn-primary btn-block" href="<?= e(url('/submit', ['journal' => $journal['id']])) ?>"><?= icon('upload', 16) ?> <?= e(t('submit.title')) ?></a>
    <ul class="link-list">
      <li><a href="<?= e(url('/journal/' . $journal['slug'] . '/info/guidelines')) ?>"><?= e(t('journal.tab.guidelines')) ?></a></li>
      <li><a href="<?= e(url('/page/ethics')) ?>"><?= e(t('journal.ethics')) ?></a></li>
      <li><a href="<?= e(url('/page/open-access')) ?>"><?= e(t('journal.open_access')) ?></a></li>
      <li><a href="<?= e(url('/services')) ?>"><?= e(t('nav.services')) ?></a></li>
    </ul>
    <?php if ((float)$journal['fee'] > 0): ?>
      <p class="meta"><?= e(t('journal.fee')) ?>: <strong><?= e(money($journal['fee'])) ?></strong></p>
    <?php else: ?>
      <p class="meta"><?= e(t('journal.no_fee')) ?></p>
    <?php endif; ?>
  </div>
  <?php if (trim((string)$journal['indexing']) !== ''): ?>
  <div class="card">
    <h4><?= e(t('journal.indexing')) ?></h4>
    <ul class="link-list">
      <?php foreach (preg_split('/\r?\n/', trim($journal['indexing'])) as $line): ?>
        <?php $line = trim($line); if ($line === '') continue; ?>
        <?php $parts = array_map('trim', explode('|', $line, 2)); ?>
        <li><?php if (isset($parts[1]) && preg_match('#^https?://#', $parts[1])): ?><a href="<?= e($parts[1]) ?>" rel="noopener" target="_blank"><?= e($parts[0]) ?></a><?php else: ?><?= e($parts[0]) ?><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="card cc">
    <a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener" target="_blank">CC BY 4.0</a>
    <p class="meta"><?= e(t('journal.license')) ?></p>
  </div>
</aside>
