<?php
declare(strict_types=1);

namespace App\Middleware;

final class CsrfMiddleware
{
    public function handle(callable $next): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !verify_csrf()) {
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                jsonResponse(['error' => 'Token CSRF inválido.'], 419);
            }
            http_response_code(419);
            flash('danger', 'Sessão expirada. Tente novamente.');
            redirect('login');
        }
        $next();
    }
}
