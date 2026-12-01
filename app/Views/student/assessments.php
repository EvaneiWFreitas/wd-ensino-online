<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Avaliações disponíveis e resultados</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno')) ?>"><i class="bi bi-speedometer2"></i> Painel</a></div>
<div class="card p-4 mb-4"><h5 class="fw-bold">Avaliações disponíveis</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
  <thead><tr><th>Avaliação</th><th>Curso</th><th>Tempo limite</th><th>Nota mínima</th><th>Tentativas</th><th class="text-end">Ação</th></tr></thead>
  <tbody>
  <?php foreach ($avaliacoes as $avaliacao): ?>
    <tr>
      <td><strong><?= e($avaliacao['titulo']) ?></strong><?php if ($avaliacao['descricao']): ?><br><small class="text-muted"><?= e(mb_strimwidth((string) $avaliacao['descricao'], 0, 90, '...')) ?></small><?php endif; ?></td>
      <td><a class="text-decoration-none" href="<?= e(url('curso/' . $avaliacao['slug'])) ?>"><?= e($avaliacao['curso']) ?></a></td>
      <td><?= (int) ($avaliacao['tempo_limite_minutos'] ?? 0) > 0 ? (int) $avaliacao['tempo_limite_minutos'] . ' min' : 'Sem limite' ?></td>
      <td><?= e(number_format((float) ($avaliacao['nota_minima'] ?? 0), 2, ',', '.')) ?></td>
      <td><?= (int) ($avaliacao['tentativas'] ?? 0) ?></td>
      <td class="text-end"><a class="btn btn-sm btn-primary" href="<?= e(url('aluno/avaliacoes/' . (int) $avaliacao['id'] . '/fazer')) ?>"><i class="bi bi-pencil-square"></i> Fazer avaliação</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$avaliacoes): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma avaliação disponível.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<div class="card p-4"><h5 class="fw-bold">Resultados</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
  <thead><tr><th>Avaliação</th><th>Tentativa</th><th>Nota</th><th>Status</th><th>Finalizado em</th></tr></thead>
  <tbody>
  <?php foreach ($resultados as $resultado): ?>
    <tr>
      <td><?= e($resultado['titulo']) ?></td>
      <td>#<?= (int) ($resultado['tentativa'] ?? 0) ?></td>
      <td class="fw-bold"><?= e(number_format((float) ($resultado['nota'] ?? 0), 2, ',', '.')) ?></td>
      <td><span class="badge bg-<?= !empty($resultado['aprovado']) ? 'success' : 'danger' ?>"><?= !empty($resultado['aprovado']) ? 'Aprovado' : 'Reprovado' ?></span></td>
      <td><?= e(brDate($resultado['finalizado_em'] ?? $resultado['created_at'] ?? null, true)) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$resultados): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum resultado registrado.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
