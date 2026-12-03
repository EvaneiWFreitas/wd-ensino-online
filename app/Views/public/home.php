<?php
$banner = ($banners ?? [])[0] ?? null;
$image = static fn($course) => !empty($course['imagem']) ? asset($course['imagem']) : asset('img/course-placeholder.svg');
$price = static function ($course) {
    if ($course['gratuito']) return 'Grátis';
    return $course['preco_promocional'] !== null ? money((float) $course['preco_promocional']) : money((float) $course['preco']);
};
$courseCard = static function (array $course) use ($image, $price): void { ?>
  <div class="col-md-6 col-lg-3">
    <article class="wd-course-card">
      <a class="wd-course-cover" href="<?= e(url('curso/' . $course['slug'])) ?>">
        <img src="<?= e($image($course)) ?>" alt="<?= e($course['nome']) ?>" loading="lazy">
      </a>
      <span class="wd-price-tag"><?= e($price($course)) ?></span>
      <div class="wd-course-body">
        <div class="wd-course-tags">
          <span class="wd-chip"><?= e($course['categoria_nome'] ?? 'Geral') ?></span>
          <span class="wd-level"><?= e(ucfirst((string) $course['nivel'])) ?></span>
        </div>
        <h3 class="wd-course-title"><a href="<?= e(url('curso/' . $course['slug'])) ?>"><?= e($course['nome']) ?></a></h3>
        <p class="wd-course-summary"><?= e(mb_strimwidth((string) $course['resumo'], 0, 96, '...')) ?></p>
        <div class="wd-course-footer">
          <span><i class="bi bi-clock"></i> <?= (int) $course['carga_horaria'] ?>h</span>
          <span class="wd-course-link">Ver curso <i class="bi bi-arrow-up-right"></i></span>
        </div>
      </div>
    </article>
  </div>
<?php };
$courseSection = static function (string $sectionId, string $kicker, string $heading, string $description, array $list) use ($courseCard): void { ?>
  <section class="wd-section <?= $sectionId === 'cursos' ? '' : 'wd-section-soft' ?>" id="<?= e($sectionId) ?>">
    <div class="container">
      <div class="wd-section-head">
        <div>
          <span class="wd-kicker"><?= e($kicker) ?></span>
          <h2 class="wd-section-title"><?= e($heading) ?></h2>
          <p class="wd-section-sub"><?= e($description) ?></p>
        </div>
        <a class="wd-arrow-link" href="<?= e(url('buscar')) ?>">Ver todos os cursos <i class="bi bi-arrow-right"></i></a>
      </div>
      <?php if (!$list): ?>
        <div class="wd-empty">
          <span class="wd-empty-icon"><i class="bi bi-backpack2"></i></span>
          <h3>Novos cursos em breve</h3>
          <p>Estamos preparando conteúdo para esta seleção. Enquanto isso, explore todo o catálogo disponível.</p>
          <a class="btn btn-primary wd-btn" href="<?= e(url('buscar')) ?>">Explorar catálogo <i class="bi bi-arrow-right"></i></a>
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach (array_slice($list, 0, 8) as $course): ?><?php $courseCard($course) ?><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php };
$email = (string) setting('instituicao_email', '');
$telefone = (string) setting('instituicao_telefone', '');
$endereco = (string) setting('instituicao_endereco', '');
$historias = [];
foreach ($opinioes ?? [] as $op) {
    $historias[] = [
        'nome' => $op['nome'],
        'mensagem' => $op['mensagem'],
        'nota' => $op['nota'],
        'foto' => $op['foto'] ?? '',
        'cargo' => 'Aluno · ' . ($op['curso'] ?? 'Curso'),
        'data' => (string) ($op['created_at'] ?? ''),
    ];
}
foreach ($comentariosAprovados ?? [] as $comentario) {
    $historias[] = [
        'nome' => $comentario['nome'],
        'mensagem' => $comentario['mensagem'],
        'nota' => 5,
        'foto' => $comentario['foto'] ?? '',
        'cargo' => 'Aluno · ' . ($comentario['curso'] ?? 'Curso'),
        'data' => (string) ($comentario['created_at'] ?? ''),
    ];
}
foreach ($depoimentos ?? [] as $dep) {
    $historias[] = [
        'nome' => $dep['nome'],
        'mensagem' => $dep['mensagem'],
        'nota' => $dep['nota'],
        'foto' => $dep['foto'] ?? '',
        'cargo' => $dep['cargo'] ?: 'Aluno',
        'data' => '',
    ];
}
usort($historias, static fn(array $a, array $b): int => strcmp($b['data'], $a['data']));
$historias = array_slice($historias, 0, 9);
$heroBackgrounds = array_values(array_filter($fundosHero ?? [], static fn($fundo) => !empty($fundo['imagem'])));
if (!$heroBackgrounds) {
    $heroBackgrounds = array_values(array_filter($banners ?? [], static fn($item) => !empty($item['imagem'])));
}
?>

<section class="wd-hero <?= $heroBackgrounds ? 'wd-hero-with-bg' : '' ?>">
  <?php if ($heroBackgrounds): ?>
    <div class="wd-hero-bg" aria-hidden="true">
      <?php foreach ($heroBackgrounds as $i => $fundo): ?>
        <div class="wd-hero-slide <?= $i === 0 ? 'is-active' : '' ?>" data-hero-slide style="background-image:url('<?= e(asset($fundo['imagem'])) ?>')"></div>
      <?php endforeach; ?>
    </div>
    <div class="wd-hero-overlay" aria-hidden="true"></div>
  <?php endif; ?>
  <div class="wd-hero-orb wd-hero-orb-one" aria-hidden="true"></div>
  <div class="wd-hero-orb wd-hero-orb-two" aria-hidden="true"></div>
  <div class="container wd-hero-container">
    <div class="row align-items-center g-4">
      <div class="col-lg-6">
        <span class="wd-eyebrow"><i class="bi bi-stars"></i> Ensino online de qualidade</span>
        <h1 class="wd-hero-title"><?= e($banner['titulo'] ?? 'Aprenda sem limites') ?></h1>
        <p class="wd-hero-lead"><?= e($banner['subtitulo'] ?? 'Cursos digitais, videoaulas e certificados em um só lugar.') ?></p>
        <form class="wd-search" action="<?= e(url('buscar')) ?>" method="get" role="search">
          <i class="bi bi-search wd-search-icon" aria-hidden="true"></i>
          <input class="wd-search-input" type="search" name="q" placeholder="Busque por curso, categoria ou palavra-chave" aria-label="Buscar cursos" required>
          <button class="wd-search-button" type="submit">Buscar <i class="bi bi-arrow-right"></i></button>
        </form>
        <div class="wd-hero-actions">
          <a class="wd-btn-light" href="#cursos">Explorar cursos <i class="bi bi-arrow-down-right"></i></a>
          <a class="wd-btn-ghost" href="#planos">Conhecer planos</a>
          <?php if (!empty($banner['link'])): ?><a class="wd-btn-ghost" href="<?= e($banner['link']) ?>"><?= e($banner['texto_botao'] ?? 'Saiba mais') ?></a><?php endif; ?>
        </div>
        <div class="wd-hero-perks">
          <span><i class="bi bi-play-circle"></i> Videoaulas</span>
          <span><i class="bi bi-patch-check"></i> Certificados</span>
          <span><i class="bi bi-phone"></i> Acesso em qualquer lugar</span>
        </div>
      </div>
      <div class="col-lg-6 d-none d-lg-block">
        <div class="wd-hero-visual" aria-hidden="true">
          <div class="wd-visual-card wd-visual-main">
            <div class="wd-visual-top"><span class="wd-visual-dot"></span><span class="wd-visual-dot"></span><span class="wd-visual-dot"></span><span class="wd-visual-tab">Minha jornada</span></div>
            <div class="wd-visual-course">
              <div class="wd-visual-thumb"><i class="bi bi-play-fill"></i></div>
              <div class="wd-visual-info"><span>Continuar aprendendo</span><strong>Seu próximo curso</strong><div class="wd-visual-progress"><i></i></div><small>60% concluído</small></div>
            </div>
            <div class="wd-visual-stats"><div><i class="bi bi-clock-history"></i><span>Aulas</span></div><div><i class="bi bi-journal-text"></i><span>Materiais</span></div><div><i class="bi bi-award"></i><span>Certificado</span></div></div>
          </div>
          <div class="wd-visual-card wd-visual-float"><i class="bi bi-award-fill"></i><span>Conquiste novos certificados</span></div>
          <div class="wd-visual-badge"><i class="bi bi-lightning-charge-fill"></i> Aprenda no seu ritmo</div>
        </div>
      </div>
    </div>
  </div>
  <?php if (count($heroBackgrounds) > 1): ?>
    <div class="wd-hero-dots" role="group" aria-label="Imagens de fundo">
      <?php foreach ($heroBackgrounds as $i => $fundo): ?>
        <button type="button" class="wd-hero-dot <?= $i === 0 ? 'is-active' : '' ?>" data-hero-dot="<?= $i ?>" aria-label="Mostrar imagem <?= $i + 1 ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="wd-highlights">
  <div class="container">
    <div class="wd-highlights-grid">
      <div class="wd-highlight"><i class="bi bi-broadcast-pin"></i><div><strong>Aprenda de onde estiver</strong><span>Online, a qualquer hora</span></div></div>
      <div class="wd-highlight"><i class="bi bi-collection-play"></i><div><strong>Conteúdo completo</strong><span>Aulas e materiais de apoio</span></div></div>
      <div class="wd-highlight"><i class="bi bi-patch-check"></i><div><strong>Certificação válida</strong><span>Comprovação do seu progresso</span></div></div>
      <div class="wd-highlight"><i class="bi bi-people"></i><div><strong>Professores experientes</strong><span>Apoio em toda a jornada</span></div></div>
    </div>
  </div>
</section>

<?php
$courseSection('cursos', 'Catálogo', 'Cursos em destaque', 'Conteúdo atualizado e ministrado por especialistas.', $destaques ?? []);
if (!empty($maisVendidos)) {
    $courseSection('mais-vendidos', 'Preferidos dos alunos', 'Mais vendidos', 'Os cursos que mais ajudam alunos a alcançar seus objetivos.', $maisVendidos);
}
if (!empty($gratuitos)) {
    $courseSection('gratuitos', 'Comece agora', 'Cursos gratuitos', 'Faça suas primeiras aulas sem custo e descubra a plataforma.', $gratuitos);
}
?>

<section class="wd-section wd-section-soft" id="categorias">
  <div class="container">
    <div class="wd-section-head wd-section-head-center">
      <div>
        <span class="wd-kicker">Explore por área</span>
        <h2 class="wd-section-title">Categorias</h2>
        <p class="wd-section-sub">Encontre o caminho ideal para o seu objetivo.</p>
      </div>
    </div>
    <div class="row g-3">
      <?php foreach ($categorias ?? [] as $cat): ?>
        <div class="col-6 col-lg-3">
          <a class="wd-category-card" href="<?= e(url('categoria/' . $cat['slug'])) ?>">
            <span class="wd-category-icon"><i class="bi <?= e($cat['icone'] ?: 'bi-grid') ?>"></i></span>
            <strong><?= e($cat['nome']) ?></strong>
            <span class="wd-category-desc"><?= e(mb_strimwidth((string) $cat['descricao'], 0, 64, '...')) ?></span>
            <i class="bi bi-arrow-up-right wd-category-arrow"></i>
          </a>
        </div>
      <?php endforeach; ?>
      <?php if (!($categorias ?? [])): ?><div class="col-12"><div class="wd-empty wd-empty-compact"><p>Nenhuma categoria cadastrada ainda.</p></div></div><?php endif; ?>
    </div>
  </div>
</section>

<section class="wd-section" id="professores">
  <div class="container">
    <div class="wd-section-head wd-section-head-center">
      <div>
        <span class="wd-kicker">Quem ensina</span>
        <h2 class="wd-section-title">Professores em destaque</h2>
        <p class="wd-section-sub">Aprenda com quem vive o que ensina.</p>
      </div>
    </div>
    <div class="row g-4">
      <?php foreach ($professores ?? [] as $teacher): ?>
        <div class="col-6 col-lg-3">
          <div class="wd-teacher-card">
            <img src="<?= e(!empty($teacher['foto']) ? asset($teacher['foto']) : asset('img/avatar.svg')) ?>" alt="<?= e($teacher['nome']) ?>" loading="lazy">
            <h3><?= e($teacher['nome']) ?></h3>
            <p><?= e(mb_strimwidth((string) $teacher['especialidades'], 0, 80, '...')) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!($professores ?? [])): ?>
        <div class="col-12"><div class="wd-empty wd-empty-compact"><span class="wd-empty-icon"><i class="bi bi-person-badge"></i></span><h3>Nossa equipe docente em breve</h3><p>Quer fazer parte? Entre em contato e conte com a gente.</p><a class="btn btn-primary wd-btn" href="#contato">Fale conosco</a></div></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="wd-section wd-section-soft" id="depoimentos">
  <div class="container">
    <div class="wd-section-head wd-section-head-center">
      <div>
        <span class="wd-kicker">Histórias reais</span>
        <h2 class="wd-section-title">O que dizem nossos alunos</h2>
        <p class="wd-section-sub">A motivação que move cada nova conquista.</p>
      </div>
    </div>
    <?php if ($historias): ?>
      <div class="row g-4">
        <?php foreach ($historias as $historia): ?>
          <div class="col-md-6 col-lg-4">
            <figure class="wd-testimonial">
              <div class="wd-stars"><?= str_repeat('<i class="bi bi-star-fill"></i>', max(0, min(5, (int) $historia['nota']))) ?></div>
              <blockquote>“<?= e($historia['mensagem']) ?>”</blockquote>
              <figcaption>
                <img src="<?= e(!empty($historia['foto']) ? asset($historia['foto']) : asset('img/avatar.svg')) ?>" alt="" loading="lazy">
                <span><strong><?= e($historia['nome']) ?></strong><small><?= e($historia['cargo']) ?></small></span>
              </figcaption>
            </figure>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="wd-quote-band">
        <i class="bi bi-quote" aria-hidden="true"></i>
        <div><span class="wd-kicker">Comece hoje</span><h3>Sua próxima conquista começa com uma aula.</h3><p>Crie sua conta, escolha um curso e aprenda no seu próprio ritmo.</p></div>
        <a class="wd-btn-light" href="<?= e(url('registrar')) ?>">Criar minha conta <i class="bi bi-arrow-right"></i></a>
      </div>
    <?php endif; ?>

    <div class="wd-opinion-form mt-5">
      <div class="row g-4 align-items-center">
        <div class="col-lg-4">
          <span class="wd-kicker">Compartilhe sua experiência</span>
          <h3 class="wd-opinion-title">Seu relato pode inspirar outra conquista.</h3>
          <p class="wd-opinion-copy">Conte o que você aprendeu e como foi sua jornada. As opiniões são publicadas após análise da equipe.</p>
        </div>
        <div class="col-lg-8">
          <?php if (!isAuthenticated()): ?>
            <div class="wd-opinion-notice">
              <i class="bi bi-person-lock"></i>
              <div><strong>Entre para compartilhar sua opinião.</strong><p>Somente alunos matriculados podem avaliar os cursos.</p></div>
              <a class="btn btn-primary wd-btn" href="<?= e(url('login')) ?>">Entrar <i class="bi bi-arrow-right"></i></a>
            </div>
          <?php elseif (!hasRole('aluno')): ?>
            <div class="wd-opinion-notice">
              <i class="bi bi-mortarboard"></i>
              <div><strong>Espaço reservado para alunos.</strong><p>Entre com uma conta de aluno para opinar sobre os cursos.</p></div>
            </div>
          <?php elseif (!$meusCursos): ?>
            <div class="wd-opinion-notice">
              <i class="bi bi-journal-plus"></i>
              <div><strong>Você ainda não tem cursos matriculados.</strong><p>Escolha um curso para começar e depois compartilhe sua experiência.</p></div>
              <a class="btn btn-primary wd-btn" href="<?= e(url('buscar')) ?>">Ver cursos <i class="bi bi-arrow-right"></i></a>
            </div>
          <?php else: ?>
            <form class="wd-opinion-fields" method="post" action="<?= e(url('aluno/avaliar')) ?>"><?= csrf_field() ?>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label" for="opiniao-curso">Curso</label>
                  <select class="form-select" id="opiniao-curso" name="curso_id" required>
                    <?php foreach ($meusCursos as $curso): ?>
                      <option value="<?= (int) $curso['id'] ?>"><?= e($curso['nome']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label" for="opiniao-nota">Sua nota</label>
                  <select class="form-select" id="opiniao-nota" name="nota">
                    <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?>/5</option><?php endfor; ?>
                  </select>
                </div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary wd-btn w-100" type="submit"><i class="bi bi-send me-2"></i> Enviar opinião</button></div>
                <div class="col-12">
                  <label class="form-label" for="opiniao-mensagem">O que você diz sobre este curso?</label>
                  <textarea class="form-control" id="opiniao-mensagem" name="comentario" rows="3" minlength="10" maxlength="1000" placeholder="Conte o que aprendeu, o que gostou e como esse curso ajudou você..." required></textarea>
                  <div class="form-text">Sua opinião ficará visível no site somente após aprovação.</div>
                </div>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="wd-section" id="vantagens">
  <div class="container">
    <div class="wd-section-head wd-section-head-center">
      <div>
        <span class="wd-kicker">Por que escolher a <?= e($title ?? 'W&D Ensino Online') ?></span>
        <h2 class="wd-section-title">Tudo o que você precisa para evoluir</h2>
        <p class="wd-section-sub">Uma experiência de aprendizado simples, completa e feita para você.</p>
      </div>
    </div>
    <div class="row g-4">
      <?php foreach ([['bi-play-btn', 'Videoaulas', 'Acesse de qualquer dispositivo e retome de onde parou.'], ['bi-file-earmark-pdf', 'Materiais', 'PDFs, apostilas e apresentações em cada aula.'], ['bi-award', 'Certificados', 'Emitidos automaticamente com validação pública.'], ['bi-chat-dots', 'Suporte', 'Tire dúvidas diretamente com os professores.'], ['bi-graph-up', 'Progresso', 'Acompanhe seu desempenho em tempo real.'], ['bi-shield-check', 'Segurança', 'Seus dados protegidos conforme a LGPD.']] as [$icon, $featureTitle, $text]): ?>
        <div class="col-md-6 col-lg-4">
          <article class="wd-feature">
            <span class="wd-feature-icon"><i class="bi <?= e($icon) ?>"></i></span>
            <div><h3><?= e($featureTitle) ?></h3><p><?= e($text) ?></p></div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="wd-section wd-section-soft" id="planos">
  <div class="container">
    <div class="wd-section-head wd-section-head-center">
      <div>
        <span class="wd-kicker">Planos e assinaturas</span>
        <h2 class="wd-section-title">Escolha o plano que acompanha seu ritmo</h2>
        <p class="wd-section-sub">Acesso flexível para aprender sem interrupções.</p>
      </div>
    </div>
    <div class="row g-4 align-items-stretch">
      <?php foreach ($planos ?? [] as $plan): ?>
        <div class="col-md-6 col-lg-3">
          <div class="wd-plan-card h-100 <?= $plan['destaque'] ? 'wd-plan-featured' : '' ?>">
            <?php if ($plan['destaque']): ?><span class="wd-plan-badge"><i class="bi bi-stars"></i> Mais escolhido</span><?php endif; ?>
            <div class="wd-plan-head">
              <h3><?= e($plan['nome']) ?></h3>
              <p><?= e($plan['descricao'] ?? '') ?></p>
            </div>
            <div class="wd-plan-price"><?= $plan['tipo'] === 'gratuito' ? 'Grátis' : ($plan['tipo'] === 'personalizado' ? 'Sob consulta' : money((float) $plan['preco'])) ?><?php if ($plan['tipo'] !== 'personalizado'): ?><small>/<?= (int) $plan['periodo_dias'] ?> dias</small><?php endif; ?></div>
            <ul class="wd-plan-benefits">
              <?php foreach (explode('|', (string) $plan['beneficios']) as $benefit): if (trim($benefit) === '') continue; ?>
                <li><i class="bi bi-check2"></i> <?= e(trim($benefit)) ?></li>
              <?php endforeach; ?>
            </ul>
            <?php if ($plan['tipo'] === 'personalizado'): ?>
              <a class="wd-btn-plan" href="#contato">Falar com a equipe <i class="bi bi-arrow-right"></i></a>
            <?php elseif ((float) $plan['preco'] <= 0): ?>
              <?php if (!isAuthenticated()): ?>
                <a class="wd-btn-plan" href="<?= e(url('registrar?plano_id=' . $plan['id'])) ?>">Começar grátis <i class="bi bi-arrow-right"></i></a>
              <?php elseif (!hasRole('aluno')): ?>
                <a class="wd-btn-plan" href="<?= e(url('#gratuitos')) ?>">Ver cursos gratuitos <i class="bi bi-arrow-right"></i></a>
              <?php else: ?>
                <form method="post" action="<?= e(url('carrinho/adicionar-plano/' . $plan['id'])) ?>"><?= csrf_field() ?><button class="wd-btn-plan">Começar grátis <i class="bi bi-arrow-right"></i></button></form>
              <?php endif; ?>
            <?php else: ?>
              <form method="post" action="<?= e(url('carrinho/adicionar-plano/' . $plan['id'])) ?>"><?= csrf_field() ?><button class="wd-btn-plan">Assinar plano <i class="bi bi-arrow-right"></i></button></form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($faqs ?? []): ?>
  <section class="wd-section" id="faq">
    <div class="container">
      <div class="row g-5 align-items-start">
        <div class="col-lg-4">
          <span class="wd-kicker">Dúvidas frequentes</span>
          <h2 class="wd-section-title">Perguntas frequentes</h2>
          <p class="wd-section-sub">Não encontrou sua resposta? Fale com a nossa equipe.</p>
          <a class="wd-arrow-link" href="#contato">Entrar em contato <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="col-lg-8">
          <div class="wd-faq accordion" id="faqAccordion">
            <?php foreach ($faqs ?? [] as $i => $faq): ?>
              <div class="accordion-item">
                <h3 class="accordion-header">
                  <button class="accordion-button <?= $i === 0 ? '' : 'collapsed' ?>" data-bs-toggle="collapse" data-bs-target="#faq<?= (int) $i ?>" <?= $i === 0 ? '' : 'aria-expanded="false"' ?>>
                    <?= e($faq['pergunta']) ?>
                  </button>
                </h3>
                <div id="faq<?= (int) $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                  <div class="accordion-body"><?= nl2br(e($faq['resposta'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>

<section class="wd-section wd-section-contact" id="contato">
  <div class="container">
    <div class="wd-contact-box">
      <div class="wd-contact-info">
        <span class="wd-kicker">Fale conosco</span>
        <h2 class="wd-section-title">Estamos aqui para ajudar você</h2>
        <p>Envie sua mensagem e responderemos em breve.</p>
        <div class="wd-contact-list">
          <?php if ($email !== ''): ?><div><i class="bi bi-envelope"></i><span><small>E-mail</small><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span></div><?php endif; ?>
          <?php if ($telefone !== ''): ?><div><i class="bi bi-telephone"></i><span><small>Telefone</small><?= e($telefone) ?></span></div><?php endif; ?>
          <?php if ($endereco !== '' && $endereco !== 'Ensino online de qualidade, acessível de qualquer lugar.'): ?><div><i class="bi bi-geo-alt"></i><span><small>Endereço</small><?= e($endereco) ?></span></div><?php endif; ?>
        </div>
      </div>
      <div class="wd-contact-form">
        <form method="post" action="<?= e(url('contato')) ?>"><?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="contato-nome">Nome</label><input class="form-control" id="contato-nome" name="nome" placeholder="Seu nome" required></div>
            <div class="col-md-6"><label class="form-label" for="contato-email">E-mail</label><input class="form-control" id="contato-email" type="email" name="email" placeholder="voce@email.com" required></div>
            <div class="col-12"><label class="form-label" for="contato-assunto">Assunto</label><input class="form-control" id="contato-assunto" name="assunto" placeholder="Como podemos ajudar?"></div>
            <div class="col-12"><label class="form-label" for="contato-mensagem">Mensagem</label><textarea class="form-control" id="contato-mensagem" name="mensagem" rows="4" placeholder="Escreva sua mensagem..." required></textarea></div>
          </div>
          <button class="btn btn-primary wd-btn mt-4">Enviar mensagem <i class="bi bi-send"></i></button>
        </form>
      </div>
    </div>
  </div>
</section>
