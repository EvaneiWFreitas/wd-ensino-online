<?php
declare(strict_types=1);

namespace App\Services;

final class PaymentService
{
    private static function request(string $url, string $method, array $headers, mixed $body, bool $json = true): array
    {
        $ch = curl_init($url);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $json ? json_encode($body, JSON_UNESCAPED_UNICODE) : $body;
        }
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        $decoded = $json ? json_decode((string) $response, true) : [];
        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : (string) $response,
            'error' => $error,
        ];
    }

    public static function checkout(string $gateway, int $orderId, array $items, array $buyer, string $returnUrl, string $webhookUrl): array
    {
        return match ($gateway) {
            'mercadopago' => self::mercadoPago($orderId, $items, $buyer, $returnUrl, $webhookUrl),
            'stripe' => self::stripe($orderId, $items, $buyer, $returnUrl),
            'pagseguro' => self::pagSeguro($orderId, $items, $buyer, $returnUrl),
            default => ['ok' => true, 'url' => null, 'message' => 'Pagamento manual: aguarde a confirmação do administrador.'],
        };
    }

    private static function mercadoPago(int $orderId, array $items, array $buyer, string $returnUrl, string $webhookUrl): array
    {
        $token = (string) setting('gateway_mercadopago_token', '');
        if ($token === '') {
            return ['ok' => false, 'message' => 'Configure o token do Mercado Pago no painel administrativo.'];
        }
        $payload = [
            'payer' => ['email' => $buyer['email'], 'name' => $buyer['nome']],
            'external_reference' => (string) $orderId,
            'description' => 'Pedido W&D #' . $orderId,
            'notification_url' => $webhookUrl,
            'back_urls' => ['success' => $returnUrl, 'failure' => $returnUrl, 'pending' => $returnUrl],
            'auto_return' => 'approved',
            'items' => array_map(static fn($i) => [
                'id' => (string) $i['item_id'],
                'title' => $i['nome'],
                'quantity' => (int) $i['quantidade'],
                'currency_id' => 'BRL',
                'unit_price' => (float) $i['preco'],
            ], $items),
        ];
        $result = self::request('https://api.mercadopago.com/v1/payments', 'POST', [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ], $payload);
        if (!$result['ok']) {
            return ['ok' => false, 'message' => 'Mercado Pago: ' . json_encode($result['body'], JSON_UNESCAPED_UNICODE)];
        }
        $body = $result['body'];
        $url = $body['point_of_interaction']['transaction_data']['checkout_url']
            ?? $body['point_of_interaction']['transaction_data']['ticket_url']
            ?? null;
        return ['ok' => true, 'externalId' => (string) ($body['id'] ?? ''), 'url' => $url, 'raw' => $body];
    }

    private static function stripe(int $orderId, array $items, array $buyer, string $returnUrl): array
    {
        $key = (string) setting('gateway_stripe_secret', '');
        if ($key === '') {
            return ['ok' => false, 'message' => 'Configure a chave secreta do Stripe no painel administrativo.'];
        }
        $lineItems = [];
        foreach ($items as $index => $item) {
            $lineItems["line_items[{$index}][price_data][currency]"] = 'brl';
            $lineItems["line_items[{$index}][price_data][product_data][name]"] = $item['nome'];
            $lineItems["line_items[{$index}][price_data][unit_amount]"] = (int) round((float) $item['preco'] * 100);
            $lineItems["line_items[{$index}][quantity]"] = (int) $item['quantidade'];
        }
        $payload = array_merge($lineItems, [
            'mode' => 'payment',
            'customer_email' => $buyer['email'],
            'success_url' => $returnUrl . '?status=ok',
            'cancel_url' => $returnUrl . '?status=cancel',
            'client_reference_id' => (string) $orderId,
            'metadata[order_id]' => (string) $orderId,
        ]);
        $result = self::request('https://api.stripe.com/v1/checkout/sessions', 'POST', [
            'Authorization: Bearer ' . $key,
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query($payload), false);
        if (!$result['ok']) {
            return ['ok' => false, 'message' => 'Stripe: ' . (string) $result['body']];
        }
        return ['ok' => true, 'externalId' => (string) ($result['body']['id'] ?? ''), 'url' => $result['body']['url'] ?? null, 'raw' => $result['body']];
    }

    private static function pagSeguro(int $orderId, array $items, array $buyer, string $returnUrl): array
    {
        $email = (string) setting('gateway_pagseguro_email', '');
        $token = (string) setting('gateway_pagseguro_token', '');
        if ($email === '' || $token === '') {
            return ['ok' => false, 'message' => 'Configure e-mail e token do PagSeguro no painel administrativo.'];
        }
        $payload = [
            'email' => $email,
            'token' => $token,
            'reference' => (string) $orderId,
            'redirectURL' => $returnUrl,
            'itemId1' => (string) $items[0]['item_id'],
            'itemDescription1' => $items[0]['nome'],
            'itemAmount1' => number_format((float) $items[0]['preco'], 2, '.', ''),
            'itemQuantity1' => (int) $items[0]['quantidade'],
            'senderEmail' => $buyer['email'],
            'senderName' => $buyer['nome'],
        ];
        $result = self::request('https://ws.pagseguro.uol.com.br/v2/checkout', 'POST', [
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        ], http_build_query($payload), false);
        if (!$result['ok']) {
            return ['ok' => false, 'message' => 'PagSeguro: ' . (string) $result['body']];
        }
        $xml = simplexml_load_string((string) $result['body']);
        $code = $xml ? (string) $xml->code : '';
        return [
            'ok' => $code !== '',
            'externalId' => $code,
            'url' => $code !== '' ? 'https://sandbox.pagseguro.uol.com.br/v2/checkout?code=' . urlencode($code) : null,
        ];
    }

    /**
     * Webhook nunca confia no retorno do navegador: consulta a API do gateway
     * e só aprova quando o status confirmado pelo provedor é de pagamento concluído.
     */
    public static function webhook(string $gateway, array $payload): array
    {
        $externalId = match ($gateway) {
            'mercadopago' => (string) ($payload['data']['id'] ?? $payload['id'] ?? ''),
            'stripe' => (string) ($payload['data']['object']['id'] ?? $payload['id'] ?? ''),
            'pagseguro' => (string) ($payload['notificationCode'] ?? $payload['notification_code'] ?? ''),
            default => '',
        };

        if ($externalId === '') {
            return ['ok' => false, 'message' => 'Identificador de transação ausente.'];
        }

        $confirmed = false;
        if ($gateway === 'mercadopago') {
            $token = (string) setting('gateway_mercadopago_token', '');
            $res = self::request('https://api.mercadopago.com/v1/payments/' . urlencode($externalId), 'GET', ['Authorization: Bearer ' . $token], null);
            $confirmed = $res['ok'] && in_array((string) ($res['body']['status'] ?? ''), ['approved', 'released'], true);
        } elseif ($gateway === 'stripe') {
            $key = (string) setting('gateway_stripe_secret', '');
            $res = self::request('https://api.stripe.com/v1/checkout/sessions/' . urlencode($externalId), 'GET', ['Authorization: Bearer ' . $key], null, true);
            $confirmed = $res['ok'] && (($res['body']['payment_status'] ?? '') === 'paid' || ($res['body']['status'] ?? '') === 'complete');
        } elseif ($gateway === 'pagseguro') {
            $email = (string) setting('gateway_pagseguro_email', '');
            $token = (string) setting('gateway_pagseguro_token', '');
            $res = self::request(
                'https://ws.pagseguro.uol.com.br/v3/transactions/notifications/' . urlencode($externalId) . '?email=' . urlencode($email) . '&token=' . urlencode($token),
                'GET', [], null, false
            );
            $xml = simplexml_load_string((string) $res['body']);
            $status = $xml ? (int) $xml->status : 0;
            $confirmed = in_array($status, [3, 4], true);
        }

        if (!$confirmed) {
            return ['ok' => false, 'message' => 'Pagamento ainda não confirmado pelo gateway.', 'externalId' => $externalId];
        }

        return self::approveByExternal($gateway, $externalId);
    }

    public static function approveByExternal(string $gateway, string $externalId): array
    {
        $stmt = db()->prepare('SELECT id FROM pagamentos WHERE gateway = ? AND codigo_externo = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$gateway, $externalId]);
        $id = (int) $stmt->fetchColumn();
        if (!$id) {
            return ['ok' => false, 'message' => 'Pagamento não encontrado para este código externo.'];
        }
        return self::approve($id, true);
    }

    public static function approve(int $paymentId, bool $fromWebhook = false): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT * FROM pagamentos WHERE id = ? LIMIT 1');
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch();
        if (!$payment) {
            return ['ok' => false, 'message' => 'Pagamento não encontrado.'];
        }
        if ($payment['status'] === 'aprovado') {
            return ['ok' => true, 'message' => 'Pagamento já aprovado.', 'id' => $paymentId];
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE pagamentos SET status = 'aprovado', paid_at = NOW(), webhook_recebido = ? WHERE id = ?");
            $stmt->execute([$fromWebhook ? 1 : 0, $paymentId]);
            $stmt = $db->prepare("UPDATE pedidos SET status = 'pago', paid_at = NOW() WHERE id = ?");
            $stmt->execute([$payment['pedido_id']]);

            $stmt = $db->prepare('SELECT * FROM itens_pedido WHERE pedido_id = ?');
            $stmt->execute([$payment['pedido_id']]);
            $items = $stmt->fetchAll();
            $studentId = (int) $payment['aluno_id'];

            foreach ($items as $item) {
                if ($item['item_tipo'] === 'curso') {
                    EnrollmentService::grant($studentId, (int) $item['item_id'], 'paga', $paymentId);
                    self::commission((int) $item['item_id'], (int) $payment['pedido_id'], (float) $item['preco']);
                } elseif ($item['item_tipo'] === 'plano') {
                    self::activateSubscription($studentId, (int) $item['item_id'], (string) $payment['gateway'], (string) $payment['codigo_externo']);
                } elseif ($item['item_tipo'] === 'pacote') {
                    $courses = $db->prepare('SELECT curso_id FROM pacote_itens WHERE produto_id = ?');
                    $courses->execute([$item['item_id']]);
                    foreach ($courses->fetchAll() as $course) {
                        EnrollmentService::grant($studentId, (int) $course['curso_id'], 'paga', $paymentId);
                        self::commission((int) $course['curso_id'], (int) $payment['pedido_id'], (float) $item['preco']);
                    }
                }
            }

            $cupom = $db->prepare('SELECT cupom_id FROM pedidos WHERE id = ?');
            $cupom->execute([$payment['pedido_id']]);
            $cupomId = (int) $cupom->fetchColumn();
            if ($cupomId) {
                $db->prepare('UPDATE cupons SET usados = usados + 1 WHERE id = ?')->execute([$cupomId]);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            logActivity('Falha ao aprovar pagamento', 'financeiro', ['erro' => $e->getMessage(), 'pagamento_id' => $paymentId]);
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $user = $db->prepare('SELECT u.nome, u.email FROM alunos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = ?');
        $user->execute([$studentId]);
        $u = $user->fetch();
        if ($u) {
            notify((int) $db->query("SELECT id FROM usuarios WHERE email = " . $db->quote((string) $u['email']) . " LIMIT 1")->fetchColumn(), 'Pagamento aprovado', 'Seu pagamento foi confirmado e seus cursos foram liberados.', 'success', 'aluno/cursos');
            MailService::send((string) $u['email'], (string) $u['nome'], 'Pagamento aprovado', MailService::template('Pagamento aprovado', 'Seu pagamento foi confirmado. Bons estudos!'));
        }
        logActivity('Pagamento aprovado', 'financeiro', ['pagamento_id' => $paymentId, 'webhook' => $fromWebhook]);
        return ['ok' => true, 'message' => 'Pagamento aprovado e matrículas liberadas.', 'id' => $paymentId];
    }

    private static function commission(int $courseId, int $orderId, float $value): void
    {
        $stmt = db()->prepare('SELECT c.professor_id, p.taxa_comissao FROM cursos c JOIN professores p ON p.id = c.professor_id WHERE c.id = ? LIMIT 1');
        $stmt->execute([$courseId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }
        $percent = (float) $row['taxa_comissao'];
        $stmt = db()->prepare('INSERT INTO comissoes (professor_id, curso_id, pedido_id, valor, percentual, status, created_at) VALUES (?, ?, ?, ?, ?, "pendente", NOW())');
        $stmt->execute([$row['professor_id'], $courseId, $orderId, $value * $percent / 100, $percent]);
    }

    private static function activateSubscription(int $studentId, int $planId, string $gateway, string $externalId): void
    {
        $stmt = db()->prepare('SELECT * FROM planos WHERE id = ? LIMIT 1');
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        if (!$plan) {
            return;
        }
        $days = (int) $plan['periodo_dias'];
        $end = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        $stmt = db()->prepare("INSERT INTO assinaturas (aluno_id, plano_id, status, data_inicio, data_fim, proxima_cobranca, gateway, codigo_externo) VALUES (?, ?, 'ativa', NOW(), ?, ?, ?, ?)");
        $stmt->execute([$studentId, $planId, $end, $end, $gateway, $externalId]);

        $limit = (int) ($plan['limite_cursos'] ?? 0);
        $sql = "SELECT id FROM cursos WHERE status = 'publicado' ORDER BY id DESC" . ($limit > 0 ? ' LIMIT ' . $limit : '');
        foreach (db()->query($sql)->fetchAll() as $course) {
            EnrollmentService::grant($studentId, (int) $course['id'], 'assinatura', null, $planId, $days);
        }
    }
}
