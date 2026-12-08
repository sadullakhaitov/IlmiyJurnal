<form method="get" action="<?= e(url('/admin/users')) ?>" class="filter-bar">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.user_search')) ?>" aria-label="<?= e(t('search.title')) ?>">
  <select name="role" aria-label="<?= e(t('admin.role')) ?>">
    <option value=""><?= e(t('admin.all_roles')) ?></option>
    <?php foreach (['admin', 'editor', 'reviewer'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(t('role.' . $r)) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-sm btn-primary" type="submit"><?= e(t('common.filter')) ?></button>
</form>
<div class="card">
  <p class="meta"><?= e(t('admin.total', ['n' => $result['total']])) ?></p>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>ID</th><th><?= e(t('field.full_name')) ?></th><th>Email</th><th><?= e(t('field.affiliation')) ?></th><th><?= e(t('admin.role')) ?></th><th><?= e(t('field.date')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $u): ?>
      <tr class="<?= $u['active'] ? '' : 'muted' ?>">
        <td><?= (int)$u['id'] ?></td>
        <td><a href="<?= e(url('/admin/users/' . $u['id'])) ?>"><?= e($u['name']) ?></a></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(excerpt($u['affiliation'], 50)) ?></td>
        <td>
          <?php if ($u['is_admin']): ?><span class="badge badge-red"><?= e(t('role.admin')) ?></span><?php endif; ?>
          <?php if ($u['is_editor']): ?><span class="badge badge-blue"><?= e(t('role.editor')) ?></span><?php endif; ?>
          <?php if ($u['is_reviewer']): ?><span class="badge badge-teal"><?= e(t('role.reviewer')) ?></span><?php endif; ?>
          <?php if (!$u['active']): ?><span class="badge badge-gray"><?= e(t('admin.blocked')) ?></span><?php endif; ?>
        </td>
        <td><?= e(fmt_date($u['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pagination', ['result' => $result]); ?>
</div>
