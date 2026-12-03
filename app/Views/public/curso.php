<?php
$preco = $curso['gratuito'] ? 'Grátis' : ($curso['preco_promocional'] !== null ? money((float) $curso['preco_promocional']) : money((float) $curso['preco']));
$img = !empty($curso['imagem']) ? asset($curso['imagem']) : asset('img/course-placeholder.svg');
?>
<div class="container py-5">
  <nav class="small mb-3"><a href="<?= e(url('')) ?>">Início</a> / <a href="<?= e(url('categoria/' . ($curso['categoria_slug'] ?? slugify((string) ($curso['categoria_nome'] ?? 'geral'))))) ?>"><?= e($curso['categoria_nome'] ?? 'Geral') ?></a> / <?= e($curso['nome']) ?></nav>
  <div class="row g-5">
    <div class="col-lg-8">
      <img src="<?= e($img) ?>" class="img-fluid rounded-4 w-100 shadow-sm" alt="<?= e($curso['nome']) ?>" style="max-height:380px;object-fit:cover">
      <h1 class="section-title mt-4"><?= e($curso['nome']) ?></h1>
      <div class="d-flex flex-wrap gap-3 text-muted small mb-4"><span><i class="bi bi-person"></i> <?= e($curso['professor_nome'] ?? 'A definir') ?></span><span><i class="bi bi-clock"></i> <?= (int) $curso['carga_horaria'] ?> horas</span><span><i class="bi bi-bar-chart"></i> <?= e(ucfirst((string) $curso['nivel'])) ?></span><span><i class="bi bi-translate"></i> <?= e($curso['idioma']) ?></span><span><i class="bi bi-eye"></i> <?= (int) $curso['visitas'] ?> visualizações</span></div>
      <h5 class="fw-bold">Sobre o curso</h5><div class="text-muted"><?= nl2br(e($curso['descricao'] ?? $curso['resumo'])) ?></div>
      <?php if ($curso['objetivos']): ?><h5 class="fw-bold mt-4">O que você vai aprender</h5><p class="text-muted"><?= nl2br(e($curso['objetivos'])) ?></p><?php endif; ?>
      <?php if ($curso['pre_requisitos']): ?><h5 class="fw-bold mt-4">Pré-requisitos</h5><p class="text-muted"><?= nl2br(e($curso['pre_requisitos'])) ?></p><?php endif; ?>
      <?php if ($curso['publico_alvo']): ?><h5 class="fw-bold mt-4">Público-alvo</h5><p class="text-muted"><?= nl2br(e($curso['publico_alvo'])) ?></p><?php endif; ?>

      <h5 class="fw-bold mt-5">Conteúdo do curso</h5>
      <div class="accordion" id="courseContent">
      <?php foreach ($modulos as $i => $modulo): ?>
        <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mod<?= (int) $modulo['id'] ?>"><strong><?= e($modulo['titulo']) ?></strong><small class="text-muted ms-2"><?= count($modulo['aulas']) ?> aulas</small></button></h2>
        <div id="mod<?= (int) $modulo['id'] ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#courseContent"><div class="accordion-body p-0">
          <ul class="list-group list-group-flush"><?php foreach ($modulo['aulas'] as $aula): ?>
            <li class="list-group-item d-flex justify-content-between"><span><i class="bi bi-play-circle text-primary"></i> <?= e($aula['titulo']) ?> <?php if ($aula['gratuita']): ?><span class="badge bg-success">Grátis</span><?php endif; ?></span><small class="text-muted"><?= gmdate('i:s', (int) $aula['duracao_segundos']) ?></small></li>
          <?php endforeach; ?></ul>
        </div></div></div>
      <?php endforeach; ?>
      <?php if (!$modulos): ?><div class="alert alert-light border">Conteúdo em preparação.</div><?php endif; ?>
      </div>

      <h5 class="fw-bold mt-5">Avaliações</h5>
      <?php if (!empty($matriculado)): ?>
      <form class="card border p-3 mb-3" method="post" action="<?= e(url('aluno/avaliar')) ?>"><?= csrf_field() ?>
        <input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>">
        <div class="row g-2 align-items-end">
          <div class="col-md-3"><label class="form-label small mb-1">Sua nota</label><select class="form-select form-select-sm" name="nota"><?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?>/5</option><?php endfor; ?></select></div>
          <div class="col-md-7"><label class="form-label small mb-1">Comentário (opcional)</label><input class="form-control form-control-sm" name="comentario" placeholder="O que achou do curso?"></div>
          <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Avaliar</button></div>
        </div>
      </form>
      <?php endif; ?>
      <?php foreach ($avaliacoes as $av): ?><div class="card border-0 bg-light mb-2 p-3"><strong><?= e($av['nota']) ?>/5 — <?= e($av['nome']) ?></strong><p class="small text-muted mb-0"><?= e($av['comentario']) ?></p></div><?php endforeach; ?>
      <?php if (!$avaliacoes): ?><p class="text-muted small">Ainda não há avaliações.</p><?php endif; ?>
    </div>
    <div class="col-lg-4">
      <div class="card shadow-sm p-4 sticky-top" style="top:80px">
        <h3 class="fw-bold text-primary"><?= e($preco) ?></h3>
        <?php if ($curso['certificado']): ?><p class="small text-muted"><i class="bi bi-award"></i> Certificado disponível</p><?php endif; ?>
        <?php if (!empty($matriculado)): ?>
          <a class="btn btn-success w-100" href="<?= e(url($primeiraAulaId ? 'aluno/aula/' . $primeiraAulaId : 'aluno/cursos')) ?>"><i class="bi bi-play-circle"></i> Acessar curso</a>
        <?php elseif (hasRole('aluno')): ?>
          <?php if ($curso['gratuito']): ?>
            <form method="post" action="<?= e(url('aluno/matricular/' . $curso['id'])) ?>"><?= csrf_field() ?><button class="btn btn-primary w-100">Matricular-se gratuitamente</button></form>
          <?php else: ?>
            <form method="post" action="<?= e(url('carrinho/adicionar/' . $curso['id'])) ?>"><?= csrf_field() ?><button class="btn btn-primary w-100"><i class="bi bi-cart-plus"></i> Adicionar ao carrinho</button></form>
          <?php endif; ?>
        <?php elseif (isAuthenticated()): ?>
          <div class="alert alert-info small mb-2"><i class="bi bi-info-circle"></i> A matrícula em cursos é exclusiva para contas de aluno.</div>
          <a class="btn btn-outline-secondary w-100" href="<?= e(url(hasRole('professor') ? 'professor' : (hasRole('proprietario') ? 'proprietario' : 'admin'))) ?>">Ir para o painel</a>
        <?php else: ?>
          <a class="btn btn-primary w-100" href="<?= e(url('registrar?curso_id=' . $curso['id'])) ?>"><i class="bi bi-person-plus"></i> <?= $curso['gratuito'] ? 'Matricular-se como aluno' : 'Criar conta para se matricular' ?></a>
          <a class="btn btn-outline-secondary w-100 mt-2" href="<?= e(url('login?curso_id=' . $curso['id'])) ?>">Já tenho conta</a>
          <small class="text-muted d-block text-center mt-2">Crie sua conta de aluno gratuitamente.</small>
        <?php endif; ?>
        <a class="btn btn-outline-secondary w-100 mt-2" href="<?= e(url('certificado/verificar')) ?>">Validar certificado</a>
        <?php if ($curso['professor_nome']): ?><hr><div class="text-center"><img src="<?= e(!empty($curso['professor_foto']) ? asset($curso['professor_foto']) : asset('img/avatar.svg')) ?>" class="rounded-circle" width="56" height="56" alt=""><div class="fw-bold small mt-2"><?= e($curso['professor_nome']) ?></div><small class="text-muted"><?= e(mb_strimwidth((string) $curso['professor_bio'], 0, 90, '...')) ?></small></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
