<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CourseModel;
use App\Models\EnrollmentModel;
use App\Models\ProgressModel;
use App\Services\CertificateService;
use App\Services\EnrollmentService;

final class StudentController extends Controller
{
    private int $studentId = 0;

    public function __construct()
    {
        requireRole('aluno');
        $this->studentId = (new EnrollmentModel())->studentIdByUser(userId()) ?? 0;
        if ($this->studentId === 0) {
            flash('danger', 'Cadastro de aluno incompleto.');
            redirect('logout');
        }
    }

    public function dashboard(): void
    {
        $db = db();
        $enrollments = (new EnrollmentModel())->studentCourses($this->studentId);
        $emAndamento = 0;
        $concluidos = 0;
        $aulasConcluidas = 0;
        foreach ($enrollments as $row) {
            if ($row['status'] === 'concluida') {
                $concluidos++;
            } elseif (in_array($row['status'], ['ativa', 'concluida'], true)) {
                $emAndamento++;
            }
            $aulasConcluidas += (int) $row['aulas_concluidas'];
        }
        $continue = $db->prepare('SELECT a.titulo AS aula, a.id AS aula_id, c.nome AS curso, c.slug, pa.posicao_segundos FROM progresso_aulas pa JOIN aulas a ON a.id = pa.aula_id JOIN modulos m ON m.id = a.modulo_id JOIN cursos c ON c.id = m.curso_id WHERE pa.aluno_id = ? AND pa.concluida = 0 ORDER BY pa.ultima_visualizacao DESC LIMIT 5');
        $continue->execute([$this->studentId]);
        $notifications = $db->prepare('SELECT * FROM notificacoes WHERE usuario_id = ? OR usuario_id IS NULL ORDER BY id DESC LIMIT 5');
        $notifications->execute([userId()]);
        $this->view('student/dashboard', [
            'title' => 'Meu painel',
            'matriculas' => $enrollments,
            'emAndamento' => $emAndamento,
            'concluidos' => $concluidos,
            'aulasConcluidas' => $aulasConcluidas,
            'continuar' => $continue->fetchAll(),
            'notificacoes' => $notifications->fetchAll(),
        ], 'dashboard');
    }

    public function courses(): void
    {
        $db = db();
        $minhas = (new EnrollmentModel())->studentCourses($this->studentId);
        $stmt = $db->prepare("SELECT c.*, cat.nome AS categoria_nome FROM cursos c LEFT JOIN categorias cat ON cat.id = c.categoria_id WHERE c.status = 'publicado' AND c.id NOT IN (SELECT curso_id FROM matriculas WHERE aluno_id = ?) ORDER BY c.id DESC");
        $stmt->execute([$this->studentId]);
        $this->view('student/courses', ['title' => 'Meus cursos', 'minhas' => $minhas, 'disponiveis' => $stmt->fetchAll()], 'dashboard');
    }

    public function enrollFree(array $params): void
    {
        $courseId = (int) $params['id'];
        $course = (new CourseModel())->find($courseId);
        if (!$course || !$course['gratuito'] || $course['status'] !== 'publicado') {
            flash('danger', 'Este curso não está disponível para matrícula gratuita.');
            redirect('aluno/cursos');
        }
        EnrollmentService::grant($this->studentId, $courseId, 'gratuita');
        flash('success', 'Matrícula realizada! Bons estudos.');
        redirect('aluno/cursos');
    }

    public function lesson(array $params): void
    {
        $db = db();
        $stmt = $db->prepare('SELECT a.*, m.curso_id, m.titulo AS modulo_titulo, c.nome AS curso_nome, c.slug AS curso_slug FROM aulas a JOIN modulos m ON m.id = a.modulo_id JOIN cursos c ON c.id = m.curso_id WHERE a.id = ? LIMIT 1');
        $stmt->execute([$params['id']]);
        $lesson = $stmt->fetch();
        if (!$lesson) {
            abort(404);
        }
        $courseId = (int) $lesson['curso_id'];
        $enrollment = (new EnrollmentModel())->active($this->studentId, $courseId);
        if (!$enrollment && !$lesson['gratuita']) {
            flash('warning', 'Matrícula ativa necessária para assistir esta aula.');
            redirect('curso/' . $lesson['curso_slug']);
        }

        $progressStmt = $db->prepare('SELECT * FROM progresso_aulas WHERE aluno_id = ? AND aula_id = ? LIMIT 1');
        $progressStmt->execute([$this->studentId, $lesson['id']]);
        $progress = $progressStmt->fetch() ?: ['posicao_segundos' => 0, 'concluida' => 0, 'segundos_assistidos' => 0];

        $notes = $db->prepare('SELECT * FROM anotacoes WHERE aluno_id = ? AND aula_id = ? ORDER BY tempo_segundos, id');
        $notes->execute([$this->studentId, $lesson['id']]);
        $materials = $db->prepare('SELECT * FROM materiais WHERE aula_id = ? ORDER BY id');
        $materials->execute([$lesson['id']]);
        $comments = $db->prepare("SELECT cm.*, u.nome AS usuario_nome FROM comentarios cm JOIN usuarios u ON u.id = cm.usuario_id WHERE cm.aula_id = ? AND cm.status = 'aprovado' ORDER BY cm.id DESC LIMIT 50");
        $comments->execute([$lesson['id']]);
        $structure = (new CourseModel())->structure($courseId);

        $db->prepare('INSERT INTO progresso_aulas (aluno_id, matricula_id, aula_id, ultima_visualizacao, created_at) VALUES (?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE ultima_visualizacao = NOW(), matricula_id = VALUES(matricula_id)')
            ->execute([$this->studentId, $enrollment['id'] ?? null, $lesson['id']]);

        $this->view('student/lesson', [
            'title' => $lesson['titulo'], 'aula' => $lesson, 'progresso' => $progress,
            'anotacoes' => $notes->fetchAll(), 'materiais' => $materials->fetchAll(),
            'comentarios' => $comments->fetchAll(),
            'modulos' => $structure, 'temAcesso' => (bool) $enrollment,
        ], 'dashboard');
    }

    public function saveProgress(): void
    {
        $lessonId = (int) input('aula_id', 0);
        $position = max(0, (int) input('posicao', 0));
        $watched = max(0, (int) input('assistido', 0));
        $conclude = (bool) input('concluir');
        $stmt = db()->prepare('SELECT a.modulo_id, m.curso_id FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE a.id = ? LIMIT 1');
        $stmt->execute([$lessonId]);
        $lesson = $stmt->fetch();
        if (!$lesson) {
            jsonResponse(['ok' => false], 404);
        }
        $enrollment = (new EnrollmentModel())->active($this->studentId, (int) $lesson['curso_id']);
        if (!$enrollment) {
            jsonResponse(['ok' => false, 'message' => 'Matrícula inválida.'], 403);
        }
        $sql = 'INSERT INTO progresso_aulas (aluno_id, matricula_id, aula_id, concluida, segundos_assistidos, posicao_segundos, ultima_visualizacao, concluida_em, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, NOW())
                ON DUPLICATE KEY UPDATE
                  segundos_assistidos = GREATEST(segundos_assistidos, VALUES(segundos_assistidos)),
                  posicao_segundos = VALUES(posicao_segundos),
                  concluida = GREATEST(concluida, VALUES(concluida)),
                  concluida_em = COALESCE(concluida_em, VALUES(concluida_em)),
                  ultima_visualizacao = NOW()';
        db()->prepare($sql)->execute([
            $this->studentId, $enrollment['id'], $lessonId, $conclude ? 1 : 0, $watched, $position,
            $conclude ? date('Y-m-d H:i:s') : null,
        ]);

        if ($conclude) {
            $this->checkCompletion((int) $lesson['curso_id']);
        }
        jsonResponse(['ok' => true]);
    }

    private function checkCompletion(int $courseId): void
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE m.curso_id = ? AND a.obrigatoria = 1');
        $stmt->execute([$courseId]);
        $total = (int) $stmt->fetchColumn();
        $stmt = db()->prepare('SELECT COUNT(*) FROM progresso_aulas pa JOIN aulas a ON a.id = pa.aula_id JOIN modulos m ON m.id = a.modulo_id WHERE pa.aluno_id = ? AND m.curso_id = ? AND pa.concluida = 1 AND a.obrigatoria = 1');
        $stmt->execute([$this->studentId, $courseId]);
        $done = (int) $stmt->fetchColumn();
        if ($total > 0 && $done >= $total) {
            db()->prepare("UPDATE matriculas SET status = 'concluida' WHERE aluno_id = ? AND curso_id = ? AND status = 'ativa'")->execute([$this->studentId, $courseId]);
            $result = CertificateService::issue($this->studentId, $courseId);
            if ($result['ok'] ?? false) {
                notify(userId(), 'Curso concluído', 'Parabéns! Seu certificado foi emitido.', 'success', 'aluno/certificados');
            }
        }
    }

    public function noteStore(): void
    {
        $conteudo = trim((string) input('conteudo'));
        if ($conteudo === '') {
            flash('danger', 'Escreva algo na anotação.');
            redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
        }
        \App\Models\Model::on('anotacoes')->create([
            'aluno_id' => $this->studentId,
            'aula_id' => (int) input('aula_id'),
            'titulo' => trim((string) input('titulo')) ?: null,
            'conteudo' => $conteudo,
            'tempo_segundos' => (int) input('tempo_segundos', 0),
        ]);
        flash('success', 'Anotação salva.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
    }

    public function noteDelete(array $params): void
    {
        $stmt = db()->prepare('DELETE FROM anotacoes WHERE id = ? AND aluno_id = ?');
        $stmt->execute([$params['id'], $this->studentId]);
        flash('success', 'Anotação excluída.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
    }

    public function toggleList(string $table): void
    {
        $courseId = (int) input('curso_id');
        $stmt = db()->prepare("SELECT id FROM {$table} WHERE usuario_id = ? AND curso_id = ? LIMIT 1");
        $stmt->execute([userId(), $courseId]);
        $id = (int) $stmt->fetchColumn();
        if ($id) {
            db()->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
            flash('success', 'Removido da lista.');
        } else {
            db()->prepare("INSERT INTO {$table} (usuario_id, curso_id, created_at) VALUES (?, ?, NOW())")->execute([userId(), $courseId]);
            flash('success', 'Adicionado à lista.');
        }
        redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
    }

    public function favorite(): void
    {
        $this->toggleList('favoritos');
    }

    public function wishlist(): void
    {
        $this->toggleList('lista_desejos');
    }

    public function lists(): void
    {
        $db = db();
        $favoritos = $db->prepare('SELECT c.* FROM favoritos f JOIN cursos c ON c.id = f.curso_id WHERE f.usuario_id = ? ORDER BY f.id DESC');
        $favoritos->execute([userId()]);
        $desejos = $db->prepare('SELECT c.* FROM lista_desejos l JOIN cursos c ON c.id = l.curso_id WHERE l.usuario_id = ? ORDER BY l.id DESC');
        $desejos->execute([userId()]);
        $this->view('student/lists', ['title' => 'Favoritos e lista de desejos', 'favoritos' => $favoritos->fetchAll(), 'desejos' => $desejos->fetchAll()], 'dashboard');
    }

    public function certificates(): void
    {
        $stmt = db()->prepare('SELECT ce.*, c.nome AS curso_nome FROM certificados ce JOIN cursos c ON c.id = ce.curso_id WHERE ce.aluno_id = ? ORDER BY ce.id DESC');
        $stmt->execute([$this->studentId]);
        $this->view('student/certificates', ['title' => 'Meus certificados', 'certificados' => $stmt->fetchAll()], 'dashboard');
    }

    public function issueCertificate(array $params): void
    {
        $result = CertificateService::issue($this->studentId, (int) $params['id']);
        flash($result['ok'] ? 'success' : 'warning', (string) $result['message']);
        redirect('aluno/certificados');
    }

    public function downloadCertificate(array $params): void
    {
        $file = CertificateService::download((string) $params['codigo']);
        if (!$file) {
            abort(404);
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public function finance(): void
    {
        $stmt = db()->prepare('SELECT p.*, o.codigo AS pedido_codigo FROM pagamentos p JOIN pedidos o ON o.id = p.pedido_id WHERE p.aluno_id = ? ORDER BY p.id DESC');
        $stmt->execute([$this->studentId]);
        $subs = db()->prepare('SELECT s.*, pl.nome AS plano_nome FROM assinaturas s JOIN planos pl ON pl.id = s.plano_id WHERE s.aluno_id = ? ORDER BY s.id DESC');
        $subs->execute([$this->studentId]);
        $this->view('student/finance', ['title' => 'Histórico financeiro', 'pagamentos' => $stmt->fetchAll(), 'assinaturas' => $subs->fetchAll()], 'dashboard');
    }

    public function notifications(): void
    {
        $stmt = db()->prepare('SELECT * FROM notificacoes WHERE usuario_id = ? OR usuario_id IS NULL ORDER BY id DESC LIMIT 100');
        $stmt->execute([userId()]);
        $this->view('student/notifications', ['title' => 'Notificações', 'notificacoes' => $stmt->fetchAll()], 'dashboard');
    }

    public function markNotification(array $params): void
    {
        $stmt = db()->prepare('UPDATE notificacoes SET lida = 1 WHERE id = ? AND (usuario_id = ? OR usuario_id IS NULL)');
        $stmt->execute([$params['id'], userId()]);
        if (hasRole('aluno')) {
            redirect('aluno/notificacoes');
        }
        redirect('admin/notificacoes');
    }

    public function profile(): void
    {
        $stmt = db()->prepare('SELECT u.*, a.id AS aluno_id, a.cpf, a.data_nascimento, a.endereco, a.cidade, a.estado, a.cep FROM usuarios u LEFT JOIN alunos a ON a.usuario_id = u.id WHERE u.id = ? LIMIT 1');
        $stmt->execute([userId()]);
        $this->view('student/profile', ['title' => 'Meu perfil', 'perfil' => $stmt->fetch()], 'dashboard');
    }

    public function profileSave(): void
    {
        $nome = trim((string) input('nome'));
        $email = mb_strtolower(trim((string) input('email')));
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Nome e e-mail válidos são obrigatórios.');
            redirect('aluno/perfil');
        }
        $stmt = db()->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ? WHERE id = ?');
        $stmt->execute([$nome, $email, trim((string) input('telefone')) ?: null, userId()]);
        if (!empty($_FILES['foto']['tmp_name'])) {
            $oldPhoto = (string) (auth()['foto'] ?? '');
            $path = uploadFile($_FILES['foto'], UPLOAD_PATH . '/avatars', ['jpg', 'jpeg', 'png', 'webp'], 3 * 1024 * 1024);
            if ($path) {
                db()->prepare('UPDATE usuarios SET foto = ? WHERE id = ?')->execute([$path, userId()]);
                deleteUpload($oldPhoto);
                $_SESSION['user']['foto'] = $path;
            }
        }
        db()->prepare('UPDATE alunos SET cpf = ?, data_nascimento = ?, endereco = ?, cidade = ?, estado = ?, cep = ? WHERE usuario_id = ?')->execute([
            trim((string) input('cpf')) ?: null,
            trim((string) input('data_nascimento')) ?: null,
            trim((string) input('endereco')) ?: null,
            trim((string) input('cidade')) ?: null,
            strtoupper(substr(trim((string) input('estado')), 0, 2)) ?: null,
            trim((string) input('cep')) ?: null,
            userId(),
        ]);
        $_SESSION['user']['nome'] = $nome;
        $_SESSION['user']['email'] = $email;
        flash('success', 'Perfil atualizado.');
        redirect('aluno/perfil');
    }

    public function passwordSave(): void
    {
        $current = (string) input('senha_atual');
        $new = (string) input('senha_nova');
        $user = (new \App\Models\UserModel())->find(userId());
        if (!$user || !password_verify($current, (string) $user['senha_hash']) || mb_strlen($new) < 8) {
            flash('danger', 'Senha atual incorreta ou nova senha muito curta.');
            redirect('aluno/perfil');
        }
        db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_BCRYPT), userId()]);
        flash('success', 'Senha alterada.');
        redirect('aluno/perfil');
    }

    public function reviewStore(): void
    {
        $cursoId = (int) input('curso_id');
        $nota = max(1, min(5, (int) input('nota', 5)));
        $comentario = trim((string) input('comentario'));
        $voltar = $_SERVER['HTTP_REFERER'] ?? 'aluno/cursos';

        if ($cursoId <= 0 || !(new EnrollmentModel())->active($this->studentId, $cursoId)) {
            flash('danger', 'Você precisa estar matriculado neste curso para opinar.');
            redirect($voltar);
        }
        if ($comentario !== '' && mb_strlen($comentario) < 10) {
            flash('danger', 'Escreva uma opinião com pelo menos 10 caracteres.');
            redirect($voltar);
        }

        $status = $comentario === '' ? 'aprovado' : 'pendente';
        $stmt = db()->prepare('INSERT INTO avaliacoes_cursos (aluno_id, curso_id, nota, comentario, status, created_at) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario), status = VALUES(status), created_at = NOW(), moderado_em = NULL');
        $stmt->execute([$this->studentId, $cursoId, $nota, $comentario !== '' ? $comentario : null, $status]);
        flash('success', $comentario === '' ? 'Avaliação registrada.' : 'Opinião enviada. Ela será publicada após aprovação.');
        redirect($voltar);
    }

    public function commentStore(): void
    {
        $conteudo = trim((string) input('conteudo'));
        if ($conteudo === '') {
            redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
        }
        db()->prepare('INSERT INTO comentarios (usuario_id, curso_id, aula_id, conteudo, status, created_at) VALUES (?, ?, ?, ?, "pendente", NOW())')->execute([
            userId(), (int) input('curso_id'), (int) input('aula_id') ?: null, $conteudo,
        ]);
        flash('success', 'Comentário enviado para moderação.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
    }

    public function questionStore(): void
    {
        $assunto = trim((string) input('assunto'));
        $mensagem = trim((string) input('mensagem'));
        if ($assunto === '' || $mensagem === '') {
            flash('danger', 'Informe assunto e mensagem.');
            redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
        }
        $stmt = db()->prepare('SELECT p.id FROM cursos c JOIN professores p ON p.id = c.professor_id WHERE c.id = ? LIMIT 1');
        $stmt->execute([input('curso_id')]);
        db()->prepare('INSERT INTO perguntas (aluno_id, professor_id, curso_id, aula_id, assunto, mensagem, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')->execute([
            $this->studentId, (int) $stmt->fetchColumn() ?: null, (int) input('curso_id'), (int) input('aula_id') ?: null, $assunto, $mensagem,
        ]);
        flash('success', 'Dúvida enviada ao professor.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'aluno/cursos');
    }
}
