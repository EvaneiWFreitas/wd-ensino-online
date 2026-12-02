<?php
declare(strict_types=1);

namespace App\Services;

final class AssessmentService
{
    public function start(int $assessmentId, int $studentId): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT * FROM avaliacoes WHERE id = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$assessmentId]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            return ['ok' => false, 'message' => 'Avaliação indisponível.'];
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM resultados_avaliacoes WHERE avaliacao_id = ? AND aluno_id = ?');
        $stmt->execute([$assessmentId, $studentId]);
        $attempt = (int) $stmt->fetchColumn() + 1;
        if ($attempt > (int) $assessment['tentativas']) {
            return ['ok' => false, 'message' => 'Você atingiu o número máximo de tentativas.'];
        }
        $stmt = $db->prepare('SELECT q.* FROM questoes q WHERE q.avaliacao_id = ? ORDER BY q.ordem, q.id');
        $stmt->execute([$assessmentId]);
        $questions = $stmt->fetchAll();
        $altStmt = $db->prepare('SELECT * FROM alternativas WHERE questao_id = ? ORDER BY ordem, id');
        foreach ($questions as &$question) {
            $altStmt->execute([$question['id']]);
            $question['alternativas'] = $altStmt->fetchAll();
        }
        $_SESSION['assessment_start_' . $assessmentId] = time();
        return ['ok' => true, 'assessment' => $assessment, 'questions' => $questions, 'attempt' => $attempt];
    }

    public function submit(int $assessmentId, int $studentId, array $answers, ?int $startedAt = null): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT * FROM avaliacoes WHERE id = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$assessmentId]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            return ['ok' => false, 'message' => 'Avaliação indisponível.'];
        }
        if ($startedAt && !empty($assessment['tempo_limite_minutos'])) {
            $elapsed = (time() - $startedAt) / 60;
            if ($elapsed > (int) $assessment['tempo_limite_minutos']) {
                return ['ok' => false, 'message' => 'Tempo limite excedido.'];
            }
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM resultados_avaliacoes WHERE avaliacao_id = ? AND aluno_id = ?');
        $stmt->execute([$assessmentId, $studentId]);
        $attempt = (int) $stmt->fetchColumn() + 1;
        if ($attempt > (int) $assessment['tentativas']) {
            return ['ok' => false, 'message' => 'Número máximo de tentativas atingido.'];
        }

        $stmt = $db->prepare('SELECT * FROM questoes WHERE avaliacao_id = ? ORDER BY ordem, id');
        $stmt->execute([$assessmentId]);
        $questions = $stmt->fetchAll();
        $totalPoints = 0.0;
        $earned = 0.0;
        $grades = [];

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('INSERT INTO resultados_avaliacoes (avaliacao_id, aluno_id, nota, aprovado, tentativa, finalizado_em, created_at) VALUES (?, ?, 0, 0, ?, NOW(), NOW())');
            $stmt->execute([$assessmentId, $studentId, $attempt]);
            $resultId = (int) $db->lastInsertId();

            foreach ($questions as $question) {
                $qid = (int) $question['id'];
                $points = (float) $question['pontos'];
                $totalPoints += $points;
                $score = 0.0;
                $correct = null;
                $text = null;
                $alternativeId = null;

                if ($question['tipo'] === 'multipla') {
                    $alternativeId = isset($answers['q' . $qid]) ? (int) $answers['q' . $qid] : null;
                    $alt = $db->prepare('SELECT correta FROM alternativas WHERE id = ? AND questao_id = ? LIMIT 1');
                    $alt->execute([$alternativeId, $qid]);
                    $correct = (bool) $alt->fetchColumn();
                    $score = $correct ? $points : 0.0;
                } elseif ($question['tipo'] === 'verdadeiro_falso') {
                    $text = isset($answers['vf' . $qid]) ? self::normalizeBooleanAnswer((string) $answers['vf' . $qid]) : '';
                    $expected = self::normalizeBooleanAnswer((string) ($question['resposta_correta'] ?? ''));
                    $correct = $text !== '' && $text === $expected;
                    $score = $correct ? $points : 0.0;
                } else {
                    $text = isset($answers['d' . $qid]) ? mb_substr((string) $answers['d' . $qid], 0, 5000) : '';
                    $correct = null;
                    $score = 0.0;
                }

                $earned += $score;
                $grades[] = ['questao_id' => $qid, 'enunciado' => $question['enunciado'], 'nota' => $score, 'correta' => $correct];
                $stmt = $db->prepare('INSERT INTO respostas (resultado_id, avaliacao_id, aluno_id, questao_id, alternativa_id, resposta_texto, nota, correta, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$resultId, $assessmentId, $studentId, $qid, $alternativeId, $text, $score, $correct === null ? null : (int) $correct]);
            }

            $final = $totalPoints > 0 ? round($earned / $totalPoints * 10, 2) : 0.0;
            $approved = $final >= (float) $assessment['nota_minima'];
            $db->prepare('UPDATE resultados_avaliacoes SET nota = ?, aprovado = ? WHERE id = ?')->execute([$final, (int) $approved, $resultId]);
            $db->commit();

            $userStmt = $db->prepare('SELECT u.id FROM alunos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = ?');
            $userStmt->execute([$studentId]);
            $uid = (int) $userStmt->fetchColumn();
            notify($uid ?: null, $approved ? 'Avaliação aprovada' : 'Resultado da avaliação', "Nota: " . number_format($final, 2, ',', '.') . " — " . ($approved ? 'aprovado' : 'não aprovado'), $approved ? 'success' : 'warning', 'aluno/avaliacoes');
            unset($_SESSION['assessment_start_' . $assessmentId]);
            return [
                'ok' => true,
                'nota' => $final,
                'aprovado' => $approved,
                'resultado_id' => $resultId,
                'detalhes' => $grades,
                'message' => $approved ? 'Parabéns! Você foi aprovado.' : 'Você não atingiu a nota mínima. Tente novamente se houver tentativas.',
            ];
        } catch (\Throwable $e) {
            $db->rollBack();
            return ['ok' => false, 'message' => 'Erro ao corrigir avaliação: ' . $e->getMessage()];
        }
    }

    private static function normalizeBooleanAnswer(string $value): string
    {
        $normalized = mb_strtoupper(trim($value));
        return match ($normalized) {
            '1', 'V', 'VERDADEIRO', 'TRUE', 'SIM', 'S' => '1',
            '0', 'F', 'FALSO', 'FALSE', 'NAO', 'NÃO', 'N' => '0',
            default => $normalized,
        };
    }
}
