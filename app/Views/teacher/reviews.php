<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Avaliações e moderação de comentários dos seus cursos.</p></div></div>
<div class="card mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Aluno</th><th>Curso</th><th>Nota</th><th>Comentário</th><th>Data</th></tr></thead><tbody>
<?php foreach ($avaliacoes as $a): ?>
<tr><td class="small fw-semibold"><?= e($a['aluno']) ?></td><td class="small"><?= e($a['curso']) ?></td><td class="text-nowrap"><?php for ($i = 0; $i < (int) $a['nota']; $i++): ?><i class="bi bi-star-fill text-warning"></i><?php endfor; ?> <span class="small text-muted"><?= (int) $a['nota'] ?>/5</span></td><td class="small"><?= e(mb_strimwidth((string) ($a['comentario'] ?? '-'), 0, 160, '...')) ?></td><td class="small text-muted"><?= e(brDate($a['created_at'] ?? null)) ?></td></tr>
<?php endforeach; ?>
<?php if (!$avaliacoes): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhuma avaliação recebida.</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php $commentColors = ['pendente' => 'warning', 'aprovado' => 'success', 'rejeitado' => 'danger']; ?>
<div class="card"><div class="card-header fw-bold">Moderação de comentários</div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Aluno</th><th>Curso / Aula</th><th>Comentário</th><th>Status</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach ($comentarios ?? [] as $cm): $st = (string) ($cm['status'] ?? 'pendente'); ?>
<tr><td class="small fw-semibold"><?= e($cm['usuario'] ?? '-') ?></td><td class="small"><?= e($cm['curso'] ?? '-') ?><?php if (!empty($cm['aula'])): ?><br><span class="text-muted"><?= e($cm['aula']) ?></span><?php endif; ?></td><td class="small"><?= e(mb_strimwidth((string) ($cm['conteudo'] ?? ''), 0, 140, '...')) ?></td><td><span class="badge bg-<?= e($commentColors[$st] ?? 'secondary') ?>"><?= e($st) ?></span></td>
<td class="text-end text-nowrap">
<form class="d-inline" method="post" action="<?= e(url('professor/comentarios/' . (int) $cm['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="aprovado"><button class="btn btn-sm btn-outline-success" title="Aprovar"><i class="bi bi-check2"></i></button></form>
<form class="d-inline" method="post" action="<?= e(url('professor/comentarios/' . (int) $cm['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="rejeitado"><button class="btn btn-sm btn-outline-danger" title="Rejeitar"><i class="bi bi-x-lg"></i></button></form>
</td></tr>
<?php endforeach; ?>
<?php if (empty($comentarios)): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum comentário para moderar.</td></tr><?php endif; ?>
</tbody></table></div></div>
