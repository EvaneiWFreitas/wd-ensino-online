<?php
$table = static function (array $rows, string $icon, string $label, string $empty): void {
    ?>
    <div class="card p-4"><h5 class="fw-bold"><i class="bi <?= e($icon) ?>"></i> <?= e($label) ?> <span class="badge bg-secondary rounded-pill"><?= count($rows) ?></span></h5><hr>
    <?php if ($rows): ?>
    <div class="table-responsive"><table class="table table-hover align-middle small mb-0">
      <thead><tr><th>Curso</th><th>Carga horária</th><th class="text-end">Ações</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $curso): ?>
        <tr><td><strong><?= e($curso['nome']) ?></strong></td><td><?= (int) $curso['carga_horaria'] ?> h</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('curso/' . $curso['slug'])) ?>"><i class="bi bi-box-arrow-up-right"></i> Ver curso</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?><p class="text-muted small mb-0"><?= e($empty) ?></p><?php endif; ?>
    </div>
    <?php
};
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Seus cursos salvos para depois</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno/cursos')) ?>"><i class="bi bi-journal-plus"></i> Explorar cursos</a></div>
<div class="row g-4">
  <div class="col-lg-6"><?php $table($favoritos, 'bi-heart-fill text-danger', 'Favoritos', 'Nenhum curso favoritado.'); ?></div>
  <div class="col-lg-6"><?php $table($desejos, 'bi-bookmark-star-fill text-warning', 'Lista de desejos', 'Nenhum curso na lista de desejos.'); ?></div>
</div>
