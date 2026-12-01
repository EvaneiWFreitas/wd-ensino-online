<?php $selectedUsuario = (string) old('destinatario', 'todos'); $tipoOptions = ['info' => 'Informação', 'success' => 'Sucesso', 'warning' => 'Aviso', 'danger' => 'Importante']; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Envie comunicados e acompanhe as notificações.</p></div></div>
<div class="card p-4 mb-4"><h5 class="fw-bold mb-3">Enviar notificação</h5><form method="post" action="<?= e(url('admin/notificacoes')) ?>"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Destinatário</label><select class="form-select" name="destinatario"><option value="todos" <?= $selectedUsuario === 'todos' ? 'selected' : '' ?>>Todos os usuários</option><?php foreach ($usuarios as $usuario): ?><option value="<?= (int) $usuario['id'] ?>" <?= $selectedUsuario === (string) $usuario['id'] ? 'selected' : '' ?>><?= e($usuario['nome']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Tipo</label><select class="form-select" name="tipo"><?php foreach ($tipoOptions as $value => $label): ?><option value="<?= e($value) ?>" <?= old('tipo', 'info') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-8"><label class="form-label">Título *</label><input class="form-control" name="titulo" value="<?= e(old('titulo', '')) ?>" required></div>
  <div class="col-md-4"><label class="form-label">Link</label><input class="form-control" name="link" value="<?= e(old('link', '')) ?>" placeholder="aluno/cursos"></div>
  <div class="col-12"><label class="form-label">Mensagem *</label><textarea class="form-control" name="mensagem" rows="4" required><?= e(old('mensagem', '')) ?></textarea></div>
</div>
<div class="mt-3"><button class="btn btn-primary"><i class="bi bi-send"></i> Enviar</button></div>
</form></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Destinatário</th><th>Título</th><th>Tipo</th><th>Leitura</th><th>Criado em</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach ($notificacoes as $n): ?>
<tr><td class="small"><?= e($n['destinatario'] ?? 'Todos') ?></td><td><strong><?= e($n['titulo'] ?? '-') ?></strong><div class="small text-muted text-truncate" style="max-width:320px"><?= e($n['mensagem'] ?? '') ?></div></td><td class="small"><?= e($n['tipo'] ?? '-') ?></td><td><span class="badge bg-<?= !empty($n['lida']) ? 'success' : 'warning' ?>"><?= !empty($n['lida']) ? 'Lida' : 'Não lida' ?></span></td><td class="small"><?= e(brDate($n['created_at'] ?? null, true)) ?></td><td class="text-end"><?php if (empty($n['lida'])): ?><form class="d-inline" method="post" action="<?= e(url('aluno/notificacoes/' . $n['id'] . '/ler')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary" title="Marcar como lida"><i class="bi bi-check2"></i></button></form><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$notificacoes): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma notificação enviada.</td></tr><?php endif; ?>
</tbody></table></div></div>
