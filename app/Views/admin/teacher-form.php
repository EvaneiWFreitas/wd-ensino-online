<?php
$t = $teacher ?? [];
$isEdit = !empty($t['id']);
$value = static fn(string $key, mixed $default = ''): mixed => old($key, $t[$key] ?? $default);
$userActive = (int) old('usuario_ativo', $t['usuario_ativo'] ?? 1) === 1;
$profileActive = (int) old('professor_ativo', $t['ativo'] ?? 1) === 1;
$photo = (string) ($t['foto'] ?? '');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
    <p class="text-muted small mb-0">Dados de acesso, contato e perfil profissional do professor responsável.</p>
  </div>
  <a class="btn btn-outline-secondary" href="<?= e(url('admin/professores')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a>
</div>

<div class="card p-4">
  <form method="post" enctype="multipart/form-data" action="<?= e($isEdit ? url('admin/professores/' . $t['id']) : url('admin/professores')) ?>">
    <?= csrf_field() ?>
    <div class="row g-4">
      <div class="col-lg-8">
        <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Dados de acesso</h2>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label" for="nome">Nome completo</label>
            <input class="form-control" id="nome" name="nome" value="<?= e($value('nome')) ?>" required>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="email">E-mail de acesso</label>
            <input class="form-control" id="email" type="email" name="email" value="<?= e($value('email')) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="senha"><?= $isEdit ? 'Nova senha (opcional)' : 'Senha de acesso' ?></label>
            <input class="form-control" id="senha" type="password" name="senha" autocomplete="new-password" <?= $isEdit ? '' : 'required minlength="8"' ?>>
            <small class="text-muted"><?= $isEdit ? 'Deixe em branco para manter a senha atual.' : 'Mínimo de 8 caracteres.' ?></small>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="telefone">Telefone</label>
            <input class="form-control" id="telefone" name="telefone" value="<?= e($value('telefone')) ?>" placeholder="(00) 00000-0000">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="cpf_cnpj">CPF/CNPJ</label>
            <input class="form-control" id="cpf_cnpj" name="cpf_cnpj" value="<?= e($value('cpf_cnpj')) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label d-block">Acesso ao painel</label>
            <div class="form-check form-switch mt-2">
              <input class="form-check-input" id="usuario_ativo" type="checkbox" name="usuario_ativo" value="1" <?= $userActive ? 'checked' : '' ?>>
              <label class="form-check-label small" for="usuario_ativo">Permitir login deste professor</label>
            </div>
          </div>
        </div>

        <h2 class="h6 text-uppercase text-muted fw-bold mb-3 mt-4">Perfil profissional</h2>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="especialidades">Especialidades</label>
            <input class="form-control" id="especialidades" name="especialidades" value="<?= e($value('especialidades')) ?>" placeholder="Ex.: HTML, CSS, JavaScript">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="taxa_comissao">Comissão (%)</label>
            <input class="form-control" id="taxa_comissao" type="number" step="0.01" min="0" max="100" name="taxa_comissao" value="<?= e($value('taxa_comissao', '70')) ?>">
          </div>
          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" id="professor_ativo" type="checkbox" name="professor_ativo" value="1" <?= $profileActive ? 'checked' : '' ?>>
              <label class="form-check-label small" for="professor_ativo">Perfil disponível para vincular a cursos</label>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label" for="biografia">Biografia</label>
            <textarea class="form-control" id="biografia" name="biografia" rows="4"><?= e($value('biografia')) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="formacao">Formação</label>
            <textarea class="form-control" id="formacao" name="formacao" rows="3"><?= e($value('formacao')) ?></textarea>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Foto</h2>
        <div class="border rounded-3 p-3 text-center">
          <img src="<?= e($photo !== '' ? asset($photo) : asset('img/avatar.svg')) ?>" alt="Foto do professor" class="rounded-circle mb-3" style="width:112px;height:112px;object-fit:cover">
          <input class="form-control" type="file" name="foto" accept="image/*">
          <small class="text-muted d-block mt-2">JPG, PNG ou WEBP, até 3 MB.</small>
          <?php if ($photo !== ''): ?>
            <div class="form-check text-start mt-3">
              <input class="form-check-input" id="remover_foto" type="checkbox" name="remover_foto" value="1" <?= old('remover_foto') ? 'checked' : '' ?>>
              <label class="form-check-label small" for="remover_foto">Remover foto atual</label>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="mt-4 d-flex gap-2">
      <button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar professor</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('admin/professores')) ?>">Cancelar</a>
    </div>
  </form>
</div>
<?php clearOld(); ?>
