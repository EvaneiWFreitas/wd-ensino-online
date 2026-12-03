<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class CommentController extends Controller
{
    private const STATUSES = ['pendente', 'aprovado', 'rejeitado'];

    public function adminIndex(): void
    {
        $status = (string) input('status', 'pendente');
        if (!in_array($status, [...self::STATUSES, 'todos'], true)) {
            $status = 'pendente';
        }

        $where = $status === 'todos' ? '' : 'WHERE ac.status = ?';
        $params = $status === 'todos' ? [] : [$status];
        $stmt = db()->prepare(
            "SELECT ac.*, u.nome AS aluno, u.foto, c.nome AS curso
             FROM avaliacoes_cursos ac
             JOIN alunos a ON a.id = ac.aluno_id
             JOIN usuarios u ON u.id = a.usuario_id
             JOIN cursos c ON c.id = ac.curso_id
             {$where}
             ORDER BY ac.status = 'pendente' DESC, ac.id DESC
             LIMIT 200"
        );
        $stmt->execute($params);

        $lessonWhere = $status === 'todos' ? '' : 'WHERE cm.status = ?';
        $lessons = db()->prepare(
            "SELECT cm.*, u.nome AS usuario, c.nome AS curso, a.titulo AS aula
             FROM comentarios cm
             JOIN usuarios u ON u.id = cm.usuario_id
             JOIN cursos c ON c.id = cm.curso_id
             LEFT JOIN aulas a ON a.id = cm.aula_id
             {$lessonWhere}
             ORDER BY cm.status = 'pendente' DESC, cm.id DESC
             LIMIT 200"
        );
        $lessons->execute($params);

        $counts = ['pendente' => 0, 'aprovado' => 0, 'rejeitado' => 0];
        foreach (['avaliacoes_cursos', 'comentarios'] as $table) {
            foreach (db()->query("SELECT status, COUNT(*) AS total FROM {$table} GROUP BY status")->fetchAll() as $row) {
                if (isset($counts[(string) $row['status']])) {
                    $counts[(string) $row['status']] += (int) $row['total'];
                }
            }
        }

        $this->view('admin/comments', [
            'title' => 'Moderação de comentários',
            'status' => $status,
            'counts' => $counts,
            'opinioes' => $stmt->fetchAll(),
            'comentarios' => $lessons->fetchAll(),
        ], 'dashboard');
    }

    public function moderate(array $params): void
    {
        $type = (string) $params['type'];
        $id = (int) $params['id'];
        $status = (string) input('status', 'aprovado');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'aprovado';
        }

        if ($type === 'opiniao') {
            db()->prepare('UPDATE avaliacoes_cursos SET status = ?, moderado_em = NOW() WHERE id = ?')->execute([$status, $id]);
            flash('success', 'Opinião moderada com sucesso.');
        } elseif ($type === 'aula') {
            db()->prepare('UPDATE comentarios SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('success', 'Comentário moderado com sucesso.');
        } else {
            flash('danger', 'Tipo de comentário inválido.');
        }

        redirect($_SERVER['HTTP_REFERER'] ?? 'admin/comentarios');
    }
}
