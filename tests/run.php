<?php
declare(strict_types=1);

use App\Services\LicenseService;

define('WD_TESTS', true);

$wd_test_failures = 0;

function wd_test_line(string $status, string $message): void
{
    echo '[' . $status . '] ' . $message . PHP_EOL;
    if ($status === 'FAIL') {
        $GLOBALS['wd_test_failures']++;
    }
}

try {
    require dirname(__DIR__) . '/config/app.php';
    wd_test_line('OK', 'config/app.php carregado');
} catch (Throwable $e) {
    wd_test_line('FAIL', 'config/app.php: ' . $e->getMessage());
    exit(1);
}

foreach (['e', 'url', 'slugify', 'money'] as $helper) {
    if (function_exists($helper)) {
        wd_test_line('OK', "Helper {$helper}() disponível");
    } else {
        wd_test_line('FAIL', "Helper {$helper}() ausente");
    }
}

$dbConfigFile = dirname(__DIR__) . '/config/database.php';
if (!is_file($dbConfigFile)) {
    wd_test_line('SKIP', 'config/database.php não encontrado');
} else {
    try {
        $db = require $dbConfigFile;
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['charset']
        );
        $pdo = new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->query('SELECT 1');
        wd_test_line('OK', 'PDO conectou ao servidor MySQL (' . $db['database'] . ')');
    } catch (Throwable $e) {
        wd_test_line('SKIP', 'PDO sem conexão: ' . $e->getMessage());
    }
}

$license = [
    'id' => 1,
    'chave' => 'WD-TEST-FIXED-KEY',
    'data_ativacao' => '2026-01-01 00:00:00',
    'data_vencimento' => '2027-01-01 00:00:00',
    'dias_contratados' => 365,
    'status' => 'ativa',
];

if (!class_exists(LicenseService::class)) {
    wd_test_line('FAIL', 'LicenseService não encontrado');
} else {
    $first = LicenseService::signature($license);
    $second = LicenseService::signature($license);
    if ($first === $second && preg_match('/^[a-f0-9]{64}$/', $first) === 1) {
        wd_test_line('OK', 'LicenseService::signature() determinística');
    } else {
        wd_test_line('FAIL', 'LicenseService::signature() inconsistente');
    }
}

$files = [
    'routes/web.php',
    'auth/login.php',
    'auth/register.php',
    'admin/dashboard.php',
    'admin/courses.php',
    'admin/course-form.php',
    'admin/course-structure.php',
    'teacher/dashboard.php',
    'student/dashboard.php',
    'student/lesson.php',
    'owner/license.php',
    'public/home.php',
];

foreach ($files as $file) {
    $path = str_starts_with($file, 'routes/')
        ? dirname(__DIR__) . '/' . $file
        : APP_PATH . '/Views/' . $file;
    if (is_file($path)) {
        wd_test_line('OK', "Arquivo {$file} presente");
    } else {
        wd_test_line('FAIL', "Arquivo {$file} ausente");
    }
}

if ($wd_test_failures > 0) {
    echo '[RESUMO] ' . $wd_test_failures . ' falha(s).' . PHP_EOL;
    exit(1);
}

echo '[RESUMO] Nenhuma falha.' . PHP_EOL;
exit(0);
