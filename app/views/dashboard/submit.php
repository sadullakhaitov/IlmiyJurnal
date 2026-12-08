<?php
$authorsOld = $authorsOld ?? [];
if (!$authorsOld) {
    $u = Auth::user();
    $authorsOld = [['name' => $u['name'], 'affiliation' => $u['affiliation'], 'email' => $u['email'], 'orcid' => $u['orcid']]];
}
?>
<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <h1><?= e(t('submit.title')) ?></h1>
    <p class="meta"><?= e(t('submit.intro')) ?> <a href="<?= e(url('/page/author-guidelines')) ?>" target="_blank"><?= e(t('journal.tab.guidelines')) ?></a></p>
    <?php partial('errors', ['errors' => $errors]); ?>
    <?php if (!$journals): ?>
      <p class="empty"><?= e(t('journals.empty')) ?></p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/submit')) ?>" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?>
      <div class="card">
        <h2 class="h4">1. <?= e(t('submit.step_journal')) ?></h2>
        <label><?= e(t('field.journal')) ?> *
          <select name="journal_id" required>
            <option value=""><?= e(t('common.choose')) ?></option>
            <?php foreach ($journals as $j): ?>
              <option value="<?= (int)$j['id'] ?>" <?= $selected === (int)$j['id'] ? 'selected' : '' ?>>
                <?= e(tr($j, 'title')) ?><?= (float)$j['fee'] > 0 ? ' — ' . e(money($j['fee'])) : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><?= e(t('field.language')) ?> *
          <select name="language">
            <?php foreach (LOCALES as $loc): ?><option value="<?= $loc ?>" <?= old('language', locale()) === $loc ? 'selected' : '' ?>><?= e(t('lang.' . $loc)) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>

      <div class="card">
        <h2 class="h4">2. <?= e(t('submit.step_meta')) ?></h2>
        <label><?= e(t('field.title')) ?> *<textarea name="title" rows="2" required minlength="5"><?= e(old('title')) ?></textarea></label>
        <label><?= e(t('field.title_en')) ?><textarea name="title_en" rows="2"><?= e(old('title_en')) ?></textarea></label>
        <label><?= e(t('field.abstract')) ?> *<textarea name="abstract" rows="7" required minlength="50"><?= e(old('abstract')) ?></textarea><small><?= e(t('submit.abstract_hint')) ?></small></label>
        <label><?= e(t('field.abstract_en')) ?><textarea name="abstract_en" rows="6"><?= e(old('abstract_en')) ?></textarea></label>
        <div class="grid-2">
          <label><?= e(t('field.keywords')) ?> *<input name="keywords" value="<?= e(old('keywords')) ?>" required placeholder="<?= e(t('submit.keywords_ph')) ?>"></label>
          <label><?= e(t('field.keywords_en')) ?><input name="keywords_en" value="<?= e(old('keywords_en')) ?>"></label>
        </div>
      </div>

      <div class="card">
        <h2 class="h4">3. <?= e(t('submit.step_authors')) ?></h2>
        <div id="authors" data-template="#author-template">
          <?php foreach ($authorsOld as $i => $a): ?>
            <div class="author-row">
              <input name="author_name[]" value="<?= e($a['name']) ?>" placeholder="<?= e(t('field.full_name')) ?> *" aria-label="<?= e(t('field.full_name')) ?>">
              <input name="author_affiliation[]" value="<?= e($a['affiliation']) ?>" placeholder="<?= e(t('field.affiliation')) ?>" aria-label="<?= e(t('field.affiliation')) ?>">
              <input name="author_email[]" type="email" value="<?= e($a['email']) ?>" placeholder="Email" aria-label="Email">
              <input name="author_orcid[]" value="<?= e($a['orcid']) ?>" placeholder="ORCID" aria-label="ORCID">
              <button type="button" class="btn btn-xs btn-ghost" data-remove-row aria-label="<?= e(t('common.delete')) ?>">✕</button>
            </div>
          <?php endforeach; ?>
        </div>
        <template id="author-template">
          <div class="author-row">
            <input name="author_name[]" placeholder="<?= e(t('field.full_name')) ?> *" aria-label="<?= e(t('field.full_name')) ?>">
            <input name="author_affiliation[]" placeholder="<?= e(t('field.affiliation')) ?>" aria-label="<?= e(t('field.affiliation')) ?>">
            <input name="author_email[]" type="email" placeholder="Email" aria-label="Email">
            <input name="author_orcid[]" placeholder="ORCID" aria-label="ORCID">
            <button type="button" class="btn btn-xs btn-ghost" data-remove-row aria-label="<?= e(t('common.delete')) ?>">✕</button>
          </div>
        </template>
        <button type="button" class="btn btn-sm btn-outline" data-add-row="#authors"><?= icon('plus', 14) ?> <?= e(t('submit.add_author')) ?></button>
      </div>

      <div class="card">
        <h2 class="h4">4. <?= e(t('submit.step_files')) ?></h2>
        <label><?= e(t('field.manuscript')) ?> *<input type="file" name="manuscript" accept=".pdf,.doc,.docx,.odt,.rtf" required>
          <small><?= e(t('submit.file_hint', ['mb' => (int)config('upload_max_mb', 20)])) ?></small></label>
        <label><?= e(t('field.cover_letter')) ?><textarea name="cover_letter" rows="4"><?= e(old('cover_letter')) ?></textarea></label>
        <label class="checkbox"><input type="checkbox" name="agree" value="1" required> <span><?= e(t('submit.agree')) ?></span></label>
      </div>
      <button class="btn btn-primary btn-lg" type="submit"><?= icon('upload', 18) ?> <?= e(t('submit.send')) ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>
