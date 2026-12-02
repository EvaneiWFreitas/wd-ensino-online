<?php $base = $area === 'professor' ? 'professor/cursos' : 'admin/cursos'; $reorderUrl = url(($area === 'professor' ? 'professor' : 'admin') . '/ordenar/aulas'); ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><a class="small text-decoration-none" href="<?= e(url($base)) ?>"><i class="bi bi-arrow-left"></i> Cursos</a><h1 class="h3 fw-bold mb-1"><?= e($curso['nome']) ?></h1><p class="text-muted small mb-0">Módulos e aulas</p></div>
<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalModulo"><i class="bi bi-plus-lg"></i> Novo módulo</button></div>

<div class="accordion" id="estrutura">
<?php foreach ($modulos as $i => $modulo): ?>
<div class="accordion-item mb-3 border rounded-3 overflow-hidden">
  <h2 class="accordion-header d-flex"><button class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mod<?= (int) $modulo['id'] ?>"><strong><?= e($modulo['titulo']) ?></strong><span class="badge bg-light text-primary ms-2"><?= count($modulo['aulas']) ?> aulas</span><?php if ($modulo['gratuito']): ?><span class="badge bg-success ms-1">Grátis</span><?php endif; ?></button></h2>
  <div id="mod<?= (int) $modulo['id'] ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#estrutura"><div class="accordion-body">
    <div class="d-flex gap-2 mb-3"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAula<?= (int) $modulo['id'] ?>"><i class="bi bi-plus"></i> Nova aula</button>
    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditMod<?= (int) $modulo['id'] ?>"><i class="bi bi-pencil"></i> Editar módulo</button>
    <form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/modulos/' . $modulo['id'] . '/excluir')) ?>" data-confirm="Excluir módulo e suas aulas?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div>

    <div class="list-group" data-reorder="aulas" data-reorder-url="<?= e($reorderUrl) ?>" data-item-order="aula">
      <?php foreach ($modulo['aulas'] as $aula): ?>
      <div class="list-group-item d-flex justify-content-between align-items-center" data-item="<?= (int) $aula['id'] ?>">
        <div><i class="bi bi-play-circle text-primary"></i> <strong class="small"><?= e($aula['titulo']) ?></strong>
          <div class="small text-muted"><?= e($aula['tipo']) ?> · <?= gmdate('i:s', (int) $aula['duracao_segundos']) ?> <?php if ($aula['gratuita']): ?> · <span class="badge bg-success">Grátis</span><?php endif; ?></div></div>
        <div class="btn-group btn-group-sm">
          <button class="btn btn-outline-secondary" data-move="up" title="Subir"><i class="bi bi-arrow-up"></i></button>
          <button class="btn btn-outline-secondary" data-move="down" title="Descer"><i class="bi bi-arrow-down"></i></button>
          <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditAula<?= (int) $aula['id'] ?>" title="Editar"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalMaterial<?= (int) $aula['id'] ?>" title="Material"><i class="bi bi-paperclip"></i></button>
          <form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/aulas/' . $aula['id'] . '/excluir')) ?>" data-confirm="Excluir aula?"><?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$modulo['aulas']): ?><div class="alert alert-light border small mb-0">Nenhuma aula neste módulo.</div><?php endif; ?>
    </div>
  </div></div>
</div>
<?php endforeach; ?>
</div>
<?php if (!$modulos): ?><div class="alert alert-info">Comece criando um módulo.</div><?php endif; ?>

<div class="modal fade" id="modalModulo" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/modulos')) ?>"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Novo módulo</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<label class="form-label">Título</label><input class="form-control" name="titulo" required>
<label class="form-label mt-3">Descrição</label><textarea class="form-control" name="descricao" rows="2"></textarea>
<div class="row mt-3"><div class="col-6"><label class="form-label">Ordem</label><input class="form-control" type="number" name="ordem" value="<?= count($modulos) ?>"></div><div class="col-6"><div class="form-check form-switch mt-4"><input class="form-check-input" type="checkbox" name="gratuito" value="1"><label class="form-check-label small">Módulo gratuito</label></div></div></div>
</div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar</button></div></form></div></div></div>

<?php foreach ($modulos as $modulo): ?>
<div class="modal fade" id="modalEditMod<?= (int) $modulo['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/modulos/' . $modulo['id'])) ?>"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Editar módulo</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<label class="form-label">Título</label><input class="form-control" name="titulo" value="<?= e($modulo['titulo']) ?>" required>
<label class="form-label mt-3">Descrição</label><textarea class="form-control" name="descricao" rows="2"><?= e($modulo['descricao']) ?></textarea>
<label class="form-label mt-3">Ordem</label><input class="form-control" type="number" name="ordem" value="<?= (int) $modulo['ordem'] ?>">
<div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" name="gratuito" value="1" <?= $modulo['gratuito'] ? 'checked' : '' ?>><label class="form-check-label small">Gratuito</label></div>
</div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar</button></div></form></div></div></div>

<div class="modal fade" id="modalAula<?= (int) $modulo['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/modulos/' . $modulo['id'] . '/aulas')) ?>"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Nova aula</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<div class="row g-3"><div class="col-md-8"><label class="form-label">Título</label><input class="form-control" name="titulo" required></div><div class="col-md-4"><label class="form-label">Ordem</label><input class="form-control" type="number" name="ordem" value="<?= count($modulo['aulas']) ?>"></div>
<div class="col-md-4"><label class="form-label">Tipo</label><select class="form-select" name="tipo"><option value="video">Vídeo (YouTube/Vimeo)</option><option value="texto">Texto</option><option value="link">Link externo</option><option value="ao_vivo">Ao vivo</option></select></div>
<div class="col-md-8"><label class="form-label">URL do vídeo ou link</label><input class="form-control" name="video_url" placeholder="https://youtube.com/watch?v=..."></div>
<div class="col-md-4"><label class="form-label">Duração (s)</label><input class="form-control" type="number" name="duracao_segundos" value="0"></div>
<div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="descricao" rows="2"></textarea></div>
<div class="col-12"><label class="form-label">Conteúdo da aula</label><textarea class="form-control" name="conteudo" rows="3"></textarea></div>
<div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="gratuita" value="1"><label class="form-check-label small">Aula demonstrativa gratuita</label></div></div>
<div class="col-md-6"><input type="hidden" name="obrigatoria" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="obrigatoria" value="1" checked><label class="form-check-label small">Obrigatória para certificado</label></div></div>
</div></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar aula</button></div></form></div></div></div>
<?php endforeach; ?>

<?php foreach ($modulos as $modulo): foreach ($modulo['aulas'] as $aula): ?>
<div class="modal fade" id="modalEditAula<?= (int) $aula['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/aulas/' . $aula['id'])) ?>"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Editar aula</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<div class="row g-3"><div class="col-md-8"><label class="form-label">Título</label><input class="form-control" name="titulo" value="<?= e($aula['titulo']) ?>" required></div><div class="col-md-4"><label class="form-label">Ordem</label><input class="form-control" type="number" name="ordem" value="<?= (int) $aula['ordem'] ?>"></div>
<div class="col-md-4"><label class="form-label">Tipo</label><select class="form-select" name="tipo"><?php foreach (['video', 'texto', 'link', 'ao_vivo'] as $t): ?><option value="<?= e($t) ?>" <?= $aula['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
<div class="col-md-8"><label class="form-label">URL</label><input class="form-control" name="video_url" value="<?= e($aula['video_url']) ?>"></div>
<div class="col-md-4"><label class="form-label">Duração (s)</label><input class="form-control" type="number" name="duracao_segundos" value="<?= (int) $aula['duracao_segundos'] ?>"></div>
<div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="descricao" rows="2"><?= e($aula['descricao']) ?></textarea></div>
<div class="col-12"><label class="form-label">Conteúdo</label><textarea class="form-control" name="conteudo" rows="3"><?= e($aula['conteudo']) ?></textarea></div>
<div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="gratuita" value="1" <?= $aula['gratuita'] ? 'checked' : '' ?>><label class="form-check-label small">Gratuita</label></div></div>
<div class="col-md-6"><input type="hidden" name="obrigatoria" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="obrigatoria" value="1" <?= $aula['obrigatoria'] ? 'checked' : '' ?>><label class="form-check-label small">Obrigatória</label></div></div>
</div></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar</button></div></form></div></div></div>

<div class="modal fade" id="modalMaterial<?= (int) $aula['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Material de “<?= e($aula['titulo']) ?>”</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<?php $mats = db()->prepare('SELECT * FROM materiais WHERE aula_id = ?'); $mats->execute([$aula['id']]); foreach ($mats->fetchAll() as $mat): ?>
<div class="d-flex justify-content-between align-items-center small mb-2"><a href="<?= e(!empty($mat['caminho']) ? asset($mat['caminho']) : $mat['url_externa']) ?>" target="_blank"><i class="bi bi-paperclip"></i> <?= e($mat['titulo']) ?></a>
<form method="post" action="<?= e(url($base . '/' . $curso['id'] . '/materiais/' . $mat['id'] . '/excluir')) ?>" data-confirm="Excluir este material?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div>
<?php endforeach; ?>
<hr>
<form method="post" enctype="multipart/form-data" action="<?= e(url($base . '/' . $curso['id'] . '/aulas/' . $aula['id'] . '/materiais')) ?>"><?= csrf_field() ?>
<label class="form-label">Título</label><input class="form-control" name="titulo">
<label class="form-label mt-2">Tipo</label><select class="form-select" name="tipo"><option value="pdf">PDF</option><option value="apostila">Apostila</option><option value="apresentacao">Apresentação</option><option value="zip">ZIP</option><option value="link">Link externo</option></select>
<label class="form-label mt-2">Arquivo</label><input class="form-control" type="file" name="arquivo">
<label class="form-label mt-2">URL externa</label><input class="form-control" name="url_externa">
<div class="mt-3 d-flex justify-content-end gap-2"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button><button type="submit" class="btn btn-primary">Adicionar</button></div>
</form>
</div></div></div></div>
<?php endforeach; endforeach; ?>
