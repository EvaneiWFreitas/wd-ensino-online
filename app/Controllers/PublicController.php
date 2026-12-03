<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CourseModel;
use App\Models\EnrollmentModel;
use App\Services\MailService;

final class PublicController extends Controller
{
    public function home(): void
    {
        $db = db();
        $courses = new CourseModel();
        $meusCursos = [];
        if (isAuthenticated() && hasRole('aluno')) {
            $enrollments = new EnrollmentModel();
            $studentId = $enrollments->studentIdByUser(userId());
            if ($studentId) {
                $stmt = $db->prepare("SELECT DISTINCT c.id, c.nome FROM matriculas m JOIN cursos c ON c.id = m.curso_id WHERE m.aluno_id = ? AND m.status IN ('ativa','concluida') ORDER BY c.nome LIMIT 100");
                $stmt->execute([$studentId]);
                $meusCursos = $stmt->fetchAll();
            }
        }
        $data = [
            'title' => (string) setting('instituicao_nome', 'W&D Ensino Online'),
            'banners' => $db->query('SELECT * FROM banners WHERE ativo = 1 ORDER BY ordem, id')->fetchAll(),
            'fundosHero' => $db->query('SELECT * FROM fundos_hero WHERE ativo = 1 ORDER BY ordem, id')->fetchAll(),
            'destaques' => $courses->featured('destaque', 8),
            'maisVendidos' => $courses->featured('mais_vendido', 8),
            'gratuitos' => $db->query("SELECT c.*, cat.nome AS categoria_nome FROM cursos c LEFT JOIN categorias cat ON cat.id = c.categoria_id WHERE c.status = 'publicado' AND c.gratuito = 1 ORDER BY c.id DESC LIMIT 8")->fetchAll(),
            'categorias' => $db->query('SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll(),
            'professores' => $db->query('SELECT p.*, u.nome, u.foto FROM professores p JOIN usuarios u ON u.id = p.usuario_id WHERE p.ativo = 1 ORDER BY p.id DESC LIMIT 8')->fetchAll(),
            'depoimentos' => $db->query('SELECT * FROM depoimentos WHERE ativo = 1 ORDER BY ordem, id')->fetchAll(),
            'opinioes' => $db->query("SELECT ac.id, ac.nota, ac.comentario AS mensagem, ac.created_at, u.nome, u.foto, c.nome AS curso, c.slug FROM avaliacoes_cursos ac JOIN alunos a ON a.id = ac.aluno_id JOIN usuarios u ON u.id = a.usuario_id JOIN cursos c ON c.id = ac.curso_id WHERE ac.status = 'aprovado' AND ac.comentario IS NOT NULL AND TRIM(ac.comentario) <> '' ORDER BY ac.id DESC LIMIT 9")->fetchAll(),
            'comentariosAprovados' => $db->query("SELECT cm.id, cm.conteudo AS mensagem, cm.created_at, u.nome, u.foto, c.nome AS curso, c.slug FROM comentarios cm JOIN usuarios u ON u.id = cm.usuario_id JOIN cursos c ON c.id = cm.curso_id WHERE cm.status = 'aprovado' AND TRIM(cm.conteudo) <> '' ORDER BY cm.id DESC LIMIT 9")->fetchAll(),
            'meusCursos' => $meusCursos,
            'planos' => $db->query('SELECT * FROM planos WHERE ativo = 1 ORDER BY FIELD(tipo, "gratuito","mensal","trimestral","semestral","anual","personalizado")')->fetchAll(),
            'faqs' => $db->query('SELECT * FROM faqs WHERE ativo = 1 ORDER BY ordem, id')->fetchAll(),
            'menus' => $db->query("SELECT * FROM menus WHERE ativo = 1 AND local = 'principal' ORDER BY ordem, id")->fetchAll(),
        ];
        $this->view('public/home', $data, 'public');
    }

    public function busca(): void
    {
        $term = trim((string) input('q', ''));
        $data = [
            'title' => 'Busca de cursos',
            'termo' => $term,
            'cursos' => (new CourseModel())->publicList($term, 60),
            'categorias' => db()->query('SELECT * FROM categorias WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll(),
        ];
        $this->view('public/busca', $data, 'public');
    }

    public function curso(array $params): void
    {
        $course = (new CourseModel())->detail((string) $params['slug']);
        if (!$course || $course['status'] !== 'publicado') {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Curso não encontrado'], 'none');
            return;
        }
        db()->prepare('UPDATE cursos SET visitas = visitas + 1 WHERE id = ?')->execute([$course['id']]);
        $modules = (new CourseModel())->structure((int) $course['id']);
        $reviews = db()->prepare("SELECT ac.*, u.nome FROM avaliacoes_cursos ac JOIN alunos a ON a.id = ac.aluno_id JOIN usuarios u ON u.id = a.usuario_id WHERE ac.curso_id = ? AND (ac.status = 'aprovado' OR ac.comentario IS NULL OR ac.comentario = '') ORDER BY ac.id DESC LIMIT 20");
        $reviews->execute([$course['id']]);
        $matriculado = false;
        $primeiraAulaId = null;
        if (isAuthenticated() && hasRole('aluno')) {
            $enrollmentModel = new \App\Models\EnrollmentModel();
            $studentId = $enrollmentModel->studentIdByUser(userId());
            if ($studentId) {
                $matriculado = (bool) $enrollmentModel->active($studentId, (int) $course['id']);
            }
        }
        foreach ($modules as $mod) {
            if (!empty($mod['aulas'][0]['id'])) {
                $primeiraAulaId = (int) $mod['aulas'][0]['id'];
                break;
            }
        }
        $this->view('public/curso', [
            'title' => $course['nome'],
            'curso' => $course,
            'modulos' => $modules,
            'avaliacoes' => $reviews->fetchAll(),
            'matriculado' => $matriculado,
            'primeiraAulaId' => $primeiraAulaId,
        ], 'public');
    }

    public function categoria(array $params): void
    {
        $stmt = db()->prepare('SELECT * FROM categorias WHERE slug = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$params['slug']]);
        $category = $stmt->fetch();
        if (!$category) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Categoria não encontrada'], 'none');
            return;
        }
        $stmt = db()->prepare("SELECT c.*, cat.nome AS categoria_nome FROM cursos c JOIN categorias cat ON cat.id = c.categoria_id WHERE cat.id = ? AND c.status = 'publicado' ORDER BY c.id DESC");
        $stmt->execute([$category['id']]);
        $this->view('public/categoria', ['title' => $category['nome'], 'categoria' => $category, 'cursos' => $stmt->fetchAll()], 'public');
    }

    public function pagina(array $params): void
    {
        $stmt = db()->prepare('SELECT * FROM paginas WHERE slug = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$params['slug']]);
        $page = $stmt->fetch();
        if (!$page) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Página não encontrada'], 'none');
            return;
        }
        $this->view('public/pagina', ['title' => $page['titulo'], 'pagina' => $page], 'public');
    }

    public function contato(): void
    {
        $nome = trim((string) input('nome'));
        $email = trim((string) input('email'));
        $mensagem = trim((string) input('mensagem'));
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mensagem === '') {
            flash('danger', 'Preencha nome, e-mail válido e mensagem.');
            redirect('');
        }
        $stmt = db()->prepare('INSERT INTO contatos (nome, email, assunto, mensagem, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$nome, $email, trim((string) input('assunto')) ?: 'Contato via site', $mensagem]);
        notify(null, 'Nova mensagem de contato', "{$nome} <{$email}>: " . mb_substr($mensagem, 0, 140), 'info', 'admin/contatos');
        MailService::send((string) setting('instituicao_email', ''), $nome, 'Contato via site: ' . (string) input('assunto'), MailService::template('Nova mensagem', nl2br(e($mensagem)) . "<br><br>De: " . e($nome) . " — " . e($email)));
        flash('success', 'Mensagem enviada. Responderemos em breve.');
        redirect('');
    }
}
