<?php $statusClass = ['ativa' => 'success', 'concluida' => 'primary', 'cancelada' => 'danger', 'pendente' => 'warning']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Alunos matriculados nos seus cursos.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Aluno</th><th>E-mail</th><th>Curso</th><th>Status</th><th>Início</th><th>Fim</th></tr></thead><tbody>
<?php foreach ($alunos as $aluno): ?>
<tr><td class="small fw-semibold"><?= e($aluno['nome']) ?></td><td class="small"><?= e($aluno['email']) ?></td><td class="small"><?= e($aluno['curso']) ?></td><td><span class="badge bg-<?= e($statusClass[$aluno['status']] ?? 'secondary') ?>"><?= e($aluno['status']) ?></span></td><td class="small text-muted"><?= e(brDate($aluno['data_inicio'] ?? null)) ?></td><td class="small text-muted"><?= e(brDate($aluno['data_fim'] ?? null)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$alunos): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum aluno encontrado.</td></tr><?php endif; ?>
</tbody></table></div></div>
