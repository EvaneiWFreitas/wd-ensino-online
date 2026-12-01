<?php
declare(strict_types=1);

namespace App\Models;

final class ProgressModel extends Model
{
    protected string $table = 'progresso_aulas';

    public function forStudent(int $studentId, int $courseId): array
    {
        return $this->raw(
            'SELECT pa.* FROM progresso_aulas pa
             JOIN aulas a ON a.id = pa.aula_id
             JOIN modulos m ON m.id = a.modulo_id
             WHERE pa.aluno_id = ? AND m.curso_id = ?',
            [$studentId, $courseId]
        );
    }
}
