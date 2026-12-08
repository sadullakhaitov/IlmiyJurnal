<div class="grid-main">
  <div class="card">
    <h2 class="h4"><?= e(tr($o, 'name')) ?></h2>
    <dl class="dl">
      <dt><?= e(t('field.author')) ?></dt><dd><?= e($o['user_name']) ?> · <?= e($o['user_email']) ?><?= $o['user_phone'] ? ' · ' . e($o['user_phone']) : '' ?></dd>
      <dt><?= e(t('field.price')) ?></dt><dd><?= e(money($o['price'])) ?></dd>
      <dt><?= e(t('payment.title')) ?></dt><dd><?= $payment ? Workflow::badge($payment['status']) . ' <a href="' . e(url('/admin/payments')) . '">→</a>' : '—' ?></dd>
      <?php if ($o['submission_id']): ?><dt><?= e(t('order.related_submission')) ?></dt><dd><a href="<?= e(url('/submission/' . $o['submission_id'])) ?>">№<?= (int)$o['submission_id'] ?></a></dd><?php endif; ?>
      <dt><?= e(t('field.date')) ?></dt><dd><?= e(fmt_date($o['created_at'], true)) ?></dd>
    </dl>
    <?php if ($o['details']): ?><h3 class="h5"><?= e(t('order.details')) ?></h3><div class="prose"><?= nl2p($o['details']) ?></div><?php endif; ?>
    <?php if ($o['file']): ?><a class="btn btn-sm btn-outline" href="<?= e(url('/order/' . $o['id'] . '/file/file')) ?>"><?= icon('download', 14) ?> <?= e(t('order.file')) ?></a><?php endif; ?>
    <?php if ($o['result_file']): ?><a class="btn btn-sm btn-outline" href="<?= e(url('/order/' . $o['id'] . '/file/result_file')) ?>"><?= icon('download', 14) ?> <?= e(t('order.result')) ?></a><?php endif; ?>
  </div>
  <form method="post" action="<?= e(url('/admin/orders/' . $o['id'])) ?>" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?>
    <h2 class="h4"><?= e(t('order.manage')) ?></h2>
    <label><?= e(t('field.status')) ?>
      <select name="status"><?php foreach (Workflow::ORDER_STATUSES as $st): ?><option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= e(t('status.' . $st)) ?></option><?php endforeach; ?></select>
    </label>
    <label><?= e(t('order.admin_note')) ?><textarea name="admin_note" rows="4"><?= e($o['admin_note']) ?></textarea></label>
    <label><?= e(t('order.result')) ?><input type="file" name="result_file" accept=".pdf,.doc,.docx,.odt,.rtf"></label>
    <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
  </form>
</div>
