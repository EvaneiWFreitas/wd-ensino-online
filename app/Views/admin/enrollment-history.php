<?php $statusColors = ['ativa' => 'success', 'suspensa' => 'warning', 'cancelada' => 'danger', 'concluida' => 'primary', 'pendente' => 'secondary', 'expirada' => 'dark']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Todas as matrículas deste aluno.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/matriculas')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Curso</th><th>Status</th><th>Início</th><th>Fim</th><th>Criado em</th></tr></thead><tbody>
<?php foreach ($matriculas as $m): $status = (string) ($m['status'] ?? ''); ?>
<tr><td><strong><?= e($m['curso'] ?? '-') ?></strong></td><td><span class="badge bg-<?= e($statusColors[$status] ?? 'secondary') ?>"><?= e($status ?: '-') ?></span></td><td class="small"><?= e(brDate($m['data_inicio'] ?? null)) ?></td><td class="small"><?= e(brDate($m['data_fim'] ?? null)) ?></td><td class="small"><?= e(brDate($m['created_at'] ?? null, true)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$matriculas): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhuma matrícula encontrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
