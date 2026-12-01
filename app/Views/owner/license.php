<?php
$valida = !empty($status['valida']);
$dias = !empty($status['ilimitada']) ? 'Ilimitada' : ((int) ($status['dias_restantes'] ?? 0) . ' dia(s)');
$periodos = ['30' => '30 dias', '60' => '60 dias', '90' => '90 dias', '180' => '180 dias', '365' => '365 dias', 'personalizado' => 'Personalizado'];
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Controle de ativação e validade do sistema</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('proprietario')) ?>"><i class="bi bi-speedometer2"></i> Painel</a></div>
<div class="alert alert-<?= $valida ? 'success' : 'danger' ?> border"><div class="d-flex justify-content-between align-items-start"><div><h5 class="alert-heading fw-bold mb-1"><i class="bi <?= $valida ? 'bi-shield-check' : 'bi-shield-x' ?>"></i> Licença <?= $valida ? 'válida' : 'inválida' ?></h5><div class="small">Status: <strong><?= e(strtoupper((string) ($status['status'] ?? '-'))) ?></strong> · Dias restantes: <strong><?= e($dias) ?></strong></div><?php if (!empty($status['motivo'])): ?><hr><div class="mb-0"><?= e($status['motivo']) ?></div><?php endif; ?></div><span class="badge bg-<?= $valida ? 'success' : 'danger' ?> rounded-pill"><?= $valida ? 'Ativa' : 'Bloqueada' ?></span></div></div>
<div class="row g-4">
  <div class="col-lg-5"><div class="card p-4 h-100"><h5 class="fw-bold">Dados da licença</h5><hr>
    <div class="small mb-2"><span class="text-muted">Chave:</span> <code><?= e($licenca['chave'] ?? $status['chave'] ?? '-') ?></code></div>
    <div class="small mb-2"><span class="text-muted">Instituição:</span> <strong><?= e($licenca['instituicao'] ?? $status['instituicao'] ?? '-') ?></strong></div>
    <div class="small mb-2"><span class="text-muted">Responsável:</span> <?= e($licenca['responsavel'] ?? $status['responsavel'] ?? '-') ?></div>
    <div class="small mb-2"><span class="text-muted">E-mail:</span> <?= e($licenca['email_contato'] ?? $status['email'] ?? '-') ?></div>
    <div class="small mb-2"><span class="text-muted">Ativação:</span> <?= e(brDate($licenca['data_ativacao'] ?? $status['data_ativacao'] ?? null, true)) ?></div>
    <div class="small mb-2"><span class="text-muted">Vencimento:</span> <?= e(brDate($licenca['data_vencimento'] ?? $status['data_vencimento'] ?? null, true)) ?></div>
    <div class="small"><span class="text-muted">Dias contratados:</span> <?= (int) ($licenca['dias_contratados'] ?? 0) ?></div>
  </div></div>
  <div class="col-lg-7"><div class="card p-4 h-100"><h5 class="fw-bold">Ativar licença</h5><hr>
    <form method="post" action="<?= e(url('proprietario/licencas/ativar')) ?>"><?= csrf_field() ?>
      <div class="row g-3 align-items-end"><div class="col-md-7"><label class="form-label">Período</label><select class="form-select" name="periodo" id="periodo"><?php foreach ($periodos as $valor => $label): ?><option value="<?= e($valor) ?>" <?= (string) old('periodo', '30') === (string) $valor ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-5" id="diasWrap" style="display:none"><label class="form-label">Dias</label><input class="form-control" type="number" name="dias" min="1" value="<?= e((string) old('dias', '30')) ?>"></div>
      <div class="col-12"><button class="btn btn-primary"><i class="bi bi-unlock"></i> Ativar licença</button></div></div>
    </form>
    <hr><div class="d-flex flex-wrap gap-2">
      <form method="post" action="<?= e(url('proprietario/licencas/ilimitado')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success"><i class="bi bi-infinity"></i> Ativar ilimitado</button></form>
      <form method="post" action="<?= e(url('proprietario/licencas/suspender')) ?>" data-confirm="Tem certeza que deseja suspender a licença?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-pause-circle"></i> Suspender</button></form>
      <form method="post" action="<?= e(url('proprietario/licencas/reativar')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-counterclockwise"></i> Reativar</button></form>
    </div>
  </div></div>
  <div class="col-12"><div class="card p-4"><h5 class="fw-bold">Dados cadastrais</h5><hr>
    <form method="post" action="<?= e(url('proprietario/licencas/dados')) ?>"><?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Instituição</label><input class="form-control" name="instituicao" value="<?= e(old('instituicao', $licenca['instituicao'] ?? '')) ?>" required></div>
        <div class="col-md-6"><label class="form-label">CNPJ/CPF</label><input class="form-control" name="cnpj_cpf" value="<?= e(old('cnpj_cpf', $licenca['cnpj_cpf'] ?? '')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Responsável</label><input class="form-control" name="responsavel" value="<?= e(old('responsavel', $licenca['responsavel'] ?? '')) ?>" required></div>
        <div class="col-md-6"><label class="form-label">E-mail de contato</label><input class="form-control" type="email" name="email_contato" value="<?= e(old('email_contato', $licenca['email_contato'] ?? '')) ?>" required></div>
      </div>
      <div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar dados</button></div>
    </form>
  </div></div>
  <div class="col-12"><div class="card p-4"><h5 class="fw-bold">Histórico</h5><hr><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
    <thead><tr><th>Data</th><th>Ação</th><th>Usuário</th><th>Dias</th><th>Início</th><th>Fim</th><th>Detalhes</th></tr></thead>
    <tbody>
    <?php foreach ($historico as $evento): ?>
      <tr><td><?= e(brDate($evento['created_at'] ?? null, true)) ?></td><td><span class="badge bg-light text-dark border"><?= e($evento['acao']) ?></span></td><td><?= e($evento['usuario_nome'] ?? '-') ?></td><td><?= (int) ($evento['dias_adicionados'] ?? 0) ?></td><td><?= e(brDate($evento['data_inicio'] ?? null, true)) ?></td><td><?= e(brDate($evento['data_fim'] ?? null, true)) ?></td><td><small class="text-muted"><?= e(mb_strimwidth((string) ($evento['detalhes'] ?? ''), 0, 80, '...')) ?></small></td></tr>
    <?php endforeach; ?>
    <?php if (!$historico): ?><tr><td colspan="7" class="text-center text-muted py-4">Nenhum registro de ativação.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div></div>
</div>
<script>
(function () {
  var select = document.getElementById('periodo');
  var wrapper = document.getElementById('diasWrap');
  if (!select || !wrapper) return;
  function toggle() { wrapper.style.display = select.value === 'personalizado' ? 'block' : 'none'; }
  select.addEventListener('change', toggle);
  toggle();
})();
</script>
