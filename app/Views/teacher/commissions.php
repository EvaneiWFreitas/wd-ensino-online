<?php $statusClass = ['pago' => 'success', 'pendente' => 'warning', 'cancelado' => 'danger']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Comissões recebidas pelas vendas dos seus cursos.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Pedido</th><th>Curso</th><th>Valor</th><th>Status</th><th>Criado em</th><th>Pago em</th></tr></thead><tbody>
<?php foreach ($comissoes as $co): ?>
<tr><td class="small fw-semibold">#<?= e($co['pedido']) ?></td><td class="small"><?= e($co['curso']) ?></td><td class="small"><?= e(money((float) $co['valor'])) ?></td><td><span class="badge bg-<?= e($statusClass[$co['status']] ?? 'secondary') ?>"><?= e($co['status']) ?></span></td><td class="small text-muted"><?= e(brDate($co['created_at'] ?? null, true)) ?></td><td class="small text-muted"><?= e(brDate($co['pago_em'] ?? null, true)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$comissoes): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma comissão encontrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
