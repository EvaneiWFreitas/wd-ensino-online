<?php
declare(strict_types=1);

use App\Core\Router;
use App\Models\Model;
use App\Services\AssessmentService;
use App\Services\CertificateService;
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
    'database/schema.sql',
    'auth/login.php',
    'auth/register.php',
    'admin/dashboard.php',
    'admin/courses.php',
    'admin/course-form.php',
    'admin/course-structure.php',
    'admin/permissions.php',
    'teacher/dashboard.php',
    'student/dashboard.php',
    'student/lesson.php',
    'owner/license.php',
    'public/home.php',
];

foreach ($files as $file) {
    $path = (str_starts_with($file, 'routes/') || str_starts_with($file, 'database/'))
        ? dirname(__DIR__) . '/' . $file
        : APP_PATH . '/Views/' . $file;
    if (is_file($path)) {
        wd_test_line('OK', "Arquivo {$file} presente");
    } else {
        wd_test_line('FAIL', "Arquivo {$file} ausente");
    }
}

$routesSource = (string) file_get_contents(BASE_PATH . '/routes/web.php');
preg_match_all('/\[([A-Za-z0-9_\\\\]+)::class,\s*\'([A-Za-z0-9_]+)\'\]/', $routesSource, $routeMatches, PREG_SET_ORDER);
$routeIssues = 0;
foreach ($routeMatches as $hit) {
    $cls = 'App\\Controllers\\' . $hit[1];
    $method = $hit[2];
    if (!class_exists($cls) || !method_exists($cls, $method)) {
        wd_test_line('FAIL', "Rota aponta para handler inexistente: {$cls}::{$method}");
        $routeIssues++;
        continue;
    }
    $rm = new ReflectionMethod($cls, $method);
    $params = $rm->getParameters();
    if ($params && ($type = $params[0]->getType()) instanceof ReflectionNamedType && $type->getName() !== 'array') {
        wd_test_line('FAIL', "Parâmetro incompatível em {$cls}::{$method}(" . $type->getName() . ')');
        $routeIssues++;
    }
}
if ($routeIssues === 0) {
    wd_test_line('OK', count($routeMatches) . ' handlers de rotas validados');
}

$viewCalls = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_PATH));
foreach ($it as $fileInfo) {
    if ($fileInfo->getExtension() !== 'php') {
        continue;
    }
    $src = (string) file_get_contents($fileInfo->getPathname());
    if (preg_match_all('/(?:->view|View::render)\(\s*\'([^\']+)\'/', $src, $vm)) {
        foreach ($vm[1] as $v) {
            $viewCalls[$v] = true;
        }
    }
}
$missingViews = 0;
foreach (array_keys($viewCalls) as $viewName) {
    if (!is_file(APP_PATH . '/Views/' . $viewName . '.php')) {
        wd_test_line('FAIL', "View referenciada ausente: {$viewName}");
        $missingViews++;
    }
}
if ($missingViews === 0) {
    wd_test_line('OK', count($viewCalls) . ' views referenciadas presentes');
}

foreach ([
    'Dompdf\\Dompdf' => 'dompdf/dompdf',
    'PHPMailer\\PHPMailer\\PHPMailer' => 'phpmailer/phpmailer',
    'Endroid\\QrCode\\Builder\\Builder' => 'endroid/qr-code',
] as $fqcn => $pkg) {
    if (class_exists($fqcn)) {
        wd_test_line('OK', "Dependência {$pkg} disponível");
    } else {
        wd_test_line('FAIL', "Dependência {$pkg} ausente");
    }
}

$pdf = CertificateService::renderPdf('WD-TEST-2026', 'Aluno Teste', 'Curso Teste', 20, 'W&D Ensino Online', 'Coordenação');
if (str_starts_with($pdf, '%PDF-')) {
    wd_test_line('OK', 'CertificateService::renderPdf() gerou PDF (' . strlen($pdf) . ' bytes)');
} else {
    wd_test_line('FAIL', 'CertificateService::renderPdf() não gerou PDF válido');
}

$readme = (string) file_get_contents(BASE_PATH . '/README.md');
if (str_contains($readme, '<<<<<<<') || str_contains($readme, '>>>>>>>')) {
    wd_test_line('FAIL', 'README.md contém marcadores de conflito Git');
} else {
    wd_test_line('OK', 'README.md sem marcadores de conflito');
}

if (is_file(BASE_PATH . '/.env.example')) {
    wd_test_line('OK', 'Arquivo .env.example presente');
} else {
    wd_test_line('FAIL', 'Arquivo .env.example ausente');
}

$assetChecks = [
    asset('css/app.css') === APP_URL . '/assets/css/app.css',
    asset('/uploads/avatars/foto.jpg') === APP_URL . '/uploads/avatars/foto.jpg',
    asset('https://cdn.example.com/a.png') === 'https://cdn.example.com/a.png',
];
if (!in_array(false, $assetChecks, true)) {
    wd_test_line('OK', 'Helper asset() resolve assets, uploads e URLs externas');
} else {
    wd_test_line('FAIL', 'Helper asset() falhou na resolução de caminhos');
}

if (session_status() === PHP_SESSION_NONE) {
    $_SESSION = [];
}
$token = csrf_token();
if ($token !== '' && verify_csrf($token) && !verify_csrf('invalido')) {
    wd_test_line('OK', 'Proteção CSRF gera e valida tokens');
} else {
    wd_test_line('FAIL', 'Proteção CSRF inconsistente');
}

final class WdRouterProbeController
{
    public static ?array $received = null;

    public function handle(array $params): void
    {
        self::$received = $params;
    }
}

$router = new Router();
$dispatchedId = null;
$router->get('/teste/{id}/item', static function (array $params) use (&$dispatchedId): void {
    $dispatchedId = $params['id'] ?? null;
});
$router->dispatch('GET', '/teste/42/item');
if ($dispatchedId === '42') {
    wd_test_line('OK', 'Router::dispatch() extrai parâmetros de rota');
} else {
    wd_test_line('FAIL', 'Router::dispatch() falhou ao extrair parâmetros');
}

$controllerRouter = new Router();
WdRouterProbeController::$received = null;
$controllerRouter->get('/teste-controller/{id}', [WdRouterProbeController::class, 'handle']);
$controllerRouter->dispatch('GET', '/teste-controller/99');
if (WdRouterProbeController::$received === ['id' => '99']) {
    wd_test_line('OK', 'Router::dispatch() resolve handler [Controller::class, metodo]');
} else {
    wd_test_line('FAIL', 'Router::dispatch() não resolveu handler [Controller::class, metodo]');
}

$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sqlite->exec('CREATE TABLE notas_teste (id INTEGER PRIMARY KEY AUTOINCREMENT, titulo TEXT)');
$model = new Model($sqlite, 'notas_teste');
$createdId = $model->create(['titulo' => 'Teste CRUD']);
$loaded = $model->find($createdId);
if ($loaded && $loaded['titulo'] === 'Teste CRUD') {
    wd_test_line('OK', 'Model CRUD com tabela dinâmica funciona (SQLite em memória)');
} else {
    wd_test_line('FAIL', 'Model CRUD com tabela dinâmica falhou');
}

$normMethod = new ReflectionMethod(AssessmentService::class, 'normalizeBooleanAnswer');
if ($normMethod->invoke(null, 'Verdadeiro') === '1' && $normMethod->invoke(null, 'F') === '0') {
    wd_test_line('OK', 'AssessmentService normaliza respostas V/F');
} else {
    wd_test_line('FAIL', 'AssessmentService falhou na normalização V/F');
}

if ($wd_test_failures > 0) {
    echo '[RESUMO] ' . $wd_test_failures . ' falha(s).' . PHP_EOL;
    exit(1);
}

echo '[RESUMO] Nenhuma falha.' . PHP_EOL;
exit(0);
