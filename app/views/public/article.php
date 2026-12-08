<?php
/** @var array $article @var array $journal @var ?array $issue @var array $authors */
// Google Scholar / Highwire meta teglari — maqolalar Google Scholar'da indekslanishi uchun.
$meta = [
    ['citation_title', $article['title']],
    ['citation_journal_title', tr($journal, 'title')],
    ['citation_publisher', t('brand.university')],
    ['citation_publication_date', $article['published_at'] ? date('Y/m/d', strtotime($article['published_at'])) : ''],
    ['citation_language', $article['language']],
    ['citation_abstract_html_url', abs_url('/article/' . $article['id'])],
];
foreach ($authors as $au) {
    $meta[] = ['citation_author', $au['name'] ?? ''];
    if (!empty($au['affiliation'])) {
        $meta[] = ['citation_author_institution', $au['affiliation']];
    }
}
if ($journal['issn_print']) $meta[] = ['citation_issn', $journal['issn_print']];
if ($journal['issn_online']) $meta[] = ['citation_issn', $journal['issn_online']];
if ($issue) {
    $meta[] = ['citation_volume', $issue['volume']];
    $meta[] = ['citation_issue', $issue['number']];
}
if ($article['pages'] && preg_match('/^(\d+)\s*[-–]\s*(\d+)$/', $article['pages'], $m)) {
    $meta[] = ['citation_firstpage', $m[1]];
    $meta[] = ['citation_lastpage', $m[2]];
}
if ($article['doi']) $meta[] = ['citation_doi', $article['doi']];
foreach (array_filter(array_map('trim', preg_split('/[;,]/', (string)$article['keywords']))) as $kw) {
    $meta[] = ['citation_keywords', $kw];
}
if ($article['final_file']) $meta[] = ['citation_pdf_url', abs_url('/article/' . $article['id'] . '/pdf')];
$headExtra = '';
foreach ($meta as [$n, $v]) {
    if ((string)$v !== '') {
        $headExtra .= '<meta name="' . e($n) . '" content="' . e($v) . '">' . "\n";
    }
}
$year = $article['published_at'] ? date('Y', strtotime($article['published_at'])) : '';
$citation = Workflow::authorNames($article) . ' (' . $year . '). ' . $article['title'] . '. ' . tr($journal, 'title')
    . ($issue ? ', ' . $issue['volume'] . '(' . $issue['number'] . ')' : '')
    . ($article['pages'] ? ', ' . $article['pages'] : '') . '.'
    . ($article['doi'] ? ' https://doi.org/' . $article['doi'] : '');
?>
<section class="page-head small">
  <div class="container">
    <nav class="breadcrumbs" aria-label="breadcrumb">
      <a href="<?= e(url('/journals')) ?>"><?= e(t('nav.journals')) ?></a> /
      <a href="<?= e(url('/journal/' . $journal['slug'])) ?>"><?= e(tr($journal, 'title')) ?></a>
      <?php if ($issue): ?> / <a href="<?= e(url('/journal/' . $journal['slug'] . '/issue/' . $issue['id'])) ?>"><?= e(t('issue.short', ['v' => $issue['volume'], 'n' => $issue['number']])) ?> (<?= (int)$issue['year'] ?>)</a><?php endif; ?>
    </nav>
  </div>
</section>
<section class="section container journal-layout">
  <article class="article-full">
    <span class="eyebrow dark"><?= e(t('article.type')) ?></span>
    <h1><?= e($article['title']) ?></h1>
    <?php if ($article['title_en'] && $article['language'] !== 'en'): ?><p class="subtitle"><?= e($article['title_en']) ?></p><?php endif; ?>

    <ul class="author-list">
      <?php foreach ($authors as $au): ?>
        <li>
          <strong><?= e($au['name'] ?? '') ?></strong>
          <?php if (!empty($au['orcid'])): ?><a class="orcid" href="https://orcid.org/<?= e($au['orcid']) ?>" rel="noopener" target="_blank">ORCID</a><?php endif; ?>
          <?php if (!empty($au['affiliation'])): ?><span><?= e($au['affiliation']) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="article-meta-bar">
      <span><?= icon('calendar', 15) ?> <?= e(t('article.published')) ?>: <?= e(fmt_date($article['published_at'])) ?></span>
      <span><?= icon('eye', 15) ?> <?= (int)$article['views'] ?></span>
      <span><?= icon('download', 15) ?> <?= (int)$article['downloads'] ?></span>
      <?php if ($article['doi']): ?><a href="https://doi.org/<?= e($article['doi']) ?>" rel="noopener" target="_blank">DOI: <?= e($article['doi']) ?></a><?php endif; ?>
    </div>

    <?php if ($article['final_file']): ?>
      <p><a class="btn btn-primary" href="<?= e(url('/article/' . $article['id'] . '/pdf')) ?>"><?= icon('download', 16) ?> <?= e(t('article.download_pdf')) ?></a></p>
    <?php endif; ?>

    <h2><?= e(t('article.abstract')) ?></h2>
    <div class="prose"><?= nl2p($article['abstract']) ?></div>
    <?php if ($article['keywords']): ?>
      <p class="keywords"><strong><?= e(t('article.keywords')) ?>:</strong>
        <?php foreach (array_filter(array_map('trim', preg_split('/[;,]/', $article['keywords']))) as $kw): ?>
          <a class="tag" href="<?= e(url('/search', ['q' => $kw])) ?>"><?= e($kw) ?></a>
        <?php endforeach; ?>
      </p>
    <?php endif; ?>

    <?php if ($article['abstract_en'] && $article['language'] !== 'en'): ?>
      <h2>Abstract</h2>
      <div class="prose" lang="en"><?= nl2p($article['abstract_en']) ?></div>
      <?php if ($article['keywords_en']): ?><p class="keywords" lang="en"><strong>Keywords:</strong> <?= e($article['keywords_en']) ?></p><?php endif; ?>
    <?php endif; ?>

    <h2><?= e(t('article.cite')) ?></h2>
    <div class="cite-box">
      <p id="cite-text"><?= e($citation) ?></p>
      <button type="button" class="btn btn-xs btn-outline" data-copy="#cite-text"><?= e(t('common.copy')) ?></button>
    </div>
  </article>
  <aside class="sidebar">
    <div class="card">
      <h4><?= e(t('article.info')) ?></h4>
      <dl class="dl">
        <dt><?= e(t('article.journal')) ?></dt><dd><a href="<?= e(url('/journal/' . $journal['slug'])) ?>"><?= e(tr($journal, 'title')) ?></a></dd>
        <?php if ($issue): ?><dt><?= e(t('article.issue')) ?></dt><dd><?= e(PublicController::issueLabel($issue)) ?></dd><?php endif; ?>
        <?php if ($article['pages']): ?><dt><?= e(t('article.pages')) ?></dt><dd><?= e($article['pages']) ?></dd><?php endif; ?>
        <dt><?= e(t('article.language')) ?></dt><dd><?= e(t('lang.' . $article['language'])) ?></dd>
        <dt><?= e(t('article.license')) ?></dt><dd><a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener" target="_blank">CC BY 4.0</a></dd>
      </dl>
    </div>
  </aside>
</section>
