<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Model;

final class TeacherController extends Controller
{
    private function professorId(): int
    {
        requireRole(['professor', 'administrador', 'gerente']);
        $stmt = db()->prepare('SELECT id FROM professores WHERE usuario_id = ? LIMIT 1');
        $stmt->execute([userId()]);
        $id = (int) $stmt->fetchColumn();
        if ($id === 0) {
            db()->prepare('INSERT IGNORE INTO professores (usuario_id, ativo, created_at) VALUES (?, 1, NOW())')->execute([userId()]);
            $stmt->execute([userId()]);
            $id = (int) $stmt->fetchColumn();
        }
        return $id;
    }

    public function dashboard(): void
    {
        $pid = $this->professorId();
        $db = db();
        $stmt = $db->prepare('SELECT COUNT(*) FROM cursos WHERE professor_id = ?');
        $stmt->execute([$pid]);
        $cursos = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT COUNT(DISTINCT m.aluno_id) FROM matriculas m JOIN cursos c ON c.id = m.curso_id WHERE c.professor_id = ?');
        $stmt->execute([$pid]);
        $alunos = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT COALESCE(SUM(valor),0) FROM comissoes WHERE professor_id = ?');
        $stmt->execute([$pid]);
        $comissoes = (float) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT COUNT(*) FROM perguntas WHERE professor_id = ? AND status = "aberta"');
        $stmt->execute([$pid]);
        $duvidas = (int) $stmt->fetchColumn();
        $this->view('teacher/dashboard', [
            'title' => 'Painel do professor', 'cursos' => $cursos, 'alunos' => $alunos,
            'comissoes' => $comissoes, 'duvidas' => $duvidas,
        ], 'dashboard');
    }

    public function courses(): void
    {
        (new CourseController())->index();
    }

    public function students(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT u.nome, u.email, c.nome AS curso, m.status, m.data_inicio, m.data_fim FROM matriculas m JOIN cursos c ON c.id = m.curso_id JOIN alunos a ON a.id = m.aluno_id JOIN usuarios u ON u.id = a.usuario_id WHERE c.professor_id = ? ORDER BY m.id DESC LIMIT 200');
        $stmt->execute([$pid]);
        $this->view('teacher/students', ['title' => 'Alunos', 'alunos' => $stmt->fetchAll()], 'dashboard');
    }

    public function questions(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT p.*, u.nome AS aluno, c.nome AS curso FROM perguntas p JOIN alunos a ON a.id = p.aluno_id JOIN usuarios u ON u.id = a.usuario_id JOIN cursos c ON c.id = p.curso_id WHERE p.professor_id = ? ORDER BY p.id DESC');
        $stmt->execute([$pid]);
        $this->view('teacher/questions', ['title' => 'Dúvidas dos alunos', 'perguntas' => $stmt->fetchAll()], 'dashboard');
    }

    public function answerQuestion(array $params): void
    {
        $pid = $this->professorId();
        $resposta = trim((string) input('resposta'));
        if ($resposta === '') {
            flash('danger', 'Escreva uma resposta.');
            redirect('professor/duvidas');
        }
        $stmt = db()->prepare('UPDATE perguntas SET resposta = ?, status = "respondida", respondida_em = NOW() WHERE id = ? AND professor_id = ?');
        $stmt->execute([$resposta, $params['id'], $pid]);
        $stmt = db()->prepare('SELECT a.usuario_id, p.assunto, u.nome, u.email FROM perguntas p JOIN alunos a ON a.id = p.aluno_id JOIN usuarios u ON u.id = a.usuario_id WHERE p.id = ? LIMIT 1');
        $stmt->execute([$params['id']]);
        $q = $stmt->fetch();
        if ($q) {
            notify((int) $q['usuario_id'], 'Dúvida respondida', "Sua dúvida “{$q['assunto']}” foi respondida.", 'success', 'aluno/cursos');
            \App\Services\MailService::send((string) $q['email'], (string) $q['nome'], 'Resposta à sua dúvida', \App\Services\MailService::template('Dúvida respondida', nl2br(e($resposta))));
        }
        flash('success', 'Resposta enviada.');
        redirect('professor/duvidas');
    }

    public function reviews(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT ac.*, u.nome AS aluno, c.nome AS curso FROM avaliacoes_cursos ac JOIN cursos c ON c.id = ac.curso_id JOIN alunos a ON a.id = ac.aluno_id JOIN usuarios u ON u.id = a.usuario_id WHERE c.professor_id = ? ORDER BY ac.id DESC');
        $stmt->execute([$pid]);
        $comments = db()->prepare("SELECT cm.*, u.nome AS usuario, c.nome AS curso, a.titulo AS aula FROM comentarios cm JOIN usuarios u ON u.id = cm.usuario_id JOIN cursos c ON c.id = cm.curso_id LEFT JOIN aulas a ON a.id = cm.aula_id WHERE c.professor_id = ? ORDER BY cm.status = 'pendente' DESC, cm.id DESC LIMIT 100");
        $comments->execute([$pid]);
        $this->view('teacher/reviews', [
            'title' => 'Avaliações e comentários',
            'avaliacoes' => $stmt->fetchAll(),
            'comentarios' => $comments->fetchAll(),
        ], 'dashboard');
    }

    public function reports(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT c.nome, COUNT(DISTINCT m.aluno_id) AS alunos, SUM(CASE WHEN m.status = "concluida" THEN 1 ELSE 0 END) AS concluidas FROM cursos c LEFT JOIN matriculas m ON m.curso_id = c.id WHERE c.professor_id = ? GROUP BY c.id ORDER BY alunos DESC');
        $stmt->execute([$pid]);
        $this->view('teacher/reports', ['title' => 'Relatórios de desempenho', 'cursos' => $stmt->fetchAll()], 'dashboard');
    }

    public function commissions(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT co.*, c.nome AS curso, o.codigo AS pedido FROM comissoes co JOIN cursos c ON c.id = co.curso_id JOIN pedidos o ON o.id = co.pedido_id WHERE co.professor_id = ? ORDER BY co.id DESC');
        $stmt->execute([$pid]);
        $this->view('teacher/commissions', ['title' => 'Comissões', 'comissoes' => $stmt->fetchAll()], 'dashboard');
    }

    public function profile(): void
    {
        $pid = $this->professorId();
        $stmt = db()->prepare('SELECT p.*, u.nome, u.email, u.foto FROM professores p JOIN usuarios u ON u.id = p.usuario_id WHERE p.id = ? LIMIT 1');
        $stmt->execute([$pid]);
        $this->view('teacher/profile', ['title' => 'Meu perfil profissional', 'perfil' => $stmt->fetch()], 'dashboard');
    }

    public function profileSave(): void
    {
        $pid = $this->professorId();
        Model::on('professores')->update($pid, [
            'biografia' => trim((string) input('biografia')) ?: null,
            'formacao' => trim((string) input('formacao')) ?: null,
            'especialidades' => trim((string) input('especialidades')) ?: null,
        ]);
        if (!empty($_FILES['foto']['tmp_name'])) {
            $oldPhoto = (string) (auth()['foto'] ?? '');
            $path = uploadFile($_FILES['foto'], UPLOAD_PATH . '/avatars', ['jpg', 'jpeg', 'png', 'webp'], 3 * 1024 * 1024);
            if ($path) {
                db()->prepare('UPDATE usuarios SET foto = ? WHERE id = ?')->execute([$path, userId()]);
                deleteUpload($oldPhoto);
                $_SESSION['user']['foto'] = $path;
            }
        }
        flash('success', 'Perfil atualizado.');
        redirect('professor/perfil');
    }

    public function moderateComment(array $params): void
    {
        $pid = $this->professorId();
        $status = input('status', 'aprovado') === 'rejeitado' ? 'rejeitado' : 'aprovado';
        $stmt = db()->prepare('UPDATE comentarios SET status = ? WHERE id = ? AND curso_id IN (SELECT id FROM cursos WHERE professor_id = ?)');
        $stmt->execute([$status, $params['id'], $pid]);
        flash('success', 'Comentário moderado.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'professor/avaliacoes');
    }
}
