<?php
$videoUrl = trim((string) ($aula['video_url'] ?? ''));
$embed = '';
if ($videoUrl !== '') {
    $provider = strtolower((string) ($aula['video_provider'] ?? 'externo'));
    if ($provider === 'youtube' || str_contains($videoUrl, 'youtube.com') || str_contains($videoUrl, 'youtu.be')) {
        $videoId = preg_match('~(?:v=|youtu\.be/|embed/|shorts/)([\w-]{11})~', $videoUrl, $match) ? $match[1] : '';
        $embed = $videoId !== '' ? 'https://www.youtube-nocookie.com/embed/' . $videoId : $videoUrl;
    } elseif ($provider === 'vimeo' || str_contains($videoUrl, 'vimeo.com')) {
        $embed = preg_match('~vimeo\.com/(?:video/)?(\d+)~', $videoUrl, $match) ? 'https://player.vimeo.com/video/' . $match[1] : $videoUrl;
    } else {
        $embed = $videoUrl;
    }
}
$position = (int) ($progresso['posicao_segundos'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><nav class="small text-muted"><a class="text-decoration-none" href="<?= e(url('aluno/cursos')) ?>">Meus cursos</a> / <a class="text-decoration-none" href="<?= e(url('curso/' . $aula['curso_slug'])) ?>"><?= e($aula['curso_nome']) ?></a> / <?= e($aula['modulo_titulo']) ?></nav><h1 class="h4 fw-bold mb-0"><?= e($aula['titulo']) ?></h1></div>
  <?php if (!empty($temAcesso)): ?><span class="badge bg-success"><i class="bi bi-unlock"></i> Acesso liberado</span><?php else: ?><span class="badge bg-warning text-dark"><i class="bi bi-lock"></i> Aula gratuita</span><?php endif; ?>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card p-3 mb-4" id="lessonPlayer" data-progress-url="<?= e(url('aluno/progresso')) ?>" data-lesson-id="<?= (int) $aula['id'] ?>" data-position="<?= $position ?>">
      <?php if ($embed !== ''): ?>
        <iframe id="player" class="w-100 rounded" style="height:460px" src="<?= e($embed) ?>" title="<?= e($aula['titulo']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
      <?php elseif (($aula['tipo'] ?? '') === 'texto'): ?>
        <div class="bg-light border rounded p-4 text-center text-muted"><i class="bi bi-file-text fs-2 text-primary d-block mb-1"></i><span class="small">Aula em formato de leitura</span></div>
      <?php else: ?>
        <div id="player" class="bg-dark rounded d-flex flex-column align-items-center justify-content-center text-white" style="height:360px"><i class="bi bi-play-circle fs-1"></i><small>Sem vídeo disponível</small></div>
      <?php endif; ?>
      <div class="d-flex justify-content-between align-items-center mt-3">
        <small class="text-muted"><i class="bi bi-clock"></i> <?= e(gmdate('i:s', (int) ($aula['duracao_segundos'] ?? 0))) ?> · Progresso salvo em <?= e(gmdate('i:s', $position)) ?></small>
        <button type="button" class="btn btn-sm btn-success" id="concluirAula" data-lesson-id="<?= (int) $aula['id'] ?>" data-position="<?= $position ?>" <?= !empty($progresso['concluida']) ? 'disabled' : '' ?>><i class="bi bi-check2"></i> <?= !empty($progresso['concluida']) ? 'Concluída' : 'Marcar como concluída' ?></button>
      </div>
    </div>
    <div class="card p-4 mb-4"><h5 class="fw-bold">Conteúdo da aula</h5><hr><div class="text-muted"><?= nl2br(e($aula['conteudo'] ?? '')) ?></div><?php if (empty($aula['conteudo'])): ?><p class="text-muted small mb-0">Esta aula não possui texto complementar.</p><?php endif; ?></div>
    <div class="card p-4 mb-4"><h5 class="fw-bold"><i class="bi bi-paperclip"></i> Materiais</h5><hr>
      <?php foreach ($materiais as $material): $href = !empty($material['url_externa']) ? $material['url_externa'] : (!empty($material['caminho']) ? asset($material['caminho']) : '#'); ?>
        <a class="d-flex justify-content-between align-items-center border-bottom py-2 text-decoration-none text-reset small" href="<?= e($href) ?>" target="_blank" rel="noopener"><span><i class="bi bi-file-earmark-text text-primary me-2"></i><?= e($material['titulo']) ?></span><span class="badge bg-light text-dark border"><?= e(strtoupper((string) $material['tipo'])) ?></span></a>
      <?php endforeach; ?>
      <?php if (!$materiais): ?><p class="text-muted small mb-0">Nenhum material disponível para esta aula.</p><?php endif; ?>
    </div>
    <div class="row g-4">
      <div class="col-md-6"><div class="card p-4 h-100"><h5 class="fw-bold"><i class="bi bi-pencil-square"></i> Anotações</h5><hr>
        <?php foreach ($anotacoes as $nota): ?>
          <div class="border-bottom pb-2 mb-2"><div class="d-flex justify-content-between"><strong class="small"><?= e($nota['titulo'] ?: 'Anotação') ?></strong><small class="text-muted"><?= e(gmdate('i:s', (int) $nota['tempo_segundos'])) ?></small></div><div class="small text-muted"><?= nl2br(e($nota['conteudo'])) ?></div><form method="post" action="<?= e(url('aluno/anotacoes/' . (int) $nota['id'] . '/excluir')) ?>" data-confirm="Excluir esta anotação?"><?= csrf_field() ?><button class="btn btn-link btn-sm p-0 text-danger">Excluir</button></form></div>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('aluno/anotacoes')) ?>"><?= csrf_field() ?><input type="hidden" name="aula_id" value="<?= (int) $aula['id'] ?>"><input type="hidden" name="tempo_segundos" value="<?= $position ?>">
          <input class="form-control form-control-sm mb-2" name="titulo" placeholder="Título (opcional)" maxlength="150">
          <textarea class="form-control form-control-sm mb-2" name="conteudo" rows="3" placeholder="Escreva sua anotação" required></textarea>
          <button class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Salvar anotação</button>
        </form>
      </div></div>
      <div class="col-md-6"><div class="card p-4 h-100"><h5 class="fw-bold"><i class="bi bi-question-circle"></i> Tirar dúvida</h5><hr>
        <form method="post" action="<?= e(url('aluno/duvidas')) ?>"><?= csrf_field() ?><input type="hidden" name="curso_id" value="<?= (int) $aula['curso_id'] ?>"><input type="hidden" name="aula_id" value="<?= (int) $aula['id'] ?>">
          <input class="form-control form-control-sm mb-2" name="assunto" placeholder="Assunto" required>
          <textarea class="form-control form-control-sm mb-2" name="mensagem" rows="3" placeholder="Descreva sua dúvida" required></textarea>
          <button class="btn btn-sm btn-outline-primary"><i class="bi bi-send"></i> Enviar ao professor</button>
        </form>
      </div></div>
    </div>
    <div class="card p-4 mt-4"><h5 class="fw-bold"><i class="bi bi-chat-left-text"></i> Comentários da aula</h5><hr>
      <?php foreach ($comentarios ?? [] as $com): ?>
        <div class="border-bottom pb-2 mb-2"><div class="d-flex justify-content-between"><strong class="small"><?= e($com['usuario_nome'] ?? 'Aluno') ?></strong><small class="text-muted"><?= e(brDate($com['created_at'] ?? null, true)) ?></small></div><div class="small text-muted"><?= nl2br(e($com['conteudo'])) ?></div></div>
      <?php endforeach; ?>
      <?php if (empty($comentarios)): ?><p class="text-muted small">Nenhum comentário aprovado ainda.</p><?php endif; ?>
      <form class="mt-2" method="post" action="<?= e(url('aluno/comentarios')) ?>"><?= csrf_field() ?><input type="hidden" name="curso_id" value="<?= (int) $aula['curso_id'] ?>"><input type="hidden" name="aula_id" value="<?= (int) $aula['id'] ?>">
        <textarea class="form-control form-control-sm mb-2" name="conteudo" rows="2" placeholder="Deixe um comentário sobre esta aula" required></textarea>
        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-chat"></i> Enviar comentário</button>
      </form>
    </div>
  </div>
  <div class="col-lg-4"><div class="card p-3"><div class="d-flex justify-content-between"><h5 class="fw-bold mb-0">Estrutura do curso</h5><small class="text-muted"><?= count($modulos) ?> módulos</small></div><hr>
    <div class="accordion" id="lessonStructure">
    <?php foreach ($modulos as $i => $modulo): ?>
      <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button small <?= $i > 0 ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#lessonMod<?= (int) $modulo['id'] ?>"><?= e($modulo['titulo']) ?></button></h2>
        <div id="lessonMod<?= (int) $modulo['id'] ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#lessonStructure"><div class="accordion-body p-0"><div class="list-group list-group-flush">
        <?php foreach ($modulo['aulas'] as $item): ?>
          <a class="list-group-item list-group-item-action small <?= (int) $item['id'] === (int) $aula['id'] ? 'active' : '' ?>" href="<?= e(url('aluno/aula/' . (int) $item['id'])) ?>"><i class="bi bi-play-circle me-1"></i><?= e($item['titulo']) ?></a>
        <?php endforeach; ?>
        </div></div></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$modulos): ?><p class="text-muted small">Estrutura em preparação.</p><?php endif; ?>
    </div>
  </div></div>
</div>
<script>
(function () {
  var button = document.getElementById('concluirAula');
  var wrapper = document.getElementById('lessonPlayer');
  if (!button || !wrapper) return;
  button.addEventListener('click', async function () {
    button.disabled = true;
    try {
      var response = await fetch(wrapper.dataset.progressUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': (window.WD && window.WD.csrf) || '' },
        body: JSON.stringify({ aula_id: button.dataset.lessonId, posicao: Number(button.dataset.position || 0), assistido: 0, concluir: 1 })
      });
      var result = await response.json();
      if (result.ok) {
        button.innerHTML = '<i class="bi bi-check2"></i> Concluída';
        setTimeout(function () { location.reload(); }, 600);
      } else {
        button.disabled = false;
        alert(result.message || 'Não foi possível concluir a aula.');
      }
    } catch (error) {
      button.disabled = false;
      alert('Não foi possível concluir a aula.');
    }
  });
})();
</script>
