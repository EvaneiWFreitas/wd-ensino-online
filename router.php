<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (preg_match('#^/(?:app|config|database|routes|storage|resources|tests|vendor)(?:/|$)#i', $uri)
    || preg_match('#^/(?:\.env|composer\.(?:json|lock))$#i', $uri)) {
    http_response_code(403);
    return true;
}

$publicRoot = realpath(__DIR__ . '/public');
$publicFile = realpath(__DIR__ . '/public' . $uri);

if ($publicRoot !== false && $publicFile !== false
    && str_starts_with($publicFile, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($publicFile)) {
    $extension = strtolower(pathinfo($publicFile, PATHINFO_EXTENSION));
    $contentType = match ($extension) {
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json', 'map' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        default => mime_content_type($publicFile) ?: 'application/octet-stream',
    };
    header('Content-Type: ' . $contentType);
    header('Content-Length: ' . (string) filesize($publicFile));
    readfile($publicFile);
    return true;
}

if ($uri !== '/' && is_file(__DIR__ . $uri)) {
    return false;
}

require __DIR__ . '/index.php';
return true;
