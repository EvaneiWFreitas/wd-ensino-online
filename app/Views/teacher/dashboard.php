<?php
$cards = [
    ['Meus cursos', $cursos, 'bi-journal-code', 'primary', 'professor/cursos'],
    ['Alunos', $alunos, 'bi-people', 'info', 'professor/alunos'],
    ['Dúvidas abertas', $duvidas, 'bi-question-circle', 'warning', 'professor/duvidas'],
    ['Comissões', money((float) $comissoes), 'bi-cash-stack', 'success', 'professor/comissoes'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Visão geral do seu painel — <?= e(date('d/m/Y')) ?></p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('professor/perfil')) ?>"><i class="bi bi-person"></i> Meu perfil</a></div>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$label, $value, $icon, $color, $link]): ?>
<div class="col-6 col-lg-3"><a class="text-decoration-none" href="<?= e(url($link)) ?>"><div class="card metric-card p-3"><i class="bi <?= e($icon) ?> metric-icon text-<?= e($color) ?>"></i><div class="small text-muted"><?= e($label) ?></div><div class="metric-value mt-2"><?= e((string) $value) ?></div></div></a></div>
<?php endforeach; ?>
</div>
<div class="card p-4"><h5 class="fw-bold mb-3">Atalhos</h5><div class="d-flex flex-wrap gap-2">
<a class="btn btn-outline-primary" href="<?= e(url('professor/cursos')) ?>"><i class="bi bi-journal-code"></i> Meus cursos</a>
<a class="btn btn-outline-info" href="<?= e(url('professor/alunos')) ?>"><i class="bi bi-people"></i> Alunos</a>
<a class="btn btn-outline-warning" href="<?= e(url('professor/duvidas')) ?>"><i class="bi bi-question-circle"></i> Dúvidas</a>
<a class="btn btn-outline-success" href="<?= e(url('professor/comissoes')) ?>"><i class="bi bi-cash-coin"></i> Comissões</a>
<a class="btn btn-outline-secondary" href="<?= e(url('professor/relatorios')) ?>"><i class="bi bi-bar-chart"></i> Desempenho</a>
<a class="btn btn-outline-dark" href="<?= e(url('professor/avaliacoes')) ?>"><i class="bi bi-star"></i> Avaliações</a>
</div></div>
