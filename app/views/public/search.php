<section class="page-head">
  <div class="container">
    <h1><?= e(t('search.title')) ?></h1>
    <form class="search-form" action="<?= e(url('/search')) ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('search.placeholder')) ?>" aria-label="<?= e(t('search.title')) ?>" required minlength="2">
      <select name="journal" aria-label="<?= e(t('field.journal')) ?>">
        <option value=""><?= e(t('search.all_journals')) ?></option>
        <?php foreach ($journals as $j): ?>
          <option value="<?= (int)$j['id'] ?>" <?= $journalId === (int)$j['id'] ? 'selected' : '' ?>><?= e(tr($j, 'title')) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-accent" type="submit"><?= icon('search', 16) ?> <?= e(t('search.button')) ?></button>
    </form>
  </div>
</section>
<section class="section container">
  <?php if ($q !== ''): ?>
    <p class="meta"><?= e(t('search.found', ['n' => $result['total'], 'q' => $q])) ?></p>
    <div class="article-list">
      <?php foreach ($result['items'] as $a) { partial('article_item', ['a' => $a, 'showJournal' => true]); } ?>
    </div>
    <?php partial('pagination', ['result' => $result]); ?>
  <?php else: ?>
    <p class="empty"><?= e(t('search.hint')) ?></p>
  <?php endif; ?>
</section>
