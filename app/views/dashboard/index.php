<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <div class="dash-head">
      <h1><?= e(t('dash.welcome', ['name' => Auth::user()['name']])) ?></h1>
      <a class="btn btn-primary" href="<?= e(url('/submit')) ?>"><?= icon('plus', 16) ?> <?= e(t('submit.title')) ?></a>
    </div>

    <div class="stat-row">
      <div class="stat"><strong><?= count($submissions) ?></strong><span><?= e(t('dash.my_submissions')) ?></span></div>
      <div class="stat"><strong><?= count(array_filter($submissions, fn($s) => $s['status'] === 'published')) ?></strong><span><?= e(t('status.published')) ?></span></div>
      <?php if (Auth::isReviewer()): ?><a class="stat" href="<?= e(url('/reviews')) ?>"><strong><?= $pendingReviews ?></strong><span><?= e(t('dash.pending_reviews')) ?></span></a><?php endif; ?>
      <a class="stat <?= $awaitingPayments ? 'stat-warn' : '' ?>" href="<?= e(url('/payments')) ?>"><strong><?= $awaitingPayments ?></strong><span><?= e(t('dash.awaiting_payments')) ?></span></a>
      <?php if (Auth::isEditor()): ?><a class="stat" href="<?= e(url('/editor', ['status' => 'submitted'])) ?>"><strong><?= $editorQueue ?></strong><span><?= e(t('dash.editor_queue')) ?></span></a><?php endif; ?>
    </div>

    <div class="card">
      <h2 class="h4"><?= e(t('dash.my_submissions')) ?></h2>
      <?php if (!$submissions): ?>
        <p class="empty"><?= e(t('dash.no_submissions')) ?> <a href="<?= e(url('/submit')) ?>"><?= e(t('submit.title')) ?></a></p>
      <?php else: ?>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>№</th><th><?= e(t('field.title')) ?></th><th><?= e(t('field.journal')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.date')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($submissions as $s): ?>
            <tr>
              <td><?= (int)$s['id'] ?></td>
              <td><a href="<?= e(url('/submission/' . $s['id'])) ?>"><?= e(excerpt($s['title'], 90)) ?></a></td>
              <td><?= e(tr(['title_uz' => $s['j_title_uz'], 'title_ru' => $s['j_title_ru'], 'title_en' => $s['j_title_en']], 'title')) ?></td>
              <td><?= Workflow::badge($s['status']) ?></td>
              <td><?= e(fmt_date($s['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>

    <?php if ($notifications): ?>
    <div class="card">
      <h2 class="h4"><?= e(t('nav.notifications')) ?></h2>
      <ul class="notif-list">
        <?php foreach ($notifications as $n): ?>
          <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
            <?php if ($n['link']): ?><a href="<?= e($n['link']) ?>"><?= e($n['message']) ?></a><?php else: ?><?= e($n['message']) ?><?php endif; ?>
            <small><?= e(fmt_date($n['created_at'], true)) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
      <a href="<?= e(url('/notifications')) ?>"><?= e(t('common.all')) ?></a>
    </div>
    <?php endif; ?>
  </div>
</div>
