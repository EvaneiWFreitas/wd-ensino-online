<?php
$nota = number_format((float) ($resultado['nota'] ?? 0), 2, ',', '.');
$detalhes = is_array($resultado['detalhes'] ?? null) ? $resultado['detalhes'] : [];
$acertos = (int) ($resultado['acerto'] ?? count(array_filter($detalhes, static fn($item) => !empty($item['correta']))));
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Confira o resultado da sua avaliação</p></div><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('aluno/avaliacoes')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card p-5 text-center mb-4">
  <div class="display-4 text-<?= !empty($resultado['aprovado']) ? 'success' : 'danger' ?> mb-3"><i class="bi <?= !empty($resultado['aprovado']) ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i></div>
  <h2 class="fw-bold"><?= !empty($resultado['aprovado']) ? 'Aprovado' : 'Não aprovado' ?></h2>
  <p class="text-muted"><?= e($resultado['message'] ?? '') ?></p>
  <div class="row justify-content-center g-4 mt-4">
    <div class="col-6 col-md-3"><div class="small text-muted">Nota</div><div class="h3 fw-bold text-primary mb-0"><?= e($nota) ?></div></div>
    <div class="col-6 col-md-3"><div class="small text-muted">Acertos</div><div class="h3 fw-bold mb-0"><?= e((string) $acertos) ?>/<?= count($detalhes) ?></div></div>
    <div class="col-6 col-md-3"><div class="small text-muted">Situação</div><div class="h5 fw-bold mt-2"><span class="badge bg-<?= !empty($resultado['aprovado']) ? 'success' : 'danger' ?>"><?= !empty($resultado['aprovado']) ? 'Aprovado' : 'Reprovado' ?></span></div></div>
  </div>
  <a class="btn btn-primary mt-4" href="<?= e(url('aluno/avaliacoes')) ?>"><i class="bi bi-list-check"></i> Ver avaliações</a>
</div>
<?php if ($detalhes): ?><div class="card p-4"><h5 class="fw-bold">Detalhes por questão</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0"><thead><tr><th>Questão</th><th>Nota</th><th>Resultado</th></tr></thead><tbody>
<?php foreach ($detalhes as $detalhe): ?>
  <tr><td><?= e($detalhe['enunciado'] ?? '-') ?></td><td><?= e(number_format((float) ($detalhe['nota'] ?? 0), 2, ',', '.')) ?></td><td><?php if (($detalhe['correta'] ?? null) === null): ?><span class="badge bg-secondary">A corrigir</span><?php elseif (!empty($detalhe['correta'])): ?><span class="badge bg-success">Correta</span><?php else: ?><span class="badge bg-danger">Incorreta</span><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div><?php endif; ?>
