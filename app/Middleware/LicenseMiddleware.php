<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\LicenseService;

final class LicenseMiddleware
{
    private const ALLOWED = [
        '/login', '/logout', '/registrar', '/recuperar-senha', '/redefinir-senha',
        '/certificado/verificar', '/webhooks/pagamentos/mercadopago',
        '/webhooks/pagamentos/pagseguro', '/webhooks/pagamentos/stripe',
    ];

    public function handle(callable $next): void
    {
        $uri = currentUri();
        $openPrefixes = ['/certificado/', '/webhooks/', '/proprietario/'];
        $isOpen = in_array($uri, self::ALLOWED, true);
        foreach ($openPrefixes as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                $isOpen = true;
            }
        }
        if (hasRole('proprietario') || str_starts_with($uri, '/proprietario') || $isOpen) {
            $next();
            return;
        }

        $status = LicenseService::check();
        if (!$status['valida'] && !str_starts_with($uri, '/admin/backup') && !str_starts_with($uri, '/admin/logs')) {
            http_response_code(423);
            \App\Core\View::render('errors/license-blocked', [
                'title' => 'Sistema bloqueado',
                'license' => $status,
                'contactEmail' => (string) setting('licenca_email', 'contato@wdensino.com.br'),
                'contactPhone' => (string) setting('licenca_telefone', '(11) 4000-0000'),
            ], 'none');
            return;
        }

        $next();
    }
}
