<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Avaliações dos seus cursos.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Aluno</th><th>Curso</th><th>Nota</th><th>Comentário</th><th>Data</th></tr></thead><tbody>
<?php foreach ($avaliacoes as $a): ?>
<tr><td class="small fw-semibold"><?= e($a['aluno']) ?></td><td class="small"><?= e($a['curso']) ?></td><td class="text-nowrap"><?php for ($i = 0; $i < (int) $a['nota']; $i++): ?><i class="bi bi-star-fill text-warning"></i><?php endfor; ?> <span class="small text-muted"><?= (int) $a['nota'] ?>/5</span></td><td class="small"><?= e(mb_strimwidth((string) ($a['comentario'] ?? '-'), 0, 160, '...')) ?></td><td class="small text-muted"><?= e(brDate($a['created_at'] ?? null)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$avaliacoes): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhuma avaliação recebida.</td></tr><?php endif; ?>
</tbody></table></div></div>
