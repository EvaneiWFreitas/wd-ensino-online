<?php
$emitir = [];
try {
    $stmt = db()->prepare('SELECT c.id, c.nome FROM matriculas m JOIN cursos c ON c.id = m.curso_id WHERE m.aluno_id = (SELECT id FROM alunos WHERE usuario_id = ? LIMIT 1) AND m.status = "concluida" AND c.certificado = 1 AND NOT EXISTS (SELECT 1 FROM certificados ce WHERE ce.aluno_id = m.aluno_id AND ce.curso_id = c.id AND ce.valido = 1) ORDER BY m.id DESC');
    $stmt->execute([userId()]);
    $emitir = $stmt->fetchAll();
} catch (Throwable) {
}
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Seus certificados digitais e validação</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('certificado/verificar')) ?>"><i class="bi bi-shield-check"></i> Validar certificado</a></div>
<?php if ($emitir): ?><div class="card border-success p-3 mb-4"><h6 class="fw-bold mb-3"><i class="bi bi-award text-success"></i> Certificados disponíveis para emissão</h6>
<?php foreach ($emitir as $curso): ?>
<form method="post" class="d-flex justify-content-between align-items-center border-top pt-2" action="<?= e(url('aluno/certificado/emitir/' . (int) $curso['id'])) ?>" data-real-action="<?= e(url('aluno/certificados/' . (int) $curso['id'] . '/emitir')) ?>"><?= csrf_field() ?><span class="small fw-semibold"><?= e($curso['nome']) ?></span><button class="btn btn-sm btn-success"><i class="bi bi-award"></i> Emitir certificado</button></form>
<?php endforeach; ?>
</div><?php endif; ?>
<div class="card p-4"><div class="table-responsive"><table class="table table-hover align-middle small mb-0">
  <thead><tr><th>Código</th><th>Curso</th><th>Emitido em</th><th>Carga horária</th><th class="text-end">Ações</th></tr></thead>
  <tbody>
  <?php foreach ($certificados as $certificado): $codigo = (string) $certificado['codigo']; ?>
    <tr>
      <td><code><?= e($codigo) ?></code></td>
      <td><strong><?= e($certificado['curso_nome'] ?? $certificado['nome_curso_snapshot'] ?? '-') ?></strong></td>
      <td><?= e(brDate($certificado['emitido_em'] ?? null, true)) ?></td>
      <td><?= (int) ($certificado['carga_horaria'] ?? 0) ?> h</td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('aluno/certificado/download/' . $codigo)) ?>" data-real-href="<?= e(url('aluno/certificados/' . $codigo . '/download')) ?>"><i class="bi bi-download"></i> Baixar</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('certificado/verificar?codigo=' . urlencode($codigo))) ?>"><i class="bi bi-shield-check"></i> Verificar</a>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$certificados): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum certificado emitido até o momento.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<script>
document.querySelectorAll('[data-real-action]').forEach(function (form) {
  form.addEventListener('submit', function () { form.action = form.dataset.realAction; });
});
document.querySelectorAll('[data-real-href]').forEach(function (link) {
  link.addEventListener('click', function () { link.href = link.dataset.realHref; });
});
</script>
