<?php
$grouped = [];
foreach ($permissoes as $perm) {
    $grouped[(string) ($perm['modulo'] ?? 'geral')][] = $perm;
}
$assigned = $atribuidas ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
    <p class="text-muted small mb-0"><?= e($user['email'] ?? '') ?> · Perfil: <strong><?= e($user['perfil_nome'] ?? '-') ?></strong></p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= e(url('admin/usuarios')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>
<div class="card p-4">
  <form method="post" action="<?= e(url('admin/permissoes/' . (int) $user['id'])) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
      <?php foreach ($grouped as $modulo => $items): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card h-100 border">
            <div class="card-header fw-bold small text-uppercase"><?= e($modulo) ?></div>
            <div class="card-body">
              <?php foreach ($items as $perm): $checked = in_array((string) $perm['slug'], $assigned, true); ?>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" name="permissoes[]" value="<?= (int) $perm['id'] ?>" id="perm<?= (int) $perm['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                  <label class="form-check-label small" for="perm<?= (int) $perm['id'] ?>">
                    <?= e($perm['nome']) ?><br><code class="text-muted"><?= e($perm['slug']) ?></code>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="mt-4 d-flex gap-2">
      <button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar permissões</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('admin/usuarios')) ?>">Cancelar</a>
    </div>
  </form>
</div>
