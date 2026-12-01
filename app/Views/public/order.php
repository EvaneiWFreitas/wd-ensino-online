<div class="container py-5"><div class="mx-auto" style="max-width:760px">
<div class="text-center mb-4"><i class="bi bi-hourglass-split display-1 text-primary"></i><h1 class="h3 mt-3">Pedido <?= e($pedido['codigo'] ?? ('#' . $pedido['id'])) ?></h1><p class="text-muted">Status: <span class="badge bg-warning text-dark"><?= e($pedido['status']) ?></span></p></div>
<div class="card p-4"><h5 class="fw-bold">Itens</h5><hr>
<?php foreach ($itens as $item): ?><div class="d-flex justify-content-between small mb-2"><span><?= e($item['nome']) ?></span><span><?= e(money((float) $item['preco'])) ?></span></div><?php endforeach; ?>
<hr><div class="d-flex justify-content-between fw-bold"><span>Total</span><span><?= e(money((float) $pedido['total'])) ?></span></div>
<div class="alert alert-info mt-3 mb-0 small">A liberação dos cursos ocorre somente após a confirmação do pagamento. Você receberá uma notificação e um e-mail quando isso acontecer.</div>
</div><div class="text-center mt-3"><a class="btn btn-outline-primary" href="<?= e(url($pedido && isAuthenticated() && userRole() === 'aluno' ? 'aluno/financeiro' : '')) ?>">Ver meu financeiro</a></div>
</div></div>
