<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <h1><?= e(t('nav.editor')) ?></h1>
    <nav class="pill-tabs">
      <a href="<?= e(url('/editor', array_filter(['journal' => $journalId ?: null, 'q' => $q ?: null]))) ?>" class="<?= $status === '' ? 'active' : '' ?>"><?= e(t('common.all')) ?> (<?= array_sum($counts) ?>)</a>
      <?php foreach (Workflow::STATUSES as $st): ?>
        <a href="<?= e(url('/editor', array_filter(['status' => $st, 'journal' => $journalId ?: null, 'q' => $q ?: null]))) ?>" class="<?= $status === $st ? 'active' : '' ?>"><?= e(Workflow::label($st)) ?> (<?= $counts[$st] ?? 0 ?>)</a>
      <?php endforeach; ?>
    </nav>
    <form class="filter-bar" method="get" action="<?= e(url('/editor')) ?>">
      <input type="hidden" name="status" value="<?= e($status) ?>">
      <select name="journal" aria-label="<?= e(t('field.journal')) ?>">
        <option value=""><?= e(t('search.all_journals')) ?></option>
        <?php foreach ($journals as $j): ?><option value="<?= (int)$j['id'] ?>" <?= $journalId === (int)$j['id'] ? 'selected' : '' ?>><?= e(tr($j, 'title')) ?></option><?php endforeach; ?>
      </select>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('editor.search_ph')) ?>" aria-label="<?= e(t('search.title')) ?>">
      <button class="btn btn-sm btn-primary" type="submit"><?= e(t('common.filter')) ?></button>
    </form>
    <div class="card">
      <?php if (!$result['items']): ?><p class="empty"><?= e(t('editor.empty')) ?></p><?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>№</th><th><?= e(t('field.title')) ?></th><th><?= e(t('field.author')) ?></th><th><?= e(t('field.journal')) ?></th><th><?= e(t('submission.reviews')) ?></th><th><?= e(t('field.status')) ?></th><th><?= e(t('field.updated')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $s): ?>
          <tr>
            <td><?= (int)$s['id'] ?></td>
            <td><a href="<?= e(url('/submission/' . $s['id'])) ?>"><?= e(excerpt($s['title'], 80)) ?></a></td>
            <td><?= e($s['author_name']) ?></td>
            <td><?= e(tr(['title_uz' => $s['j_title_uz'], 'title_ru' => $s['j_title_ru'], 'title_en' => $s['j_title_en']], 'title')) ?></td>
            <td><?= (int)$s['reviews_done'] ?>/<?= (int)$s['reviews_total'] ?></td>
            <td><?= Workflow::badge($s['status']) ?></td>
            <td><?= e(fmt_date($s['updated_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php partial('pagination', ['result' => $result]); ?>
      <?php endif; ?>
    </div>
  </div>
</div>
