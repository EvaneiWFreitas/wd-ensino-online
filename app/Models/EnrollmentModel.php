<?php
declare(strict_types=1);

namespace App\Models;

final class EnrollmentModel extends Model
{
    protected string $table = 'matriculas';

    public function active(int $studentId, int $courseId): ?array
    {
        return $this->rawOne(
            "SELECT * FROM matriculas
             WHERE aluno_id = ? AND curso_id = ?
               AND status IN ('ativa','concluida')
               AND (data_fim IS NULL OR data_fim > NOW())
             ORDER BY id DESC LIMIT 1",
            [$studentId, $courseId]
        );
    }

    public function studentCourses(int $studentId): array
    {
        return $this->raw(
            'SELECT m.*, c.nome AS curso_nome, c.slug, c.imagem, c.carga_horaria,
                    (SELECT COUNT(*) FROM aulas a JOIN modulos mo ON mo.id = a.modulo_id WHERE mo.curso_id = c.id) AS total_aulas,
                    (SELECT COUNT(*) FROM progresso_aulas pa JOIN aulas a ON a.id = pa.aula_id JOIN modulos mo ON mo.id = a.modulo_id WHERE pa.aluno_id = m.aluno_id AND pa.concluida = 1 AND mo.curso_id = c.id) AS aulas_concluidas,
                    COALESCE(
                        (SELECT pa.aula_id FROM progresso_aulas pa JOIN aulas a ON a.id = pa.aula_id JOIN modulos mo ON mo.id = a.modulo_id WHERE pa.aluno_id = m.aluno_id AND mo.curso_id = c.id AND pa.concluida = 0 ORDER BY pa.ultima_visualizacao DESC LIMIT 1),
                        (SELECT a.id FROM aulas a JOIN modulos mo ON mo.id = a.modulo_id WHERE mo.curso_id = c.id ORDER BY mo.ordem, mo.id, a.ordem, a.id LIMIT 1)
                    ) AS proxima_aula_id
             FROM matriculas m JOIN cursos c ON c.id = m.curso_id
             WHERE m.aluno_id = ? ORDER BY m.id DESC',
            [$studentId]
        );
    }

    public function studentIdByUser(int $userId): ?int
    {
        $row = $this->rawOne('SELECT id FROM alunos WHERE usuario_id = ? LIMIT 1', [$userId]);
        return $row ? (int) $row['id'] : null;
    }
}
