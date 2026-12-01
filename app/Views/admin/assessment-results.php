<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Desempenho dos alunos nas avaliações.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/avaliacoes')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Avaliação</th><th>Aluno</th><th>Nota</th><th>Acerto</th><th>Situação</th><th>Finalizado em</th></tr></thead><tbody>
<?php foreach ($resultados as $r): ?>
<tr><td><strong><?= e($r['titulo'] ?? '-') ?></strong></td><td class="small"><?= e($r['aluno'] ?? '-') ?></td><td class="small fw-semibold"><?= e(number_format((float) ($r['nota'] ?? 0), 2, ',', '.')) ?></td><td class="small"><?= isset($r['acerto']) ? e(number_format((float) $r['acerto'], 2, ',', '.')) : '-' ?></td><td><span class="badge bg-<?= !empty($r['aprovado']) ? 'success' : 'danger' ?>"><?= !empty($r['aprovado']) ? 'Aprovado' : 'Reprovado' ?></span></td><td class="small"><?= e(brDate($r['finalizado_em'] ?? null, true)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$resultados): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum resultado encontrado.</td></tr><?php endif; ?>
</tbody></table></div></div>
