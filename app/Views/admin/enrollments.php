<?php
$statusOptions = ['ativa' => 'Ativa', 'suspensa' => 'Suspensa', 'cancelada' => 'Cancelada', 'concluida' => 'Concluída'];
$statusColors = ['ativa' => 'success', 'suspensa' => 'warning', 'cancelada' => 'danger', 'concluida' => 'primary'];
$selectedAlunos = array_map('intval', (array) old('alunos', []));
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Matricule alunos e acompanhe o andamento dos cursos.</p></div></div>
<div class="row g-3 mb-4">
  <div class="col-lg-6"><div class="card p-4"><h5 class="fw-bold mb-3">Nova matrícula</h5><form method="post" action="<?= e(url('admin/matriculas')) ?>"><?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Aluno *</label><select class="form-select" name="aluno_id" required><option value="">— Selecione —</option><?php foreach ($alunos as $aluno): ?><option value="<?= (int) $aluno['id'] ?>" <?= (string) old('aluno_id', '') === (string) $aluno['id'] ? 'selected' : '' ?>><?= e($aluno['nome']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label">Curso *</label><select class="form-select" name="curso_id" required><option value="">— Selecione —</option><?php foreach ($cursos as $curso): ?><option value="<?= (int) $curso['id'] ?>" <?= (string) old('curso_id', '') === (string) $curso['id'] ? 'selected' : '' ?>><?= e($curso['nome']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="form-label">Dias de acesso (0 = sem prazo)</label><input class="form-control" type="number" min="0" name="dias" value="<?= e(old('dias', 30)) ?>"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary"><i class="bi bi-person-plus"></i> Matricular</button></div>
  </form></div></div>
  <div class="col-lg-6"><div class="card p-4"><h5 class="fw-bold mb-3">Matrícula em lote</h5><form method="post" action="<?= e(url('admin/matriculas/lote')) ?>"><?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Alunos *</label><select class="form-select" name="alunos[]" multiple size="5" required><?php foreach ($alunos as $aluno): ?><option value="<?= (int) $aluno['id'] ?>" <?= in_array((int) $aluno['id'], $selectedAlunos, true) ? 'selected' : '' ?>><?= e($aluno['nome']) ?></option><?php endforeach; ?></select><small class="text-muted">Use Ctrl ou Shift para selecionar vários.</small></div>
      <div class="col-md-6"><label class="form-label">Curso *</label><select class="form-select" name="curso_id" required><option value="">— Selecione —</option><?php foreach ($cursos as $curso): ?><option value="<?= (int) $curso['id'] ?>" <?= (string) old('curso_id', '') === (string) $curso['id'] ? 'selected' : '' ?>><?= e($curso['nome']) ?></option><?php endforeach; ?></select><label class="form-label mt-3">Dias de acesso</label><input class="form-control" type="number" min="0" name="dias" value="<?= e(old('dias', 30)) ?>"></div>
    </div>
    <div class="mt-3"><button class="btn btn-outline-primary"><i class="bi bi-people"></i> Matricular selecionados</button></div>
  </form></div></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Aluno</th><th>Curso</th><th>Status</th><th>Início</th><th>Fim</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach ($matriculas as $m): $status = (string) ($m['status'] ?? ''); ?>
<tr><td><strong><?= e($m['aluno'] ?? '-') ?></strong></td><td class="small"><?= e($m['curso'] ?? '-') ?></td><td><span class="badge bg-<?= e($statusColors[$status] ?? 'secondary') ?>"><?= e($status ?: '-') ?></span></td><td class="small"><?= e(brDate($m['data_inicio'] ?? null)) ?></td><td class="small"><?= e(brDate($m['data_fim'] ?? null)) ?></td>
<td class="text-end text-nowrap"><form class="d-inline-flex gap-1" method="post" action="<?= e(url('admin/matriculas/' . $m['id'] . '/status')) ?>"><?= csrf_field() ?><select class="form-select form-select-sm w-auto" name="status"><?php foreach ($statusOptions as $value => $label): ?><option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary" title="Alterar status"><i class="bi bi-check2"></i></button></form>
<?php if (!empty($m['aluno_id'])): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/matriculas/aluno/' . $m['aluno_id'])) ?>" title="Histórico"><i class="bi bi-clock-history"></i></a><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$matriculas): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma matrícula encontrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
