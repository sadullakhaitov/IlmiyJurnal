<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <div class="dash-head">
      <h1><?= e(t('nav.notifications')) ?></h1>
      <form method="post" action="<?= e(url('/notifications/read')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline" type="submit"><?= icon('check', 14) ?> <?= e(t('notif.mark_read')) ?></button></form>
    </div>
    <div class="card">
      <?php if (!$result['items']): ?><p class="empty"><?= e(t('notif.empty')) ?></p><?php endif; ?>
      <ul class="notif-list">
        <?php foreach ($result['items'] as $n): ?>
          <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
            <?php if ($n['link']): ?><a href="<?= e($n['link']) ?>"><?= e($n['message']) ?></a><?php else: ?><?= e($n['message']) ?><?php endif; ?>
            <small><?= e(fmt_date($n['created_at'], true)) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php partial('pagination', ['result' => $result]); ?>
    </div>
  </div>
</div>
