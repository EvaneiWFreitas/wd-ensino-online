<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CourseModel;
use App\Models\Model;

final class CourseController extends Controller
{
    private function professorId(): int
    {
        if (!hasRole('professor')) {
            return 0;
        }
        $row = db()->prepare('SELECT id FROM professores WHERE usuario_id = ? LIMIT 1');
        $row->execute([userId()]);
        return (int) $row->fetchColumn();
    }

    private function scopedWhere(): array
    {
        $pid = $this->professorId();
        return $pid > 0 ? ['professor_id' => $pid] : [];
    }

    private function layout(): string
    {
        return hasRole('professor') ? 'dashboard' : 'dashboard';
    }

    private function area(): string
    {
        return hasRole('professor') ? 'professor' : 'admin';
    }

    public function index(): void
    {
        $model = new CourseModel();
        $search = trim((string) input('q', ''));
        $conditions = [];
        $params = [];
        $pid = $this->professorId();
        if ($pid > 0) {
            $conditions[] = 'c.professor_id = ?';
            $params[] = $pid;
        }
        if ($search !== '') {
            $conditions[] = '(c.nome LIKE ? OR c.resumo LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $sql = 'SELECT c.*, cat.nome AS categoria_nome FROM cursos c LEFT JOIN categorias cat ON cat.id = c.categoria_id';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY c.id DESC';
        $rows = $model->raw($sql, $params);
        $this->view('admin/courses', [
            'title' => 'Cursos', 'cursos' => $rows, 'search' => $search, 'area' => $this->area(),
        ], $this->layout());
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(array $params): void
    {
        $course = $this->findCourse((int) $params['id']);
        $this->form($course);
    }

    private function form(?array $course): void
    {
        $categories = db()->query('SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome')->fetchAll();
        $teachers = db()->query('SELECT p.id, u.nome FROM professores p JOIN usuarios u ON u.id = p.usuario_id WHERE p.ativo = 1 ORDER BY u.nome')->fetchAll();
        $this->view('admin/course-form', [
            'title' => $course ? 'Editar curso' : 'Novo curso',
            'curso' => $course, 'categorias' => $categories, 'professores' => $teachers,
            'area' => $this->area(),
        ], $this->layout());
    }

    private function findCourse(int $id): array
    {
        $course = (new CourseModel())->find($id);
        if (!$course) {
            abort(404);
        }
        $pid = $this->professorId();
        if ($pid > 0 && (int) $course['professor_id'] !== $pid) {
            abort(403);
        }
        return $course;
    }

    private function courseData(?array $existing): array
    {
        $boolFields = ['gratuito', 'certificado', 'destaque', 'mais_vendido'];
        $fields = [
            'categoria_id', 'professor_id', 'nome', 'resumo', 'descricao', 'imagem', 'nivel', 'idioma',
            'carga_horaria', 'preco', 'preco_promocional', 'publicado_em', 'status',
            'pre_requisitos', 'objetivos', 'publico_alvo', 'tags', 'seo_titulo', 'seo_descricao',
        ];
        $data = [];
        foreach ($boolFields as $boolField) {
            $data[$boolField] = input($boolField) ? 1 : 0;
        }
        foreach ($fields as $field) {
            $value = input($field);
            if ($value === null) {
                continue;
            }
            $value = is_string($value) ? trim($value) : $value;
            if (in_array($field, ['categoria_id', 'professor_id'], true)) {
                $value = $value === '' ? null : (int) $value;
            } elseif ($field === 'carga_horaria') {
                $value = $value === '' ? 0 : max(0, (int) $value);
            } elseif ($field === 'preco') {
                $value = $value === '' ? 0.0 : (float) $value;
            } elseif ($field === 'preco_promocional') {
                $value = $value === '' ? null : (float) $value;
            } elseif ($field === 'publicado_em') {
                $value = $value === '' ? null : str_replace('T', ' ', (string) $value);
            }
            $data[$field] = $value;
        }
        if (empty($data['nome'])) {
            flash('danger', 'Informe o nome do curso.');
            redirect($this->area() . '/cursos/criar');
        }
        $slug = (string) input('slug', '');
        $data['slug'] = $slug !== '' ? slugify($slug) : slugify((string) $data['nome']) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        if ($existing && $slug === '') {
            unset($data['slug']);
        }
        if (!empty($_FILES['imagem']['tmp_name'])) {
            $path = uploadFile($_FILES['imagem'], UPLOAD_PATH . '/covers', ['jpg', 'jpeg', 'png', 'webp'], 5 * 1024 * 1024);
            if ($path) {
                $data['imagem'] = $path;
                if ($existing && !empty($existing['imagem'])) {
                    deleteUpload((string) $existing['imagem']);
                }
            }
        }
        $pid = $this->professorId();
        if ($pid > 0) {
            $data['professor_id'] = $pid;
        }
        if (($data['status'] ?? '') === 'publicado' && empty($data['publicado_em'])) {
            $data['publicado_em'] = date('Y-m-d H:i:s');
        }
        return $data;
    }

    public function store(): void
    {
        $data = $this->courseData(null);
        $data['criado_por'] = userId();
        try {
            $id = (new CourseModel())->create($data);
            logActivity('Curso criado', 'cursos', ['id' => $id]);
            flash('success', 'Curso criado. Agora adicione módulos e aulas.');
            $this->redirect($this->area() . '/cursos/' . $id . '/editar');
        } catch (\Throwable $e) {
            flash('danger', 'Erro: ' . $e->getMessage());
            $this->redirect($this->area() . '/cursos/criar');
        }
    }

    public function update(array $params): void
    {
        $existing = $this->findCourse((int) $params['id']);
        $data = $this->courseData($existing);
        try {
            (new CourseModel())->update((int) $params['id'], $data);
            logActivity('Curso atualizado', 'cursos', ['id' => $params['id']]);
            flash('success', 'Curso atualizado.');
        } catch (\Throwable $e) {
            flash('danger', 'Erro: ' . $e->getMessage());
        }
        $this->redirect($this->area() . '/cursos/' . $params['id'] . '/editar');
    }

    public function delete(array $params): void
    {
        $this->findCourse((int) $params['id']);
        $course = (new CourseModel())->find((int) $params['id']);
        (new CourseModel())->delete((int) $params['id']);
        deleteUpload($course['imagem'] ?? null);
        logActivity('Curso excluído', 'cursos', ['id' => $params['id']]);
        flash('success', 'Curso excluído.');
        $this->redirect($this->area() . '/cursos');
    }

    public function duplicate(array $params): void
    {
        $this->findCourse((int) $params['id']);
        try {
            $newId = (new CourseModel())->duplicate((int) $params['id'], userId());
            flash('success', 'Curso duplicado como rascunho.');
            $this->redirect($this->area() . '/cursos/' . $newId . '/editar');
        } catch (\Throwable $e) {
            flash('danger', $e->getMessage());
            $this->redirect($this->area() . '/cursos');
        }
    }

    public function publish(array $params): void
    {
        $this->findCourse((int) $params['id']);
        $status = input('status') === 'rascunho' ? 'rascunho' : 'publicado';
        $data = ['status' => $status];
        if ($status === 'publicado') {
            $data['publicado_em'] = date('Y-m-d H:i:s');
        }
        (new CourseModel())->update((int) $params['id'], $data);
        logActivity('Status do curso alterado', 'cursos', ['id' => $params['id'], 'status' => $status]);
        flash('success', 'Status atualizado.');
        $this->redirect($this->area() . '/cursos');
    }

    public function structure(array $params): void
    {
        $courseId = (int) $params['id'];
        $course = $this->findCourse($courseId);
        $model = new CourseModel();
        $this->view('admin/course-structure', [
            'title' => 'Conteúdo: ' . $course['nome'],
            'curso' => $course,
            'modulos' => $model->structure($courseId),
            'area' => $this->area(),
        ], $this->layout());
    }

    public function moduleStore(array $params): void
    {
        $courseId = (int) $params['id'];
        $this->findCourse($courseId);
        Model::on('modulos')->create([
            'curso_id' => $courseId,
            'titulo' => trim((string) input('titulo')),
            'descricao' => trim((string) input('descricao')) ?: null,
            'ordem' => (int) input('ordem', 0),
            'gratuito' => input('gratuito') ? 1 : 0,
        ]);
        flash('success', 'Módulo adicionado.');
        $this->redirect($this->area() . '/cursos/' . $courseId . '/estrutura');
    }

    public function moduleUpdate(array $params): void
    {
        $module = (new Model())->rawOne('SELECT m.* FROM modulos m WHERE m.id = ? LIMIT 1', [$params['mid']]);
        if (!$module) {
            abort(404);
        }
        $this->findCourse((int) $module['curso_id']);
        Model::on('modulos')->update((int) $params['mid'], [
            'titulo' => trim((string) input('titulo')),
            'descricao' => trim((string) input('descricao')) ?: null,
            'ordem' => (int) input('ordem', 0),
            'gratuito' => input('gratuito') ? 1 : 0,
        ]);
        flash('success', 'Módulo atualizado.');
        $this->redirect($this->area() . '/cursos/' . $module['curso_id'] . '/estrutura');
    }

    public function moduleDelete(array $params): void
    {
        $module = (new Model())->rawOne('SELECT * FROM modulos WHERE id = ? LIMIT 1', [$params['mid']]);
        if (!$module) {
            abort(404);
        }
        $this->findCourse((int) $module['curso_id']);
        Model::on('modulos')->delete((int) $params['mid']);
        flash('success', 'Módulo excluído.');
        $this->redirect($this->area() . '/cursos/' . $module['curso_id'] . '/estrutura');
    }

    private function videoInfo(string $url): array
    {
        $result = ['url' => $url, 'provider' => null, 'id' => null];
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~i', $url, $m)) {
            $result['provider'] = 'youtube';
            $result['id'] = $m[1];
            $result['url'] = 'https://www.youtube.com/embed/' . $m[1];
        } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $m)) {
            $result['provider'] = 'vimeo';
            $result['id'] = $m[1];
            $result['url'] = 'https://player.vimeo.com/video/' . $m[1];
        } elseif (preg_match('~https?://~i', $url)) {
            $result['provider'] = 'externo';
        }
        return $result;
    }

    public function lessonStore(array $params): void
    {
        $module = (new Model())->rawOne('SELECT * FROM modulos WHERE id = ? LIMIT 1', [$params['mid']]);
        if (!$module) {
            abort(404);
        }
        $this->findCourse((int) $module['curso_id']);
        $video = $this->videoInfo(trim((string) input('video_url')));
        $id = Model::on('aulas')->create([
            'modulo_id' => $module['id'],
            'titulo' => trim((string) input('titulo')),
            'descricao' => trim((string) input('descricao')) ?: null,
            'tipo' => (string) input('tipo', 'video'),
            'video_url' => $video['url'] !== '' ? $video['url'] : null,
            'video_provider' => $video['provider'],
            'video_id' => $video['id'],
            'duracao_segundos' => (int) input('duracao_segundos', 0),
            'ordem' => (int) input('ordem', 0),
            'gratuita' => input('gratuita') ? 1 : 0,
            'obrigatoria' => input('obrigatoria') !== '0' ? 1 : 0,
            'conteudo' => trim((string) input('conteudo')) ?: null,
        ]);
        logActivity('Aula criada', 'aulas', ['id' => $id]);
        flash('success', 'Aula adicionada.');
        $this->redirect($this->area() . '/cursos/' . $module['curso_id'] . '/estrutura');
    }

    public function lessonUpdate(array $params): void
    {
        $lesson = (new Model())->rawOne('SELECT a.*, m.curso_id FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE a.id = ? LIMIT 1', [$params['lid']]);
        if (!$lesson) {
            abort(404);
        }
        $this->findCourse((int) $lesson['curso_id']);
        $video = $this->videoInfo(trim((string) input('video_url')));
        Model::on('aulas')->update((int) $params['lid'], [
            'titulo' => trim((string) input('titulo')),
            'descricao' => trim((string) input('descricao')) ?: null,
            'tipo' => (string) input('tipo', 'video'),
            'video_url' => $video['url'] !== '' ? $video['url'] : null,
            'video_provider' => $video['provider'],
            'video_id' => $video['id'],
            'duracao_segundos' => (int) input('duracao_segundos', 0),
            'ordem' => (int) input('ordem', 0),
            'gratuita' => input('gratuita') ? 1 : 0,
            'obrigatoria' => input('obrigatoria') !== '0' ? 1 : 0,
            'conteudo' => trim((string) input('conteudo')) ?: null,
        ]);
        flash('success', 'Aula atualizada.');
        $this->redirect($this->area() . '/cursos/' . $lesson['curso_id'] . '/estrutura');
    }

    public function lessonDelete(array $params): void
    {
        $lesson = (new Model())->rawOne('SELECT a.*, m.curso_id FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE a.id = ? LIMIT 1', [$params['lid']]);
        if (!$lesson) {
            abort(404);
        }
        $this->findCourse((int) $lesson['curso_id']);
        Model::on('aulas')->delete((int) $params['lid']);
        flash('success', 'Aula excluída.');
        $this->redirect($this->area() . '/cursos/' . $lesson['curso_id'] . '/estrutura');
    }

    public function materialStore(array $params): void
    {
        $lesson = (new Model())->rawOne('SELECT a.*, m.curso_id FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE a.id = ? LIMIT 1', [$params['lid']]);
        if (!$lesson) {
            abort(404);
        }
        $this->findCourse((int) $lesson['curso_id']);
        $file = uploadFile($_FILES['arquivo'] ?? [], UPLOAD_PATH . '/materials', ['pdf', 'zip', 'ppt', 'pptx'], 20 * 1024 * 1024);
        if (!$file && trim((string) input('url_externa')) === '') {
            flash('danger', 'Envie um arquivo ou informe uma URL externa.');
            $this->redirect($this->area() . '/cursos/' . $lesson['curso_id'] . '/estrutura');
        }
        Model::on('materiais')->create([
            'aula_id' => $lesson['id'],
            'titulo' => trim((string) input('titulo')) ?: 'Material complementar',
            'tipo' => (string) input('tipo', 'pdf'),
            'caminho' => $file,
            'url_externa' => trim((string) input('url_externa')) ?: null,
            'tamanho_bytes' => $_FILES['arquivo']['size'] ?? null,
        ]);
        flash('success', 'Material adicionado.');
        $this->redirect($this->area() . '/cursos/' . $lesson['curso_id'] . '/estrutura');
    }

    public function materialDelete(array $params): void
    {
        $material = (new Model())->rawOne('SELECT ma.*, m.curso_id FROM materiais ma JOIN aulas a ON a.id = ma.aula_id JOIN modulos m ON m.id = a.modulo_id WHERE ma.id = ? LIMIT 1', [$params['mid']]);
        if (!$material) {
            abort(404);
        }
        $this->findCourse((int) $material['curso_id']);
        deleteUpload($material['caminho'] ?? null);
        Model::on('materiais')->delete((int) $params['mid']);
        flash('success', 'Material excluído.');
        $this->redirect($this->area() . '/cursos/' . $material['curso_id'] . '/estrutura');
    }

    public function reorder(array $params): void
    {
        $type = (string) $params['type'];
        $ids = array_values(array_filter(array_map('intval', (array) input('ids', [])), static fn($id) => $id > 0));
        if ($ids === []) {
            jsonResponse(['ok' => false, 'message' => 'Nenhum item informado.'], 422);
        }
        $table = $type === 'modulos' ? 'modulos' : 'aulas';
        $pid = $this->professorId();
        $stmt = $pid > 0
            ? db()->prepare($table === 'modulos'
                ? 'UPDATE modulos m JOIN cursos c ON c.id = m.curso_id SET m.ordem = ? WHERE m.id = ? AND c.professor_id = ?'
                : 'UPDATE aulas a JOIN modulos m ON m.id = a.modulo_id JOIN cursos c ON c.id = m.curso_id SET a.ordem = ? WHERE a.id = ? AND c.professor_id = ?')
            : db()->prepare("UPDATE {$table} SET ordem = ? WHERE id = ?");
        foreach ($ids as $index => $id) {
            $stmt->execute($pid > 0 ? [$index, $id, $pid] : [$index, $id]);
        }
        jsonResponse(['ok' => true, 'message' => 'Ordem salva.']);
    }
}
