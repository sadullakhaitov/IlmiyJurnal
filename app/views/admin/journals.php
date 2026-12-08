<div class="toolbar"><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/journals/new')) ?>"><?= icon('plus', 14) ?> <?= e(t('admin.new_journal')) ?></a></div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>ID</th><th><?= e(t('field.title')) ?></th><th>ISSN</th><th><?= e(t('admin.issues')) ?></th><th><?= e(t('admin.submissions')) ?></th><th><?= e(t('field.fee')) ?></th><th><?= e(t('field.active')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $j): ?>
      <tr>
        <td><?= (int)$j['id'] ?></td>
        <td><a href="<?= e(url('/admin/journals/' . $j['id'])) ?>"><?= e(tr($j, 'title')) ?></a><br><small class="meta">/<?= e($j['slug']) ?></small></td>
        <td><?= e($j['issn_print'] ?: '—') ?></td>
        <td><a href="<?= e(url('/admin/issues', ['journal' => $j['id']])) ?>"><?= (int)$j['issue_count'] ?></a></td>
        <td><a href="<?= e(url('/editor', ['journal' => $j['id']])) ?>"><?= (int)$j['sub_count'] ?></a></td>
        <td><?= (float)$j['fee'] > 0 ? e(money($j['fee'])) : e(t('common.free')) ?></td>
        <td><?= $j['active'] ? '✔' : '—' ?></td>
        <td class="actions">
          <a class="btn btn-xs btn-outline" href="<?= e(url('/journal/' . $j['slug'])) ?>" target="_blank"><?= icon('eye', 14) ?></a>
          <form method="post" action="<?= e(url('/admin/journals/' . $j['id'] . '/delete')) ?>" class="inline" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-xs btn-ghost danger" type="submit"><?= e(t('common.delete')) ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$rows): ?><p class="empty"><?= e(t('journals.empty')) ?></p><?php endif; ?>
</div>
