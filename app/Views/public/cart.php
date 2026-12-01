<div class="container py-5"><h1 class="section-title mb-4">Carrinho de compras</h1>
<?php if (!$itens): ?><div class="alert alert-info">Seu carrinho está vazio. <a href="<?= e(url('buscar')) ?>">Ver cursos</a>.</div><?php else: ?>
<div class="card"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Item</th><th>Tipo</th><th class="text-end">Preço</th><th></th></tr></thead><tbody>
<?php foreach ($itens as $key => $item): ?><tr><td><strong><?= e($item['nome']) ?></strong></td><td class="text-muted"><?= e($item['item_tipo']) ?></td><td class="text-end"><?= e(money((float) $item['preco'])) ?></td>
<td><form method="post" action="<?= e(url('carrinho/remover/' . urlencode((string) $key))) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" title="Remover"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><th colspan="2" class="text-end">Total</th><th class="text-end"><?= e(money($total)) ?></th><th></th></tr></tfoot></table></div>
<div class="p-4 text-end"><a class="btn btn-outline-secondary" href="<?= e(url('')) ?>">Continuar comprando</a> <a class="btn btn-primary" href="<?= e(url('checkout')) ?>">Finalizar compra <i class="bi bi-arrow-right"></i></a></div></div>
<?php endif; ?>
</div>
