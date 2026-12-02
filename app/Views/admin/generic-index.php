<?php $key = (string) ($key ?? ''); ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($config['label']) ?></h1><p class="text-muted small mb-0">Total de registros: <?= (int) $info['total'] ?></p></div><a class="btn btn-primary" href="<?= e(url('admin/' . $key . '/criar')) ?>"><i class="bi bi-plus-lg"></i> Novo registro</a></div>
<?php if ($key === 'fundos'): ?><div class="alert alert-info small"><i class="bi bi-info-circle"></i> As imagens ativas são exibidas em um slideshow no topo da página inicial. Enquanto não houver imagens cadastradas aqui, o site usa as imagens dos banners.</div><?php endif; ?>
<div class="card">
  <div class="p-3 border-bottom"><form class="d-flex gap-2" method="get"><input class="form-control" style="max-width:360px" name="q" value="<?= e($search) ?>" placeholder="Pesquisar..."><button class="btn btn-outline-primary">Buscar</button><a class="btn btn-outline-secondary" href="<?= e(url('admin/' . $key)) ?>">Limpar</a></form></div>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><?php foreach ($config['columns'] as $column): ?><th><?= e(str_replace('_', ' ', $column)) ?></th><?php endforeach; ?><th class="text-end">Ações</th></tr></thead><tbody>
  <?php foreach ($rows as $row): ?>
    <tr><?php foreach ($config['columns'] as $column): ?><td class="small"><?php
      if ($column === 'ativo' || $column === 'lido') { echo (int) $row[$column] ? '<span class="badge bg-success">Sim</span>' : '<span class="badge bg-secondary">Não</span>'; }
      elseif (in_array($column, ['imagem', 'foto'], true) && !empty($row[$column])) { echo '<img src="' . e(asset((string) $row[$column])) . '" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:8px">'; }
      elseif (str_contains((string) $column, 'preco') || $column === 'valor') { echo e(money((float) $row[$column])); }
      elseif ($column === 'perfil_id') { $p = db()->prepare('SELECT nome FROM perfis WHERE id = ?'); $p->execute([$row[$column]]); echo e($p->fetchColumn() ?: '-'); }
      else { echo e(mb_strimwidth((string) ($row[$column] ?? '-'), 0, 70, '...')); }
    ?></td><?php endforeach; ?>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/' . $key . '/' . $row['id'] . '/editar')) ?>" title="Editar"><i class="bi bi-pencil"></i></a>
    <?php if ($key === 'usuarios'): ?><a class="btn btn-sm btn-outline-info" href="<?= e(url('admin/permissoes/' . $row['id'])) ?>" title="Permissões"><i class="bi bi-key"></i></a><?php endif; ?>
    <form class="d-inline" method="post" action="<?= e(url('admin/' . $key . '/' . $row['id'] . '/excluir')) ?>" data-confirm="Excluir este registro?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="<?= count($config['columns']) + 1 ?>" class="text-center text-muted py-4">Nenhum registro encontrado.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if ($info['pages'] > 1): ?><div class="p-3"><nav><ul class="pagination pagination-sm mb-0"><?php for ($p = 1; $p <= $info['pages']; $p++): ?><li class="page-item <?= $p === $info['page'] ? 'active' : '' ?>"><a class="page-link" href="<?= e(url('admin/' . $key . '?page=' . $p . '&q=' . urlencode($search))) ?>"><?= (int) $p ?></a></li><?php endfor; ?></ul></nav></div><?php endif; ?>
</div>
