<section class="page-head">
  <div class="container">
    <h1><?= e(t('nav.journals')) ?></h1>
    <p><?= e(t('journals.intro')) ?></p>
  </div>
</section>
<section class="section container">
  <?php if (!$journals): ?>
    <p class="empty"><?= e(t('journals.empty')) ?></p>
  <?php else: ?>
    <div class="journal-grid">
      <?php foreach ($journals as $j) { partial('journal_card', ['j' => $j]); } ?>
    </div>
  <?php endif; ?>
</section>
