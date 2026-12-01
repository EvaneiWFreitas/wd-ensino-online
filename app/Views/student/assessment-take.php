<?php $tempo = (int) ($avaliacao['tempo_limite_minutos'] ?? 0); ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Tentativa #<?= (int) $tentativa ?> · Nota mínima: <?= e(number_format((float) ($avaliacao['nota_minima'] ?? 0), 2, ',', '.')) ?></p></div><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('aluno/avaliacoes')) ?>"><i class="bi bi-arrow-left"></i> Sair</a></div>
<?php if ($tempo > 0): ?><div class="alert alert-warning" id="countdown" data-segundos="<?= $tempo * 60 ?>"><i class="bi bi-clock"></i> Tempo restante: <strong><?= $tempo ?>:00</strong></div><?php endif; ?>
<form method="post" id="assessmentForm" action="<?= e(url('aluno/avaliacoes/' . (int) $avaliacao['id'] . '/responder')) ?>"><?= csrf_field() ?>
<?php foreach ($questoes as $indice => $questao): $qid = (int) $questao['id']; $tipo = (string) $questao['tipo']; ?>
  <div class="card p-4 mb-3" data-answer-box data-question-type="<?= e($tipo) ?>" data-grade-name="<?= $tipo === 'multipla' ? 'q' . $qid : ($tipo === 'verdadeiro_falso' ? 'vf' . $qid : 'd' . $qid) ?>">
    <div class="d-flex justify-content-between gap-3"><h5 class="h6 fw-bold"><span class="badge bg-primary rounded-pill"><?= (int) $indice + 1 ?></span> <?= nl2br(e($questao['enunciado'])) ?></h5><small class="text-muted text-nowrap"><?= e(number_format((float) ($questao['pontos'] ?? 0), 2, ',', '.')) ?> pts</small></div>
    <hr>
    <?php if ($tipo === 'multipla'): ?>
      <?php foreach ($questao['alternativas'] as $alternativa): ?>
        <div class="form-check mb-2"><input class="form-check-input" type="radio" name="resposta[<?= $qid ?>]" id="alt<?= (int) $alternativa['id'] ?>" value="<?= (int) $alternativa['id'] ?>"><label class="form-check-label" for="alt<?= (int) $alternativa['id'] ?>"><?= e($alternativa['texto']) ?></label></div>
      <?php endforeach; ?>
      <?php if (!$questao['alternativas']): ?><p class="text-muted small mb-0">Sem alternativas cadastradas.</p><?php endif; ?>
    <?php elseif ($tipo === 'verdadeiro_falso'): ?>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="resposta[<?= $qid ?>]" id="vf<?= $qid ?>1" value="1"><label class="form-check-label" for="vf<?= $qid ?>1">Verdadeiro</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="resposta[<?= $qid ?>]" id="vf<?= $qid ?>0" value="0"><label class="form-check-label" for="vf<?= $qid ?>0">Falso</label></div>
    <?php else: ?>
      <textarea class="form-control" name="resposta[<?= $qid ?>]" rows="5" placeholder="Escreva sua resposta" maxlength="5000"></textarea>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$questoes): ?><div class="alert alert-warning">Esta avaliação ainda não possui questões.</div><?php endif; ?>
<div class="d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="<?= e(url('aluno/avaliacoes')) ?>">Cancelar</a><button class="btn btn-primary"><i class="bi bi-send"></i> Enviar respostas</button></div>
</form>
<script>
(function () {
  var form = document.getElementById('assessmentForm');
  if (!form) return;
  form.addEventListener('submit', function () {
    form.querySelectorAll('[data-generated-answer]').forEach(function (item) { item.remove(); });
    form.querySelectorAll('[data-answer-box]').forEach(function (box) {
      var value = '';
      if (box.dataset.questionType === 'discursiva') {
        var text = box.querySelector('textarea');
        value = text ? text.value : '';
      } else {
        var checked = box.querySelector('input:checked');
        value = checked ? checked.value : '';
      }
      if (value !== '') {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = box.dataset.gradeName;
        hidden.value = value;
        hidden.dataset.generatedAnswer = '1';
        form.appendChild(hidden);
      }
    });
  });
  var timer = document.getElementById('countdown');
  if (!timer) return;
  var left = Number(timer.dataset.segundos || 0);
  setInterval(function () {
    left = Math.max(0, left - 1);
    var minutes = Math.floor(left / 60);
    var seconds = String(left % 60).padStart(2, '0');
    timer.innerHTML = '<i class="bi bi-clock"></i> Tempo restante: <strong>' + minutes + ':' + seconds + '</strong>';
  }, 1000);
})();
</script>
