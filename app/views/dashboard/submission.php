<?php
/** @var array $s @var array $journal @var array $files @var array $events @var array $reviews @var ?array $payment @var array $author */
$isEditor = $s['_editor'];
$isOwner = $s['_owner'];
$authors = Workflow::authors($s);
$showReviewsToAuthor = in_array($s['status'], ['revision', 'accepted', 'rejected', 'published'], true);
$completedReviews = array_values(array_filter($reviews, fn($r) => $r['status'] === 'completed'));
?>
<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <nav class="breadcrumbs dark"><a href="<?= e(url($isEditor && !$isOwner ? '/editor' : '/dashboard')) ?>">← <?= e(t('common.back')) ?></a></nav>
    <div class="dash-head">
      <div>
        <p class="meta"><?= e(t('submission.number', ['id' => $s['id']])) ?> · <?= e(tr($journal, 'title')) ?></p>
        <h1 class="h2"><?= e($s['title']) ?></h1>
      </div>
      <div><?= Workflow::badge($s['status']) ?></div>
    </div>

    <?php if ($s['status'] === 'published'): ?>
      <div class="alert alert-success"><?= e(t('submission.is_published')) ?> <a href="<?= e(url('/article/' . $s['id'])) ?>"><?= e(t('submission.view_public')) ?></a></div>
    <?php endif; ?>

    <?php /* ---------- Muallif uchun: to'lov ---------- */ ?>
    <?php if ($payment && ($isOwner || $isEditor)): ?>
      <div class="card payment-box status-<?= e($payment['status']) ?>">
        <h2 class="h4"><?= icon('card', 18) ?> <?= e(t('payment.title')) ?></h2>
        <p><?= e(t('payment.amount')) ?>: <strong><?= e(money($payment['amount'])) ?></strong> · <?= Workflow::badge($payment['status']) ?></p>
        <?php if ($payment['note']): ?><p class="meta"><?= e($payment['note']) ?></p><?php endif; ?>
        <?php if ($isOwner && in_array($payment['status'], ['awaiting', 'rejected'], true)): ?>
          <a class="btn btn-accent btn-sm" href="<?= e(url('/payments')) ?>"><?= e(t('payment.pay_now')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php /* ---------- Muallif uchun: tahrirlangan variantni yuborish ---------- */ ?>
    <?php if ($isOwner && $s['status'] === 'revision'): ?>
      <div class="card highlight">
        <h2 class="h4"><?= icon('upload', 18) ?> <?= e(t('submission.revision_title')) ?></h2>
        <p class="meta"><?= e(t('submission.revision_hint')) ?></p>
        <form method="post" action="<?= e(url('/submission/' . $s['id'] . '/revision')) ?>" enctype="multipart/form-data" class="form">
          <?= csrf_field() ?>
          <label><?= e(t('field.revised_file')) ?> *<input type="file" name="revision" accept=".pdf,.doc,.docx,.odt,.rtf" required></label>
          <label><?= e(t('field.response_note')) ?><textarea name="note" rows="4"></textarea></label>
          <button class="btn btn-primary" type="submit"><?= e(t('submission.send_revision')) ?></button>
        </form>
      </div>
    <?php endif; ?>

    <div class="grid-main">
      <div>
        <div class="card">
          <h2 class="h4"><?= e(t('submission.details')) ?></h2>
          <dl class="dl">
            <?php if ($s['title_en']): ?><dt><?= e(t('field.title_en')) ?></dt><dd><?= e($s['title_en']) ?></dd><?php endif; ?>
            <dt><?= e(t('field.authors')) ?></dt>
            <dd><?php foreach ($authors as $a): ?><div><?= e($a['name']) ?><?= $a['affiliation'] ? ' — ' . e($a['affiliation']) : '' ?><?= $a['email'] ? ' · ' . e($a['email']) : '' ?></div><?php endforeach; ?></dd>
            <dt><?= e(t('field.language')) ?></dt><dd><?= e(t('lang.' . $s['language'])) ?></dd>
            <dt><?= e(t('field.keywords')) ?></dt><dd><?= e($s['keywords']) ?></dd>
            <?php if ($isEditor): ?><dt><?= e(t('submission.submitted_by')) ?></dt><dd><?= e($author['name']) ?> (<?= e($author['email']) ?>)</dd><?php endif; ?>
            <dt><?= e(t('field.date')) ?></dt><dd><?= e(fmt_date($s['created_at'], true)) ?></dd>
            <?php if ((float)$s['fee'] > 0): ?><dt><?= e(t('journal.fee')) ?></dt><dd><?= e(money($s['fee'])) ?></dd><?php endif; ?>
          </dl>
          <details>
            <summary><?= e(t('field.abstract')) ?></summary>
            <div class="prose"><?= nl2p($s['abstract']) ?></div>
            <?php if ($s['abstract_en']): ?><div class="prose" lang="en"><?= nl2p($s['abstract_en']) ?></div><?php endif; ?>
          </details>
          <?php if ($s['cover_letter']): ?>
            <details><summary><?= e(t('field.cover_letter')) ?></summary><div class="prose"><?= nl2p($s['cover_letter']) ?></div></details>
          <?php endif; ?>
        </div>

        <div class="card">
          <h2 class="h4"><?= e(t('submission.files')) ?></h2>
          <ul class="file-list">
            <?php foreach ($files as $f): ?>
              <li><?= icon('file', 16) ?> <a href="<?= e(url('/file/' . $f['id'])) ?>"><?= e($f['original_name']) ?></a>
                <span class="badge badge-gray"><?= e(t('file.' . $f['kind'])) ?></span>
                <small><?= e(fmt_date($f['created_at'], true)) ?> · <?= round($f['size'] / 1024) ?> KB</small></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <?php /* ---------- Taqrizlar ---------- */ ?>
        <?php if ($isEditor): ?>
          <div class="card">
            <h2 class="h4"><?= e(t('submission.reviews')) ?></h2>
            <?php if (!$reviews): ?><p class="empty"><?= e(t('submission.no_reviews')) ?></p><?php endif; ?>
            <?php foreach ($reviews as $r): ?>
              <div class="review-block">
                <div class="review-head">
                  <strong><?= e($r['reviewer_name']) ?></strong> <small><?= e($r['reviewer_email']) ?></small>
                  <?= Workflow::badge($r['status']) ?>
                  <?php if ($r['recommendation']): ?><span class="badge badge-teal"><?= e(t('rec.' . $r['recommendation'])) ?></span><?php endif; ?>
                  <small><?= e(t('review.due')) ?>: <?= e(fmt_date($r['due_date'])) ?></small>
                  <?php if ($r['status'] === 'pending'): ?>
                    <form method="post" action="<?= e(url('/review/' . $r['id'] . '/cancel')) ?>" class="inline" data-confirm="<?= e(t('common.confirm')) ?>"><?= csrf_field() ?><button class="btn btn-xs btn-ghost" type="submit"><?= e(t('common.cancel')) ?></button></form>
                  <?php endif; ?>
                </div>
                <?php if ($r['comments_author']): ?><p class="meta"><?= e(t('review.for_author')) ?>:</p><div class="prose"><?= nl2p($r['comments_author']) ?></div><?php endif; ?>
                <?php if ($r['comments_editor']): ?><p class="meta"><?= e(t('review.for_editor')) ?>:</p><div class="prose"><?= nl2p($r['comments_editor']) ?></div><?php endif; ?>
                <?php if ($r['file']): ?><a href="<?= e(url('/review/' . $r['id'] . '/file')) ?>"><?= icon('download', 14) ?> <?= e(t('review.file')) ?></a><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php elseif ($showReviewsToAuthor && $completedReviews): ?>
          <div class="card">
            <h2 class="h4"><?= e(t('submission.reviews')) ?></h2>
            <?php foreach ($completedReviews as $i => $r): ?>
              <div class="review-block">
                <div class="review-head"><strong><?= e(t('review.reviewer_n', ['n' => $i + 1])) ?></strong>
                  <span class="badge badge-teal"><?= e(t('rec.' . $r['recommendation'])) ?></span></div>
                <div class="prose"><?= nl2p($r['comments_author']) ?></div>
                <?php if ($r['file']): ?><a href="<?= e(url('/review/' . $r['id'] . '/file')) ?>"><?= icon('download', 14) ?> <?= e(t('review.file')) ?></a><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div>
        <?php /* ---------- Muharrir amallari ---------- */ ?>
        <?php if ($isEditor): ?>
          <?php if (in_array($s['status'], ['submitted', 'under_review'], true)): ?>
            <div class="card">
              <h2 class="h4"><?= e(t('editor.assign_reviewer')) ?></h2>
              <?php if (!$reviewers): ?>
                <p class="meta"><?= e(t('editor.no_reviewers')) ?></p>
              <?php else: ?>
                <form method="post" action="<?= e(url('/submission/' . $s['id'] . '/assign')) ?>" class="form">
                  <?= csrf_field() ?>
                  <select name="reviewer_id" required aria-label="<?= e(t('editor.reviewer')) ?>">
                    <option value=""><?= e(t('common.choose')) ?></option>
                    <?php foreach ($reviewers as $rv): ?><option value="<?= (int)$rv['id'] ?>"><?= e($rv['name']) ?><?= $rv['affiliation'] ? ' — ' . e($rv['affiliation']) : '' ?></option><?php endforeach; ?>
                  </select>
                  <label><?= e(t('review.due')) ?><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></label>
                  <button class="btn btn-sm btn-primary" type="submit"><?= e(t('editor.assign')) ?></button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php $options = Workflow::DECISIONS[$s['status']] ?? []; if ($options): ?>
            <div class="card">
              <h2 class="h4"><?= e(t('editor.decision')) ?></h2>
              <form method="post" action="<?= e(url('/submission/' . $s['id'] . '/decision')) ?>" class="form">
                <?= csrf_field() ?>
                <?php foreach ($options as $opt): ?>
                  <label class="radio"><input type="radio" name="decision" value="<?= e($opt) ?>" required> <?= e(t('decision.' . $opt)) ?></label>
                <?php endforeach; ?>
                <label><?= e(t('editor.note_to_author')) ?><textarea name="note" rows="4"></textarea></label>
                <button class="btn btn-sm btn-primary" type="submit"><?= e(t('common.save')) ?></button>
              </form>
            </div>
          <?php endif; ?>

          <?php if ($s['status'] === 'accepted'): ?>
            <div class="card">
              <h2 class="h4"><?= e(t('editor.publish')) ?></h2>
              <?php if (!Workflow::isPaidOrFree($s)): ?>
                <p class="alert alert-info"><?= e(t('editor.not_paid')) ?></p>
              <?php elseif (!$issues): ?>
                <p class="meta"><?= e(t('editor.no_issues')) ?> <a href="<?= e(url('/admin/issues/new', ['journal' => $s['journal_id']])) ?>"><?= e(t('admin.new_issue')) ?></a></p>
              <?php else: ?>
                <form method="post" action="<?= e(url('/submission/' . $s['id'] . '/publish')) ?>" enctype="multipart/form-data" class="form">
                  <?= csrf_field() ?>
                  <label><?= e(t('article.issue')) ?>
                    <select name="issue_id" required>
                      <?php foreach ($issues as $is): ?><option value="<?= (int)$is['id'] ?>"><?= e(PublicController::issueLabel($is)) ?><?= $is['published'] ? '' : ' (' . e(t('issue.draft')) . ')' ?></option><?php endforeach; ?>
                    </select></label>
                  <label class="checkbox"><input type="checkbox" name="publish_issue" value="1"> <?= e(t('editor.publish_issue_too')) ?></label>
                  <div class="grid-2">
                    <label><?= e(t('article.pages')) ?><input name="pages" placeholder="12-20" value="<?= e($s['pages']) ?>"></label>
                    <label>DOI<input name="doi" placeholder="10.xxxx/xxxx" value="<?= e($s['doi']) ?>"></label>
                  </div>
                  <label><?= e(t('field.final_pdf')) ?> <?= $s['final_file'] ? '' : '*' ?><input type="file" name="final_file" accept=".pdf" <?= $s['final_file'] ? '' : 'required' ?>></label>
                  <button class="btn btn-sm btn-accent" type="submit"><?= e(t('editor.publish_btn')) ?></button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($isOwner && in_array($s['status'], ['submitted', 'revision'], true)): ?>
          <form method="post" action="<?= e(url('/submission/' . $s['id'] . '/withdraw')) ?>" data-confirm="<?= e(t('submission.withdraw_confirm')) ?>" class="card">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-ghost danger" type="submit"><?= e(t('submission.withdraw')) ?></button>
          </form>
        <?php endif; ?>

        <div class="card">
          <h2 class="h4"><?= e(t('submission.history')) ?></h2>
          <ol class="timeline">
            <?php foreach ($events as $ev): ?>
              <li>
                <strong><?= e(t('event.' . $ev['action'])) ?></strong>
                <small><?= e(fmt_date($ev['created_at'], true)) ?><?= $isEditor && $ev['user_name'] ? ' · ' . e($ev['user_name']) : '' ?></small>
                <?php if ($ev['note'] !== null && $ev['note'] !== '' && ($isEditor || !in_array($ev['action'], ['reviewer_assigned'], true))): ?>
                  <div class="prose small"><?= nl2p($ev['note']) ?></div>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </div>
      </div>
    </div>
  </div>
</div>
