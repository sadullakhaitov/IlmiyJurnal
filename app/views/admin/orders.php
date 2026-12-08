<nav class="pill-tabs">
  <a href="<?= e(url('/admin/orders')) ?>" class="<?= $status === '' ? 'active' : '' ?>"><?= e(t('common.all')) ?></a>
  <?php foreach (Workflow::ORDER_STATUSES as $st): ?><a href="<?= e(url('/admin/orders', ['status' => $st])) ?>" class="<?= $status === $st ? 'active' : '' ?>"><?= e(t('status.' . $st)) ?></a><?php endforeach; ?>
</nav>
<div class="card">
  <?php if (!$result['items']): ?><p class="empty"><?= e(t('order.none')) ?></p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>№</th><th><?= e(t('field.service')) ?></th><th><?= e(t('field.author')) ?></th><th><?= e(t('field.price')) ?></th><th><?= e(t('payment.title')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.date')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $o): ?>
      <tr>
        <td><a href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= (int)$o['id'] ?></a></td>
        <td><a href="<?= e(url('/admin/orders/' . $o['id'])) ?>"><?= e(tr($o, 'name')) ?></a></td>
        <td><?= e($o['user_name']) ?></td>
        <td><?= e(money($o['price'])) ?></td>
        <td><?= $o['payment_status'] ? Workflow::badge($o['payment_status']) : '—' ?></td>
        <td><?= Workflow::badge($o['status']) ?></td>
        <td><?= e(fmt_date($o['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pagination', ['result' => $result]); ?>
  <?php endif; ?>
</div>
