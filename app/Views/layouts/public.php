<?php
$institution = (string) setting('instituicao_nome', 'W&D Ensino Online');
$logo = (string) setting('site_logo', '');
$favicon = (string) setting('site_favicon', '');
$menus = $menus ?? db()->query("SELECT * FROM menus WHERE ativo = 1 AND local = 'principal' ORDER BY ordem, id")->fetchAll();
$userName = auth()['nome'] ?? null;
$unread = 0;
if (isAuthenticated()) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notificacoes WHERE (usuario_id = ? OR usuario_id IS NULL) AND lida = 0');
    $stmt->execute([userId()]);
    $unread = (int) $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= e($seo_descricao ?? 'Plataforma de ensino online ' . $institution . ' — cursos digitais, videoaulas e certificados.') ?>">
<title><?php $pageTitle = $title ?? $institution; echo e($pageTitle . ($pageTitle === $institution ? '' : ' — ' . $institution)); ?></title>
<?php if ($favicon !== ''): ?><link rel="icon" href="<?= e(asset($favicon)) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="public-body">
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2" href="<?= e(url('')) ?>">
      <?php if ($logo !== ''): ?><img src="<?= e(asset($logo)) ?>" alt="Logo" height="36"><?php else: ?><i class="bi bi-mortarboard-fill text-primary"></i><?php endif; ?>
      <span><?= e($institution) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPublico" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menuPublico">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="<?= e(url('')) ?>">Início</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('buscar')) ?>">Cursos</a></li>
        <?php foreach ($menus as $menu): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e($menu['url']) ?>" target="<?= e($menu['alvo']) ?>"><?= e($menu['nome']) ?></a></li>
        <?php endforeach; ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('')) ?>#contato">Contato</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-secondary" id="themeToggle" title="Tema claro/escuro"><i class="bi bi-moon-stars"></i></button>
        <?php if ($userName): ?>
          <?php $home = match (userRole()) { 'aluno' => 'aluno', 'professor' => 'professor', 'proprietario' => 'proprietario', default => 'admin' }; ?>
          <a class="btn btn-sm btn-primary" href="<?= e(url($home)) ?>"><i class="bi bi-speedometer2"></i> Painel</a>
          <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('logout')) ?>">Sair</a>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-primary" href="<?= e(url('login')) ?>">Entrar</a>
          <a class="btn btn-sm btn-primary" href="<?= e(url('registrar')) ?>">Criar conta</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<main>
  <?php foreach (takeFlashes() as $flash): ?>
    <div class="container mt-3"><div class="alert alert-<?= e($flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : 'success')) ?> alert-dismissible fade show"> <?= e($flash['message']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>

<footer class="footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h5 class="fw-bold">
          <?php if ($logo !== ''): ?><img src="<?= e(asset($logo)) ?>" alt="<?= e($institution) ?>" style="max-height:36px;max-width:180px;object-fit:contain" class="me-2"><?php else: ?><i class="bi bi-mortarboard-fill text-primary"></i><?php endif; ?>
          <?= e($institution) ?>
        </h5>
        <p class="text-muted small"><?= e((string) setting('instituicao_endereco', 'Ensino online de qualidade, acessível de qualquer lugar.')) ?></p>
        <a class="text-decoration-none me-2" href="<?= e((string) setting('social_instagram', 'https://instagram.com')) ?>" target="_blank" rel="noopener"><i class="bi bi-instagram"></i></a>
        <a class="text-decoration-none me-2" href="<?= e((string) setting('social_facebook', 'https://facebook.com')) ?>" target="_blank" rel="noopener"><i class="bi bi-facebook"></i></a>
        <a class="text-decoration-none me-2" href="<?= e((string) setting('social_youtube', 'https://youtube.com')) ?>" target="_blank" rel="noopener"><i class="bi bi-youtube"></i></a>
        <a class="text-decoration-none" href="mailto:<?= e((string) setting('instituicao_email', '')) ?>"><i class="bi bi-envelope"></i></a>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold">Navegação</h6>
        <ul class="list-unstyled small">
          <li><a class="text-muted text-decoration-none" href="<?= e(url('buscar')) ?>">Todos os cursos</a></li>
          <li><a class="text-muted text-decoration-none" href="<?= e(url('registrar')) ?>">Criar conta</a></li>
          <li><a class="text-muted text-decoration-none" href="<?= e(url('certificado/verificar')) ?>">Validar certificado</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold">Contato</h6>
        <p class="small text-muted mb-1"><i class="bi bi-envelope"></i> <?= e((string) setting('instituicao_email', '')) ?></p>
        <p class="small text-muted"><i class="bi bi-telephone"></i> <?= e((string) setting('instituicao_telefone', '')) ?></p>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('')) ?>#contato">Fale conosco</a>
      </div>
    </div>
    <hr>
    <div class="d-flex justify-content-between flex-wrap small text-muted">
      <span>© <?= date('Y') ?> <?= e($institution) ?>. Todos os direitos reservados.</span>
      <span>Política de privacidade · Termos de uso · LGPD</span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script>window.WD = { csrf: '<?= e(csrf_token()) ?>', url: '<?= e(APP_URL) ?>' };</script>
</body>
</html>
