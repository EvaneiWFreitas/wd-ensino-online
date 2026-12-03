<?php $curso = $curso ?? null; $plano = $plano ?? null; $courseQuery = !empty($curso) ? '?curso_id=' . (int) $curso['id'] : ''; ?>
<h3 class="fw-bold mb-1"><?= !empty($curso) ? 'Criar conta e se matricular' : (!empty($plano) ? 'Criar conta e ativar plano' : 'Criar conta de aluno') ?></h3><p class="text-muted small mb-4">É rápido e gratuito.</p>
<?php if (!empty($curso)): ?><div class="alert alert-primary small"><i class="bi bi-mortarboard"></i> Curso selecionado: <strong><?= e($curso['nome']) ?></strong><?php if ((int) $curso['gratuito'] === 1): ?><br>A matrícula será concluída automaticamente após o cadastro.<?php else: ?><br>Após o cadastro, você poderá adicionar o curso ao carrinho.<?php endif; ?></div><?php elseif (!empty($plano)): ?><div class="alert alert-primary small"><i class="bi bi-stars"></i> Plano selecionado: <strong><?= e($plano['nome']) ?></strong><br>O plano gratuito será ativado automaticamente após o cadastro.</div><?php endif; ?>
<form method="post" action="<?= e(url('registrar')) ?>"><?= csrf_field() ?>
  <?php if (!empty($curso)): ?><input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>"><?php elseif (!empty($plano)): ?><input type="hidden" name="plano_id" value="<?= (int) $plano['id'] ?>"><?php endif; ?>
  <div class="row g-3"><div class="col-12"><label class="form-label">Nome completo</label><input class="form-control" name="nome" value="<?= e(old('nome')) ?>" required></div>
  <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Telefone</label><input class="form-control" name="telefone"></div>
  <div class="col-md-6"><label class="form-label">CPF</label><input class="form-control" name="cpf"></div>
  <div class="col-md-6"><label class="form-label">Data de nascimento</label><input class="form-control" type="date" name="data_nascimento"></div>
  <div class="col-12"><label class="form-label">Senha</label><input class="form-control" type="password" name="senha" minlength="8" required></div>
  </div>
  <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="consentimento_lgpd" value="1" id="lgpd" required><label class="form-check-label small text-muted" for="lgpd">Concordo com o tratamento dos meus dados conforme a política de privacidade e a LGPD.</label></div>
  <button class="btn btn-primary w-100 py-2 mt-3">Criar conta</button>
  <p class="text-center small mt-3 mb-0">Já tem conta? <a href="<?= e(url('login' . $courseQuery)) ?>">Entrar</a></p>
</form>
