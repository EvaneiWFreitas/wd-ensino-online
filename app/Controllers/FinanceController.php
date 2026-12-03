<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\MailService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;

final class FinanceController extends Controller
{
    private function studentId(): int
    {
        requireRole('aluno');
        $stmt = db()->prepare('SELECT id FROM alunos WHERE usuario_id = ? LIMIT 1');
        $stmt->execute([userId()]);
        return (int) $stmt->fetchColumn();
    }

    private function sessionCart(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    private function cartCount(): int
    {
        return count($this->sessionCart());
    }

    public function addToCart(array $params): void
    {
        $courseId = (int) $params['id'];
        $stmt = db()->prepare("SELECT id, nome, preco, preco_promocional, gratuito, status FROM cursos WHERE id = ? LIMIT 1");
        $stmt->execute([$courseId]);
        $course = $stmt->fetch();
        if (!$course || $course['status'] !== 'publicado') {
            abort(404);
        }
        $unitPrice = ($course['preco_promocional'] !== null && (float) $course['preco_promocional'] > 0 && (float) $course['preco_promocional'] < (float) $course['preco'])
            ? (float) $course['preco_promocional']
            : (float) $course['preco'];
        if ($course['gratuito'] || $unitPrice <= 0) {
            flash('info', 'Este curso é gratuito. Use a matrícula gratuita.');
            redirect(!empty($params['slug']) ? 'curso/' . $params['slug'] : 'carrinho');
        }
        $_SESSION['cart'][$courseId] = ['item_tipo' => 'curso', 'item_id' => $courseId, 'nome' => $course['nome'], 'preco' => $unitPrice];
        flash('success', 'Curso adicionado ao carrinho.');
        redirect('carrinho');
    }

    public function addPlanToCart(array $params): void
    {
        $stmt = db()->prepare('SELECT id, nome, preco, tipo, periodo_dias FROM planos WHERE id = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$params['id']]);
        $plan = $stmt->fetch();
        if (!$plan) {
            abort(404);
        }

        if ((string) $plan['tipo'] === 'gratuito' || (float) $plan['preco'] <= 0) {
            $studentId = $this->studentId();
            if (!SubscriptionService::activateFree($studentId, (int) $plan['id'])) {
                flash('danger', 'Não foi possível ativar este plano.');
                redirect('carrinho');
            }
            flash('success', 'Plano gratuito ativado! Bons estudos.');
            redirect('aluno/cursos');
        }

        $_SESSION['cart']['plano_' . $plan['id']] = ['item_tipo' => 'plano', 'item_id' => (int) $plan['id'], 'nome' => $plan['nome'], 'preco' => (float) $plan['preco']];
        flash('success', 'Plano adicionado ao carrinho.');
        redirect('carrinho');
    }

    public function removeFromCart(array $params): void
    {
        unset($_SESSION['cart'][$params['key']]);
        redirect('carrinho');
    }

    public function cart(): void
    {
        $this->view('public/cart', [
            'title' => 'Carrinho', 'itens' => $this->sessionCart(), 'total' => $this->cartTotal($this->sessionCart()),
        ], 'public');
    }

    private function cartTotal(array $items): float
    {
        return (float) array_sum(array_map(static fn($i) => (float) $i['preco'] * (int) ($i['quantidade'] ?? 1), $items));
    }

    public function checkoutForm(): void
    {
        requireAuth();
        if ($this->cartCount() === 0) {
            flash('warning', 'Seu carrinho está vazio.');
            redirect('carrinho');
        }
        $gateways = array_filter([
            'manual' => 'Pagamento manual (administração)',
            'mercadopago' => (string) setting('gateway_mercadopago_token', '') !== '' ? 'Mercado Pago' : null,
            'stripe' => (string) setting('gateway_stripe_secret', '') !== '' ? 'Stripe' : null,
            'pagseguro' => (string) setting('gateway_pagseguro_token', '') !== '' ? 'PagSeguro' : null,
        ], static fn($v) => $v !== null);
        $this->view('public/checkout', [
            'title' => 'Finalizar compra', 'itens' => $this->sessionCart(), 'total' => $this->cartTotal($this->sessionCart()), 'gateways' => $gateways,
        ], 'public');
    }

    public function checkout(): void
    {
        $studentId = $this->studentId();
        $items = $this->sessionCart();
        if ($items === []) {
            redirect('carrinho');
        }
        $subtotal = $this->cartTotal($items);
        $discount = 0.0;
        $couponId = null;
        $code = strtoupper(trim((string) input('cupom', '')));
        if ($code !== '') {
            $stmt = db()->prepare('SELECT * FROM cupons WHERE codigo = ? AND ativo = 1 AND (valido_de IS NULL OR valido_de <= NOW()) AND (valido_ate IS NULL OR valido_ate >= NOW()) LIMIT 1');
            $stmt->execute([$code]);
            $coupon = $stmt->fetch();
            if (!$coupon || ($coupon['limite_uso'] && $coupon['usados'] >= $coupon['limite_uso']) || $subtotal < (float) $coupon['valor_minimo']) {
                flash('danger', 'Cupom inválido ou expirado.');
                redirect('checkout');
            }
            $discount = $coupon['tipo'] === 'percentual' ? $subtotal * (float) $coupon['valor'] / 100 : min($subtotal, (float) $coupon['valor']);
            $couponId = (int) $coupon['id'];
        }
        $total = max(0, $subtotal - $discount);
        $gateway = (string) input('gateway', 'manual');
        $user = (new \App\Models\UserModel())->withProfile(userId());

        db()->beginTransaction();
        try {
            $orderCode = 'WD' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
            $stmt = db()->prepare('INSERT INTO pedidos (aluno_id, codigo, status, subtotal, desconto, total, cupom_id, gateway, created_at) VALUES (?, ?, "pendente", ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$studentId, $orderCode, $subtotal, $discount, $total, $couponId, $gateway]);
            $orderId = (int) db()->lastInsertId();
            $itemStmt = db()->prepare('INSERT INTO itens_pedido (pedido_id, item_tipo, item_id, nome, preco, quantidade) VALUES (?, ?, ?, ?, ?, 1)');
            foreach ($items as $item) {
                $itemStmt->execute([$orderId, $item['item_tipo'], $item['item_id'], $item['nome'], $item['preco']]);
            }
            $paymentStmt = db()->prepare('INSERT INTO pagamentos (pedido_id, aluno_id, gateway, valor, status, created_at) VALUES (?, ?, ?, ?, "pendente", NOW())');
            $paymentStmt->execute([$orderId, $studentId, $gateway, $total]);
            $paymentId = (int) db()->lastInsertId();
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            flash('danger', 'Erro ao criar pedido: ' . $e->getMessage());
            redirect('checkout');
        }

        $checkout = PaymentService::checkout(
            $gateway, $orderId, array_values($items),
            ['nome' => $user['nome'], 'email' => $user['email']],
            url('pedido/' . $orderId),
            url('webhooks/pagamentos/' . $gateway)
        );

        if (!$checkout['ok']) {
            db()->prepare("UPDATE pagamentos SET status = 'recusado' WHERE id = ?")->execute([$paymentId]);
            db()->prepare("UPDATE pedidos SET status = 'cancelado' WHERE id = ?")->execute([$orderId]);
            flash('danger', (string) ($checkout['message'] ?? 'Falha ao iniciar pagamento.'));
            redirect('checkout');
        }

        if (!empty($checkout['externalId'])) {
            db()->prepare('UPDATE pagamentos SET codigo_externo = ?, payload = ? WHERE id = ?')->execute([
                $checkout['externalId'], json_encode($checkout['raw'] ?? [], JSON_UNESCAPED_UNICODE), $paymentId,
            ]);
        }
        $_SESSION['cart'] = [];
        notify(userId(), 'Pedido criado', "Pedido {$orderCode} aguardando pagamento.", 'info', 'aluno/financeiro');
        if (!empty($checkout['url'])) {
            header('Location: ' . $checkout['url']);
            exit;
        }
        flash('success', 'Pedido criado. Aguarde a confirmação do pagamento.');
        redirect('pedido/' . $orderId);
    }

    public function order(array $params): void
    {
        requireAuth();
        $isStudent = hasRole('aluno');
        $sql = 'SELECT o.*, p.status AS pagamento_status, p.gateway, p.codigo_externo FROM pedidos o LEFT JOIN pagamentos p ON p.pedido_id = o.id AND p.id = (SELECT MAX(id) FROM pagamentos WHERE pedido_id = o.id) WHERE o.id = ?' .
            ($isStudent ? ' AND o.aluno_id = ?' : '') . ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute($isStudent ? [$params['id'], $this->studentId()] : [$params['id']]);
        $order = $stmt->fetch();
        if (!$order && !hasRole(['administrador', 'gerente', 'financeiro'])) {
            abort(404);
        }
        $items = db()->prepare('SELECT * FROM itens_pedido WHERE pedido_id = ?');
        $items->execute([$params['id']]);
        $this->view('public/order', ['title' => 'Pedido #' . $params['id'], 'pedido' => $order, 'itens' => $items->fetchAll()], 'public');
    }

    public function webhook(array $params): void
    {
        $gateway = preg_replace('/[^a-z]/', '', (string) $params['gateway']);
        $payload = request();
        logActivity('Webhook recebido', 'pagamentos', ['gateway' => $gateway, 'payload' => mb_substr(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '', 0, 1000)]);
        $result = PaymentService::webhook($gateway, $payload);
        jsonResponse($result, $result['ok'] ? 200 : 422);
    }

    public function adminOrders(): void
    {
        $rows = db()->query('SELECT o.*, u.nome AS aluno, p.status AS pagamento_status FROM pedidos o JOIN alunos a ON a.id = o.aluno_id JOIN usuarios u ON u.id = a.usuario_id LEFT JOIN pagamentos p ON p.id = (SELECT MAX(id) FROM pagamentos WHERE pedido_id = o.id) ORDER BY o.id DESC LIMIT 300')->fetchAll();
        $this->view('admin/orders', ['title' => 'Pedidos', 'pedidos' => $rows], 'dashboard');
    }

    public function adminPayments(): void
    {
        $rows = db()->query('SELECT p.*, o.codigo AS pedido_codigo, u.nome AS aluno FROM pagamentos p JOIN pedidos o ON o.id = p.pedido_id JOIN alunos a ON a.id = p.aluno_id JOIN usuarios u ON u.id = a.usuario_id ORDER BY p.id DESC LIMIT 300')->fetchAll();
        $this->view('admin/payments', ['title' => 'Pagamentos', 'pagamentos' => $rows], 'dashboard');
    }

    public function approve(array $params): void
    {
        $result = PaymentService::approve((int) $params['id']);
        flash($result['ok'] ? 'success' : 'danger', (string) $result['message']);
        redirect('admin/pagamentos');
    }

    public function refuse(array $params): void
    {
        $status = input('status', 'recusado') === 'cancelado' ? 'cancelado' : 'recusado';
        db()->prepare('UPDATE pagamentos SET status = ? WHERE id = ? AND status = "pendente"')->execute([$status, $params['id']]);
        db()->prepare('UPDATE pedidos SET status = "cancelado" WHERE id = (SELECT pedido_id FROM pagamentos WHERE id = ?) AND status = "pendente"')->execute([$params['id']]);
        logActivity('Pagamento recusado manualmente', 'financeiro', ['id' => $params['id']]);
        flash('success', 'Pagamento marcado como ' . $status . '.');
        redirect('admin/pagamentos');
    }

    public function refund(array $params): void
    {
        $stmt = db()->prepare('SELECT * FROM pagamentos WHERE id = ? LIMIT 1');
        $stmt->execute([$params['id']]);
        $payment = $stmt->fetch();
        if (!$payment || $payment['status'] !== 'aprovado') {
            flash('danger', 'Somente pagamentos aprovados podem ser reembolsados.');
            redirect('admin/pagamentos');
        }
        db()->prepare("UPDATE pagamentos SET status = 'reembolsado' WHERE id = ?")->execute([$payment['id']]);
        db()->prepare("UPDATE pedidos SET status = 'reembolsado' WHERE id = ?")->execute([$payment['pedido_id']]);
        db()->prepare('DELETE FROM matriculas WHERE aluno_id = ? AND curso_id IN (SELECT item_id FROM itens_pedido WHERE pedido_id = ?)')->execute([$payment['aluno_id'], $payment['pedido_id']]);
        logActivity('Reembolso registrado', 'financeiro', ['id' => $payment['id']]);
        flash('success', 'Reembolso registrado e matrículas revogadas.');
        redirect('admin/pagamentos');
    }

    public function adminSubscriptions(): void
    {
        $rows = db()->query('SELECT s.*, u.nome AS aluno, pl.nome AS plano FROM assinaturas s JOIN alunos a ON a.id = s.aluno_id JOIN usuarios u ON u.id = a.usuario_id JOIN planos pl ON pl.id = s.plano_id ORDER BY s.id DESC')->fetchAll();
        $this->view('admin/subscriptions', ['title' => 'Assinaturas', 'assinaturas' => $rows], 'dashboard');
    }

    public function subscriptionStatus(array $params): void
    {
        $status = (string) input('status', 'cancelada');
        if (!in_array($status, ['ativa', 'cancelada', 'suspensa'], true)) {
            $status = 'cancelada';
        }
        db()->prepare('UPDATE assinaturas SET status = ? WHERE id = ?')->execute([$status, $params['id']]);
        logActivity('Assinatura alterada', 'assinaturas', ['id' => $params['id'], 'status' => $status]);
        flash('success', 'Assinatura atualizada.');
        redirect('admin/assinaturas');
    }

    public function adminCommissions(): void
    {
        $rows = db()->query('SELECT co.*, u.nome AS professor, c.nome AS curso FROM comissoes co JOIN professores p ON p.id = co.professor_id JOIN usuarios u ON u.id = p.usuario_id JOIN cursos c ON c.id = co.curso_id ORDER BY co.id DESC')->fetchAll();
        $this->view('admin/commissions', ['title' => 'Comissões', 'comissoes' => $rows], 'dashboard');
    }

    public function payCommission(array $params): void
    {
        db()->prepare('UPDATE comissoes SET status = "pago", pago_em = NOW() WHERE id = ? AND status = "pendente"')->execute([$params['id']]);
        flash('success', 'Comissão marcada como paga.');
        redirect('admin/comissoes');
    }
}
