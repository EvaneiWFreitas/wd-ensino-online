<?php $rows = $rows ?? []; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Professores responsáveis</h1>
    <p class="text-muted small mb-0">Gerencie dados de acesso, contato e perfil profissional. Total: <?= (int) $info['total'] ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('admin/professores/criar')) ?>"><i class="bi bi-plus-lg"></i> Novo professor</a>
</div>

<div class="card">
  <div class="p-3 border-bottom">
    <form class="d-flex flex-wrap gap-2" method="get" action="<?= e(url('admin/professores')) ?>">
      <input class="form-control" style="max-width:360px" name="q" value="<?= e($search) ?>" placeholder="Nome, e-mail, formação ou especialidade">
      <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Buscar</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('admin/professores')) ?>">Limpar</a>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Professor</th>
          <th>Contato</th>
          <th>Especialidades</th>
          <th class="text-center">Cursos</th>
          <th class="text-center">Comissão</th>
          <th>Status</th>
          <th class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $row): ?>
        <?php $avatar = !empty($row['foto']) ? asset((string) $row['foto']) : asset('img/avatar.svg'); ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?= e($avatar) ?>" alt="" class="avatar-sm rounded-circle">
              <div>
                <strong class="d-block"><?= e($row['nome']) ?></strong>
                <span class="small text-muted"><?= e($row['email']) ?></span>
              </div>
            </div>
          </td>
          <td class="small">
            <?php if (!empty($row['telefone'])): ?><div><i class="bi bi-telephone"></i> <?= e($row['telefone']) ?></div><?php endif; ?>
            <?php if (!empty($row['cpf_cnpj'])): ?><div class="text-muted"><?= e($row['cpf_cnpj']) ?></div><?php endif; ?>
            <?php if (empty($row['telefone']) && empty($row['cpf_cnpj'])): ?><span class="text-muted">-</span><?php endif; ?>
          </td>
          <td class="small"><?= e(mb_strimwidth((string) ($row['especialidades'] ?? '-'), 0, 60, '...')) ?></td>
          <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) $row['total_cursos'] ?></span></td>
          <td class="text-center small fw-semibold"><?= e(number_format((float) $row['taxa_comissao'], 2, ',', '.')) ?>%</td>
          <td>
            <span class="badge <?= (int) $row['usuario_ativo'] ? 'bg-success' : 'bg-secondary' ?>">Acesso <?= (int) $row['usuario_ativo'] ? 'ativo' : 'inativo' ?></span>
            <span class="badge <?= (int) $row['ativo'] ? 'bg-success' : 'bg-secondary' ?>">Perfil <?= (int) $row['ativo'] ? 'ativo' : 'inativo' ?></span>
          </td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/professores/' . $row['id'] . '/editar')) ?>" title="Editar"><i class="bi bi-pencil"></i></a>
            <form class="d-inline" method="post" action="<?= e(url('admin/professores/' . $row['id'] . '/excluir')) ?>" data-confirm="Excluir o professor <?= e($row['nome']) ?>? Os cursos vinculados serão desvinculados.">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Nenhum professor responsável cadastrado.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($info['pages'] > 1): ?>
    <div class="p-3">
      <nav>
        <ul class="pagination pagination-sm mb-0">
          <?php for ($p = 1; $p <= $info['pages']; $p++): ?>
            <li class="page-item <?= $p === $info['page'] ? 'active' : '' ?>"><a class="page-link" href="<?= e(url('admin/professores') . '?page=' . $p . '&q=' . urlencode($search)) ?>"><?= (int) $p ?></a></li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>
