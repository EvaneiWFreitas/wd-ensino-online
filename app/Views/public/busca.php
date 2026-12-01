<div class="container py-5">
  <h1 class="section-title">Busca de cursos</h1>
  <form class="input-group mb-4" action="<?= e(url('buscar')) ?>" method="get"><input class="form-control" name="q" value="<?= e($termo) ?>" placeholder="Digite o termo da busca"><button class="btn btn-primary">Buscar</button></form>
  <div class="row g-4">
  <?php foreach ($cursos as $course): ?>
    <div class="col-md-6 col-lg-3"><div class="card course-card h-100"><a href="<?= e(url('curso/' . $course['slug'])) ?>"><img src="<?= e(!empty($course['imagem']) ? asset($course['imagem']) : asset('img/course-placeholder.svg')) ?>" class="card-img-top" alt=""></a>
    <div class="card-body"><span class="badge bg-light text-primary"><?= e($course['categoria_nome'] ?? 'Geral') ?></span><h5 class="h6 fw-bold mt-2"><a class="text-reset text-decoration-none" href="<?= e(url('curso/' . $course['slug'])) ?>"><?= e($course['nome']) ?></a></h5><p class="small text-muted"><?= e(mb_strimwidth((string) $course['resumo'], 0, 80, '...')) ?></p><strong class="text-primary"><?= $course['gratuito'] ? 'Grátis' : money((float) $course['preco']) ?></strong></div></div></div>
  <?php endforeach; ?>
  <?php if (!$cursos): ?><div class="col-12"><div class="alert alert-info">Nenhum curso encontrado para “<?= e($termo) ?>”.</div></div><?php endif; ?>
  </div>
</div>
