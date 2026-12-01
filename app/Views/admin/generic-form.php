<?php $key = (string) $params['entity']; $errors = $_SESSION['errors'] ?? []; unset($_SESSION['errors']); ?>
<div class="d-flex justify-content-between mb-4"><h1 class="h3 fw-bold"><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('admin/' . $key)) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card p-4"><form method="post" enctype="multipart/form-data" action="<?= e($row ? url('admin/' . $key . '/' . $row['id']) : url('admin/' . $key)) ?>"><?= csrf_field() ?>
<div class="row g-3">
<?php foreach ($config['fields'] as $field): $type = $config['types'][$field] ?? 'text'; $value = $row[$field] ?? ''; ?>
  <div class="col-md-<?= in_array($type, ['textarea', 'file'], true) ? '12' : '6' ?>">
    <label class="form-label"><?= e(ucwords(str_replace('_', ' ', $field))) ?></label>
    <?php if ($type === 'textarea'): ?><textarea class="form-control" name="<?= e($field) ?>" rows="4"><?= e($value) ?></textarea>
    <?php elseif ($type === 'select'): ?><select class="form-select" name="<?= e($field) ?>"><?php foreach ($config['options'][$field] ?? [] as $optValue => $label): ?><option value="<?= e((string) $optValue) ?>" <?= (string) $value === (string) $optValue ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
    <?php elseif ($type === 'checkbox'): ?><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="<?= e($field) ?>" value="1" <?= (int) $value === 1 ? 'checked' : '' ?>></div>
    <?php elseif ($type === 'file'): ?><input class="form-control" type="file" name="<?= e($field) ?>"><?php if ($value): ?><small class="text-muted">Atual: <?= e(basename((string) $value)) ?></small><?php endif; ?>
    <?php elseif ($type === 'password'): ?><input class="form-control" type="password" name="<?= e($field) ?>" <?= !$row ? 'required' : '' ?> autocomplete="new-password"><small class="text-muted"><?= $row ? 'Deixe em branco para manter a senha atual.' : 'Mínimo de 8 caracteres.' ?></small>
    <?php else: ?><input class="form-control" type="<?= e($type === 'number' ? 'number' : ($type === 'date' ? 'date' : ($type === 'datetime-local' ? 'datetime-local' : 'text'))) ?>" step="<?= $type === 'number' && in_array($field, ['preco', 'valor', 'valor_minimo'], true) ? '0.01' : '1' ?>" name="<?= e($field) ?>" value="<?= e(str_replace(' ', 'T', (string) $value)) ?>" <?= $field === 'slug' && $row ? 'placeholder="Deixe em branco para manter"' : '' ?>>
    <?php endif; ?>
    <?php if (!empty($errors[$field])): ?><div class="small text-danger"><?= e($errors[$field]) ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar</button> <a class="btn btn-outline-secondary" href="<?= e(url('admin/' . $key)) ?>">Cancelar</a></div>
</form></div>
