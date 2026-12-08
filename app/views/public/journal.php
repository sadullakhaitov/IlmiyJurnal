<?php partial('journal_header', ['journal' => $journal, 'tab' => $tab]); ?>
<section class="section container journal-layout">
  <div>
    <div class="prose"><?= safe_html(tr($journal, 'description')) ?></div>

    <h2 class="mt"><?= e(t('journal.current_issue')) ?></h2>
    <?php if (!$issue): ?>
      <p class="empty"><?= e(t('journal.no_issues')) ?></p>
    <?php else: ?>
      <div class="issue-head">
        <div>
          <h3><a href="<?= e(url('/journal/' . $journal['slug'] . '/issue/' . $issue['id'])) ?>"><?= e(PublicController::issueLabel($issue)) ?></a></h3>
          <p class="meta"><?= e(t('issue.published')) ?>: <?= e(fmt_date($issue['published_at'])) ?></p>
        </div>
        <?php if ($issue['pdf']): ?><a class="btn btn-sm btn-outline" href="<?= e(url('/issue/' . $issue['id'] . '/pdf')) ?>"><?= icon('download', 14) ?> <?= e(t('issue.full_pdf')) ?></a><?php endif; ?>
      </div>
      <div class="article-list">
        <?php foreach ($articles as $a) { partial('article_item', ['a' => $a]); } ?>
        <?php if (!$articles): ?><p class="empty"><?= e(t('issue.no_articles')) ?></p><?php endif; ?>
      </div>
      <p><a href="<?= e(url('/journal/' . $journal['slug'] . '/archive')) ?>"><?= e(t('journal.all_issues')) ?> <?= icon('arrow', 14) ?></a></p>
    <?php endif; ?>
  </div>
  <?php partial('journal_sidebar', ['journal' => $journal]); ?>
</section>
