<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Conclusão dos alunos por curso.</p></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Curso</th><th>Alunos</th><th>Concluídas</th><th style="width:35%">Progresso</th></tr></thead><tbody>
<?php foreach ($cursos as $curso): $total = (int) ($curso['alunos'] ?? 0); $done = (int) ($curso['concluidas'] ?? 0); $percent = $total > 0 ? (int) round($done / $total * 100) : 0; ?>
<tr><td class="small fw-semibold"><?= e($curso['nome']) ?></td><td class="small"><?= $total ?></td><td class="small"><?= $done ?></td><td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-success" role="progressbar" style="width:<?= $percent ?>%" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div></div><small class="text-muted"><?= $percent ?>%</small></div></td></tr>
<?php endforeach; ?>
<?php if (!$cursos): ?><tr><td colspan="4" class="text-center text-muted py-4">Nenhum curso encontrado.</td></tr><?php endif; ?>
</tbody></table></div></div>
