<div class="toolbar"><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/pages/new')) ?>"><?= icon('plus', 14) ?> <?= e(t('admin.new_page')) ?></a></div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('field.title')) ?></th><th><?= e(t('field.slug')) ?></th><th><?= e(t('field.in_menu')) ?></th><th><?= e(t('field.in_footer')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td><a href="<?= e(url('/admin/pages/' . $p['id'])) ?>"><?= e(tr($p, 'title')) ?></a></td>
        <td><a href="<?= e(url('/page/' . $p['slug'])) ?>" target="_blank">/page/<?= e($p['slug']) ?></a></td>
        <td><?= $p['in_menu'] ? '✔' : '—' ?></td>
        <td><?= $p['in_footer'] ? '✔' : '—' ?></td>
        <td class="actions"><form method="post" action="<?= e(url('/admin/pages/' . $p['id'] . '/delete')) ?>" class="inline" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-xs btn-ghost danger" type="submit"><?= e(t('common.delete')) ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
