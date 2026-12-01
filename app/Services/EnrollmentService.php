<?php
declare(strict_types=1);

namespace App\Services;

final class EnrollmentService
{
    public static function grant(int $studentId, int $courseId, string $origin = 'manual', ?int $paymentId = null, ?int $planId = null, ?int $days = null): int
    {
        $db = db();
        $existing = $db->prepare("SELECT id FROM matriculas WHERE aluno_id = ? AND curso_id = ? AND status IN ('ativa','pendente','concluida') ORDER BY id DESC LIMIT 1");
        $existing->execute([$studentId, $courseId]);
        $id = (int) $existing->fetchColumn();

        $end = null;
        if ($days !== null && $days > 0) {
            $end = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        }

        if ($id) {
            $stmt = $db->prepare("UPDATE matriculas SET status = 'ativa', data_inicio = NOW(), data_fim = COALESCE(?, data_fim), origem = ?, plano_id = COALESCE(?, plano_id), renovada_em = NOW() WHERE id = ?");
            $stmt->execute([$end, $origin, $planId, $id]);
        } else {
            $stmt = $db->prepare("INSERT INTO matriculas (aluno_id, curso_id, plano_id, status, data_inicio, data_fim, valor, forma, origem, created_at) VALUES (?, ?, ?, 'ativa', NOW(), ?, 0, ?, ?, NOW())");
            $stmt->execute([$studentId, $courseId, $planId, $end, $origin === 'paga' ? 'pagamento' : $origin, $origin]);
            $id = (int) $db->lastInsertId();
        }

        $user = $db->prepare('SELECT u.id, u.nome, u.email FROM alunos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = ? LIMIT 1');
        $user->execute([$studentId]);
        $u = $user->fetch();
        $course = $db->prepare('SELECT nome FROM cursos WHERE id = ? LIMIT 1');
        $course->execute([$courseId]);
        $courseName = (string) $course->fetchColumn();

        if ($u) {
            notify((int) $u['id'], 'Matrícula confirmada', "Sua matrícula no curso {$courseName} foi confirmada.", 'success', 'aluno/cursos');
            MailService::send(
                (string) $u['email'],
                (string) $u['nome'],
                'Confirmação de matrícula - ' . $courseName,
                MailService::template('Matrícula confirmada', "Olá, " . e($u['nome']) . "!<br>Sua matrícula no curso <strong>" . e($courseName) . "</strong> está ativa.<br><a href='" . e(url('aluno/cursos')) . "'>Acessar meu painel</a>")
            );
        }
        logActivity('Matrícula concedida', 'matriculas', ['matricula_id' => $id, 'curso_id' => $courseId, 'origem' => $origin, 'pagamento_id' => $paymentId]);
        return $id;
    }

    public static function syncExpirations(): int
    {
        $stmt = db()->prepare("UPDATE matriculas SET status = 'expirada' WHERE status = 'ativa' AND data_fim IS NOT NULL AND data_fim < NOW()");
        $stmt->execute();
        $stmt = db()->prepare("UPDATE assinaturas SET status = 'expirada' WHERE status = 'ativa' AND data_fim IS NOT NULL AND data_fim < NOW()");
        $stmt->execute();
        return $stmt->rowCount();
    }
}
