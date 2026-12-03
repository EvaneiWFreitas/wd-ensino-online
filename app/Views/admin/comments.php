<?php
$statusColors = ['pendente' => 'warning', 'aprovado' => 'success', 'rejeitado' => 'danger'];
$filters = ['pendente' => 'Pendentes', 'aprovado' => 'Publicados', 'rejeitado' => 'Rejeitados', 'todos' => 'Todos'];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
    <p class="text-muted small mb-0">Aprove ou rejeite o que aparece no site para os alunos.</p>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
  <?php foreach ($filters as $key => $label): ?>
    <a class="btn btn-sm <?= $status === $key ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/comentarios?status=' . $key)) ?>">
      <?= e($label) ?>
      <?php if ($key !== 'todos'): ?><span class="badge bg-light text-dark ms-1"><?= (int) ($counts[$key] ?? 0) ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card mb-4">
  <div class="card-header fw-bold"><i class="bi bi-star me-2"></i> Opiniões sobre cursos</div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Aluno</th><th>Curso</th><th>Opinião</th><th>Nota</th><th>Status</th><th>Data</th><th class="text-end">Ações</th></tr></thead>
      <tbody>
      <?php foreach ($opinioes as $op): $st = (string) ($op['status'] ?? 'pendente'); ?>
        <tr>
          <td class="small fw-semibold"><?= e($op['aluno']) ?></td>
          <td class="small"><?= e($op['curso']) ?></td>
          <td class="small text-muted" style="max-width:320px"><?= e(mb_strimwidth((string) ($op['comentario'] ?? ''), 0, 180, '...')) ?></td>
          <td class="text-nowrap small"><?= (int) $op['nota'] ?>/5 <i class="bi bi-star-fill text-warning"></i></td>
          <td><span class="badge bg-<?= e($statusColors[$st] ?? 'secondary') ?>"><?= e($st) ?></span></td>
          <td class="small text-muted text-nowrap"><?= e(brDate($op['created_at'] ?? null)) ?></td>
          <td class="text-end text-nowrap">
            <form class="d-inline" method="post" action="<?= e(url('admin/comentarios/opiniao/' . (int) $op['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="aprovado"><button class="btn btn-sm btn-outline-success" title="Publicar"><i class="bi bi-check2"></i></button></form>
            <form class="d-inline" method="post" action="<?= e(url('admin/comentarios/opiniao/' . (int) $op['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="rejeitado"><button class="btn btn-sm btn-outline-danger" title="Rejeitar"><i class="bi bi-x-lg"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$opinioes): ?><tr><td colspan="7" class="text-center text-muted py-4">Nenhuma opinião neste filtro.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header fw-bold"><i class="bi bi-chat-dots me-2"></i> Comentários nas aulas</div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Aluno</th><th>Curso / Aula</th><th>Comentário</th><th>Status</th><th>Data</th><th class="text-end">Ações</th></tr></thead>
      <tbody>
      <?php foreach ($comentarios as $cm): $st = (string) ($cm['status'] ?? 'pendente'); ?>
        <tr>
          <td class="small fw-semibold"><?= e($cm['usuario']) ?></td>
          <td class="small"><?= e($cm['curso']) ?><?php if (!empty($cm['aula'])): ?><br><span class="text-muted"><?= e($cm['aula']) ?></span><?php endif; ?></td>
          <td class="small text-muted" style="max-width:320px"><?= e(mb_strimwidth((string) ($cm['conteudo'] ?? ''), 0, 180, '...')) ?></td>
          <td><span class="badge bg-<?= e($statusColors[$st] ?? 'secondary') ?>"><?= e($st) ?></span></td>
          <td class="small text-muted text-nowrap"><?= e(brDate($cm['created_at'] ?? null)) ?></td>
          <td class="text-end text-nowrap">
            <form class="d-inline" method="post" action="<?= e(url('admin/comentarios/aula/' . (int) $cm['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="aprovado"><button class="btn btn-sm btn-outline-success" title="Publicar"><i class="bi bi-check2"></i></button></form>
            <form class="d-inline" method="post" action="<?= e(url('admin/comentarios/aula/' . (int) $cm['id'] . '/moderar')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="rejeitado"><button class="btn btn-sm btn-outline-danger" title="Rejeitar"><i class="bi bi-x-lg"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$comentarios): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum comentário neste filtro.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
