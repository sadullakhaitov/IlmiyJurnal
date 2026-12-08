<?php partial('journal_header', ['journal' => $journal, 'tab' => $tab]); ?>
<section class="section container journal-layout">
  <div>
    <div class="issue-head">
      <div>
        <h2><?= e(PublicController::issueLabel($issue)) ?></h2>
        <p class="meta"><?= e(t('issue.published')) ?>: <?= e(fmt_date($issue['published_at'])) ?></p>
      </div>
      <?php if ($issue['pdf']): ?><a class="btn btn-sm btn-outline" href="<?= e(url('/issue/' . $issue['id'] . '/pdf')) ?>"><?= icon('download', 14) ?> <?= e(t('issue.full_pdf')) ?></a><?php endif; ?>
    </div>
    <div class="article-list">
      <?php foreach ($articles as $a) { partial('article_item', ['a' => $a]); } ?>
      <?php if (!$articles): ?><p class="empty"><?= e(t('issue.no_articles')) ?></p><?php endif; ?>
    </div>
  </div>
  <?php partial('journal_sidebar', ['journal' => $journal]); ?>
</section>
