<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $rows = db()->query('SELECT n.*, u.nome AS destinatario FROM notificacoes n LEFT JOIN usuarios u ON u.id = n.usuario_id ORDER BY n.id DESC LIMIT 200')->fetchAll();
        $users = db()->query('SELECT id, nome FROM usuarios WHERE ativo = 1 ORDER BY nome')->fetchAll();
        $this->view('admin/notifications', ['title' => 'Notificações', 'notificacoes' => $rows, 'usuarios' => $users], 'dashboard');
    }

    public function show(array $params): void
    {
        $stmt = db()->prepare('SELECT n.*, u.nome AS destinatario, u.email AS destinatario_email FROM notificacoes n LEFT JOIN usuarios u ON u.id = n.usuario_id WHERE n.id = ? LIMIT 1');
        $stmt->execute([(int) $params['id']]);
        $notificacao = $stmt->fetch();
        if (!$notificacao) {
            abort(404, 'Notificação não encontrada.');
        }
        $this->view('admin/notification-show', ['title' => 'Notificação', 'notificacao' => $notificacao], 'dashboard');
    }

    public function store(): void
    {
        $titulo = trim((string) input('titulo'));
        $mensagem = trim((string) input('mensagem'));
        if ($titulo === '' || $mensagem === '') {
            flash('danger', 'Informe título e mensagem.');
            redirect('admin/notificacoes');
        }
        $target = (string) input('destinatario', 'todos');
        $userId = $target === 'todos' ? null : (int) $target;
        if ($userId === null) {
            $stmt = db()->prepare('INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, link, created_at) SELECT id, ?, ?, ?, ?, NOW() FROM usuarios WHERE ativo = 1');
            $stmt->execute([$titulo, $mensagem, (string) input('tipo', 'info'), trim((string) input('link')) ?: null]);
        } else {
            notify($userId, $titulo, $mensagem, (string) input('tipo', 'info'), trim((string) input('link')) ?: null);
        }
        logActivity('Comunicado enviado', 'notificacoes', ['titulo' => $titulo, 'destinatario' => $target]);
        flash('success', 'Notificação enviada.');
        redirect('admin/notificacoes');
    }

    public function markAsRead(array $params): void
    {
        $stmt = db()->prepare('UPDATE notificacoes SET lida = 1 WHERE id = ?');
        $stmt->execute([(int) $params['id']]);
        if ($stmt->rowCount() > 0) {
            logActivity('Notificação marcada como lida', 'notificacoes', ['id' => (int) $params['id']]);
            flash('success', 'Notificação marcada como lida.');
        } else {
            flash('warning', 'Notificação não encontrada ou já lida.');
        }
        redirect('admin/notificacoes');
    }

    public function delete(array $params): void
    {
        $stmt = db()->prepare('DELETE FROM notificacoes WHERE id = ?');
        $stmt->execute([(int) $params['id']]);
        if ($stmt->rowCount() > 0) {
            logActivity('Notificação excluída', 'notificacoes', ['id' => (int) $params['id']]);
            flash('success', 'Notificação excluída.');
        } else {
            flash('warning', 'Notificação não encontrada.');
        }
        redirect('admin/notificacoes');
    }
}
