<?php
$typeClass = ['success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'info' => 'info'];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Acompanhe as novidades do seu painel</p></div><span class="badge bg-primary rounded-pill"><?= count($notificacoes) ?></span></div>
<div class="card p-4">
<?php foreach ($notificacoes as $notificacao): $link = (string) ($notificacao['link'] ?? ''); $href = $link !== '' ? (str_starts_with($link, 'http') ? $link : url($link)) : ''; ?>
  <div class="d-flex justify-content-between align-items-start gap-3 border-bottom py-3">
    <div class="d-flex gap-3">
      <span class="badge bg-<?= e($typeClass[$notificacao['tipo']] ?? 'info') ?> rounded-circle p-2"><i class="bi bi-bell"></i></span>
      <div>
        <div class="d-flex align-items-center gap-2"><strong><?= e($notificacao['titulo']) ?></strong><?php if (empty($notificacao['lida'])): ?><span class="badge bg-danger">Não lida</span><?php endif; ?></div>
        <div class="text-muted small"><?= e($notificacao['mensagem']) ?></div>
        <small class="text-muted"><i class="bi bi-clock"></i> <?= e(brDate($notificacao['created_at'] ?? null, true)) ?></small>
        <?php if ($href !== ''): ?><br><a class="small text-decoration-none" href="<?= e($href) ?>">Ver detalhes <i class="bi bi-arrow-right"></i></a><?php endif; ?>
      </div>
    </div>
    <?php if (empty($notificacao['lida'])): ?>
      <form method="post" action="<?= e(url('aluno/notificacoes/' . (int) $notificacao['id'] . '/ler')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary"><i class="bi bi-check2"></i> Marcar como lida</button></form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$notificacoes): ?><div class="alert alert-light border mb-0">Nenhuma notificação encontrada.</div><?php endif; ?>
</div>
