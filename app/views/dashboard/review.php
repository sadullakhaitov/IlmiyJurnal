<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <nav class="breadcrumbs dark"><a href="<?= e(url('/reviews')) ?>">← <?= e(t('nav.reviews')) ?></a></nav>
    <div class="dash-head">
      <div>
        <p class="meta"><?= e(t('submission.number', ['id' => $s['id']])) ?> · <?= e(tr($journal, 'title')) ?></p>
        <h1 class="h2"><?= e($s['title']) ?></h1>
      </div>
      <?= Workflow::badge($review['status']) ?>
    </div>
    <p class="alert alert-info"><?= e(t('review.blind_note')) ?> <?= e(t('review.due')) ?>: <strong><?= e(fmt_date($review['due_date'])) ?></strong></p>

    <div class="card">
      <h2 class="h4"><?= e(t('field.abstract')) ?></h2>
      <div class="prose"><?= nl2p($s['abstract']) ?></div>
      <p><strong><?= e(t('field.keywords')) ?>:</strong> <?= e($s['keywords']) ?></p>
      <h3 class="h5"><?= e(t('submission.files')) ?></h3>
      <ul class="file-list">
        <?php foreach ($files as $f): ?>
          <li><?= icon('file', 16) ?> <a href="<?= e(url('/file/' . $f['id'])) ?>"><?= e(t('file.' . $f['kind'])) ?> (<?= e(pathinfo($f['original_name'], PATHINFO_EXTENSION)) ?>)</a> <small><?= e(fmt_date($f['created_at'])) ?></small></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <?php if ($review['status'] === 'pending'): ?>
      <?php partial('errors', ['errors' => $errors]); ?>
      <form method="post" action="<?= e(url('/review/' . $review['id'])) ?>" enctype="multipart/form-data" class="form card">
        <?= csrf_field() ?>
        <h2 class="h4"><?= e(t('review.form')) ?></h2>
        <fieldset>
          <legend><?= e(t('review.recommendation')) ?> *</legend>
          <?php foreach (Workflow::RECOMMENDATIONS as $rec): ?>
            <label class="radio"><input type="radio" name="recommendation" value="<?= $rec ?>" <?= old('recommendation') === $rec ? 'checked' : '' ?> required> <?= e(t('rec.' . $rec)) ?></label>
          <?php endforeach; ?>
        </fieldset>
        <label><?= e(t('review.for_author')) ?> *<textarea name="comments_author" rows="8" required minlength="20"><?= e(old('comments_author')) ?></textarea></label>
        <label><?= e(t('review.for_editor')) ?><textarea name="comments_editor" rows="4"><?= e(old('comments_editor')) ?></textarea><small><?= e(t('review.for_editor_hint')) ?></small></label>
        <label><?= e(t('review.file')) ?><input type="file" name="review_file" accept=".pdf,.doc,.docx,.odt,.rtf"></label>
        <button class="btn btn-primary" type="submit"><?= e(t('review.submit')) ?></button>
      </form>
      <form method="post" action="<?= e(url('/review/' . $review['id'] . '/decline')) ?>" data-confirm="<?= e(t('review.decline_confirm')) ?>">
        <?= csrf_field() ?><button class="btn btn-sm btn-ghost danger" type="submit"><?= e(t('review.decline')) ?></button>
      </form>
    <?php else: ?>
      <div class="card">
        <h2 class="h4"><?= e(t('review.your_review')) ?></h2>
        <?php if ($review['recommendation']): ?><p><span class="badge badge-teal"><?= e(t('rec.' . $review['recommendation'])) ?></span></p><?php endif; ?>
        <div class="prose"><?= nl2p($review['comments_author']) ?></div>
      </div>
    <?php endif; ?>
  </div>
</div>
