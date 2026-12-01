<?php
declare(strict_types=1);

namespace App\Services;

final class LicenseService
{
    public static function current(): ?array
    {
        try {
            $stmt = db()->query('SELECT * FROM licencas ORDER BY id LIMIT 1');
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function signature(array $license): string
    {
        $payload = implode('|', [
            (string) ($license['id'] ?? ''),
            (string) ($license['chave'] ?? ''),
            (string) ($license['data_ativacao'] ?? ''),
            (string) ($license['data_vencimento'] ?? ''),
            (string) ($license['dias_contratados'] ?? ''),
            (string) ($license['status'] ?? ''),
        ]);
        return hash_hmac('sha256', $payload, (string) APP_KEY);
    }

    public static function check(): array
    {
        $license = self::current();
        if (!$license) {
            return self::blocked('Licença não encontrada. Execute o instalador.');
        }

        $expected = self::signature($license);
        if (!empty($license['assinatura_hash']) && !hash_equals($expected, (string) $license['assinatura_hash'])) {
            return self::blocked('Assinatura de integridade da licença inválida.');
        }

        if ($license['status'] === 'suspensa') {
            return self::blocked('Licença suspensa pelo proprietário do sistema.', $license);
        }
        if ($license['status'] === 'inativa') {
            return self::blocked('Licença ainda não ativada.', $license);
        }

        $today = new \DateTimeImmutable('today');
        if (!empty($license['ultimo_dia_validado'])) {
            $last = new \DateTimeImmutable((string) $license['ultimo_dia_validado']);
            if ($today < $last) {
                return self::blocked('A data do servidor retrocedeu. Refaça a validação da licença.', $license);
            }
        }

        if ($license['status'] === 'expirada' || ($license['data_vencimento'] && new \DateTimeImmutable((string) $license['data_vencimento']) < $today)) {
            self::markExpired((int) $license['id']);
            $license['status'] = 'expirada';
            return self::blocked('Licença vencida.', $license);
        }

        if ($license['status'] === 'trial' || $license['status'] === 'ativa') {
            self::touch((int) $license['id'], $today);
        }

        if (!empty($license['validacao_remota'])) {
            $remote = self::validateRemote($license);
            if ($remote['valida'] === false && $remote['rigido'] === true) {
                return self::blocked($remote['motivo'], $license);
            }
        }

        $remaining = null;
        if (!empty($license['data_vencimento'])) {
            $remaining = max(0, (int) $today->diff(new \DateTimeImmutable((string) $license['data_vencimento']))->days);
        }

        return [
            'valida' => true,
            'status' => $license['status'],
            'motivo' => '',
            'instituicao' => $license['instituicao'],
            'responsavel' => $license['responsavel'],
            'email' => $license['email_contato'],
            'chave' => $license['chave'],
            'data_ativacao' => $license['data_ativacao'],
            'data_vencimento' => $license['data_vencimento'],
            'dias_restantes' => $remaining,
            'ilimitada' => $remaining === null,
        ];
    }

    public static function activate(int $days, string $status, string $actor = 'proprietario', ?string $note = null): array
    {
        $license = self::current();
        if (!$license) {
            throw new \RuntimeException('Licença não localizada.');
        }
        $start = new \DateTimeImmutable('today');
        $expiry = $days > 0 ? $start->modify("+{$days} days") : null;
        $data = [
            'status' => $status,
            'data_ativacao' => $start->format('Y-m-d H:i:s'),
            'data_vencimento' => $expiry?->format('Y-m-d H:i:s'),
            'dias_contratados' => $days,
            'ultimo_dia_validado' => $start->format('Y-m-d'),
            'ultima_validacao' => date('Y-m-d H:i:s'),
        ];
        $data['assinatura_hash'] = self::signature(array_merge($license, $data));
        $sets = [];
        foreach (array_keys($data) as $key) {
            $sets[] = "{$key} = :{$key}";
        }
        $params = array_merge($data, ['id' => $license['id']]);
        $stmt = db()->prepare('UPDATE licencas SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($params);

        $hist = db()->prepare('INSERT INTO historico_licencas (licenca_id, usuario_id, acao, dias_adicionados, data_inicio, data_fim, detalhes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $hist->execute([
            $license['id'], userId() ?: null, $note ?? ('ativar_' . $status), $days,
            $start->format('Y-m-d H:i:s'), $expiry?->format('Y-m-d H:i:s'), json_encode(['actor' => $actor], JSON_UNESCAPED_UNICODE),
        ]);
        logActivity('Licença ' . $status, 'licenciamento', ['dias' => $days, 'chave' => $license['chave']]);
        return self::check();
    }

    public static function suspend(): void
    {
        $license = self::current();
        if (!$license) {
            return;
        }
        $stmt = db()->prepare("UPDATE licencas SET status = 'suspensa', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$license['id']]);
        $stmt = db()->prepare('UPDATE licencas SET assinatura_hash = ? WHERE id = ?');
        $stmt->execute([self::signature(array_merge($license, ['status' => 'suspensa'])), $license['id']]);
        $hist = db()->prepare('INSERT INTO historico_licencas (licenca_id, usuario_id, acao, detalhes, created_at) VALUES (?, ?, ?, ?, NOW())');
        $hist->execute([$license['id'], userId() ?: null, 'suspender', 'Licença suspensa', ]);
        logActivity('Licença suspensa', 'licenciamento');
    }

    public static function history(int $licenseId): array
    {
        $stmt = db()->prepare('SELECT h.*, u.nome AS usuario_nome FROM historico_licencas h LEFT JOIN usuarios u ON u.id = h.usuario_id WHERE h.licenca_id = ? ORDER BY h.id DESC');
        $stmt->execute([$licenseId]);
        return $stmt->fetchAll();
    }

    private static function touch(int $id, \DateTimeImmutable $today): void
    {
        $stmt = db()->prepare('UPDATE licencas SET ultima_validacao = NOW(), ultimo_dia_validado = ? WHERE id = ?');
        $stmt->execute([$today->format('Y-m-d'), $id]);
    }

    private static function markExpired(int $id): void
    {
        $license = self::current();
        if (!$license) {
            return;
        }
        $status = 'expirada';
        $signature = self::signature(array_merge($license, ['status' => $status]));
        $stmt = db()->prepare("UPDATE licencas SET status = ?, assinatura_hash = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $signature, $id]);
    }

    private static function validateRemote(array $license): array
    {
        $endpoint = (string) setting('licenca_url_validacao', '');
        if ($endpoint === '') {
            return ['valida' => true, 'rigido' => false];
        }
        try {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['chave' => $license['chave'], 'dominio' => $_SERVER['HTTP_HOST'] ?? '']),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
            ]);
            $response = json_decode((string) curl_exec($ch), true);
            curl_close($ch);
            return [
                'valida' => (bool) ($response['valida'] ?? true),
                'rigido' => (bool) ($response['rigido'] ?? false),
                'motivo' => (string) ($response['motivo'] ?? 'Falha na validação remota.'),
            ];
        } catch (\Throwable $e) {
            return ['valida' => true, 'rigido' => false, 'motivo' => $e->getMessage()];
        }
    }

    private static function blocked(string $reason, ?array $license = null): array
    {
        return [
            'valida' => false,
            'status' => $license['status'] ?? 'indefinido',
            'motivo' => $reason,
            'instituicao' => $license['instituicao'] ?? (string) setting('instituicao_nome', 'W&D Ensino Online'),
            'responsavel' => $license['responsavel'] ?? '',
            'email' => $license['email_contato'] ?? '',
            'chave' => $license['chave'] ?? '',
            'data_ativacao' => $license['data_ativacao'] ?? null,
            'data_vencimento' => $license['data_vencimento'] ?? null,
            'dias_restantes' => 0,
            'ilimitada' => false,
        ];
    }
}
