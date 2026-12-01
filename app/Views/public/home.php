<?php
$banner = ($banners ?? [])[0] ?? null;
$image = static fn($course) => !empty($course['imagem']) ? asset($course['imagem']) : asset('img/course-placeholder.svg');
$price = static function ($course) {
    if ($course['gratuito']) return 'Grátis';
    return $course['preco_promocional'] !== null ? money((float) $course['preco_promocional']) : money((float) $course['preco']);
};
?>
<?php if ($banner): ?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <span class="badge bg-light text-primary mb-3"><i class="bi bi-stars"></i> Ensinoonline de qualidade</span>
        <h1><?= e($banner['titulo']) ?></h1>
        <p class="lead opacity-75 mb-4"><?= e($banner['subtitulo'] ?? 'Aprenda no seu ritmo com videoaulas, materiais e certificados.') ?></p>
        <form class="search-box d-flex" action="<?= e(url('buscar')) ?>" method="get">
          <i class="bi bi-search align-self-center ms-3 text-muted"></i>
          <input class="form-control" type="search" name="q" placeholder="Busque por curso, categoria ou palavra-chave" required>
          <button class="btn btn-primary px-4" type="submit">Buscar</button>
        </form>
        <?php if ($banner['link']): ?><a class="btn btn-light mt-3" href="<?= e($banner['link']) ?>"><?= e($banner['texto_botao'] ?? 'Saiba mais') ?></a><?php endif; ?>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center"><i class="bi bi-play-circle-fill" style="font-size:180px;opacity:.18"></i></div>
    </div>
  </div>
</section>
<?php else: ?>
<section class="hero"><div class="container text-center"><h1>Aprenda sem limites</h1><p class="lead">Cursos digitais, videoaulas e certificados em um só lugar.</p>
<form class="search-box d-flex mx-auto" action="<?= e(url('buscar')) ?>" method="get"><input class="form-control" name="q" placeholder="O que você quer aprender?"><button class="btn btn-primary">Buscar</button></form></div></section>
<?php endif; ?>

<?php foreach ([['Cursos em destaque', $destaques ?? []], ['Mais vendidos', $maisVendidos ?? []], ['Cursos gratuitos', $gratuitos ?? []]] as [$heading, $list]): ?>
<section class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4"><div><h2 class="section-title"><?= e($heading) ?></h2><p class="section-sub mb-0">Conteúdo atualizado e ministrado por especialistas.</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('buscar')) ?>">Ver todos <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-4">
    <?php if (!$list): ?><div class="col-12"><div class="alert alert-light border">Nenhum curso publicado nesta seleção ainda.</div></div><?php endif; ?>
    <?php foreach (array_slice($list, 0, 8) as $course): ?>
    <div class="col-md-6 col-lg-3">
      <div class="card course-card h-100 position-relative">
        <a href="<?= e(url('curso/' . $course['slug'])) ?>"><img src="<?= e($image($course)) ?>" class="card-img-top" alt="<?= e($course['nome']) ?>"></a>
        <span class="badge badge-price"><?= e($price($course)) ?></span>
        <div class="card-body d-flex flex-column">
          <span class="badge bg-light text-primary align-self-start mb-2"><?= e($course['categoria_nome'] ?? 'Geral') ?></span>
          <h5 class="card-title h6 fw-bold"><a class="text-decoration-none text-reset" href="<?= e(url('curso/' . $course['slug'])) ?>"><?= e($course['nome']) ?></a></h5>
          <p class="card-text small text-muted flex-grow-1"><?= e(mb_strimwidth((string) $course['resumo'], 0, 90, '...')) ?></p>
          <div class="small text-muted"><i class="bi bi-clock"></i> <?= (int) $course['carga_horaria'] ?>h &nbsp; <i class="bi bi-bar-chart"></i> <?= e(ucfirst((string) $course['nivel'])) ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<section class="py-5 bg-light">
  <div class="container">
    <h2 class="section-title text-center">Categorias</h2><p class="section-sub text-center mb-5">Encontre o caminho ideal para o seu objetivo.</p>
    <div class="row g-3">
      <?php foreach ($categorias ?? [] as $cat): ?>
        <div class="col-6 col-md-3"><a class="text-decoration-none" href="<?= e(url('categoria/' . $cat['slug'])) ?>"><div class="card h-100 text-center p-4"><i class="bi <?= e($cat['icone'] ?: 'bi-grid') ?> feature-icon mx-auto mb-3"></i><h6 class="mb-1"><?= e($cat['nome']) ?></h6><small class="text-muted"><?= e(mb_strimwidth((string) $cat['descricao'], 0, 55, '...')) ?></small></div></a></div>
      <?php endforeach; ?>
      <?php if (!($categorias ?? [])): ?><div class="col-12 text-center text-muted">Nenhuma categoria cadastrada.</div><?php endif; ?>
    </div>
  </div>
</section>

<section class="container py-5">
  <h2 class="section-title text-center">Professores em destaque</h2><p class="section-sub text-center mb-5">Aprenda com quem vive o que ensina.</p>
  <div class="row g-4">
    <?php foreach ($professores ?? [] as $teacher): ?>
      <div class="col-md-6 col-lg-3 text-center"><div class="card border-0 p-4 h-100"><img src="<?= e(!empty($teacher['foto']) ? asset($teacher['foto']) : asset('img/avatar.svg')) ?>" class="rounded-circle mb-3" width="80" height="80" alt=""><h6 class="fw-bold mb-1"><?= e($teacher['nome']) ?></h6><small class="text-muted"><?= e(mb_strimwidth((string) $teacher['especialidades'], 0, 70, '...')) ?></small></div></div>
    <?php endforeach; ?>
    <?php if (!($professores ?? [])): ?><div class="col-12 text-center text-muted">Nenhum professor cadastrado ainda.</div><?php endif; ?>
  </div>
</section>

<section class="py-5 bg-light"><div class="container"><h2 class="section-title text-center">O que dizem nossos alunos</h2>
<div class="row g-4 mt-3">
<?php foreach ($depoimentos ?? [] as $dep): ?>
<div class="col-md-4"><div class="card h-100 border-0 p-4"><div class="text-warning mb-2"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int) $dep['nota']) ?></div><p class="small">“<?= e($dep['mensagem']) ?>”</p><div class="d-flex align-items-center gap-2"><img src="<?= e(!empty($dep['foto']) ? asset($dep['foto']) : asset('img/avatar.svg')) ?>" width="36" class="rounded-circle" alt=""><div><strong class="small d-block"><?= e($dep['nome']) ?></strong><small class="text-muted"><?= e($dep['cargo'] ?? 'Aluno') ?></small></div></div></div></div>
<?php endforeach; ?>
<?php if (!($depoimentos ?? [])): ?><div class="col-12 text-center text-muted">Seja o primeiro a deixar um depoimento.</div><?php endif; ?>
</div></div></section>

<section class="container py-5">
  <h2 class="section-title text-center">Por que estudar aqui?</h2>
  <div class="row g-4 mt-3">
  <?php foreach ([['bi-play-btn', 'Videoaulas', 'Acesse de qualquer dispositivo e retome de onde parou.'], ['bi-file-earmark-pdf', 'Materiais', 'PDFs, apostilas e apresentações em cada aula.'], ['bi-award', 'Certificados', 'Emitidos automaticamente com validação pública.'], ['bi-chat-dots', 'Suporte', 'Tire dúvidas diretamente com os professores.'], ['bi-graph-up', 'Progresso', 'Acompanhe seu desempenho em tempo real.'], ['bi-shield-check', 'Segurança', 'Seus dados protegidos conforme a LGPD.']] as [$icon, $title, $text]): ?>
    <div class="col-md-6 col-lg-4"><div class="card h-100 border-0 p-4"><div class="feature-icon mb-3"><i class="bi <?= e($icon) ?>"></i></div><h6 class="fw-bold"><?= e($title) ?></h6><p class="small text-muted mb-0"><?= e($text) ?></p></div></div>
  <?php endforeach; ?>
  </div>
</section>

<section class="py-5 bg-light" id="planos"><div class="container"><h2 class="section-title text-center">Planos e assinaturas</h2><p class="section-sub text-center mb-5">Escolha o plano que acompanha seu ritmo.</p>
<div class="row g-4 align-items-stretch">
<?php foreach ($planos ?? [] as $plan): ?>
<div class="col-md-6 col-lg-3"><div class="plan-card h-100 <?= $plan['destaque'] ? 'destaque' : '' ?>">
<?php if ($plan['destaque']): ?><span class="badge bg-primary position-absolute top-0 start-50 translate-middle">Mais escolhido</span><?php endif; ?>
<h5 class="fw-bold"><?= e($plan['nome']) ?></h5><p class="small text-muted"><?= e($plan['descricao'] ?? '') ?></p>
<div class="h3 fw-bold text-primary mb-3"><?= $plan['tipo'] === 'gratuito' ? 'Grátis' : money((float) $plan['preco']) ?><small class="fs-6 text-muted">/<?= (int) $plan['periodo_dias'] ?> dias</small></div>
<ul class="list-unstyled small mb-4"><?php foreach (explode('|', (string) $plan['beneficios']) as $benefit): if (trim($benefit) === '') continue; ?><li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> <?= e(trim($benefit)) ?></li><?php endforeach; ?></ul>
<form method="post" action="<?= e(url('carrinho/adicionar-plano/' . $plan['id'])) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary w-100 mt-auto" <?= $plan['preco'] <= 0 ? 'disabled' : '' ?>>Assinar</button></form>
</div></div>
<?php endforeach; ?>
</div></div></section>

<section class="container py-5" id="faq"><h2 class="section-title text-center">Perguntas frequentes</h2><div class="accordion mt-4" id="faqAccordion">
<?php foreach ($faqs ?? [] as $i => $faq): ?>
<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq<?= (int) $i ?>"><?= e($faq['pergunta']) ?></button></h2><div id="faq<?= (int) $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body small"><?= nl2br(e($faq['resposta'])) ?></div></div></div>
<?php endforeach; ?>
<?php if (!($faqs ?? [])): ?><div class="alert alert-light border">Nenhuma pergunta cadastrada.</div><?php endif; ?>
</div></section>

<section class="py-5 bg-light" id="contato"><div class="container"><div class="row justify-content-center"><div class="col-lg-8"><h2 class="section-title text-center">Fale conosco</h2><p class="section-sub text-center mb-4">Envie sua mensagem e responderemos em breve.</p>
<div class="card border-0 p-4"><form method="post" action="<?= e(url('contato')) ?>"><?= csrf_field() ?>
<div class="row g-3"><div class="col-md-6"><label class="form-label">Nome</label><input class="form-control" name="nome" required></div><div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" required></div><div class="col-12"><label class="form-label">Assunto</label><input class="form-control" name="assunto"></div><div class="col-12"><label class="form-label">Mensagem</label><textarea class="form-control" name="mensagem" rows="4" required></textarea></div></div>
<button class="btn btn-primary mt-3">Enviar mensagem</button></form></div></div></div></div></section>
