<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Atualize suas informações profissionais.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('professor')) ?>"><i class="bi bi-arrow-left"></i> Voltar</a></div>
<div class="card p-4"><form method="post" enctype="multipart/form-data" action="<?= e(url('professor/perfil')) ?>"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Nome</label><input class="form-control" value="<?= e($perfil['nome'] ?? '') ?>" disabled></div>
  <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" value="<?= e($perfil['email'] ?? '') ?>" disabled></div>
  <div class="col-12"><label class="form-label">Biografia</label><textarea class="form-control" name="biografia" rows="4"><?= e(old('biografia', $perfil['biografia'] ?? '')) ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Formação</label><textarea class="form-control" name="formacao" rows="3"><?= e(old('formacao', $perfil['formacao'] ?? '')) ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Especialidades</label><textarea class="form-control" name="especialidades" rows="3"><?= e(old('especialidades', $perfil['especialidades'] ?? '')) ?></textarea></div>
  <div class="col-12"><label class="form-label">Foto</label><?php if (!empty($perfil['foto'])): ?><div class="mb-2"><img src="<?= e(asset($perfil['foto'])) ?>" alt="Foto" class="avatar-sm rounded-circle"></div><?php endif; ?><input class="form-control" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div>
</div>
<div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2"></i> Salvar</button></div>
</form></div>
