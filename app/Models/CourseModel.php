<?php
declare(strict_types=1);

namespace App\Models;

final class CourseModel extends Model
{
    protected string $table = 'cursos';

    public function publicList(string $filter = '', int $limit = 12): array
    {
        $sql = 'SELECT c.*, cat.nome AS categoria_nome, u.nome AS professor_nome, u.foto AS professor_foto
                FROM cursos c
                LEFT JOIN categorias cat ON cat.id = c.categoria_id
                LEFT JOIN professores pr ON pr.id = c.professor_id
                LEFT JOIN usuarios u ON u.id = pr.usuario_id
                WHERE c.status = "publicado"';
        $params = [];
        if ($filter !== '') {
            $sql .= ' AND (c.nome LIKE ? OR c.tags LIKE ? OR c.resumo LIKE ?)';
            $like = '%' . $filter . '%';
            $params = [$like, $like, $like];
        }
        $sql .= ' ORDER BY c.id DESC LIMIT ' . max(1, min(60, $limit));
        return $this->raw($sql, $params);
    }

    public function featured(string $flag, int $limit = 8): array
    {
        return $this->raw(
            "SELECT c.*, cat.nome AS categoria_nome FROM cursos c
             LEFT JOIN categorias cat ON cat.id = c.categoria_id
             WHERE c.status = 'publicado' AND c.{$flag} = 1 ORDER BY c.id DESC LIMIT " . max(1, min(30, $limit))
        );
    }

    public function detail(string $slug): ?array
    {
        return $this->rawOne(
            'SELECT c.*, cat.nome AS categoria_nome, cat.slug AS categoria_slug, u.nome AS professor_nome, pr.biografia AS professor_bio, u.foto AS professor_foto
             FROM cursos c
             LEFT JOIN categorias cat ON cat.id = c.categoria_id
             LEFT JOIN professores pr ON pr.id = c.professor_id
             LEFT JOIN usuarios u ON u.id = pr.usuario_id
             WHERE c.slug = ? LIMIT 1',
            [$slug]
        );
    }

    public function structure(int $courseId): array
    {
        $modules = $this->raw('SELECT * FROM modulos WHERE curso_id = ? ORDER BY ordem, id', [$courseId]);
        $stmt = $this->db->prepare('SELECT * FROM aulas WHERE modulo_id = ? ORDER BY ordem, id');
        foreach ($modules as &$module) {
            $stmt->execute([$module['id']]);
            $module['aulas'] = $stmt->fetchAll();
        }
        return $modules;
    }

    public function duplicate(int $id, int $userId): int
    {
        $course = $this->find($id);
        if (!$course) {
            throw new \RuntimeException('Curso não encontrado.');
        }
        unset($course['id'], $course['created_at'], $course['updated_at']);
        $course['nome'] .= ' (cópia)';
        $course['slug'] = slugify($course['nome'] . '-' . bin2hex(random_bytes(3)));
        $course['status'] = 'rascunho';
        $course['visitas'] = 0;
        $course['criado_por'] = $userId;
        $newId = $this->create($course);

        $modules = $this->raw('SELECT * FROM modulos WHERE curso_id = ? ORDER BY ordem, id', [$id]);
        foreach ($modules as $module) {
            $stmt = $this->db->prepare('INSERT INTO modulos (curso_id, titulo, descricao, ordem, gratuito) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$newId, $module['titulo'], $module['descricao'], $module['ordem'], $module['gratuito']]);
            $newModuleId = (int) $this->db->lastInsertId();
            $lessons = $this->raw('SELECT * FROM aulas WHERE modulo_id = ? ORDER BY ordem, id', [$module['id']]);
            foreach ($lessons as $lesson) {
                $stmt = $this->db->prepare('INSERT INTO aulas (modulo_id, titulo, descricao, tipo, video_url, video_provider, video_id, duracao_segundos, ordem, gratuita, obrigatoria, conteudo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $newModuleId, $lesson['titulo'], $lesson['descricao'], $lesson['tipo'], $lesson['video_url'],
                    $lesson['video_provider'], $lesson['video_id'], $lesson['duracao_segundos'], $lesson['ordem'],
                    $lesson['gratuita'], $lesson['obrigatoria'], $lesson['conteudo'],
                ]);
            }
        }
        return $newId;
    }
}
