<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <div class="dash-head">
      <h1><?= e(t('nav.orders')) ?></h1>
      <a class="btn btn-sm btn-primary" href="<?= e(url('/services')) ?>"><?= icon('plus', 14) ?> <?= e(t('services.order')) ?></a>
    </div>
    <div class="card">
      <?php if (!$orders): ?><p class="empty"><?= e(t('order.none')) ?></p><?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>№</th><th><?= e(t('field.service')) ?></th><th><?= e(t('field.price')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.date')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><?= (int)$o['id'] ?></td>
            <td><?= e(tr($o, 'name')) ?><?php if ($o['admin_note']): ?><br><small class="meta"><?= e($o['admin_note']) ?></small><?php endif; ?></td>
            <td><?= e(money($o['price'])) ?></td>
            <td><?= Workflow::badge($o['status']) ?></td>
            <td><?= e(fmt_date($o['created_at'])) ?></td>
            <td><?php if ($o['result_file']): ?><a class="btn btn-xs btn-outline" href="<?= e(url('/order/' . $o['id'] . '/file/result_file')) ?>"><?= icon('download', 14) ?> <?= e(t('order.result')) ?></a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
