<?php
declare(strict_types=1);

if (!function_exists('env')) {
    /**
     * Lê variáveis do .env sem dependências externas.
     * Valores já definidos no ambiente do servidor têm prioridade.
     */
    function env(string $key, mixed $default = null): mixed
    {
        static $vars = null;

        if ($vars === null) {
            $vars = [];
            $file = dirname(__DIR__) . '/.env';
            if (is_file($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
                    $name = trim($name);
                    $value = trim($value);
                    $value = trim($value, "\"'");
                    $vars[$name] = $value;
                }
            }
        }

        $value = $_ENV[$key] ?? $_SERVER[$key] ?? $vars[$key] ?? $default;

        if (is_string($value)) {
            return match (strtolower($value)) {
                'true' => true,
                'false' => false,
                'null' => null,
                default => $value,
            };
        }

        return $value;
    }
}
