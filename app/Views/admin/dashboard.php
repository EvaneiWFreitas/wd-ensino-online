<?php
$cards = [
    ['Alunos', $metrics['alunos'], 'bi-people', 'primary'],
    ['Professores', $metrics['professores'], 'bi-person-badge', 'success'],
    ['Cursos', $metrics['cursos'], 'bi-journal-code', 'info'],
    ['Matrículas ativas', $metrics['matriculas'], 'bi-person-check', 'warning'],
    ['Receita aprovada', money((float) $metrics['receita']), 'bi-cash-stack', 'success'],
    ['Pagamentos pendentes', $metrics['pendentes'], 'bi-hourglass-split', 'danger'],
    ['Certificados', $metrics['certificados'], 'bi-award', 'primary'],
    ['Cursos concluídos', $metrics['conclusao'], 'bi-check2-square', 'info'],
];
$chartData = [
    'type' => 'bar',
    'labels' => array_reverse(array_column($monthly, 'mes')),
    'datasets' => [[
        'label' => 'Receita (R$)',
        'data' => array_reverse(array_map(static fn($r) => (float) $r['receita'], $monthly)),
        'backgroundColor' => '#4f46e5',
        'borderRadius' => 6,
    ]],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1">Dashboard</h1><p class="text-muted small mb-0">Visão geral da operação — <?= e(date('d/m/Y')) ?></p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/relatorios')) ?>"><i class="bi bi-bar-chart"></i> Relatórios</a></div>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$label, $value, $icon, $color]): ?>
<div class="col-6 col-lg-3"><div class="card metric-card p-3"><i class="bi <?= e($icon) ?> metric-icon text-<?= e($color) ?>"></i><div class="small text-muted"><?= e($label) ?></div><div class="metric-value mt-2"><?= e((string) $value) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-8"><div class="card p-4"><div class="d-flex justify-content-between"><h5 class="fw-bold">Receitas por mês</h5><small class="text-muted">Últimos 12 meses</small></div><div style="height:300px"><canvas data-chart="<?= e(json_encode($chartData, JSON_UNESCAPED_UNICODE)) ?>"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card p-4"><h5 class="fw-bold">Cursos mais matriculados</h5><hr>
  <?php foreach ($topCourses as $course): ?><div class="d-flex justify-content-between small mb-3"><span><?= e($course['nome']) ?></span><span class="badge bg-primary rounded-pill"><?= (int) $course['vendas'] ?></span></div><?php endforeach; ?>
  <?php if (!$topCourses): ?><p class="text-muted small">Sem dados ainda.</p><?php endif; ?>
  <hr><small class="text-muted">Licença: <strong><?= e(strtoupper((string) ($license['status'] ?? '-'))) ?></strong></small><br><small class="text-muted">Vencimento: <?= e(brDate($license['data_vencimento'] ?? null)) ?></small>
  </div></div>
</div>
