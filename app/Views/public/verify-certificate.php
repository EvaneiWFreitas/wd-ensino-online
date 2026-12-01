<div class="container py-5"><div class="mx-auto" style="max-width:760px">
<h1 class="section-title text-center"><i class="bi bi-patch-check"></i> Verificar certificado</h1>
<p class="text-muted text-center mb-4">Informe o código único impresso no certificado.</p>
<form class="card p-4 mb-4" method="get" action="<?= e(url('certificado/verificar')) ?>"><div class="input-group"><input class="form-control" name="codigo" value="<?= e($code) ?>" placeholder="WD-2026-XXXXXXXX-XXXXXXXX" required><button class="btn btn-primary">Verificar</button></div></form>
<?php if ($code): ?>
<div class="card p-4">
<?php if ($result['ok']): $c = $result['certificate']; ?>
<div class="text-center text-success mb-3"><i class="bi bi-check-circle-fill display-1"></i><h4>Certificado autêntico</h4></div>
<table class="table"><tr><th>Aluno</th><td><?= e($c['nome_aluno_snapshot']) ?></td></tr><tr><th>Curso</th><td><?= e($c['nome_curso_snapshot']) ?></td></tr><tr><th>Carga horária</th><td><?= (int) $c['carga_horaria'] ?> horas</td></tr><tr><th>Emissão</th><td><?= e(brDate($c['emitido_em'], true)) ?></td></tr><tr><th>Instituição</th><td><?= e($c['instituicao_snapshot']) ?></td></tr><tr><th>Código</th><td><code><?= e($c['codigo']) ?></code></td></tr></table>
<a class="btn btn-primary" href="<?= e(url('certificado/download/' . $c['codigo'])) ?>" target="_blank"><i class="bi bi-file-pdf"></i> Baixar PDF</a>
<?php else: ?><div class="alert alert-danger mb-0"><i class="bi bi-x-circle"></i> <?= e($result['message']) ?></div><?php endif; ?>
</div>
<?php endif; ?>
</div></div>
