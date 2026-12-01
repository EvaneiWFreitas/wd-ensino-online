<?php $statusClass = ['aberta' => 'warning', 'respondida' => 'success']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Perguntas enviadas pelos alunos.</p></div></div>
<?php foreach ($perguntas as $p): ?>
<div class="card p-4 mb-3">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2"><h5 class="fw-bold mb-1"><?= e($p['assunto']) ?></h5><span class="badge bg-<?= e($statusClass[$p['status']] ?? 'secondary') ?>"><?= e($p['status']) ?></span></div>
  <div class="small text-muted mb-3"><i class="bi bi-person"></i> <?= e($p['aluno']) ?> <span class="mx-2">·</span><i class="bi bi-journal-code"></i> <?= e($p['curso']) ?> <span class="mx-2">·</span><i class="bi bi-clock"></i> <?= e(brDate($p['created_at'] ?? null, true)) ?></div>
  <p class="mb-3"><?= nl2br(e($p['mensagem'])) ?></p>
  <?php if (!empty($p['resposta'])): ?><div class="alert alert-light border mb-3"><strong class="small d-block mb-1">Resposta:</strong><span class="small"><?= nl2br(e($p['resposta'])) ?></span></div><?php endif; ?>
  <?php if (($p['status'] ?? '') === 'aberta'): ?>
  <form method="post" action="<?= e(url('professor/duvidas/' . $p['id'] . '/responder')) ?>"><?= csrf_field() ?>
    <div class="mb-2"><label class="form-label small fw-semibold">Sua resposta</label><textarea class="form-control" name="resposta" rows="3" required><?= e(old('resposta')) ?></textarea></div>
    <button class="btn btn-sm btn-primary"><i class="bi bi-send"></i> Responder</button>
  </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$perguntas): ?><div class="card p-4 text-center text-muted">Nenhuma dúvida enviada.</div><?php endif; ?>
