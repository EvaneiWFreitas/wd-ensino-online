<?php
$n = $notificacao;
$typeLabels = ['info' => 'Informação', 'success' => 'Sucesso', 'warning' => 'Aviso', 'danger' => 'Importante'];
$typeClasses = ['info' => 'info', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger'];
$link = (string) ($n['link'] ?? '');
$href = $link !== '' ? (str_starts_with($link, 'http') ? $link : url($link)) : '';
$isExternal = str_starts_with($link, 'http');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Detalhes do comunicado enviado.</p></div>
  <a class="btn btn-outline-secondary" href="<?= e(url('admin/notificacoes')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card p-4 h-100">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <h2 class="h4 fw-bold mb-0"><?= e($n['titulo'] ?? '-') ?></h2>
        <span class="badge bg-<?= e($typeClasses[$n['tipo']] ?? 'secondary') ?>"><?= e($typeLabels[$n['tipo']] ?? $n['tipo']) ?></span>
      </div>
      <hr>
      <p class="mb-0" style="white-space:pre-wrap"><?= e($n['mensagem'] ?? '') ?></p>
      <?php if ($href !== ''): ?><div class="mt-4"><a class="btn btn-sm btn-outline-primary" href="<?= e($href) ?>" <?= $isExternal ? 'target="_blank" rel="noopener"' : '' ?>><i class="bi bi-box-arrow-up-right"></i> Abrir link</a></div><?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card p-4 h-100">
      <h3 class="h6 fw-bold text-uppercase text-muted mb-3">Informações</h3>
      <dl class="row small mb-0">
        <dt class="col-5 text-muted fw-normal">Destinatário</dt><dd class="col-7"><?= e($n['destinatario'] ?? 'Todos os usuários') ?></dd>
        <?php if (!empty($n['destinatario_email'])): ?><dt class="col-5 text-muted fw-normal">E-mail</dt><dd class="col-7 text-break"><?= e($n['destinatario_email']) ?></dd><?php endif; ?>
        <dt class="col-5 text-muted fw-normal">Status</dt><dd class="col-7"><span class="badge bg-<?= !empty($n['lida']) ? 'success' : 'warning' ?>"><?= !empty($n['lida']) ? 'Lida' : 'Não lida' ?></span></dd>
        <dt class="col-5 text-muted fw-normal">Criado em</dt><dd class="col-7"><?= e(brDate($n['created_at'] ?? null, true)) ?></dd>
      </dl>
      <hr>
      <?php if (empty($n['lida'])): ?>
        <form method="post" action="<?= e(url('admin/notificacoes/' . (int) $n['id'] . '/ler')) ?>" class="mb-2"><?= csrf_field() ?>
          <button class="btn btn-outline-primary w-100"><i class="bi bi-check2"></i> Marcar como lida</button>
        </form>
      <?php endif; ?>
      <form method="post" action="<?= e(url('admin/notificacoes/' . (int) $n['id'] . '/excluir')) ?>" onsubmit="return confirm('Excluir esta notificação?');"><?= csrf_field() ?>
        <button class="btn btn-outline-danger w-100"><i class="bi bi-trash"></i> Excluir notificação</button>
      </form>
    </div>
  </div>
</div>
