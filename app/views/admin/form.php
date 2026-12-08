<?php
/** @var array $fields @var array $row @var string $action @var array $errors @var string $backUrl */
$val = fn(string $name) => (string)($row[$name] ?? '');
$hasMl = (bool)array_filter($fields, fn($f) => str_starts_with($f[1], 'ml_'));
?>
<?php partial('errors', ['errors' => $errors]); ?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form card admin-form">
  <?= csrf_field() ?>
  <?php if ($hasMl): ?>
    <div class="lang-tabs" role="tablist">
      <?php foreach (LOCALES as $i => $loc): ?>
        <button type="button" role="tab" class="<?= $i === 0 ? 'active' : '' ?>" data-lang-tab="<?= $loc ?>"><?= e(t('lang.' . $loc)) ?></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php foreach ($fields as $f): ?>
    <?php [$name, $type, $label] = $f; $opt = $f[3] ?? []; $help = isset($opt['help']) ? t($opt['help']) : ''; ?>
    <?php if (str_starts_with($type, 'ml_')): ?>
      <?php foreach (LOCALES as $i => $loc): $n = $name . '_' . $loc; ?>
        <label class="ml-field <?= $i === 0 ? '' : 'hidden' ?>" data-lang="<?= $loc ?>">
          <?= e(t($label)) ?> <span class="lang-chip"><?= strtoupper($loc) ?></span>
          <?php if ($type === 'ml_text'): ?>
            <input name="<?= e($n) ?>" value="<?= e($val($n)) ?>">
          <?php else: ?>
            <textarea name="<?= e($n) ?>" rows="<?= $type === 'ml_html' ? 10 : 4 ?>" class="<?= $type === 'ml_html' ? 'code' : '' ?>"><?= e($val($n)) ?></textarea>
            <?php if ($type === 'ml_html'): ?><small><?= e(t('field.html_help')) ?></small><?php endif; ?>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
    <?php elseif ($type === 'checkbox'): ?>
      <label class="checkbox"><input type="checkbox" name="<?= e($name) ?>" value="1" <?= $val($name) ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
    <?php elseif ($type === 'select'): ?>
      <label><?= e(t($label)) ?>
        <select name="<?= e($name) ?>">
          <?php foreach ($opt['options'] as $k => $v): ?><option value="<?= e($k) ?>" <?= (string)$k === $val($name) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
      </label>
    <?php elseif ($type === 'image' || $type === 'pdf'): ?>
      <label><?= e(t($label)) ?>
        <?php if ($val($name)): ?>
          <span class="current-file">
            <?php if ($type === 'image'): ?><img src="<?= e(asset($val($name))) ?>" alt="" height="80"><?php else: ?><?= icon('file', 16) ?> PDF<?php endif; ?>
            <label class="checkbox inline"><input type="checkbox" name="<?= e($name) ?>_remove" value="1"> <?= e(t('common.remove')) ?></label>
          </span>
        <?php endif; ?>
        <input type="file" name="<?= e($name) ?>" accept="<?= $type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.pdf' ?>">
      </label>
    <?php elseif ($type === 'textarea' || $type === 'html'): ?>
      <label><?= e(t($label)) ?><textarea name="<?= e($name) ?>" rows="5"><?= e($val($name)) ?></textarea></label>
    <?php else: ?>
      <label><?= e(t($label)) ?><input type="<?= $type === 'number' ? 'number' : 'text' ?>" <?= $type === 'number' ? 'step="any"' : '' ?> name="<?= e($name) ?>" value="<?= e($val($name)) ?>"></label>
    <?php endif; ?>
    <?php if ($help !== ''): ?><small class="help"><?= e($help) ?></small><?php endif; ?>
  <?php endforeach; ?>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
    <?php if ($backUrl): ?><a class="btn btn-ghost" href="<?= e($backUrl) ?>"><?= e(t('common.cancel')) ?></a><?php endif; ?>
  </div>
</form>
<?php if (!empty($issueArticles)): ?>
  <div class="card">
    <h2 class="h4"><?= e(t('admin.issue_articles')) ?></h2>
    <ul class="file-list">
      <?php foreach ($issueArticles as $a): ?>
        <li><a href="<?= e(url('/submission/' . $a['id'])) ?>">№<?= (int)$a['id'] ?> — <?= e(excerpt($a['title'], 90)) ?></a> <?= $a['pages'] ? '<small>' . e($a['pages']) . '</small>' : '' ?> <?= Workflow::badge($a['status']) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
