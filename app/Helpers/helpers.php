<?php
declare(strict_types=1);

use App\Core\Database;

/** Conexão PDO compartilhada durante a requisição. */
function db(): PDO
{
    return Database::connection();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $clean = ltrim($path, '/');
    if (str_starts_with($clean, 'uploads/') || str_starts_with($clean, 'assets/')) {
        return url($clean);
    }
    return url('assets/' . $clean);
}

function redirect(string $path, int $code = 303): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target, true, $code);
    exit;
}

function request(): array
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $body = $method === 'GET' ? [] : $_POST;
    $raw = file_get_contents('php://input');

    if ($raw !== '' && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $body = array_merge($body, $decoded);
        }
    }

    if (($body['_method'] ?? '') !== '') {
        $_SERVER['REQUEST_METHOD'] = strtoupper((string) $body['_method']);
    }

    return $body;
}

function input(string $key, mixed $default = null): mixed
{
    $request = request();
    return $request[$key] ?? $_GET[$key] ?? $default;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['old'][$key] ?? $default;
}

function setOld(array $data): void
{
    $_SESSION['old'] = $data;
}

function clearOld(): void
{
    unset($_SESSION['old']);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function takeFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token ??= (string) (input('_csrf') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function auth(): ?array
{
    return $_SESSION['user'] ?? null;
}

function userId(): int
{
    return (int) (auth()['id'] ?? 0);
}

function userRole(): string
{
    return (string) (auth()['perfil_slug'] ?? 'visitante');
}

function isAuthenticated(): bool
{
    return auth() !== null;
}

function hasRole(string|array $roles): bool
{
    $roles = is_array($roles) ? $roles : [$roles];
    return in_array(userRole(), $roles, true);
}

function hasPermission(string $slug): bool
{
    if (hasRole(['proprietario', 'administrador'])) {
        return true;
    }
    return in_array($slug, $_SESSION['permissions'] ?? [], true);
}

function requireAuth(): void
{
    if (!isAuthenticated()) {
        flash('warning', 'Faça login para continuar.');
        redirect('login');
    }
}

function requireRole(string|array $roles): void
{
    requireAuth();
    if (!hasRole($roles)) {
        http_response_code(403);
        view('errors/403', ['title' => 'Acesso negado'], 'none');
        exit;
    }
}

function abort(int $code = 404, string $message = 'Página não encontrada.'): never
{
    http_response_code($code);
    view('errors/' . $code, ['title' => $message, 'message' => $message], 'none');
    exit;
}

function view(string $name, array $data = [], string $layout = 'public'): void
{
    App\Core\View::render($name, $data, $layout);
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function slugify(string $text): string
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text) ?? '';
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('~[^-\w]+~', '', strtolower($text)) ?? '';
    return trim($text, '-') ?: 'item-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

function money(float $value): string
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function brDate(?string $date, bool $withTime = false): string
{
    if (!$date || $date === '0000-00-00') {
        return '-';
    }
    try {
        $dt = new DateTime($date);
        return $dt->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Exception) {
        return (string) $date;
    }
}

function paginateInfo(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
        'perPage' => $perPage,
    ];
}

function uploadFile(array $file, string $dir, array $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'zip'], int $maxBytes = 10485760): ?string
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'application/pdf' => 'pdf', 'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/vnd.ms-powerpoint' => 'ppt',
    ];
    $ext = $map[$mime] ?? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return null;
    }
    $targetDir = rtrim($dir, '/\\');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target = $targetDir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return null;
    }
    chmod($target, 0644);
    return str_replace('\\', '/', str_replace(PUBLIC_PATH, '', $target));
}

function deleteUpload(?string $path): void
{
    if (!$path) {
        return;
    }
    $file = PUBLIC_PATH . '/' . ltrim($path, '/');
    if (is_file($file)) {
        @unlink($file);
    }
}

function setting(string $key, mixed $default = ''): mixed
{
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        try {
            $row = db()->prepare('SELECT valor FROM configuracoes WHERE chave = ? LIMIT 1');
            $row->execute([$key]);
            $cache[$key] = $row->fetchColumn();
        } catch (Throwable) {
            $cache[$key] = null;
        }
    }
    return $cache[$key] ?? $default;
}

function setSetting(string $key, mixed $value, string $group = 'geral'): void
{
    $stmt = db()->prepare('INSERT INTO configuracoes (chave, valor, grupo, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE valor = VALUES(valor), grupo = VALUES(grupo), updated_at = NOW()');
    $stmt->execute([$key, (string) $value, $group]);
}

function logActivity(string $action, string $module, array $details = []): void
{
    try {
        $stmt = db()->prepare('INSERT INTO logs (usuario_id, acao, modulo, detalhes, ip, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            userId() ?: null,
            mb_substr($action, 0, 120),
            mb_substr($module, 0, 80),
            json_encode($details, JSON_UNESCAPED_UNICODE),
            $_SERVER['REMOTE_ADDR'] ?? '',
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
        ]);
    } catch (Throwable) {
    }
}

function notify(int|null $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = db()->prepare('INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, link, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function currentUri(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = parse_url(APP_URL, PHP_URL_PATH) ?: '';
    if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    $uri = preg_replace('~^/public~', '', $uri) ?: '/';
    $uri = preg_replace('~^/index\.php~', '', $uri) ?: '/';
    return '/' . trim($uri, '/');
}

function csrfInput(): string
{
    return csrf_field();
}

function activeRoute(string $path): string
{
    return currentUri() === $path || str_starts_with(currentUri(), $path . '/') ? 'active' : '';
}
