<?php
declare(strict_types=1);

return [
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (string) env('DB_PORT', '3306'),
    'database' => env('DB_NAME', 'wd_ensino_online'),
    'username' => env('DB_USER', 'root'),
    'password' => (string) env('DB_PASS', ''),
    'charset' => 'utf8mb4',
];
