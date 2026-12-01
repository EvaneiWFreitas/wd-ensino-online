<?php $statusColors = ['pendente' => 'warning', 'aprovado' => 'success', 'recusado' => 'danger', 'reembolsado' => 'dark', 'cancelado' => 'secondary']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Aprovação, recusa e reembolso de pagamentos.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Pedido</th><th>Aluno</th><th>Valor</th><th>Método</th><th>Status</th><th>Pago em</th><th>Criado em</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach ($pagamentos as $p): $status = (string) ($p['status'] ?? ''); ?>
<tr><td><strong><?= e($p['pedido_codigo'] ?? '-') ?></strong></td><td class="small"><?= e($p['aluno'] ?? '-') ?></td><td class="small fw-semibold"><?= e(money((float) ($p['valor'] ?? 0))) ?></td><td class="small"><?= e($p['metodo'] ?? $p['gateway'] ?? '-') ?></td><td><span class="badge bg-<?= e($statusColors[$status] ?? 'secondary') ?>"><?= e($status ?: '-') ?></span></td><td class="small"><?= e(brDate($p['paid_at'] ?? null, true)) ?></td><td class="small"><?= e(brDate($p['created_at'] ?? null, true)) ?></td>
<td class="text-end text-nowrap"><?php if ($status === 'pendente'): ?>
<form class="d-inline" method="post" action="<?= e(url('admin/pagamentos/' . $p['id'] . '/aprovar')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success" title="Aprovar"><i class="bi bi-check2"></i></button></form>
<form class="d-inline-flex gap-1" method="post" action="<?= e(url('admin/pagamentos/' . $p['id'] . '/recusar')) ?>"><?= csrf_field() ?><select class="form-select form-select-sm w-auto" name="status"><option value="recusado">Recusado</option><option value="cancelado">Cancelado</option></select><button class="btn btn-sm btn-outline-danger" title="Recusar"><i class="bi bi-x-lg"></i></button></form>
<?php elseif ($status === 'aprovado'): ?>
<form class="d-inline" method="post" action="<?= e(url('admin/pagamentos/' . $p['id'] . '/reembolsar')) ?>" data-confirm="Reembolsar este pagamento? As matrículas serão revogadas."><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> Reembolsar</button></form>
<?php else: ?><span class="text-muted small">—</span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$pagamentos): ?><tr><td colspan="8" class="text-center text-muted py-4">Nenhum pagamento encontrado.</td></tr><?php endif; ?>
</tbody></table></div></div>
