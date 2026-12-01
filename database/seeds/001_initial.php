<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, 'Este script deve ser executado por CLI.' . PHP_EOL);
    exit(1);
}

require dirname(__DIR__, 2) . '/config/app.php';

$categories = [
    ['nome' => 'Tecnologia', 'slug' => 'tecnologia', 'descricao' => 'Cursos de programação, infraestrutura e dados.', 'icone' => 'bi-code-slash', 'ordem' => 1],
    ['nome' => 'Negócios', 'slug' => 'negocios', 'descricao' => 'Gestão, vendas, finanças e empreendedorismo.', 'icone' => 'bi-briefcase', 'ordem' => 2],
    ['nome' => 'Design', 'slug' => 'design', 'descricao' => 'Design digital, UI, UX e comunicação visual.', 'icone' => 'bi-palette', 'ordem' => 3],
    ['nome' => 'Idiomas', 'slug' => 'idiomas', 'descricao' => 'Inglês, espanhol e outras línguas.', 'icone' => 'bi-translate', 'ordem' => 4],
];

$courses = [
    [
        'nome' => 'Introdução ao PHP Moderno',
        'slug' => 'introducao-ao-php-moderno',
        'categoria' => 'tecnologia',
        'resumo' => 'Fundamentos de PHP 8 para criar aplicações web seguras.',
        'descricao' => 'Tipos, funções, PDO, sessões, autoload e boas práticas com PHP 8.',
        'nivel' => 'iniciante',
        'carga_horaria' => 20,
        'preco' => 0,
        'gratuito' => 1,
        'destaque' => 1,
    ],
    [
        'nome' => 'Gestão de Projetos Ágeis',
        'slug' => 'gestao-de-projetos-ageis',
        'categoria' => 'negocios',
        'resumo' => 'Scrum, Kanban e planejamento para equipes de alto desempenho.',
        'descricao' => 'Planejamento, sprints, métricas, rituais e entrega contínua de valor.',
        'nivel' => 'intermediario',
        'carga_horaria' => 30,
        'preco' => 149.90,
        'gratuito' => 0,
        'destaque' => 1,
    ],
    [
        'nome' => 'Design Digital Essencial',
        'slug' => 'design-digital-essencial',
        'categoria' => 'design',
        'resumo' => 'Bases de UI, UX, tipografia e sistemas de design.',
        'descricao' => 'Crie interfaces claras e consistentes com hierarquia visual e acessibilidade.',
        'nivel' => 'iniciante',
        'carga_horaria' => 16,
        'preco' => 99.90,
        'gratuito' => 0,
        'destaque' => 0,
    ],
];

try {
    $pdo = db();
    $pdo->beginTransaction();

    $categoryExists = $pdo->prepare('SELECT COUNT(*) FROM categorias WHERE slug = ?');
    $insertCategory = $pdo->prepare('INSERT INTO categorias (nome, slug, descricao, icone, ordem) VALUES (?, ?, ?, ?, ?)');

    foreach ($categories as $category) {
        $categoryExists->execute([$category['slug']]);
        if ((int) $categoryExists->fetchColumn() > 0) {
            echo '[SKIP] Categoria ' . $category['slug'] . ' já existe.' . PHP_EOL;
            continue;
        }
        $insertCategory->execute([$category['nome'], $category['slug'], $category['descricao'], $category['icone'], $category['ordem']]);
        echo '[OK] Categoria ' . $category['slug'] . ' criada.' . PHP_EOL;
    }

    $categoryIds = [];
    foreach ($pdo->query('SELECT id, slug FROM categorias') as $row) {
        $categoryIds[(string) $row['slug']] = (int) $row['id'];
    }

    $courseExists = $pdo->prepare('SELECT COUNT(*) FROM cursos WHERE slug = ?');
    $insertCourse = $pdo->prepare('INSERT INTO cursos (categoria_id, nome, slug, resumo, descricao, nivel, carga_horaria, preco, gratuito, destaque, status, publicado_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');

    foreach ($courses as $course) {
        $courseExists->execute([$course['slug']]);
        if ((int) $courseExists->fetchColumn() > 0) {
            echo '[SKIP] Curso ' . $course['slug'] . ' já existe.' . PHP_EOL;
            continue;
        }
        $insertCourse->execute([
            $categoryIds[$course['categoria']] ?? null,
            $course['nome'],
            $course['slug'],
            $course['resumo'],
            $course['descricao'],
            $course['nivel'],
            $course['carga_horaria'],
            $course['preco'],
            $course['gratuito'],
            $course['destaque'],
            'publicado',
        ]);
        echo '[OK] Curso ' . $course['slug'] . ' criado.' . PHP_EOL;
    }

    $pdo->commit();
    echo '[OK] Seed concluído.' . PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, '[FAIL] ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
