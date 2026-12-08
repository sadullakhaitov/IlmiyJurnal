<nav class="pill-tabs">
  <a href="<?= e(url('/admin/payments')) ?>" class="<?= $status === '' ? 'active' : '' ?>"><?= e(t('common.all')) ?></a>
  <?php foreach (Workflow::PAYMENT_STATUSES as $st): ?><a href="<?= e(url('/admin/payments', ['status' => $st])) ?>" class="<?= $status === $st ? 'active' : '' ?>"><?= e(t('status.' . $st)) ?></a><?php endforeach; ?>
</nav>
<div class="card">
  <?php if (!$result['items']): ?><p class="empty"><?= e(t('payment.none')) ?></p><?php endif; ?>
  <?php foreach ($result['items'] as $p): ?>
    <div class="payment-row">
      <div>
        <strong>№<?= (int)$p['id'] ?> · <?= e(money($p['amount'])) ?></strong> <?= Workflow::badge($p['status']) ?>
        <p class="meta"><?= e($p['user_name']) ?> (<?= e($p['user_email']) ?>) · <?= e(fmt_date($p['created_at'], true)) ?></p>
        <p class="meta">
          <?php if ($p['submission_id']): ?><?= e(t('payment.for_submission')) ?>: <a href="<?= e(url('/submission/' . $p['submission_id'])) ?>">№<?= (int)$p['submission_id'] ?> — <?= e(excerpt($p['submission_title'], 60)) ?></a><?php endif; ?>
          <?php if ($p['order_id']): ?><?= e(t('payment.for_order')) ?>: <a href="<?= e(url('/admin/orders/' . $p['order_id'])) ?>">№<?= (int)$p['order_id'] ?> — <?= e(tr(['name_uz' => $p['s_name_uz'], 'name_ru' => $p['s_name_ru'], 'name_en' => $p['s_name_en']], 'name')) ?></a><?php endif; ?>
        </p>
        <?php if ($p['note']): ?><p class="meta"><?= e($p['note']) ?></p><?php endif; ?>
        <?php if ($p['receipt']): ?><a class="btn btn-xs btn-outline" href="<?= e(url('/payment/' . $p['id'] . '/receipt')) ?>" target="_blank"><?= icon('eye', 14) ?> <?= e(t('payment.receipt')) ?></a><?php endif; ?>
      </div>
      <form method="post" action="<?= e(url('/admin/payments/' . $p['id'])) ?>" class="form compact">
        <?= csrf_field() ?>
        <input name="note" placeholder="<?= e(t('payment.admin_note_ph')) ?>" aria-label="<?= e(t('payment.admin_note_ph')) ?>">
        <div class="btn-group">
          <?php if ($p['status'] !== 'paid'): ?><button class="btn btn-xs btn-success" name="status" value="paid" type="submit"><?= icon('check', 14) ?> <?= e(t('payment.confirm')) ?></button><?php endif; ?>
          <?php if ($p['status'] === 'pending'): ?><button class="btn btn-xs btn-ghost danger" name="status" value="rejected" type="submit"><?= e(t('payment.reject')) ?></button><?php endif; ?>
          <?php if ($p['status'] === 'paid'): ?><button class="btn btn-xs btn-ghost" name="status" value="awaiting" type="submit" data-confirm="<?= e(t('common.confirm')) ?>"><?= e(t('payment.revert')) ?></button><?php endif; ?>
        </div>
      </form>
    </div>
  <?php endforeach; ?>
  <?php partial('pagination', ['result' => $result]); ?>
</div>
