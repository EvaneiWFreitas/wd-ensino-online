<?php
$license = $license ?? \App\Services\LicenseService::check();
$contactEmail = $contactEmail ?? (string) setting('licenca_email', 'contato@wdensino.com.br');
$contactPhone = $contactPhone ?? (string) setting('licenca_telefone', '(11) 4000-0000');
$institution = (string) setting('instituicao_nome', 'W&D Ensino Online');
?>
<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sistema bloqueado — <?= e($institution) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet"></head>
<body class="auth-body"><div class="container py-5"><div class="card border-0 shadow-lg mx-auto" style="max-width:640px"><div class="card-body p-5 text-center">
<i class="bi bi-lock-fill display-1 text-primary"></i>
<h1 class="h3 mt-3">Sistema temporariamente bloqueado</h1>
<p class="text-muted">A licença desta instalação não está válida no momento.</p>
<div class="alert alert-warning text-start"><strong>Motivo:</strong> <?= e($license['motivo'] ?? 'Licença vencida ou suspensa.') ?></div>
<table class="table table-sm text-start">
<tr><th>Instituição</th><td><?= e($license['instituicao'] ?? $institution) ?></td></tr>
<tr><th>Chave da licença</th><td><code><?= e($license['chave'] ?? '-') ?></code></td></tr>
<tr><th>Data de ativação</th><td><?= e(brDate($license['data_ativacao'] ?? null, true)) ?></td></tr>
<tr><th>Vencimento</th><td><?= e(brDate($license['data_vencimento'] ?? null)) ?></td></tr>
<tr><th>Status</th><td><?= e(strtoupper((string) ($license['status'] ?? '-'))) ?></td></tr>
</table>
<hr>
<h6>Como renovar</h6>
<p class="small text-muted">Entre em contato com o responsável comercial informando a chave acima. O proprietário do sistema pode ativar novamente no painel exclusivo.</p>
<p class="small mb-0"><i class="bi bi-envelope"></i> <?= e($contactEmail) ?> &nbsp; <i class="bi bi-telephone"></i> <?= e($contactPhone) ?></p>
<p class="small mt-3"><a class="btn btn-outline-primary btn-sm" href="<?= e(url('login')) ?>">Acessar como proprietário</a></p>
<p class="text-muted small mb-0">Seus dados permanecem preservados. A exportação de dados do cliente continua disponível para o administrador.</p>
</div></div></div></body></html>
