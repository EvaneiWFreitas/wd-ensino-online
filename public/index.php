<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/app.php';

$cookiePath = parse_url(APP_URL, PHP_URL_PATH) ?: '/';
$secure = str_starts_with(APP_URL, 'https://');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath !== '' ? $cookiePath : '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!is_file(BASE_PATH . '/storage/installed.lock')) {
    $installer = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    $installer = str_replace('/public', '', $installer);
    header('Location: ' . ($installer !== '' ? $installer : '') . '/install.php', true, 302);
    exit;
}

$csrfMiddleware = App\Middleware\CsrfMiddleware::class;
$licenseMiddleware = App\Middleware\LicenseMiddleware::class;
$securityMiddleware = App\Middleware\SecurityHeadersMiddleware::class;
$auth = App\Middleware\AuthMiddleware::class;

(new App\Middleware\SecurityHeadersMiddleware())->handle(static function () use ($securityMiddleware): void {
});

if (in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !str_starts_with(currentUri(), '/webhooks/')) {
    (new App\Middleware\CsrfMiddleware())->handle(static fn() => null);
}

try {
    App\Core\Migrator::run();
    $router = new App\Core\Router();
    require BASE_PATH . '/routes/web.php';
    $router->dispatch(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), currentUri());
} catch (Throwable $e) {
    logActivity('Erro fatal: ' . $e->getMessage(), 'sistema', [
        'arquivo' => $e->getFile(),
        'linha' => $e->getLine(),
        'uri' => currentUri(),
    ]);
    http_response_code(500);
    if (filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        App\Core\View::render('errors/500', ['title' => 'Erro interno', 'message' => 'Tente novamente mais tarde.'], 'none');
    }
}
