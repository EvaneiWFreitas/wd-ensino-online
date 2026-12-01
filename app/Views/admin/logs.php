<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Registro de ações realizadas na plataforma.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Usuário</th><th>Ação</th><th>Módulo</th><th>Detalhes</th><th>Criado em</th></tr></thead><tbody>
<?php foreach ($logs as $l): $detalhes = (string) ($l['detalhes'] ?? ''); $resumo = mb_strlen($detalhes) > 120 ? mb_substr($detalhes, 0, 120) . '…' : $detalhes; ?>
<tr><td class="small"><?= e($l['usuario_nome'] ?? 'Sistema') ?></td><td class="small fw-semibold"><?= e($l['acao'] ?? '-') ?></td><td class="small"><span class="badge bg-light text-dark border"><?= e($l['modulo'] ?? '-') ?></span></td><td class="small text-muted" title="<?= e($detalhes) ?>"><?= e($resumo ?: '-') ?></td><td class="small"><?= e(brDate($l['created_at'] ?? null, true)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum registro encontrado.</td></tr><?php endif; ?>
</tbody></table></div><div class="p-3 small text-muted border-top">Página <?= (int) $page ?> — exibindo até 100 registros mais recentes.</div></div>
