<?php /** @var array $a */ ?>
<article class="article-item">
  <h3><a href="<?= e(url('/article/' . $a['id'])) ?>"><?= e($a['title']) ?></a></h3>
  <p class="authors"><?= icon('users', 15) ?> <?= e(Workflow::authorNames($a)) ?></p>
  <?php if (!empty($showJournal) && isset($a['j_title_uz'])): ?>
    <p class="meta"><?= icon('book', 15) ?> <?= e(tr(['title_uz' => $a['j_title_uz'], 'title_ru' => $a['j_title_ru'], 'title_en' => $a['j_title_en']], 'title')) ?></p>
  <?php endif; ?>
  <?php if (!empty($a['abstract'])): ?><p class="excerpt"><?= e(excerpt($a['abstract'], 240)) ?></p><?php endif; ?>
  <div class="article-actions">
    <?php if (!empty($a['pages'])): ?><span class="meta"><?= e(t('article.pages')) ?>: <?= e($a['pages']) ?></span><?php endif; ?>
    <?php if (!empty($a['doi'])): ?><a class="meta" href="https://doi.org/<?= e($a['doi']) ?>" rel="noopener" target="_blank">DOI: <?= e($a['doi']) ?></a><?php endif; ?>
    <?php if (!empty($a['final_file'])): ?><a class="btn btn-xs btn-outline" href="<?= e(url('/article/' . $a['id'] . '/pdf')) ?>"><?= icon('download', 14) ?> PDF</a><?php endif; ?>
  </div>
</article>
