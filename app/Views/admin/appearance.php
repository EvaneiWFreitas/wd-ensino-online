<?php
$identityCards = [
    ['site_logo', 'Logo do sistema', 'Exibida no cabeçalho do site e no painel administrativo.', 'bi-image', 'image/png,image/jpeg,image/webp'],
    ['site_favicon', 'Ícone da aba (favicon)', 'Exibido na aba do navegador ao abrir a plataforma.', 'bi-app', 'image/x-icon,image/png,image/jpeg,image/webp'],
    ['site_icon', 'Ícone do painel', 'Exibido ao lado do nome da instituição no painel.', 'bi-mortarboard-fill', 'image/png,image/jpeg,image/webp'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1"><i class="bi bi-palette text-primary"></i> Identidade do sistema</h4>
    <p class="text-muted small mb-0">Gerencie o nome, logo, ícones e os menus exibidos no site público.</p>
  </div>
  <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Ver site</a>
</div>

<div class="card mb-4">
  <div class="card-header fw-bold"><i class="bi bi-fonts"></i> Nome do sistema</div>
  <div class="card-body">
    <p class="text-muted small">Exibido no cabeçalho da página principal, no painel e nos documentos do sistema.</p>
    <form method="post" action="<?= e(url('admin/identidade')) ?>">
      <?= csrf_field() ?>
      <div class="row g-2 align-items-end">
        <div class="col-md-9">
          <label class="form-label small fw-semibold" for="site-name">Nome exibido</label>
          <input class="form-control" id="site-name" name="site_name" value="<?= e($siteName) ?>" maxlength="120" placeholder="Ex.: W&D Ensino Online" required>
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary w-100"><i class="bi bi-check2"></i> Salvar nome</button>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($identityCards as [$key, $label, $description, $icon, $accept]): ?>
    <?php $current = $identity[$key] ?? ''; ?>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-header fw-bold"><i class="bi <?= e($icon) ?>"></i> <?= e($label) ?></div>
        <div class="card-body">
          <p class="text-muted small"><?= e($description) ?></p>
          <div class="identity-preview mb-3">
            <?php if ($current !== ''): ?>
              <img src="<?= e(asset($current)) ?>" alt="Prévia de <?= e($label) ?>">
            <?php else: ?>
              <span class="text-muted small"><i class="bi <?= e($icon) ?> fs-3 d-block mb-1"></i>Sem imagem</span>
            <?php endif; ?>
          </div>
          <form method="post" enctype="multipart/form-data" action="<?= e(url('admin/identidade')) ?>">
            <?= csrf_field() ?>
            <label class="form-label small fw-semibold" for="arquivo-<?= e($key) ?>">Enviar arquivo</label>
            <input class="form-control form-control-sm" id="arquivo-<?= e($key) ?>" type="file" name="<?= e($key) ?>" accept="<?= e($accept) ?>">
            <?php if ($current !== ''): ?>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="remover_<?= e($key) ?>" id="remover-<?= e($key) ?>">
                <label class="form-check-label small text-muted" for="remover-<?= e($key) ?>">Remover imagem atual</label>
              </div>
              <small class="text-muted d-block text-break mt-1"><?= e($current) ?></small>
            <?php endif; ?>
            <small class="text-muted d-block mt-2">Imagem de até 3 MB.</small>
            <button class="btn btn-primary btn-sm w-100 mt-3">Salvar <?= e($label) ?></button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <strong><i class="bi bi-list"></i> Menus do sistema</strong>
      <div class="small text-muted">Itens de navegação exibidos no site público.</div>
    </div>
    <a class="btn btn-sm btn-primary" href="<?= e(url('admin/menus/criar')) ?>"><i class="bi bi-plus-lg"></i> Novo menu</a>
  </div>
  <div class="card-body">
    <?php if (!$menus): ?>
      <div class="alert alert-light border mb-0">Nenhum menu cadastrado. Crie o primeiro item para exibi-lo no site.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Nome</th><th>URL</th><th>Local</th><th>Ordem</th><th>Status</th><th class="text-end">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($menus as $menu): ?>
              <tr>
                <td class="fw-semibold"><?= e($menu['nome']) ?></td>
                <td class="small text-muted text-break"><?= e($menu['url']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($menu['local']) ?></span></td>
                <td><?= (int) $menu['ordem'] ?></td>
                <td><span class="badge <?= $menu['ativo'] ? 'bg-success' : 'bg-secondary' ?>"><?= $menu['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/menus/' . $menu['id'] . '/editar')) ?>" title="Editar menu"><i class="bi bi-pencil"></i></a>
                  <form class="d-inline" method="post" action="<?= e(url('admin/menus/' . $menu['id'] . '/excluir')) ?>" data-confirm="Excluir o menu <?= e($menu['nome']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" title="Excluir menu"><i class="bi bi-trash"></i></button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
