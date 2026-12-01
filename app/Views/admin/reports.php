<?php
$query = '?de=' . urlencode((string) $filtros['de']) . '&ate=' . urlencode((string) $filtros['ate']);
$chartData = [
    'type' => 'bar',
    'labels' => ['Matrículas', 'Concluídos'],
    'matriculas' => (int) $dados['matriculas'],
    'concluidos' => (int) $dados['concluidos'],
    'datasets' => [[
        'label' => 'Quantidade',
        'data' => [(int) $dados['matriculas'], (int) $dados['concluidos']],
        'backgroundColor' => ['#4f46e5', '#198754'],
        'borderRadius' => 6,
    ]],
];
$cards = [
    ['Novos alunos', (int) $dados['alunos'], 'bi-people', 'primary'],
    ['Matrículas', (int) $dados['matriculas'], 'bi-person-check', 'info'],
    ['Concluídos', (int) $dados['concluidos'], 'bi-check2-square', 'success'],
    ['Receitas', money((float) $dados['receitas']), 'bi-cash-stack', 'success'],
    ['Pendentes', money((float) $dados['pendentes']), 'bi-hourglass-split', 'warning'],
    ['Despesas', money((float) $dados['despesas']), 'bi-wallet2', 'danger'],
    ['Comissões', money((float) $dados['comissoes']), 'bi-cash-coin', 'info'],
    ['Certificados', (int) $dados['certificados'], 'bi-award', 'primary'],
    ['Lucro', money((float) $dados['lucro']), 'bi-graph-up', 'success'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Período de <?= e(brDate($filtros['de'])) ?> a <?= e(brDate($filtros['ate'])) ?></p></div><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-danger" href="<?= e(url('admin/relatorios/exportar/pdf') . $query) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a><a class="btn btn-sm btn-outline-success" href="<?= e(url('admin/relatorios/exportar/xls') . $query) ?>"><i class="bi bi-file-earmark-excel"></i> XLS</a><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/relatorios/exportar/csv') . $query) ?>"><i class="bi bi-file-earmark-text"></i> CSV</a></div></div>
<div class="card p-3 mb-4"><form class="row g-2 align-items-end" method="get"><div class="col-auto"><label class="form-label small mb-1">De</label><input class="form-control form-control-sm" type="date" name="de" value="<?= e($filtros['de']) ?>"></div><div class="col-auto"><label class="form-label small mb-1">Até</label><input class="form-control form-control-sm" type="date" name="ate" value="<?= e($filtros['ate']) ?>"></div><div class="col-auto"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filtrar</button></div></form></div>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$label, $value, $icon, $color]): ?>
<div class="col-6 col-lg-3"><div class="card metric-card p-3"><i class="bi <?= e($icon) ?> metric-icon text-<?= e($color) ?>"></i><div class="small text-muted"><?= e($label) ?></div><div class="metric-value mt-2"><?= e((string) $value) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4"><div class="col-lg-7"><div class="card p-4"><h5 class="fw-bold">Matrículas x concluídos</h5><div style="height:300px"><canvas data-chart="<?= e(json_encode($chartData, JSON_UNESCAPED_UNICODE)) ?>"></canvas></div></div></div>
<div class="col-lg-5"><div class="card p-4"><h5 class="fw-bold">Cursos</h5><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Curso</th><th class="text-end">Matrículas</th></tr></thead><tbody>
<?php foreach ($dados['cursos'] as $curso): ?><tr><td class="small"><?= e($curso['nome']) ?></td><td class="text-end small"><span class="badge bg-primary rounded-pill"><?= (int) $curso['total'] ?></span></td></tr><?php endforeach; ?>
<?php if (!$dados['cursos']): ?><tr><td colspan="2" class="text-center text-muted py-3">Sem dados no período.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div>
