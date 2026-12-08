<div class="toolbar"><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/services/new')) ?>"><?= icon('plus', 14) ?> <?= e(t('admin.new_service')) ?></a></div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th></th><th><?= e(t('field.name')) ?></th><th><?= e(t('field.price')) ?></th><th><?= e(t('field.active')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><?= icon($s['icon'] ?: 'file', 18) ?></td>
        <td><a href="<?= e(url('/admin/services/' . $s['id'])) ?>"><?= e(tr($s, 'name')) ?></a></td>
        <td><?= e(money($s['price'])) ?></td>
        <td><?= $s['active'] ? '✔' : '—' ?></td>
        <td class="actions"><form method="post" action="<?= e(url('/admin/services/' . $s['id'] . '/delete')) ?>" class="inline" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-xs btn-ghost danger" type="submit"><?= e(t('common.delete')) ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
