<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AssessmentService;

final class AssessmentController extends Controller
{
    private function studentId(): int
    {
        requireRole('aluno');
        $stmt = db()->prepare('SELECT id FROM alunos WHERE usuario_id = ? LIMIT 1');
        $stmt->execute([userId()]);
        return (int) $stmt->fetchColumn();
    }

    public function adminIndex(): void
    {
        $rows = db()->query('SELECT av.*, c.nome AS curso FROM avaliacoes av JOIN cursos c ON c.id = av.curso_id ORDER BY av.id DESC')->fetchAll();
        $this->view('admin/assessments', ['title' => 'Avaliações', 'avaliacoes' => $rows], 'dashboard');
    }

    public function adminForm(?array $params = null): void
    {
        $assessment = null;
        $questions = [];
        if ($params && !empty($params['id'])) {
            $stmt = db()->prepare('SELECT * FROM avaliacoes WHERE id = ? LIMIT 1');
            $stmt->execute([$params['id']]);
            $assessment = $stmt->fetch();
            if (!$assessment) {
                abort(404);
            }
            $stmt = db()->prepare('SELECT * FROM questoes WHERE avaliacao_id = ? ORDER BY ordem, id');
            $stmt->execute([$assessment['id']]);
            $questions = $stmt->fetchAll();
            $altStmt = db()->prepare('SELECT * FROM alternativas WHERE questao_id = ? ORDER BY ordem, id');
            foreach ($questions as &$q) {
                $altStmt->execute([$q['id']]);
                $q['alternativas'] = $altStmt->fetchAll();
            }
        }
        $courses = db()->query('SELECT id, nome FROM cursos ORDER BY nome')->fetchAll();
        $this->view('admin/assessment-form', [
            'title' => $assessment ? 'Editar avaliação' : 'Nova avaliação',
            'avaliacao' => $assessment, 'questoes' => $questions, 'cursos' => $courses,
        ], 'dashboard');
    }

    public function adminStore(): void
    {
        $data = [
            'curso_id' => (int) input('curso_id'),
            'titulo' => trim((string) input('titulo')),
            'descricao' => trim((string) input('descricao')) ?: null,
            'tempo_limite_minutos' => (int) input('tempo_limite_minutos') ?: null,
            'nota_minima' => (float) input('nota_minima', 7),
            'tentativas' => max(1, (int) input('tentativas', 3)),
            'ativo' => input('ativo') ? 1 : 0,
        ];
        if (!$data['curso_id'] || $data['titulo'] === '') {
            flash('danger', 'Informe o curso e o título.');
            redirect('admin/avaliacoes/criar');
        }
        $stmt = db()->prepare('INSERT INTO avaliacoes (curso_id, titulo, descricao, tempo_limite_minutos, nota_minima, tentativas, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute(array_values($data));
        flash('success', 'Avaliação criada. Adicione as questões.');
        redirect('admin/avaliacoes/' . db()->lastInsertId() . '/editar');
    }

    public function adminUpdate(array $params): void
    {
        $stmt = db()->prepare('UPDATE avaliacoes SET curso_id = ?, titulo = ?, descricao = ?, tempo_limite_minutos = ?, nota_minima = ?, tentativas = ?, ativo = ? WHERE id = ?');
        $stmt->execute([
            (int) input('curso_id'), trim((string) input('titulo')), trim((string) input('descricao')) ?: null,
            (int) input('tempo_limite_minutos') ?: null, (float) input('nota_minima', 7), max(1, (int) input('tentativas', 3)),
            input('ativo') ? 1 : 0, $params['id'],
        ]);
        flash('success', 'Avaliação atualizada.');
        redirect('admin/avaliacoes/' . $params['id'] . '/editar');
    }

    public function adminDelete(array $params): void
    {
        db()->prepare('DELETE FROM avaliacoes WHERE id = ?')->execute([$params['id']]);
        flash('success', 'Avaliação excluída.');
        redirect('admin/avaliacoes');
    }

    public function questionStore(array $params): void
    {
        $avaliacaoId = (int) $params['id'];
        $enunciado = trim((string) input('enunciado'));
        $tipo = (string) input('tipo', 'multipla');
        if ($enunciado === '') {
            flash('danger', 'Informe o enunciado.');
            redirect('admin/avaliacoes/' . $avaliacaoId . '/editar');
        }
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO questoes (avaliacao_id, enunciado, tipo, pontos, resposta_correta, ordem, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([
                $avaliacaoId, $enunciado, $tipo, (float) input('pontos', 1),
                in_array($tipo, ['verdadeiro_falso', 'discursiva'], true) ? trim((string) input('resposta_correta')) : null,
                (int) input('ordem', 0),
            ]);
            $questionId = (int) db()->lastInsertId();
            if ($tipo === 'multipla') {
                $texts = (array) input('alternativas', []);
                $correct = (int) input('correta', -1);
                $alt = db()->prepare('INSERT INTO alternativas (questao_id, texto, correta, ordem) VALUES (?, ?, ?, ?)');
                foreach (array_values($texts) as $index => $text) {
                    if (trim((string) $text) === '') {
                        continue;
                    }
                    $alt->execute([$questionId, trim((string) $text), $index === $correct ? 1 : 0, $index]);
                }
            }
            db()->commit();
            flash('success', 'Questão adicionada.');
        } catch (\Throwable $e) {
            db()->rollBack();
            flash('danger', 'Erro: ' . $e->getMessage());
        }
        redirect('admin/avaliacoes/' . $avaliacaoId . '/editar');
    }

    public function questionDelete(array $params): void
    {
        $q = db()->prepare('SELECT avaliacao_id FROM questoes WHERE id = ? LIMIT 1');
        $q->execute([$params['qid']]);
        $avaliacaoId = (int) $q->fetchColumn();
        db()->prepare('DELETE FROM questoes WHERE id = ?')->execute([$params['qid']]);
        flash('success', 'Questão excluída.');
        redirect('admin/avaliacoes/' . $avaliacaoId . '/editar');
    }

    public function studentList(): void
    {
        $studentId = $this->studentId();
        $stmt = db()->prepare('SELECT av.*, c.nome AS curso, c.slug FROM avaliacoes av JOIN cursos c ON c.id = av.curso_id JOIN matriculas m ON m.curso_id = c.id WHERE m.aluno_id = ? AND m.status IN ("ativa","concluida") AND av.ativo = 1 ORDER BY av.id DESC');
        $stmt->execute([$studentId]);
        $results = db()->prepare('SELECT ra.*, av.titulo FROM resultados_avaliacoes ra JOIN avaliacoes av ON av.id = ra.avaliacao_id WHERE ra.aluno_id = ? ORDER BY ra.id DESC LIMIT 30');
        $results->execute([$studentId]);
        $this->view('student/assessments', ['title' => 'Avaliações', 'avaliacoes' => $stmt->fetchAll(), 'resultados' => $results->fetchAll()], 'dashboard');
    }

    public function take(array $params): void
    {
        $studentId = $this->studentId();
        $data = (new AssessmentService())->start((int) $params['id'], $studentId);
        if (!$data['ok']) {
            flash('danger', (string) $data['message']);
            redirect('aluno/avaliacoes');
        }
        $this->view('student/assessment-take', [
            'title' => $data['assessment']['titulo'], 'avaliacao' => $data['assessment'],
            'questoes' => $data['questions'], 'tentativa' => $data['attempt'],
        ], 'dashboard');
    }

    public function submit(array $params): void
    {
        $studentId = $this->studentId();
        $started = $_SESSION['assessment_start_' . (int) $params['id']] ?? time();
        $answers = request();
        unset($answers['_csrf'], $answers['_method']);
        $result = (new AssessmentService())->submit((int) $params['id'], $studentId, $answers, (int) $started);
        if (!$result['ok']) {
            flash('danger', (string) $result['message']);
            redirect('aluno/avaliacoes');
        }
        $this->view('student/assessment-result', ['title' => 'Resultado', 'resultado' => $result], 'dashboard');
    }

    public function adminResults(): void
    {
        $rows = db()->query('SELECT ra.*, av.titulo, u.nome AS aluno FROM resultados_avaliacoes ra JOIN avaliacoes av ON av.id = ra.avaliacao_id JOIN alunos a ON a.id = ra.aluno_id JOIN usuarios u ON u.id = a.usuario_id ORDER BY ra.id DESC LIMIT 200')->fetchAll();
        $this->view('admin/assessment-results', ['title' => 'Resultados das avaliações', 'resultados' => $rows], 'dashboard');
    }
}
