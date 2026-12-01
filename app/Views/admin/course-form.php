<?php $base = $area === 'professor' ? 'professor/cursos' : 'admin/cursos'; $c = $curso ?? []; ?>
<div class="d-flex justify-content-between mb-4"><h1 class="h3 fw-bold"><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url($base)) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card p-4"><form method="post" enctype="multipart/form-data" action="<?= e($curso ? url($base . '/' . $curso['id']) : url($base)) ?>"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-md-8"><label class="form-label">Nome do curso *</label><input class="form-control" name="nome" value="<?= e($c['nome'] ?? '') ?>" required></div>
<div class="col-md-4"><label class="form-label">Slug</label><input class="form-control" name="slug" value="<?= e($c['slug'] ?? '') ?>" placeholder="gerado automaticamente"></div>
<div class="col-12"><label class="form-label">Descrição resumida</label><textarea class="form-control" name="resumo" rows="2"><?= e($c['resumo'] ?? '') ?></textarea></div>
<div class="col-12"><label class="form-label">Descrição completa</label><textarea class="form-control" name="descricao" rows="6"><?= e($c['descricao'] ?? '') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Categoria</label><select class="form-select" name="categoria_id"><option value="">—</option><?php foreach ($categorias as $cat): ?><option value="<?= (int) $cat['id'] ?>" <?= (int) ($c['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Professor responsável</label><select class="form-select" name="professor_id" <?= $area === 'professor' ? 'disabled' : '' ?>><option value="">—</option><?php foreach ($professores as $prof): ?><option value="<?= (int) $prof['id'] ?>" <?= (int) ($c['professor_id'] ?? 0) === (int) $prof['id'] ? 'selected' : '' ?>><?= e($prof['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Imagem de capa</label><input class="form-control" type="file" name="imagem" accept="image/*"><?php if (!empty($c['imagem'])): ?><small class="text-muted">Atual: <?= e(basename((string) $c['imagem'])) ?></small><?php endif; ?></div>
<div class="col-md-3"><label class="form-label">Nível</label><select class="form-select" name="nivel"><?php foreach (['iniciante' => 'Iniciante', 'intermediario' => 'Intermediário', 'avancado' => 'Avançado'] as $v => $l): ?><option value="<?= e($v) ?>" <?= ($c['nivel'] ?? 'iniciante') === $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Idioma</label><input class="form-control" name="idioma" value="<?= e($c['idioma'] ?? 'Português') ?>"></div>
<div class="col-md-3"><label class="form-label">Carga horária (h)</label><input class="form-control" type="number" name="carga_horaria" value="<?= e($c['carga_horaria'] ?? 0) ?>"></div>
<div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (['rascunho' => 'Rascunho', 'publicado' => 'Publicado', 'arquivado' => 'Arquivado'] as $v => $l): ?><option value="<?= e($v) ?>" <?= ($c['status'] ?? 'rascunho') === $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Preço (R$)</label><input class="form-control" type="number" step="0.01" name="preco" value="<?= e($c['preco'] ?? 0) ?>"></div>
<div class="col-md-4"><label class="form-label">Preço promocional (R$)</label><input class="form-control" type="number" step="0.01" name="preco_promocional" value="<?= e($c['preco_promocional'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label">Publicação</label><input class="form-control" type="datetime-local" name="publicado_em" value="<?= e(!empty($c['publicado_em']) ? str_replace(' ', 'T', $c['publicado_em']) : '') ?>"></div>
<div class="col-md-12"><label class="form-label">Objetivos de aprendizagem</label><textarea class="form-control" name="objetivos" rows="3"><?= e($c['objetivos'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Pré-requisitos</label><textarea class="form-control" name="pre_requisitos" rows="3"><?= e($c['pre_requisitos'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Público-alvo</label><textarea class="form-control" name="publico_alvo" rows="3"><?= e($c['publico_alvo'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Tags</label><input class="form-control" name="tags" value="<?= e($c['tags'] ?? '') ?>" placeholder="php, backend, iniciante"></div>
<div class="col-md-6"><label class="form-label">SEO</label><input class="form-control" name="seo_titulo" value="<?= e($c['seo_titulo'] ?? '') ?>" placeholder="Título para busca"></div>
<div class="col-12"><label class="form-label">Descrição SEO</label><input class="form-control" name="seo_descricao" value="<?= e($c['seo_descricao'] ?? '') ?>"></div>
<?php foreach ([['gratuito', 'Curso gratuito'], ['certificado', 'Emitir certificado'], ['destaque', 'Destaque na home'], ['mais_vendido', 'Mais vendido']] as [$field, $label]): ?>
<div class="col-md-3"><div class="form-check form-switch mt-4"><input class="form-check-input" type="checkbox" name="<?= e($field) ?>" value="1" <?= (int) ($c[$field] ?? ($field === 'certificado' ? 1 : 0)) === 1 ? 'checked' : '' ?>><label class="form-check-label small"><?= e($label) ?></label></div></div>
<?php endforeach; ?>
</div>
<div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar curso</button> <?php if ($curso): ?><a class="btn btn-outline-primary" href="<?= e(url($base . '/' . $curso['id'] . '/estrutura')) ?>"><i class="bi bi-list-nested"></i> Módulos e aulas</a><?php endif; ?> <a class="btn btn-outline-secondary" href="<?= e(url($base)) ?>">Cancelar</a></div>
</form></div>
