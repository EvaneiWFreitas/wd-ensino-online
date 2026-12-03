<?php $curso = $curso ?? null; $courseQuery = !empty($curso) ? '?curso_id=' . (int) $curso['id'] : ''; ?>
<h3 class="fw-bold mb-1">Bem-vindo de volta</h3><p class="text-muted small mb-4"><?= !empty($curso) ? 'Entre para concluir sua matrícula.' : 'Acesse sua conta para continuar estudando.' ?></p>
<?php $license = $license ?? \App\Services\LicenseService::check(); ?>
<?php if (!($license['valida'] ?? true)): ?><div class="alert alert-warning small">Acesso restrito à renovação da licença: <?= e($license['motivo']) ?></div><?php endif; ?>
<?php if (!empty($curso)): ?><div class="alert alert-primary small"><i class="bi bi-mortarboard"></i> Curso selecionado: <strong><?= e($curso['nome']) ?></strong></div><?php endif; ?>
<form method="post" action="<?= e(url('login')) ?>"><?= csrf_field() ?>
  <?php if (!empty($curso)): ?><input type="hidden" name="curso_id" value="<?= (int) $curso['id'] ?>"><?php endif; ?>
  <div class="mb-3"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>" required autofocus></div>
  <div class="mb-3"><label class="form-label">Senha</label><input class="form-control" type="password" name="senha" required></div>
  <div class="d-flex justify-content-between align-items-center mb-3"><a class="small text-decoration-none" href="<?= e(url('recuperar-senha')) ?>">Esqueci minha senha</a><a class="small text-decoration-none" href="<?= e(url('registrar' . $courseQuery)) ?>">Criar conta</a></div>
  <button class="btn btn-primary w-100 py-2">Entrar <i class="bi bi-arrow-right"></i></button>
</form>
