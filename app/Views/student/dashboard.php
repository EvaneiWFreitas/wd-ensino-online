<?php
$statusClass = [
    'ativa' => 'primary', 'concluida' => 'success', 'pendente' => 'warning',
    'suspensa' => 'danger', 'cancelada' => 'secondary', 'expirada' => 'dark',
];
$noteClass = ['success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'info' => 'info'];
$cards = [
    ['Matrículas', count($matriculas), 'bi-journal-bookmark', 'primary'],
    ['Em andamento', (int) $emAndamento, 'bi-play-circle', 'info'],
    ['Cursos concluídos', (int) $concluidos, 'bi-check2-square', 'success'],
    ['Aulas concluídas', (int) $aulasConcluidas, 'bi-play-circle-fill', 'warning'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Seu progresso em <?= e(date('d/m/Y')) ?></p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno/cursos')) ?>"><i class="bi bi-journal-plus"></i> Explorar cursos</a></div>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$label, $value, $icon, $color]): ?>
<div class="col-6 col-lg-3"><div class="card metric-card p-3"><i class="bi <?= e($icon) ?> metric-icon text-<?= e($color) ?>"></i><div class="small text-muted"><?= e($label) ?></div><div class="metric-value mt-2"><?= e((string) $value) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card p-4 mb-4"><div class="d-flex justify-content-between"><h5 class="fw-bold mb-0">Continuar aprendendo</h5><small class="text-muted">Últimas aulas</small></div><hr>
    <?php foreach ($continuar as $item): ?>
      <a href="<?= e(url('aluno/aula/' . (int) $item['aula_id'])) ?>" class="d-flex justify-content-between align-items-center text-decoration-none text-reset border-bottom py-2">
        <span><i class="bi bi-play-circle text-primary me-2"></i><strong class="small"><?= e($item['aula']) ?></strong><br><small class="text-muted"><?= e($item['curso']) ?></small></span>
        <span class="badge bg-light text-dark border"><?= e(gmdate('i:s', (int) $item['posicao_segundos'])) ?></span>
      </a>
    <?php endforeach; ?>
    <?php if (!$continuar): ?><p class="text-muted small mb-0">Nenhuma aula em andamento. Comece um curso agora.</p><?php endif; ?>
    </div>
    <div class="card p-4"><h5 class="fw-bold">Meus cursos</h5><hr>
    <?php foreach ($matriculas as $matricula): $total = max(1, (int) $matricula['total_aulas']); $done = min($total, (int) $matricula['aulas_concluidas']); $pct = (int) round($done / $total * 100); ?>
      <div class="mb-3">
        <div class="d-flex justify-content-between"><a class="small fw-semibold text-decoration-none" href="<?= e(url(!empty($matricula['proxima_aula_id']) ? 'aluno/aula/' . (int) $matricula['proxima_aula_id'] : 'curso/' . $matricula['slug'])) ?>"><?= e($matricula['curso_nome']) ?></a><small class="text-muted"><?= (int) $done ?>/<?= (int) $total ?> aulas</small></div>
        <div class="progress mt-1" style="height:6px"><div class="progress-bar bg-<?= e($statusClass[$matricula['status']] ?? 'secondary') ?>" style="width:<?= $pct ?>%"></div></div>
        <small class="text-muted"><span class="badge bg-<?= e($statusClass[$matricula['status']] ?? 'secondary') ?>"><?= e(ucfirst((string) $matricula['status'])) ?></span> <?= $pct ?>% concluído</small>
      </div>
    <?php endforeach; ?>
    <?php if (!$matriculas): ?><p class="text-muted small mb-0">Você ainda não possui matrículas.</p><?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5"><div class="card p-4"><div class="d-flex justify-content-between"><h5 class="fw-bold mb-0">Notificações</h5><a class="small text-decoration-none" href="<?= e(url('aluno/notificacoes')) ?>">Ver todas</a></div><hr>
  <?php foreach ($notificacoes as $notificacao): ?>
    <div class="border-bottom py-2">
      <div class="d-flex justify-content-between gap-2"><strong class="small"><?= e($notificacao['titulo']) ?></strong><span class="badge bg-<?= e($noteClass[$notificacao['tipo']] ?? 'info') ?>"><?= !empty($notificacao['lida']) ? 'Lida' : 'Nova' ?></span></div>
      <div class="small text-muted"><?= e($notificacao['mensagem']) ?></div><small class="text-muted"><?= e(brDate($notificacao['created_at'], true)) ?></small>
    </div>
  <?php endforeach; ?>
  <?php if (!$notificacoes): ?><p class="text-muted small mb-0">Nenhuma notificação por enquanto.</p><?php endif; ?>
  </div></div>
</div>
