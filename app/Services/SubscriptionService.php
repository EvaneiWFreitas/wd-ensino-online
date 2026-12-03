<?php
declare(strict_types=1);

namespace App\Services;

final class SubscriptionService
{
    public static function activateFree(int $studentId, int $planId): ?array
    {
        $stmt = db()->prepare('SELECT id, nome, tipo, preco, periodo_dias FROM planos WHERE id = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();

        if (!$plan || ((string) $plan['tipo'] !== 'gratuito' && ((float) $plan['preco'] > 0 || (string) $plan['tipo'] === 'personalizado'))) {
            return null;
        }

        $days = max(1, (int) $plan['periodo_dias']);
        $end = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        $existing = db()->prepare("SELECT id FROM assinaturas WHERE aluno_id = ? AND plano_id = ? AND status = 'ativa' ORDER BY id DESC LIMIT 1");
        $existing->execute([$studentId, $planId]);
        $subscriptionId = (int) $existing->fetchColumn();

        if ($subscriptionId) {
            db()->prepare("UPDATE assinaturas SET data_inicio = NOW(), data_fim = ?, renovacao_automatica = 0, gateway = 'gratuito' WHERE id = ?")
                ->execute([$end, $subscriptionId]);
        } else {
            db()->prepare("INSERT INTO assinaturas (aluno_id, plano_id, status, data_inicio, data_fim, renovacao_automatica, gateway, created_at) VALUES (?, ?, 'ativa', NOW(), ?, 0, 'gratuito', NOW())")
                ->execute([$studentId, $planId, $end]);
            $subscriptionId = (int) db()->lastInsertId();
        }

        $user = db()->prepare('SELECT u.id FROM alunos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = ? LIMIT 1');
        $user->execute([$studentId]);
        $userId = (int) $user->fetchColumn();
        if ($userId > 0) {
            notify($userId, 'Plano gratuito ativado', "Seu plano {$plan['nome']} está ativo até " . date('d/m/Y', strtotime($end)) . '.', 'success', 'aluno/cursos');
        }
        logActivity('Plano gratuito ativado', 'assinaturas', ['assinatura_id' => $subscriptionId, 'plano_id' => $planId]);

        return ['id' => $subscriptionId, 'plano' => $plan, 'data_fim' => $end];
    }
}
