<h3 class="fw-bold mb-1">Criar conta de aluno</h3><p class="text-muted small mb-4">É rápido e gratuito.</p>
<form method="post" action="<?= e(url('registrar')) ?>"><?= csrf_field() ?>
  <div class="row g-3"><div class="col-12"><label class="form-label">Nome completo</label><input class="form-control" name="nome" value="<?= e(old('nome')) ?>" required></div>
  <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Telefone</label><input class="form-control" name="telefone"></div>
  <div class="col-md-6"><label class="form-label">CPF</label><input class="form-control" name="cpf"></div>
  <div class="col-md-6"><label class="form-label">Data de nascimento</label><input class="form-control" type="date" name="data_nascimento"></div>
  <div class="col-12"><label class="form-label">Senha</label><input class="form-control" type="password" name="senha" minlength="8" required></div>
  </div>
  <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="consentimento_lgpd" value="1" id="lgpd" required><label class="form-check-label small text-muted" for="lgpd">Concordo com o tratamento dos meus dados conforme a política de privacidade e a LGPD.</label></div>
  <button class="btn btn-primary w-100 py-2 mt-3">Criar conta</button>
  <p class="text-center small mt-3 mb-0">Já tem conta? <a href="<?= e(url('login')) ?>">Entrar</a></p>
</form>
