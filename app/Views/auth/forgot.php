<h3 class="fw-bold mb-1">Recuperar senha</h3><p class="text-muted small mb-4">Enviaremos um link válido por 1 hora.</p>
<form method="post" action="<?= e(url('recuperar-senha')) ?>"><?= csrf_field() ?><div class="mb-3"><label class="form-label">E-mail cadastrado</label><input class="form-control" type="email" name="email" required></div><button class="btn btn-primary w-100">Enviar link</button></form>
<p class="text-center small mt-3 mb-0"><a href="<?= e(url('login')) ?>">Voltar ao login</a></p>
