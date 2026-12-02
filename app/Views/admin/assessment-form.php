<?php
$avaliacao = $avaliacao ?? null;
$a = $avaliacao ?? [];
$questoes = $questoes ?? [];
$action = $avaliacao ? url('admin/avaliacoes/' . $avaliacao['id']) : url('admin/avaliacoes');
$ativo = old('ativo', $a['ativo'] ?? 1);
$tipoLabels = ['multipla' => 'Múltipla escolha', 'verdadeiro_falso' => 'Verdadeiro/Falso', 'discursiva' => 'Discursiva'];
$oldAlternativas = array_values((array) old('alternativas', []));
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Configure a avaliação, as questões e as alternativas.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/avaliacoes')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card p-4"><form method="post" action="<?= e($action) ?>"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Curso *</label><select class="form-select" name="curso_id" required><option value="">— Selecione —</option><?php foreach ($cursos as $curso): ?><option value="<?= (int) $curso['id'] ?>" <?= (string) old('curso_id', $a['curso_id'] ?? '') === (string) $curso['id'] ? 'selected' : '' ?>><?= e($curso['nome']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Título *</label><input class="form-control" name="titulo" value="<?= e(old('titulo', $a['titulo'] ?? '')) ?>" required></div>
  <div class="col-12"><label class="form-label">Descrição</label><textarea class="form-control" name="descricao" rows="3"><?= e(old('descricao', $a['descricao'] ?? '')) ?></textarea></div>
  <div class="col-md-3"><label class="form-label">Tempo limite (min)</label><input class="form-control" type="number" min="0" name="tempo_limite_minutos" value="<?= e(old('tempo_limite_minutos', $a['tempo_limite_minutos'] ?? '')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Nota mínima</label><input class="form-control" type="number" step="0.01" min="0" name="nota_minima" value="<?= e(old('nota_minima', $a['nota_minima'] ?? 7)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Tentativas</label><input class="form-control" type="number" min="1" name="tentativas" value="<?= e(old('tentativas', $a['tentativas'] ?? 3)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Status</label><input type="hidden" name="ativo" value="0"><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="ativo" value="1" <?= (int) $ativo === 1 ? 'checked' : '' ?>><label class="form-check-label">Ativa</label></div></div>
</div>
<div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar avaliação</button> <?php if ($avaliacao): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/avaliacoes')) ?>">Cancelar</a><?php endif; ?></div>
</form></div>
<?php if ($avaliacao): ?>
<div class="card p-4 mt-4"><h5 class="fw-bold mb-3">Questões</h5>
<?php foreach ($questoes as $q): $tipo = (string) ($q['tipo'] ?? ''); ?>
<div class="border-bottom py-3"><div class="d-flex justify-content-between align-items-start"><div><strong>#<?= (int) ($q['ordem'] ?? 0) ?> — <?= e($tipoLabels[$tipo] ?? $tipo) ?></strong><div class="small text-muted"><?= e(number_format((float) ($q['pontos'] ?? 0), 2, ',', '.')) ?> ponto(s)</div></div><form method="post" action="<?= e(url('admin/avaliacoes/' . $avaliacao['id'] . '/questoes/' . $q['id'] . '/excluir')) ?>" data-confirm="Excluir esta questão?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" title="Excluir questão"><i class="bi bi-trash"></i></button></form></div>
<p class="mb-2"><?= e($q['enunciado'] ?? '') ?></p>
<?php if (!empty($q['alternativas'])): ?><ul class="small mb-2"><?php foreach ($q['alternativas'] as $alt): ?><li class="<?= !empty($alt['correta']) ? 'fw-bold text-success' : '' ?>"><?= e($alt['texto'] ?? '') ?><?= !empty($alt['correta']) ? ' ✓' : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if (!empty($q['resposta_correta'])): ?><div class="small text-muted">Resposta correta: <?= e($q['resposta_correta']) ?></div><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$questoes): ?><p class="text-muted small">Nenhuma questão adicionada ainda.</p><?php endif; ?>
</div>
<div class="card p-4 mt-4"><h5 class="fw-bold mb-3">Adicionar questão</h5><form method="post" action="<?= e(url('admin/avaliacoes/' . $avaliacao['id'] . '/questoes')) ?>"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-12"><label class="form-label">Enunciado *</label><textarea class="form-control" name="enunciado" rows="2" required><?= e(old('enunciado', '')) ?></textarea></div>
  <div class="col-md-3"><label class="form-label">Tipo</label><select class="form-select" name="tipo"><?php foreach ($tipoLabels as $value => $label): ?><option value="<?= e($value) ?>" <?= old('tipo', 'multipla') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Pontos</label><input class="form-control" type="number" step="0.01" min="0" name="pontos" value="<?= e(old('pontos', 1)) ?>"></div>
  <div class="col-md-3"><label class="form-label">Resposta correta (VF/discursiva)</label><input class="form-control" name="resposta_correta" value="<?= e(old('resposta_correta', '')) ?>" placeholder="1/V (Verd.) ou 0/F (Falso)"></div>
  <div class="col-md-3"><label class="form-label">Ordem</label><input class="form-control" type="number" min="0" name="ordem" value="<?= e(old('ordem', 0)) ?>"></div>
  <div class="col-12"><label class="form-label">Alternativas (múltipla escolha)</label><?php for ($i = 0; $i < 4; $i++): ?><div class="input-group mb-2"><span class="input-group-text"><?= $i + 1 ?></span><input class="form-control" name="alternativas[]" value="<?= e($oldAlternativas[$i] ?? '') ?>" placeholder="Alternativa <?= $i + 1 ?>"></div><?php endfor; ?><label class="form-label small mt-2">Índice da alternativa correta (0 a 3)</label><input class="form-control" type="number" min="0" max="3" name="correta" value="<?= e(old('correta', 0)) ?>"></div>
</div>
<div class="mt-3"><button class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Adicionar questão</button></div>
</form></div>
<?php endif; ?>
