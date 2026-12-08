<?php partial('journal_header', ['journal' => $journal, 'tab' => $tab]); ?>
<section class="section container journal-layout">
  <div>
    <h2><?= e(t('journal.tab.' . $section)) ?></h2>
    <?php if (trim(strip_tags($body)) === ''): ?>
      <p class="empty"><?= e(t('common.no_info')) ?></p>
    <?php else: ?>
      <div class="prose"><?= safe_html($body) ?></div>
    <?php endif; ?>
  </div>
  <?php partial('journal_sidebar', ['journal' => $journal]); ?>
</section>
