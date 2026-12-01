<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Parâmetros gerais da plataforma.</p></div></div>
<div class="card p-4"><form method="post" action="<?= e(url('admin/configuracoes')) ?>"><?= csrf_field() ?>
<?php foreach ($settings as $grupo => $rows): ?>
<div class="card mb-4"><div class="card-header fw-bold"><?= e(ucwords(str_replace('_', ' ', (string) $grupo))) ?></div><div class="card-body"><div class="row g-3">
<?php foreach ($rows as $row): $key = (string) $row['chave']; $valor = (string) old($key, $row['valor'] ?? ''); $lower = strtolower($key); $secret = str_contains($lower, 'pass') || str_contains($lower, 'token') || str_contains($lower, 'secret'); $texto = str_contains($lower, 'texto'); ?>
<div class="col-md-<?= $texto ? '12' : '6' ?>"><label class="form-label small"><?= e(ucwords(str_replace('_', ' ', $key))) ?></label>
<?php if ($texto): ?><textarea class="form-control" name="<?= e($key) ?>" rows="4"><?= e($valor) ?></textarea>
<?php elseif ($secret): ?><input class="form-control" type="password" name="<?= e($key) ?>" value="<?= e($valor) ?>" autocomplete="new-password">
<?php else: ?><input class="form-control" type="text" name="<?= e($key) ?>" value="<?= e($valor) ?>"><?php endif; ?>
</div>
<?php endforeach; ?>
</div></div></div>
<?php endforeach; ?>
<button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar configurações</button>
</form></div>
