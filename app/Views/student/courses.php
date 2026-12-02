<?php
$statusClass = ['ativa' => 'primary', 'concluida' => 'success', 'pendente' => 'warning', 'suspensa' => 'danger', 'cancelada' => 'secondary', 'expirada' => 'dark'];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Gerencie seus cursos e descubra novos conteúdos</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno/listas')) ?>"><i class="bi bi-heart"></i> Minhas listas</a></div>
<ul class="nav nav-tabs mb-4" role="tablist">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#minhas" type="button"><i class="bi bi-journal-check"></i> Meus cursos <span class="badge bg-primary rounded-pill"><?= count($minhas) ?></span></button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#disponiveis" type="button"><i class="bi bi-journal-plus"></i> Cursos disponíveis <span class="badge bg-secondary rounded-pill"><?= count($disponiveis) ?></span></button></li>
</ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="minhas">
  <div class="row g-4">
  <?php foreach ($minhas as $curso): $total = max(1, (int) $curso['total_aulas']); $done = min($total, (int) $curso['aulas_concluidas']); $pct = (int) round($done / $total * 100); ?>
    <div class="col-md-6 col-xl-4"><div class="card h-100 shadow-sm">
      <img src="<?= e(!empty($curso['imagem']) ? asset($curso['imagem']) : asset('img/course-placeholder.svg')) ?>" class="card-img-top" alt="" style="height:140px;object-fit:cover">
      <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2"><h5 class="card-title h6 fw-bold mb-1"><?= e($curso['curso_nome']) ?></h5><span class="badge bg-<?= e($statusClass[$curso['status']] ?? 'secondary') ?>"><?= e(ucfirst((string) $curso['status'])) ?></span></div>
        <small class="text-muted mb-3"><?= (int) $curso['carga_horaria'] ?> horas · <?= (int) $done ?>/<?= (int) $total ?> aulas</small>
        <div class="progress mb-3" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
        <div class="d-flex gap-2 mt-auto">
          <?php if (!empty($curso['proxima_aula_id'])): ?>
            <a class="btn btn-sm btn-primary flex-grow-1" href="<?= e(url('aluno/aula/' . (int) $curso['proxima_aula_id'])) ?>"><i class="bi bi-play-fill"></i> Acessar aulas</a>
          <?php endif; ?>
          <a class="btn btn-sm btn-outline-primary" href="<?= e(url('curso/' . $curso['slug'])) ?>"><i class="bi bi-journal-text"></i> Ver curso</a>
        </div>
      </div>
    </div></div>
  <?php endforeach; ?>
  <?php if (!$minhas): ?><div class="col-12"><div class="alert alert-light border">Você ainda não está matriculado em nenhum curso.</div></div><?php endif; ?>
  </div>
</div>
<div class="tab-pane fade" id="disponiveis">
  <div class="row g-4">
  <?php foreach ($disponiveis as $curso): ?>
    <div class="col-md-6 col-xl-4"><div class="card h-100 shadow-sm">
      <img src="<?= e(!empty($curso['imagem']) ? asset($curso['imagem']) : asset('img/course-placeholder.svg')) ?>" class="card-img-top" alt="" style="height:140px;object-fit:cover">
      <div class="card-body d-flex flex-column">
        <h5 class="card-title h6 fw-bold mb-1"><?= e($curso['nome']) ?></h5>
        <small class="text-muted mb-2"><?= e($curso['categoria_nome'] ?? 'Geral') ?> · <?= (int) $curso['carga_horaria'] ?> h</small>
        <div class="fw-bold text-primary mb-3"><?= $curso['gratuito'] ? 'Grátis' : e(money((float) ($curso['preco_promocional'] ?? $curso['preco']))) ?></div>
        <div class="d-flex gap-2 mb-2">
          <?php if ($curso['gratuito']): ?>
            <form method="post" action="<?= e(url('aluno/matricular/' . (int) $curso['id'])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><i class="bi bi-person-plus"></i> Matricular-se</button></form>
          <?php else: ?>
            <form method="post" action="<?= e(url('carrinho/adicionar/' . (int) $curso['id'])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><i class="bi bi-cart-plus"></i> Adicionar ao carrinho</button></form>
          <?php endif; ?>
          <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('curso/' . $curso['slug'])) ?>">Detalhes</a>
        </div>
        <div class="d-flex gap-2 mt-auto">
          <form method="post" action="<?= e(url('aluno/favoritar')) ?>" data-real-action="<?= e(url('aluno/favoritos')) ?>"><?= csrf_field() ?><input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-heart"></i> Favoritar</button></form>
          <form method="post" action="<?= e(url('aluno/desejo')) ?>" data-real-action="<?= e(url('aluno/desejos')) ?>"><?= csrf_field() ?><input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>"><button class="btn btn-sm btn-outline-warning"><i class="bi bi-bookmark-plus"></i> Desejos</button></form>
        </div>
      </div>
    </div></div>
  <?php endforeach; ?>
  <?php if (!$disponiveis): ?><div class="col-12"><div class="alert alert-light border">Não há novos cursos disponíveis no momento.</div></div><?php endif; ?>
  </div>
</div>
</div>
<script>
document.querySelectorAll('[data-real-action]').forEach(function (form) {
  form.addEventListener('submit', function () { form.action = form.dataset.realAction; });
});
</script>
