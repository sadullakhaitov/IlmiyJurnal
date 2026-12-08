<div class="container dash">
  <?php partial('dash_nav'); ?>
  <div class="dash-main">
    <h1><?= e(t('nav.payments')) ?></h1>
    <div class="card">
      <h2 class="h4"><?= e(t('payment.how_to')) ?></h2>
      <ol class="steps-inline">
        <li><?= e(t('payment.step1')) ?></li>
        <li><?= e(t('payment.step2')) ?></li>
        <li><?= e(t('payment.step3')) ?></li>
      </ol>
      <pre class="requisites"><?= e($details) ?></pre>
    </div>
    <div class="card">
      <?php if (!$payments): ?><p class="empty"><?= e(t('payment.none')) ?></p><?php endif; ?>
      <?php foreach ($payments as $p): ?>
        <div class="payment-row">
          <div>
            <strong>№<?= (int)$p['id'] ?> · <?= e(money($p['amount'])) ?></strong> <?= Workflow::badge($p['status']) ?>
            <p class="meta">
              <?php if ($p['submission_id']): ?><?= e(t('payment.for_submission')) ?>: <a href="<?= e(url('/submission/' . $p['submission_id'])) ?>">№<?= (int)$p['submission_id'] ?> — <?= e(excerpt($p['submission_title'], 70)) ?></a>
              <?php elseif ($p['order_id']): ?><?= e(t('payment.for_order')) ?>: №<?= (int)$p['order_id'] ?> — <?= e(tr(['name_uz' => $p['s_name_uz'], 'name_ru' => $p['s_name_ru'], 'name_en' => $p['s_name_en']], 'name')) ?><?php endif; ?>
              · <?= e(fmt_date($p['created_at'])) ?>
            </p>
            <?php if ($p['note']): ?><p class="meta"><?= e($p['note']) ?></p><?php endif; ?>
            <?php if ($p['receipt']): ?><a href="<?= e(url('/payment/' . $p['id'] . '/receipt')) ?>" target="_blank"><?= icon('file', 14) ?> <?= e(t('payment.receipt')) ?></a><?php endif; ?>
          </div>
          <?php if (in_array($p['status'], ['awaiting', 'rejected'], true)): ?>
            <form method="post" action="<?= e(url('/payment/' . $p['id'] . '/receipt')) ?>" enctype="multipart/form-data" class="form compact">
              <?= csrf_field() ?>
              <label><?= e(t('payment.upload_receipt')) ?><input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp" required></label>
              <input name="note" placeholder="<?= e(t('payment.note_ph')) ?>" aria-label="<?= e(t('payment.note_ph')) ?>">
              <button class="btn btn-sm btn-accent" type="submit"><?= icon('upload', 14) ?> <?= e(t('common.send')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
