<div class="container py-5"><h1 class="section-title mb-4">Finalizar compra</h1>
<div class="row g-4"><div class="col-lg-7"><div class="card p-4"><form method="post" action="<?= e(url('checkout')) ?>"><?= csrf_field() ?>
<div class="row g-3"><div class="col-12"><label class="form-label">Cupom de desconto (opcional)</label><input class="form-control" name="cupom" value="<?= e(old('cupom')) ?>"></div>
<div class="col-12"><label class="form-label">Forma de pagamento</label>
<select class="form-select" name="gateway" required><?php foreach ($gateways as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div></div>
<div class="alert alert-info small mt-3"><i class="bi bi-shield-check"></i> O pagamento só será confirmado pelo webhook do gateway ou pelo administrador. O retorno do navegador não libera o curso.</div>
<button class="btn btn-primary w-100 mt-3">Confirmar pedido</button></form></div></div>
<div class="col-lg-5"><div class="card p-4"><h5 class="fw-bold">Resumo</h5><hr><?php foreach ($itens as $item): ?><div class="d-flex justify-content-between small mb-2"><span><?= e($item['nome']) ?></span><span><?= e(money((float) $item['preco'])) ?></span></div><?php endforeach; ?><hr><div class="d-flex justify-content-between fw-bold"><span>Total</span><span class="text-primary"><?= e(money($total)) ?></span></div></div></div></div></div></div>
