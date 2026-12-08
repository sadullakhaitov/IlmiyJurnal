<?php /** @var array $j */ ?>
<article class="journal-card">
  <a class="journal-cover" href="<?= e(url('/journal/' . $j['slug'])) ?>" tabindex="-1" aria-hidden="true">
    <?php if (!empty($j['cover'])): ?>
      <img src="<?= e(asset($j['cover'])) ?>" alt="" loading="lazy">
    <?php else: ?>
      <span class="cover-placeholder"><?= icon('book', 40) ?><span><?= e(mb_substr(tr($j, 'title'), 0, 40)) ?></span></span>
    <?php endif; ?>
  </a>
  <div class="journal-body">
    <h3><a href="<?= e(url('/journal/' . $j['slug'])) ?>"><?= e(tr($j, 'title')) ?></a></h3>
    <p class="excerpt"><?= e(excerpt(tr($j, 'description'), 200)) ?></p>
    <ul class="journal-facts">
      <?php if ($j['issn_print']): ?><li>ISSN: <?= e($j['issn_print']) ?></li><?php endif; ?>
      <?php if ($j['issn_online']): ?><li>e-ISSN: <?= e($j['issn_online']) ?></li><?php endif; ?>
      <?php if ($j['frequency']): ?><li><?= icon('calendar', 14) ?> <?= e($j['frequency']) ?></li><?php endif; ?>
    </ul>
    <div class="journal-actions">
      <a class="btn btn-sm btn-primary" href="<?= e(url('/journal/' . $j['slug'])) ?>"><?= e(t('journal.view')) ?></a>
      <a class="btn btn-sm btn-ghost" href="<?= e(url('/submit', ['journal' => $j['id']])) ?>"><?= icon('upload', 14) ?> <?= e(t('submit.short')) ?></a>
    </div>
  </div>
</article>
