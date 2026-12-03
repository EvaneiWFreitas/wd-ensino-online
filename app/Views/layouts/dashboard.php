<?php
$institution = (string) setting('instituicao_nome', 'W&D Ensino Online');
$logo = (string) setting('site_logo', '');
$siteIcon = (string) setting('site_icon', '');
$favicon = (string) setting('site_favicon', '');
$role = userRole();
$name = auth()['nome'] ?? 'Usuário';
$photo = auth()['foto'] ?? '';
$avatar = $photo !== '' ? asset($photo) : asset('img/avatar.svg');

$menus = [
    'administrador' => [
        ['admin', 'bi-speedometer2', 'Dashboard'],
        ['admin/cursos', 'bi-journal-code', 'Cursos'],
        ['admin/matriculas', 'bi-person-check', 'Matrículas'],
        ['admin/usuarios', 'bi-people', 'Usuários'],
        ['admin/professores', 'bi-person-video3', 'Professores'],
        ['admin/perfis', 'bi-person-badge', 'Perfis'],
        ['admin/permissoes/1', 'bi-key', 'Permissões'],
        ['admin/categorias', 'bi-grid', 'Categorias'],
        ['admin/planos', 'bi-card-checklist', 'Planos'],
        ['admin/produtos', 'bi-box', 'Produtos'],
        ['admin/pedidos', 'bi-cart-check', 'Pedidos'],
        ['admin/pagamentos', 'bi-credit-card', 'Pagamentos'],
        ['admin/assinaturas', 'bi-calendar-check', 'Assinaturas'],
        ['admin/comissoes', 'bi-cash-coin', 'Comissões'],
        ['admin/despesas', 'bi-wallet2', 'Despesas'],
        ['admin/avaliacoes', 'bi-clipboard-check', 'Avaliações'],
        ['admin/certificados', 'bi-award', 'Certificados'],
        ['admin/cupons', 'bi-ticket', 'Cupons'],
        ['admin/banners', 'bi-image', 'Banners'],
        ['admin/fundos', 'bi-images', 'Imagens de fundo'],
        ['admin/depoimentos', 'bi-chat-quote', 'Depoimentos'],
        ['admin/comentarios', 'bi-chat-left-text', 'Moderação de comentários'],
        ['admin/faqs', 'bi-question-circle', 'FAQ'],
        ['admin/paginas', 'bi-file-text', 'Páginas'],
        ['admin/menus', 'bi-list', 'Menus do sistema'],
        ['admin/identidade', 'bi-palette', 'Identidade do sistema'],
        ['admin/notificacoes', 'bi-bell', 'Notificações'],
        ['admin/contatos', 'bi-envelope', 'Mensagens'],
        ['admin/relatorios', 'bi-bar-chart', 'Relatórios'],
        ['admin/configuracoes', 'bi-gear', 'Configurações'],
        ['admin/logs', 'bi-clock-history', 'Logs'],
        ['admin/backup', 'bi-database', 'Backup'],
    ],
    'professor' => [
        ['professor', 'bi-speedometer2', 'Dashboard'],
        ['professor/cursos', 'bi-journal-code', 'Meus cursos'],
        ['professor/alunos', 'bi-people', 'Alunos'],
        ['professor/duvidas', 'bi-question-circle', 'Dúvidas'],
        ['professor/avaliacoes', 'bi-star', 'Avaliações'],
        ['professor/relatorios', 'bi-bar-chart', 'Desempenho'],
        ['professor/comissoes', 'bi-cash-coin', 'Comissões'],
        ['professor/perfil', 'bi-person', 'Meu perfil'],
    ],
    'aluno' => [
        ['aluno', 'bi-speedometer2', 'Dashboard'],
        ['aluno/cursos', 'bi-journal-bookmark', 'Meus cursos'],
        ['aluno/listas', 'bi-heart', 'Favoritos'],
        ['aluno/avaliacoes', 'bi-clipboard-check', 'Avaliações'],
        ['aluno/certificados', 'bi-award', 'Certificados'],
        ['aluno/financeiro', 'bi-credit-card', 'Financeiro'],
        ['aluno/notificacoes', 'bi-bell', 'Notificações'],
        ['aluno/perfil', 'bi-person', 'Meu perfil'],
    ],
    'proprietario' => [
        ['proprietario', 'bi-speedometer2', 'Dashboard'],
        ['proprietario/licencas', 'bi-shield-lock', 'Licenciamento'],
        ['admin/configuracoes', 'bi-gear', 'Configurações'],
    ],
];
if (!isset($menus[$role])) {
    $menus[$role] = $menus['administrador'];
}
$unread = 0;
try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notificacoes WHERE (usuario_id = ? OR usuario_id IS NULL) AND lida = 0');
    $stmt->execute([userId()]);
    $unread = (int) $stmt->fetchColumn();
} catch (Throwable) {
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Painel') . ' — ' . $institution) ?></title>
<?php if ($favicon !== ''): ?><link rel="icon" href="<?= e(asset($favicon)) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="app-body">
<div class="sidebar" id="sidebar">
  <a class="sidebar-brand" href="<?= e(url($role === 'aluno' ? 'aluno' : ($role === 'professor' ? 'professor' : ($role === 'proprietario' ? 'proprietario' : 'admin')))) ?>">
    <?php if ($logo !== ''): ?>
      <img src="<?= e(asset($logo)) ?>" alt="<?= e($institution) ?>">
    <?php else: ?>
      <?php if ($siteIcon !== ''): ?><img src="<?= e(asset($siteIcon)) ?>" alt=""><?php else: ?><i class="bi bi-mortarboard-fill"></i><?php endif; ?>
      <span><?= e($institution) ?></span>
    <?php endif; ?>
  </a>
  <div class="sidebar-label">MENU PRINCIPAL</div>
  <nav class="sidebar-nav">
    <?php foreach ($menus[$role] as [$path, $icon, $label]): ?>
      <a class="nav-link <?= e(activeRoute($path)) ?>" href="<?= e(url($path)) ?>"><i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a class="nav-link" href="<?= e(url('')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i><span>Ver site</span></a>
    <a class="nav-link" href="<?= e(url('logout')) ?>"><i class="bi bi-box-arrow-left"></i><span>Sair</span></a>
  </div>
</div>

<div class="content-wrap">
  <header class="topbar">
    <button class="btn btn-link d-lg-none" id="menuToggle" aria-label="Abrir menu"><i class="bi bi-list fs-4"></i></button>
    <div class="topbar-search d-none d-md-block"><i class="bi bi-search"></i><?php if ($siteIcon !== ''): ?><img src="<?= e(asset($siteIcon)) ?>" alt="" class="topbar-site-icon"><?php endif; ?><?= e($institution) ?></div>
    <div class="ms-auto d-flex align-items-center gap-2">
      <button class="btn btn-link text-dark" id="themeToggle" title="Tema"><i class="bi bi-moon-stars"></i></button>
      <a class="btn btn-link text-dark position-relative" href="<?= e(url($role === 'aluno' ? 'aluno/notificacoes' : 'admin/notificacoes')) ?>" title="Notificações">
        <i class="bi bi-bell fs-5"></i>
        <?php if ($unread > 0): ?><span class="badge bg-danger rounded-pill position-absolute top-0 start-100 translate-middle"><?= (int) $unread ?></span><?php endif; ?>
      </a>
      <div class="dropdown">
        <button class="btn btn-sm btn-light border d-flex align-items-center gap-2" data-bs-toggle="dropdown">
          <img src="<?= e($avatar) ?>" alt="Foto" class="avatar-sm rounded-circle">
          <span class="d-none d-sm-inline small fw-semibold"><?= e($name) ?></span><i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="<?= e(url($role === 'aluno' ? 'aluno/perfil' : ($role === 'professor' ? 'professor/perfil' : 'admin/configuracoes'))) ?>"><i class="bi bi-person"></i> Meu perfil</a></li>
          <li><a class="dropdown-item" href="<?= e(url('logout')) ?>"><i class="bi bi-box-arrow-left"></i> Sair</a></li>
        </ul>
      </div>
    </div>
  </header>

  <main class="p-3 p-lg-4">
    <?php foreach (takeFlashes() as $flash): ?>
      <div class="alert alert-<?= e(in_array($flash['type'], ['danger', 'warning', 'success', 'info'], true) ? $flash['type'] : 'info') ?> alert-dismissible fade show">
        <?= e($flash['message']) ?><button class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endforeach; ?>
    <?php if (!empty($errors) && is_array($errors)): ?>
      <div class="alert alert-danger">Verifique os campos destacados.</div>
    <?php endif; ?>
    <?= $content ?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script>window.WD = { csrf: '<?= e(csrf_token()) ?>', url: '<?= e(APP_URL) ?>' };</script>
</body>
</html>
