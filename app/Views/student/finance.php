<?php
$badge = static function (string $status): string {
    $classes = [
        'aprovado' => 'success', 'pago' => 'success', 'ativa' => 'success',
        'pendente' => 'warning', 'cartao' => 'info', 'cancelada' => 'secondary',
        'recusado' => 'danger', 'cancelado' => 'danger', 'suspensa' => 'warning',
        'reembolsado' => 'info', 'expirada' => 'dark',
    ];
    return '<span class="badge bg-' . e($classes[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
};
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Histórico de pagamentos e assinaturas</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno/cursos')) ?>"><i class="bi bi-journal-bookmark"></i> Meus cursos</a></div>
<div class="row g-4 mb-4"><div class="col-md-6"><div class="card metric-card p-3"><i class="bi bi-cash-stack metric-icon text-success"></i><div class="small text-muted">Total aprovado</div><div class="metric-value mt-2"><?= e(money(array_sum(array_map(static fn($p) => (float) $p['valor'], array_filter($pagamentos, static fn($p) => ($p['status'] ?? '') === 'aprovado'))))) ?></div></div></div><div class="col-md-6"><div class="card metric-card p-3"><i class="bi bi-hourglass-split metric-icon text-warning"></i><div class="small text-muted">Pagamentos pendentes</div><div class="metric-value mt-2"><?= e((string) count(array_filter($pagamentos, static fn($p) => ($p['status'] ?? '') === 'pendente'))) ?></div></div></div></div>
<div class="card p-4 mb-4"><h5 class="fw-bold">Pagamentos</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
  <thead><tr><th>Pedido</th><th>Data</th><th>Gateway</th><th>Método</th><th>Valor</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($pagamentos as $pagamento): ?>
    <tr><td><code><?= e($pagamento['pedido_codigo'] ?? '-') ?></code></td><td><?= e(brDate($pagamento['paid_at'] ?? $pagamento['created_at'] ?? null, true)) ?></td><td><?= e(ucfirst((string) ($pagamento['gateway'] ?? '-'))) ?></td><td><?= e($pagamento['metodo'] ?? '-') ?></td><td class="fw-semibold"><?= e(money((float) ($pagamento['valor'] ?? 0))) ?></td><td><?= $badge((string) ($pagamento['status'] ?? '')) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$pagamentos): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum pagamento encontrado.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<div class="card p-4"><h5 class="fw-bold">Assinaturas</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
  <thead><tr><th>Plano</th><th>Início</th><th>Vencimento</th><th>Próxima cobrança</th><th>Renovação</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($assinaturas as $assinatura): ?>
    <tr><td><strong><?= e($assinatura['plano_nome'] ?? '-') ?></strong></td><td><?= e(brDate($assinatura['data_inicio'] ?? null)) ?></td><td><?= e(brDate($assinatura['data_fim'] ?? null)) ?></td><td><?= e(brDate($assinatura['proxima_cobranca'] ?? null)) ?></td><td><?= !empty($assinatura['renovacao_automatica']) ? 'Automática' : 'Manual' ?></td><td><?= $badge((string) ($assinatura['status'] ?? '')) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$assinaturas): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma assinatura encontrada.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
