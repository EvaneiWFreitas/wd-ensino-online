<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title ?? 'Não encontrado') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet"></head>
<body class="auth-body"><div class="container py-5"><div class="mx-auto text-center" style="max-width:520px">
<i class="bi bi-compass display-1 text-primary"></i><h1 class="h3 mt-3">Página não encontrada</h1><p class="text-muted"><?= e($message ?? 'O endereço acessado não existe.') ?></p>
<a class="btn btn-primary" href="<?= e(url('')) ?>">Voltar ao início</a></div></div></body></html>
