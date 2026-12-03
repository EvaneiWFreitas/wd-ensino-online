<?php
declare(strict_types=1);

session_start();

define('WD_INSTALLER', true);
$base = __DIR__;
$lock = $base . '/storage/installed.lock';
$envFile = $base . '/.env';

$requirements = [
    'PHP >= 8.2' => PHP_VERSION_ID >= 80200,
    'PDO' => extension_loaded('pdo'),
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'mbstring' => extension_loaded('mbstring'),
    'openssl' => extension_loaded('openssl'),
    'curl' => extension_loaded('curl'),
    'JSON' => extension_loaded('json'),
];

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function field(string $name, string $label, string $type = 'text', string $default = '', string $extra = ''): string
{
    $value = $_POST[$name] ?? $default;
    return "<div class='field'><label for='{$name}'>{$label}</label><input id='{$name}' name='{$name}' type='{$type}' value='" . h((string) $value) . "' {$extra}></div>";
}

function envQuote(string $value): string
{
    return '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '', ''], $value) . '"';
}

function splitSql(string $sql): array
{
    return array_values(array_filter(array_map('trim', explode(';', $sql)), static fn($part) => $part !== '' && !str_starts_with($part, '--')));
}

$error = '';
$success = false;

if (is_file($lock)) {
    $error = 'O sistema já foi instalado. Para reinstalar, remova manualmente storage/installed.lock e o arquivo .env.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
    $dbPort = trim((string) ($_POST['db_port'] ?? '3306'));
    $dbName = trim((string) ($_POST['db_name'] ?? 'wd_ensino_online'));
    $dbUser = trim((string) ($_POST['db_user'] ?? 'root'));
    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? 'http://localhost/wd-ensino-online')), '/');

    $ownerPass = (string) ($_POST['owner_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_pass'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
        $error = 'Nome do banco inválido. Use apenas letras, números e underscore.';
    } elseif (mb_strlen($ownerPass) < 10 || mb_strlen($adminPass) < 10) {
        $error = 'As senhas do proprietário e do administrador devem ter ao menos 10 caracteres.';
    } elseif ($ownerPass !== ($_POST['owner_pass_confirm'] ?? '') || $adminPass !== ($_POST['admin_pass_confirm'] ?? '')) {
        $error = 'A confirmação das senhas não confere.';
    } else {
        try {
            $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $dbName) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . str_replace('`', '', $dbName) . '`');
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (splitSql((string) file_get_contents($base . '/database/schema.sql')) as $statement) {
                $pdo->exec($statement);
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

            $roles = [
                'proprietario' => ['Proprietário do sistema', 'Controle total de licenças e configurações comerciais'],
                'administrador' => ['Administrador', 'Administração completa da instituição'],
                'gerente' => ['Gerente', 'Gestão acadêmica e operacional'],
                'professor' => ['Professor / Instrutor', 'Gestão dos cursos autorizados'],
                'aluno' => ['Aluno', 'Área de estudos'],
                'financeiro' => ['Financeiro', 'Pedidos, pagamentos e relatórios'],
                'suporte' => ['Suporte', 'Atendimento e dúvidas'],
            ];
            $roleIds = [];
            $insertRole = $pdo->prepare('INSERT INTO perfis (nome, slug, descricao) VALUES (?, ?, ?)');
            foreach ($roles as $slug => $data) {
                $insertRole->execute([$data[0], $slug, $data[1]]);
                $roleIds[$slug] = (int) $pdo->lastInsertId();
            }

            $permissionSlugs = [
                'dashboard.visualizar', 'usuarios.gerenciar', 'permissoes.gerenciar', 'cursos.gerenciar',
                'aulas.gerenciar', 'categorias.gerenciar', 'matriculas.gerenciar', 'financeiro.gerenciar',
                'pagamentos.gerenciar', 'assinaturas.gerenciar', 'certificados.gerenciar', 'avaliacoes.gerenciar',
                'cupons.gerenciar', 'banners.gerenciar', 'paginas.gerenciar', 'menus.gerenciar',
                'depoimentos.gerenciar', 'comentarios.moderar', 'faqs.gerenciar', 'configuracoes.gerenciar', 'logs.visualizar',
                'backup.gerenciar', 'relatorios.visualizar', 'notificacoes.enviar', 'licencas.gerenciar',
            ];
            $permissionIds = [];
            $insertPermission = $pdo->prepare('INSERT INTO permissoes (nome, slug, modulo) VALUES (?, ?, ?)');
            foreach ($permissionSlugs as $slug) {
                $insertPermission->execute([ucwords(str_replace(['.', '_'], ' ', $slug)), $slug, explode('.', $slug)[0]]);
                $permissionIds[$slug] = (int) $pdo->lastInsertId();
            }
            $attach = $pdo->prepare('INSERT IGNORE INTO usuarios_permissoes (usuario_id, permissao_id) VALUES (?, ?)');

            $insertUser = $pdo->prepare('INSERT INTO usuarios (perfil_id, nome, email, senha_hash, consentimento_lgpd, created_at) VALUES (?, ?, ?, ?, 1, NOW())');
            $insertUser->execute([$roleIds['proprietario'], trim((string) $_POST['owner_name']), mb_strtolower(trim((string) $_POST['owner_email'])), password_hash($ownerPass, PASSWORD_BCRYPT)]);
            $ownerId = (int) $pdo->lastInsertId();
            foreach ($permissionIds as $pid) {
                $attach->execute([$ownerId, $pid]);
            }
            $insertUser->execute([$roleIds['administrador'], trim((string) $_POST['admin_name']), mb_strtolower(trim((string) $_POST['admin_email'])), password_hash($adminPass, PASSWORD_BCRYPT)]);
            $adminId = (int) $pdo->lastInsertId();
            foreach ($permissionIds as $pid) {
                $attach->execute([$adminId, $pid]);
            }

            $appKey = 'base64:' . base64_encode(random_bytes(32));
            $settings = [
                'instituicao_nome' => [(string) $_POST['instituicao_nome'], 'geral'],
                'instituicao_cnpj' => [(string) ($_POST['instituicao_cnpj'] ?? ''), 'geral'],
                'instituicao_email' => [(string) ($_POST['instituicao_email'] ?? ''), 'contato'],
                'instituicao_telefone' => [(string) ($_POST['instituicao_telefone'] ?? ''), 'contato'],
                'instituicao_endereco' => [(string) ($_POST['instituicao_endereco'] ?? ''), 'contato'],
                'responsavel_nome' => [(string) $_POST['instituicao_responsavel'], 'geral'],
                'certificado_assinatura' => [(string) $_POST['instituicao_responsavel'], 'certificados'],
                'licenca_email' => [(string) ($_POST['owner_email'] ?? ''), 'licenciamento'],
                'licenca_telefone' => [(string) ($_POST['instituicao_telefone'] ?? ''), 'licenciamento'],
                'smtp_host' => ['', 'email'],
                'mail_host' => ['', 'email'],
                'mail_user' => ['', 'email'],
                'mail_pass' => ['', 'email'],
                'mail_port' => ['587', 'email'],
                'mail_crypto' => ['tls', 'email'],
                'mail_from' => [(string) ($_POST['instituicao_email'] ?? 'contato@wdensino.com.br'), 'email'],
                'mail_from_name' => [(string) $_POST['instituicao_nome'], 'email'],
                'gateway_mercadopago_token' => ['', 'pagamentos'],
                'gateway_stripe_secret' => ['', 'pagamentos'],
                'gateway_pagseguro_email' => ['', 'pagamentos'],
                'gateway_pagseguro_token' => ['', 'pagamentos'],
                'mysqldump_path' => ['C:\\xampp\\mysql\\bin\\mysqldump.exe', 'geral'],
                'lgpd_texto' => ['Utilizamos seus dados apenas para operação acadêmica e financeira, conforme a LGPD.', 'lgpd'],
            ];
            $insertSetting = $pdo->prepare('INSERT INTO configuracoes (chave, valor, grupo, updated_at) VALUES (?, ?, ?, NOW())');
            foreach ($settings as $key => [$value, $group]) {
                $insertSetting->execute([$key, $value, $group]);
            }

            $insertPlan = $pdo->prepare('INSERT INTO planos (nome, slug, descricao, tipo, preco, periodo_dias, beneficios, destaque, ativo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
            $insertPlan->execute(['Gratuito', 'gratuito', 'Acesso a cursos gratuitos', 'gratuito', 0, 365, 'Cursos gratuitos|Certificados', 0]);
            $insertPlan->execute(['Mensal', 'mensal', 'Acesso ilimitado por 30 dias', 'mensal', 49.9, 30, 'Todos os cursos|Certificados|Suporte', 1]);
            $insertPlan->execute(['Trimestral', 'trimestral', 'Acesso ilimitado por 90 dias', 'trimestral', 129.9, 90, 'Todos os cursos|Certificados|Suporte', 0]);
            $insertPlan->execute(['Semestral', 'semestral', 'Acesso ilimitado por 180 dias', 'semestral', 239.9, 180, 'Todos os cursos|Certificados|Suporte', 0]);
            $insertPlan->execute(['Anual', 'anual', 'Acesso ilimitado por 365 dias', 'anual', 399.9, 365, 'Todos os cursos|Certificados|Suporte prioritário', 1]);
            $insertPlan->execute(['Personalizado', 'personalizado', 'Plano sob medida', 'personalizado', 0, 30, 'Configure no painel', 0]);

            $insertCategory = $pdo->prepare('INSERT INTO categorias (nome, slug, descricao, icone, ordem) VALUES (?, ?, ?, ?, ?)');
            foreach ([
                ['Tecnologia', 'tecnologia', 'Cursos de tecnologia e programação', 'bi-code-slash', 1],
                ['Negócios', 'negocios', 'Gestão, vendas e empreendedorismo', 'bi-briefcase', 2],
                ['Design', 'design', 'Design digital e criatividade', 'bi-palette', 3],
                ['Idiomas', 'idiomas', 'Idiomas e comunicação', 'bi-translate', 4],
            ] as $cat) {
                $insertCategory->execute($cat);
            }

            $insertLicense = $pdo->prepare('INSERT INTO licencas (instituicao, cnpj_cpf, responsavel, email_contato, chave, data_ativacao, data_vencimento, dias_contratados, status, assinatura_hash, ultima_validacao, ultimo_dia_validado, created_at) VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 30, "trial", "", NOW(), CURDATE(), NOW())');
            $licenseKey = strtoupper(bin2hex(random_bytes(8)));
            $insertLicense->execute([
                (string) $_POST['instituicao_nome'], (string) ($_POST['instituicao_cnpj'] ?? ''),
                (string) $_POST['instituicao_responsavel'], (string) $_POST['owner_email'], $licenseKey,
            ]);
            $licenseId = (int) $pdo->lastInsertId();
            $licenseRow = $pdo->query('SELECT * FROM licencas WHERE id = ' . $licenseId)->fetch(PDO::FETCH_ASSOC);
            $signaturePayload = implode('|', [
                (string) $licenseRow['id'], (string) $licenseRow['chave'], (string) $licenseRow['data_ativacao'],
                (string) $licenseRow['data_vencimento'], (string) $licenseRow['dias_contratados'], (string) $licenseRow['status'],
            ]);
            $signature = hash_hmac('sha256', $signaturePayload, $appKey);
            $pdo->prepare('UPDATE licencas SET assinatura_hash = ? WHERE id = ?')->execute([$signature, $licenseId]);

            $env = "# W&D Ensino Online ERP - gerado pelo instalador\n" .
                "APP_ENV=production\nAPP_DEBUG=false\nAPP_URL=" . envQuote($appUrl) . "\nAPP_KEY=" . envQuote($appKey) . "\n" .
                "APP_TIMEZONE=" . envQuote('America/Sao_Paulo') . "\n" .
                "DB_HOST=" . envQuote($dbHost) . "\nDB_PORT=" . envQuote($dbPort) . "\nDB_NAME=" . envQuote($dbName) . "\n" .
                "DB_USER=" . envQuote($dbUser) . "\nDB_PASS=" . envQuote($dbPass) . "\n";
            if (file_put_contents($envFile, $env, LOCK_EX) === false) {
                throw new RuntimeException('Não foi possível gravar o arquivo .env. Verifique permissões.');
            }
            chmod($envFile, 0600);
            file_put_contents($lock, date('c') . PHP_EOL);
            chmod($lock, 0444);

            $_SESSION['install_success'] = 'Instalação concluída. Faça login com o proprietário ou administrador criado.';
            header('Location: login', true, 303);
            exit;
        } catch (Throwable $e) {
            $error = 'Falha na instalação: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalação — W&D Ensino Online ERP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(135deg,#eef2ff,#f8fafc);min-height:100vh}
.install-card{max-width:960px;margin:40px auto;box-shadow:0 20px 50px rgba(30,41,59,.12);border:0;border-radius:18px}
.brand{color:#4f46e5;font-weight:800}
.field{margin-bottom:14px}.field label{font-size:.85rem;font-weight:600;color:#475569}.field input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px}
.section-title{border-bottom:1px solid #e2e8f0;padding-bottom:8px;margin:24px 0 16px;color:#4338ca;font-weight:700}
</style>
</head>
<body>
<div class="card install-card"><div class="card-body p-4 p-md-5">
  <h1 class="brand"><i class="bi bi-mortarboard-fill"></i> W&D Ensino Online ERP</h1>
  <p class="text-muted">Assistente de instalação — todos os dados são gravados no seu XAMPP.</p>

  <?php if ($error !== ''): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= h($error) ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['install_success'])): ?><div class="alert alert-success"><?= h((string) $_SESSION['install_success']) ?></div><?php unset($_SESSION['install_success']); endif; ?>

  <h5 class="section-title">1. Requisitos</h5>
  <div class="row g-2">
    <?php foreach ($requirements as $name => $ok): ?>
      <div class="col-md-4"><span class="badge <?= $ok ? 'bg-success' : 'bg-danger' ?>"><?= $ok ? 'OK' : 'FALTANDO' ?></span> <?= h($name) ?></div>
    <?php endforeach; ?>
  </div>

  <?php if (!is_file($lock)): ?>
  <form method="post" autocomplete="off">
    <h5 class="section-title">2. Banco de dados e URL</h5>
    <div class="row">
      <div class="col-md-6"><?= field('db_host', 'Host do MySQL', 'text', '127.0.0.1', 'required') ?></div>
      <div class="col-md-3"><?= field('db_port', 'Porta', 'text', '3306', 'required') ?></div>
      <div class="col-md-3"><?= field('db_name', 'Nome do banco', 'text', 'wd_ensino_online', 'required') ?></div>
      <div class="col-md-6"><?= field('db_user', 'Usuário do MySQL', 'text', 'root', 'required') ?></div>
      <div class="col-md-6"><?= field('db_pass', 'Senha do MySQL', 'password', '', '') ?></div>
      <div class="col-12"><?= field('app_url', 'URL base do sistema', 'text', 'http://localhost/wd-ensino-online', 'required') ?></div>
    </div>

    <h5 class="section-title">3. Instituição e licença</h5>
    <div class="row">
      <div class="col-md-8"><?= field('instituicao_nome', 'Nome da instituição', 'text', 'W&D Ensino Online', 'required') ?></div>
      <div class="col-md-4"><?= field('instituicao_cnpj', 'CNPJ / CPF', 'text', '', '') ?></div>
      <div class="col-md-8"><?= field('instituicao_responsavel', 'Responsável legal', 'text', '', 'required') ?></div>
      <div class="col-md-4"><?= field('instituicao_telefone', 'Telefone', 'text', '', '') ?></div>
      <div class="col-md-6"><?= field('instituicao_email', 'E-mail de contato', 'email', '', '') ?></div>
      <div class="col-md-6"><?= field('instituicao_endereco', 'Endereço', 'text', '', '') ?></div>
    </div>

    <h5 class="section-title">4. Proprietário do sistema</h5>
    <div class="row">
      <div class="col-md-6"><?= field('owner_name', 'Nome completo', 'text', '', 'required') ?></div>
      <div class="col-md-6"><?= field('owner_email', 'E-mail', 'email', '', 'required') ?></div>
      <div class="col-md-6"><?= field('owner_pass', 'Senha (mín. 10 caracteres)', 'password', '', 'required minlength="10"') ?></div>
      <div class="col-md-6"><?= field('owner_pass_confirm', 'Confirmar senha', 'password', '', 'required minlength="10"') ?></div>
    </div>

    <h5 class="section-title">5. Administrador da instituição</h5>
    <div class="row">
      <div class="col-md-6"><?= field('admin_name', 'Nome completo', 'text', '', 'required') ?></div>
      <div class="col-md-6"><?= field('admin_email', 'E-mail', 'email', '', 'required') ?></div>
      <div class="col-md-6"><?= field('admin_pass', 'Senha (mín. 10 caracteres)', 'password', '', 'required minlength="10"') ?></div>
      <div class="col-md-6"><?= field('admin_pass_confirm', 'Confirmar senha', 'password', '', 'required minlength="10"') ?></div>
    </div>

    <div class="alert alert-info mt-4"><i class="bi bi-info-circle"></i> Será criada uma licença de avaliação de 30 dias. O proprietário poderá ativar períodos maiores ou ilimitados após o login.</div>
    <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-check2-circle"></i> Instalar sistema</button>
  </form>
  <?php else: ?>
    <div class="alert alert-secondary">Instalação já concluída. <a href="login" class="alert-link">Ir para o login</a>.</div>
  <?php endif; ?>
</div></div>
</body>
</html>
