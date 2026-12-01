<?php
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
$value = static function (string $key, string $fallback = '') use ($perfil): string {
    return (string) old($key, $perfil[$key] ?? $fallback);
};
$foto = auth()['foto'] ?? ($perfil['foto'] ?? '');
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Atualize seus dados pessoais e de acesso</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno')) ?>"><i class="bi bi-speedometer2"></i> Painel</a></div>
<div class="row g-4">
  <div class="col-lg-8"><div class="card p-4"><h5 class="fw-bold">Dados pessoais</h5><hr>
    <form method="post" enctype="multipart/form-data" action="<?= e(url('aluno/perfil')) ?>"><?= csrf_field() ?><input type="hidden" name="usuario_id" value="<?= userId() ?>">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nome</label><input class="form-control" name="nome" value="<?= e($value('nome')) ?>" required><?php if (!empty($errors['nome'])): ?><div class="small text-danger"><?= e($errors['nome']) ?></div><?php endif; ?></div>
        <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" value="<?= e($value('email')) ?>" required><?php if (!empty($errors['email'])): ?><div class="small text-danger"><?= e($errors['email']) ?></div><?php endif; ?></div>
        <div class="col-md-6"><label class="form-label">Telefone</label><input class="form-control" name="telefone" value="<?= e($value('telefone')) ?>"></div>
        <div class="col-md-6"><label class="form-label">CPF</label><input class="form-control" name="cpf" value="<?= e($value('cpf')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Data de nascimento</label><input class="form-control" type="date" name="data_nascimento" value="<?= e($value('data_nascimento')) ?>"></div>
        <div class="col-md-6"><label class="form-label">CEP</label><input class="form-control" name="cep" value="<?= e($value('cep')) ?>"></div>
        <div class="col-12"><label class="form-label">Endereço</label><input class="form-control" name="endereco" value="<?= e($value('endereco')) ?>"></div>
        <div class="col-md-8"><label class="form-label">Cidade</label><input class="form-control" name="cidade" value="<?= e($value('cidade')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Estado</label><input class="form-control" name="estado" maxlength="2" value="<?= e($value('estado')) ?>"></div>
        <div class="col-12"><label class="form-label">Foto de perfil</label><input class="form-control" type="file" name="foto" accept="image/*"><?php if ($foto): ?><small class="text-muted d-block mt-1">Atual: <?= e(basename((string) $foto)) ?></small><?php endif; ?></div>
      </div>
      <div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar alterações</button></div>
    </form>
  </div></div>
  <div class="col-lg-4"><div class="card p-4 mb-4"><h5 class="fw-bold">Alterar senha</h5><hr>
    <form method="post" action="<?= e(url('aluno/senha')) ?>"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Senha atual</label><input class="form-control" type="password" name="senha_atual" autocomplete="current-password" required></div>
      <div class="mb-3"><label class="form-label">Nova senha</label><input class="form-control" type="password" name="senha_nova" autocomplete="new-password" minlength="8" required><small class="text-muted">Mínimo de 8 caracteres.</small></div>
      <button class="btn btn-outline-primary"><i class="bi bi-key"></i> Atualizar senha</button>
    </form>
  </div>
  <div class="card p-4 text-center"><img src="<?= e($foto !== '' ? asset($foto) : asset('img/avatar.svg')) ?>" class="avatar-md rounded-circle mb-3" alt="Foto"><div class="fw-bold"><?= e($perfil['nome'] ?? 'Aluno') ?></div><small class="text-muted"><?= e($perfil['email'] ?? '') ?></small></div>
  </div>
</div>
