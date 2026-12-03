<?php
$institution = (string) setting('instituicao_nome', 'W&D Ensino Online');
$siteIcon = (string) setting('site_icon', '');
$favicon = (string) setting('site_favicon', '');
$brandIcon = $siteIcon !== '' ? $siteIcon : $favicon;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Acesso') . ' — ' . $institution) ?></title>
<?php if ($favicon !== ''): ?><link rel="icon" href="<?= e(asset($favicon)) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="container">
  <div class="row justify-content-center align-items-center min-vh-100">
    <div class="col-md-8 col-lg-5">
      <div class="text-center mb-4">
        <a class="auth-brand" href="<?= e(url('')) ?>"><?php if ($brandIcon !== ''): ?><img src="<?= e(asset($brandIcon)) ?>" alt=""><?php else: ?><i class="bi bi-mortarboard-fill"></i><?php endif; ?> <?= e($institution) ?></a>
        <p class="text-muted small mt-2">Plataforma de cursos e videoaulas</p>
      </div>
      <div class="card auth-card shadow-sm border-0">
        <div class="card-body p-4 p-md-5">
          <?php foreach (takeFlashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : 'success')) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
          <?php endforeach; ?>
          <?= $content ?>
        </div>
      </div>
      <p class="text-center text-muted small mt-3">© <?= date('Y') ?> <?= e($institution) ?></p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script>window.WD = { csrf: '<?= e(csrf_token()) ?>', url: '<?= e(APP_URL) ?>' };</script>
</body>
</html>
