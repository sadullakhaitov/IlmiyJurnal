<div class="stat-row">
  <a class="stat" href="<?= e(url('/admin/journals')) ?>"><strong><?= $stats['journals'] ?></strong><span><?= e(t('admin.journals')) ?></span></a>
  <a class="stat" href="<?= e(url('/admin/users')) ?>"><strong><?= $stats['users'] ?></strong><span><?= e(t('admin.users')) ?></span></a>
  <a class="stat" href="<?= e(url('/editor')) ?>"><strong><?= $stats['submissions'] ?></strong><span><?= e(t('admin.submissions')) ?></span></a>
  <div class="stat"><strong><?= $stats['published'] ?></strong><span><?= e(t('status.published')) ?></span></div>
</div>
<div class="stat-row">
  <a class="stat <?= $stats['new_submissions'] ? 'stat-warn' : '' ?>" href="<?= e(url('/editor', ['status' => 'submitted'])) ?>"><strong><?= $stats['new_submissions'] ?></strong><span><?= e(t('admin.new_submissions')) ?></span></a>
  <a class="stat <?= $stats['pending_payments'] ? 'stat-warn' : '' ?>" href="<?= e(url('/admin/payments', ['status' => 'pending'])) ?>"><strong><?= $stats['pending_payments'] ?></strong><span><?= e(t('admin.pending_payments')) ?></span></a>
  <a class="stat <?= $stats['new_orders'] ? 'stat-warn' : '' ?>" href="<?= e(url('/admin/orders', ['status' => 'new'])) ?>"><strong><?= $stats['new_orders'] ?></strong><span><?= e(t('admin.new_orders')) ?></span></a>
  <div class="stat"><strong><?= e(money($stats['revenue'])) ?></strong><span><?= e(t('admin.revenue')) ?></span></div>
</div>
<div class="card">
  <h2 class="h4"><?= e(t('admin.recent_submissions')) ?></h2>
  <?php if (!$recent): ?><p class="empty"><?= e(t('editor.empty')) ?></p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>№</th><th><?= e(t('field.title')) ?></th><th><?= e(t('field.author')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.date')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($recent as $s): ?>
      <tr><td><?= (int)$s['id'] ?></td><td><a href="<?= e(url('/submission/' . $s['id'])) ?>"><?= e(excerpt($s['title'], 80)) ?></a></td>
        <td><?= e($s['author_name']) ?></td><td><?= Workflow::badge($s['status']) ?></td><td><?= e(fmt_date($s['created_at'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
