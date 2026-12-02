<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('DATABASE_PATH', BASE_PATH . '/database');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

require_once CONFIG_PATH . '/env.php';

date_default_timezone_set(env('APP_TIMEZONE', 'America/Sao_Paulo'));

$debug = filter_var(env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);

if (!defined('APP_URL')) {
    $configured = (string) env('APP_URL', '');
    if ($configured !== '') {
        define('APP_URL', rtrim($configured, '/'));
    } else {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = str_replace('/public', '', dirname($script));
        $dir = rtrim($dir, '/');
        if (PHP_SAPI === 'cli' || $dir === '.' || !str_starts_with($dir, '/')) {
            $dir = '/wd-ensino-online';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        define('APP_URL', ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir);
    }
}

if (!defined('APP_KEY')) {
    define('APP_KEY', env('APP_KEY', ''));
}

if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}
require_once CONFIG_PATH . '/autoload.php';

require_once APP_PATH . '/Helpers/helpers.php';
