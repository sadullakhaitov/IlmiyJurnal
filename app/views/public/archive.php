<?php partial('journal_header', ['journal' => $journal, 'tab' => $tab]); ?>
<section class="section container journal-layout">
  <div>
    <h2><?= e(t('journal.tab.archive')) ?></h2>
    <?php if (!$byYear): ?>
      <p class="empty"><?= e(t('journal.no_issues')) ?></p>
    <?php endif; ?>
    <?php foreach ($byYear as $year => $issues): ?>
      <h3 class="year"><?= (int)$year ?></h3>
      <div class="issue-grid">
        <?php foreach ($issues as $i): ?>
          <a class="issue-card" href="<?= e(url('/journal/' . $journal['slug'] . '/issue/' . $i['id'])) ?>">
            <?php if ($i['cover']): ?><img src="<?= e(asset($i['cover'])) ?>" alt="" loading="lazy"><?php else: ?><span class="cover-placeholder small"><?= icon('book', 28) ?></span><?php endif; ?>
            <strong><?= e(t('issue.short', ['v' => $i['volume'], 'n' => $i['number']])) ?></strong>
            <?php if ($i['title']): ?><span><?= e($i['title']) ?></span><?php endif; ?>
            <small><?= e(t('issue.articles_count', ['n' => $i['article_count']])) ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php partial('journal_sidebar', ['journal' => $journal]); ?>
</section>
