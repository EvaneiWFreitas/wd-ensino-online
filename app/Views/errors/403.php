<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title ?? 'Acesso negado') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet"></head>
<body class="auth-body"><div class="container py-5"><div class="mx-auto card border-0 shadow-sm" style="max-width:520px"><div class="card-body p-5 text-center">
<i class="bi bi-shield-x display-1 text-danger"></i><h1 class="h4 mt-3">Acesso negado</h1><p class="text-muted">Você não tem permissão para acessar esta área.</p>
<a class="btn btn-primary" href="<?= e(url('')) ?>">Voltar ao início</a></div></div></div></body></html>
