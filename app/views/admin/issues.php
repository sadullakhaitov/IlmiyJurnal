<div class="toolbar">
  <form method="get" action="<?= e(url('/admin/issues')) ?>" class="filter-bar">
    <select name="journal" onchange="this.form.submit()" aria-label="<?= e(t('field.journal')) ?>">
      <option value=""><?= e(t('search.all_journals')) ?></option>
      <?php foreach ($journals as $j): ?><option value="<?= (int)$j['id'] ?>" <?= $journalId === (int)$j['id'] ? 'selected' : '' ?>><?= e(tr($j, 'title')) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-sm" type="submit"><?= e(t('common.filter')) ?></button></noscript>
  </form>
  <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/issues/new', $journalId ? ['journal' => $journalId] : [])) ?>"><?= icon('plus', 14) ?> <?= e(t('admin.new_issue')) ?></a>
</div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('field.journal')) ?></th><th><?= e(t('field.issue')) ?></th><th><?= e(t('field.year')) ?></th><th><?= e(t('stats.articles')) ?></th><th><?= e(t('field.status')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i): ?>
      <tr>
        <td><?= e(tr($i, 'title')) ?></td>
        <td><a href="<?= e(url('/admin/issues/' . $i['id'])) ?>"><?= e(t('issue.short', ['v' => $i['volume'], 'n' => $i['number']])) ?></a><?= $i['title'] ? '<br><small class="meta">' . e($i['title']) . '</small>' : '' ?></td>
        <td><?= (int)$i['year'] ?></td>
        <td><?= (int)$i['article_count'] ?></td>
        <td><?= $i['published'] ? Workflow::badge('published') : '<span class="badge badge-gray">' . e(t('issue.draft')) . '</span>' ?></td>
        <td class="actions">
          <form method="post" action="<?= e(url('/admin/issues/' . $i['id'] . '/delete')) ?>" class="inline" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-xs btn-ghost danger" type="submit"><?= e(t('common.delete')) ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if (!$rows): ?><p class="empty"><?= e(t('journal.no_issues')) ?></p><?php endif; ?>
</div>
