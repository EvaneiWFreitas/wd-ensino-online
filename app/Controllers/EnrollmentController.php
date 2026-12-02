<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\EnrollmentService;

final class EnrollmentController extends Controller
{
    public function adminIndex(): void
    {
        $rows = db()->query('SELECT m.*, u.nome AS aluno, c.nome AS curso FROM matriculas m JOIN alunos a ON a.id = m.aluno_id JOIN usuarios u ON u.id = a.usuario_id JOIN cursos c ON c.id = m.curso_id ORDER BY m.id DESC LIMIT 300')->fetchAll();
        $students = db()->query('SELECT a.id, u.nome FROM alunos a JOIN usuarios u ON u.id = a.usuario_id ORDER BY u.nome')->fetchAll();
        $courses = db()->query('SELECT id, nome FROM cursos ORDER BY nome')->fetchAll();
        $this->view('admin/enrollments', ['title' => 'Matrículas', 'matriculas' => $rows, 'alunos' => $students, 'cursos' => $courses], 'dashboard');
    }

    public function create(): void
    {
        $studentId = (int) input('aluno_id');
        $courseId = (int) input('curso_id');
        $days = (int) input('dias', 0);
        if (!$studentId || !$courseId) {
            flash('danger', 'Selecione aluno e curso.');
            redirect('admin/matriculas');
        }
        EnrollmentService::grant($studentId, $courseId, 'manual', null, null, $days > 0 ? $days : null);
        flash('success', 'Matrícula criada.');
        redirect('admin/matriculas');
    }

    public function batch(): void
    {
        $studentIds = array_map('intval', (array) input('alunos', []));
        $courseId = (int) input('curso_id');
        $days = (int) input('dias', 0);
        if ($studentIds === [] || !$courseId) {
            flash('danger', 'Selecione ao menos um aluno e um curso.');
            redirect('admin/matriculas');
        }
        foreach ($studentIds as $studentId) {
            EnrollmentService::grant($studentId, $courseId, 'lote', null, null, $days > 0 ? $days : null);
        }
        logActivity('Matrícula em lote', 'matriculas', ['alunos' => count($studentIds), 'curso_id' => $courseId]);
        flash('success', 'Matrículas em lote criadas: ' . count($studentIds));
        redirect('admin/matriculas');
    }

    public function status(array $params): void
    {
        $status = (string) input('status');
        if (!in_array($status, ['ativa', 'suspensa', 'cancelada', 'concluida'], true)) {
            flash('danger', 'Status inválido.');
            redirect('admin/matriculas');
        }
        $data = ['status' => $status];
        if ($status === 'cancelada') {
            $data['cancelada_em'] = date('Y-m-d H:i:s');
        }
        $sets = [];
        foreach (array_keys($data) as $key) {
            $sets[] = "{$key} = ?";
        }
        db()->prepare('UPDATE matriculas SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute([...array_values($data), $params['id']]);
        logActivity('Status de matrícula alterado', 'matriculas', ['id' => $params['id'], 'status' => $status]);
        flash('success', 'Matrícula atualizada.');
        redirect('admin/matriculas');
    }

    public function history(array $params): void
    {
        $studentId = (int) ($params['id'] ?? 0);
        $stmt = db()->prepare('SELECT m.*, c.nome AS curso FROM matriculas m JOIN cursos c ON c.id = m.curso_id WHERE m.aluno_id = ? ORDER BY m.id DESC');
        $stmt->execute([$studentId]);
        $this->view('admin/enrollment-history', ['title' => 'Histórico de matrículas', 'matriculas' => $stmt->fetchAll()], 'dashboard');
    }
}
