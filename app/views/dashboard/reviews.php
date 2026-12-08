<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <h1><?= e(t('nav.reviews')) ?></h1>
    <div class="card">
      <?php if (!$reviews): ?><p class="empty"><?= e(t('review.none')) ?></p><?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>№</th><th><?= e(t('field.title')) ?></th><th><?= e(t('field.journal')) ?></th><th><?= e(t('review.due')) ?></th><th><?= e(t('field.status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
          <tr>
            <td><?= (int)$r['submission_id'] ?></td>
            <td><a href="<?= e(url('/review/' . $r['id'])) ?>"><?= e(excerpt($r['title'], 90)) ?></a></td>
            <td><?= e(tr(['title_uz' => $r['j_title_uz'], 'title_ru' => $r['j_title_ru'], 'title_en' => $r['j_title_en']], 'title')) ?></td>
            <td class="<?= $r['status'] === 'pending' && $r['due_date'] < date('Y-m-d') ? 'text-danger' : '' ?>"><?= e(fmt_date($r['due_date'])) ?></td>
            <td><?= Workflow::badge($r['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
