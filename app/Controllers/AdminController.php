<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Model;

final class AdminController extends Controller
{
    private function entities(): array
    {
        $profiles = array_column(db()->query('SELECT id, nome FROM perfis ORDER BY nome')->fetchAll(), 'nome', 'id');
        $courses = array_column(db()->query('SELECT id, nome FROM cursos ORDER BY nome')->fetchAll(), 'nome', 'id');
        $plans = array_column(db()->query('SELECT id, nome FROM planos ORDER BY nome')->fetchAll(), 'nome', 'id');

        return [
            'usuarios' => [
                'table' => 'usuarios', 'label' => 'Usuários', 'icon' => 'people',
                'fields' => ['nome', 'email', 'senha', 'perfil_id', 'telefone', 'cpf_cnpj', 'ativo', 'foto'],
                'types' => ['senha' => 'password', 'perfil_id' => 'select', 'ativo' => 'checkbox', 'foto' => 'file'],
                'options' => ['perfil_id' => $profiles],
                'columns' => ['id', 'nome', 'email', 'perfil_id', 'ativo'],
                'uploads' => ['foto' => '/uploads/avatars'],
                'search' => ['nome', 'email'],
            ],
            'perfis' => [
                'table' => 'perfis', 'label' => 'Perfis', 'icon' => 'person-badge',
                'fields' => ['nome', 'slug', 'descricao'], 'types' => ['descricao' => 'textarea'],
                'columns' => ['id', 'nome', 'slug'], 'search' => ['nome', 'slug'],
            ],
            'permissoes' => [
                'table' => 'permissoes', 'label' => 'Permissões', 'icon' => 'key',
                'fields' => ['nome', 'slug', 'modulo', 'descricao'], 'types' => ['descricao' => 'textarea'],
                'columns' => ['id', 'nome', 'slug', 'modulo'], 'search' => ['nome', 'slug'],
            ],
            'categorias' => [
                'table' => 'categorias', 'label' => 'Categorias', 'icon' => 'grid',
                'fields' => ['nome', 'slug', 'descricao', 'icone', 'ordem', 'ativo'],
                'types' => ['descricao' => 'textarea', 'ativo' => 'checkbox', 'ordem' => 'number'],
                'columns' => ['id', 'nome', 'slug', 'ordem', 'ativo'], 'search' => ['nome'],
            ],
            'planos' => [
                'table' => 'planos', 'label' => 'Planos de assinatura', 'icon' => 'card-checklist',
                'fields' => ['nome', 'slug', 'descricao', 'tipo', 'preco', 'periodo_dias', 'limite_cursos', 'limite_acessos', 'beneficios', 'destaque', 'ativo'],
                'types' => ['descricao' => 'textarea', 'beneficios' => 'textarea', 'tipo' => 'select', 'preco' => 'number', 'periodo_dias' => 'number', 'limite_cursos' => 'number', 'limite_acessos' => 'number', 'destaque' => 'checkbox', 'ativo' => 'checkbox'],
                'options' => ['tipo' => array_combine(['gratuito', 'mensal', 'trimestral', 'semestral', 'anual', 'personalizado'], ['Gratuito', 'Mensal', 'Trimestral', 'Semestral', 'Anual', 'Personalizado'])],
                'columns' => ['id', 'nome', 'tipo', 'preco', 'periodo_dias', 'ativo'], 'search' => ['nome'],
            ],
            'cupons' => [
                'table' => 'cupons', 'label' => 'Cupons', 'icon' => 'ticket',
                'fields' => ['codigo', 'descricao', 'tipo', 'valor', 'limite_uso', 'valor_minimo', 'valido_de', 'valido_ate', 'ativo'],
                'types' => ['tipo' => 'select', 'valor' => 'number', 'limite_uso' => 'number', 'valor_minimo' => 'number', 'valido_de' => 'datetime-local', 'valido_ate' => 'datetime-local', 'ativo' => 'checkbox'],
                'options' => ['tipo' => ['percentual' => 'Percentual', 'valor' => 'Valor fixo']],
                'columns' => ['id', 'codigo', 'tipo', 'valor', 'usados', 'valido_ate', 'ativo'], 'search' => ['codigo'],
            ],
            'banners' => [
                'table' => 'banners', 'label' => 'Banners', 'icon' => 'image',
                'fields' => ['titulo', 'subtitulo', 'imagem', 'link', 'texto_botao', 'ordem', 'ativo'],
                'types' => ['subtitulo' => 'textarea', 'imagem' => 'file', 'ordem' => 'number', 'ativo' => 'checkbox'],
                'columns' => ['id', 'titulo', 'ordem', 'ativo'], 'uploads' => ['imagem' => '/uploads/covers'],
                'search' => ['titulo'],
            ],
            'depoimentos' => [
                'table' => 'depoimentos', 'label' => 'Depoimentos', 'icon' => 'chat-quote',
                'fields' => ['nome', 'cargo', 'mensagem', 'foto', 'nota', 'ordem', 'ativo'],
                'types' => ['mensagem' => 'textarea', 'foto' => 'file', 'nota' => 'number', 'ordem' => 'number', 'ativo' => 'checkbox'],
                'columns' => ['id', 'nome', 'cargo', 'nota', 'ativo'], 'uploads' => ['foto' => '/uploads/avatars'],
                'search' => ['nome'],
            ],
            'faqs' => [
                'table' => 'faqs', 'label' => 'Perguntas frequentes', 'icon' => 'question-circle',
                'fields' => ['pergunta', 'resposta', 'ordem', 'ativo'],
                'types' => ['resposta' => 'textarea', 'ordem' => 'number', 'ativo' => 'checkbox'],
                'columns' => ['id', 'pergunta', 'ordem', 'ativo'], 'search' => ['pergunta'],
            ],
            'paginas' => [
                'table' => 'paginas', 'label' => 'Páginas', 'icon' => 'file-text',
                'fields' => ['titulo', 'slug', 'conteudo', 'ativo'],
                'types' => ['conteudo' => 'textarea', 'ativo' => 'checkbox'],
                'columns' => ['id', 'titulo', 'slug', 'ativo'], 'search' => ['titulo'],
            ],
            'menus' => [
                'table' => 'menus', 'label' => 'Menus', 'icon' => 'list',
                'fields' => ['nome', 'url', 'alvo', 'local', 'ordem', 'ativo'],
                'types' => ['alvo' => 'select', 'local' => 'select', 'ordem' => 'number', 'ativo' => 'checkbox'],
                'options' => ['alvo' => ['_self' => 'Mesma aba', '_blank' => 'Nova aba'], 'local' => ['principal' => 'Principal', 'rodape' => 'Rodapé']],
                'columns' => ['id', 'nome', 'url', 'local', 'ordem', 'ativo'], 'search' => ['nome'],
            ],
            'produtos' => [
                'table' => 'produtos', 'label' => 'Produtos educacionais', 'icon' => 'box',
                'fields' => ['nome', 'tipo', 'curso_id', 'plano_id', 'preco', 'descricao', 'ativo'],
                'types' => ['tipo' => 'select', 'curso_id' => 'select', 'plano_id' => 'select', 'preco' => 'number', 'descricao' => 'textarea', 'ativo' => 'checkbox'],
                'options' => ['tipo' => ['curso' => 'Curso', 'plano' => 'Plano', 'pacote' => 'Pacote'], 'curso_id' => $courses, 'plano_id' => $plans],
                'columns' => ['id', 'nome', 'tipo', 'preco', 'ativo'], 'search' => ['nome'],
            ],
            'despesas' => [
                'table' => 'despesas', 'label' => 'Despesas', 'icon' => 'cash-coin',
                'fields' => ['descricao', 'categoria', 'valor', 'data', 'comprovante'],
                'types' => ['valor' => 'number', 'data' => 'date', 'comprovante' => 'file'],
                'columns' => ['id', 'descricao', 'valor', 'data'], 'uploads' => ['comprovante' => '/uploads/materials'],
                'search' => ['descricao'],
            ],
            'matriculas' => [
                'table' => 'matriculas', 'label' => 'Matrículas', 'icon' => 'person-check',
                'fields' => ['aluno_id', 'curso_id', 'plano_id', 'status', 'data_inicio', 'data_fim', 'valor', 'forma', 'origem'],
                'types' => ['aluno_id' => 'number', 'curso_id' => 'number', 'plano_id' => 'number', 'status' => 'select', 'data_inicio' => 'datetime-local', 'data_fim' => 'datetime-local', 'valor' => 'number', 'origem' => 'select'],
                'options' => ['status' => array_combine(['ativa', 'pendente', 'suspensa', 'cancelada', 'expirada', 'concluida'], ['Ativa', 'Pendente', 'Suspensa', 'Cancelada', 'Expirada', 'Concluída']), 'origem' => array_combine(['gratuita', 'paga', 'assinatura', 'manual', 'lote'], ['Gratuita', 'Paga', 'Assinatura', 'Manual', 'Lote'])],
                'columns' => ['id', 'aluno_id', 'curso_id', 'status', 'data_inicio', 'data_fim'], 'search' => ['aluno_id'],
            ],
            'contatos' => [
                'table' => 'contatos', 'label' => 'Mensagens recebidas', 'icon' => 'envelope',
                'fields' => ['nome', 'email', 'assunto', 'mensagem', 'lido'],
                'types' => ['mensagem' => 'textarea', 'lido' => 'checkbox'],
                'columns' => ['id', 'nome', 'email', 'assunto', 'lido'], 'search' => ['nome', 'email'],
            ],
        ];
    }

    public function dashboard(): void
    {
        $db = db();
        $metrics = [
            'alunos' => (int) $db->query('SELECT COUNT(*) FROM alunos')->fetchColumn(),
            'professores' => (int) $db->query('SELECT COUNT(*) FROM professores')->fetchColumn(),
            'cursos' => (int) $db->query('SELECT COUNT(*) FROM cursos')->fetchColumn(),
            'matriculas' => (int) $db->query("SELECT COUNT(*) FROM matriculas WHERE status = 'ativa'")->fetchColumn(),
            'receita' => (float) $db->query("SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE status = 'aprovado'")->fetchColumn(),
            'pendentes' => (int) $db->query("SELECT COUNT(*) FROM pagamentos WHERE status = 'pendente'")->fetchColumn(),
            'certificados' => (int) $db->query('SELECT COUNT(*) FROM certificados WHERE valido = 1')->fetchColumn(),
            'conclusao' => (int) $db->query("SELECT COUNT(*) FROM matriculas WHERE status = 'concluida'")->fetchColumn(),
        ];
        $monthly = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes, COUNT(*) AS total, COALESCE(SUM(valor),0) AS receita FROM pagamentos WHERE status = 'aprovado' GROUP BY mes ORDER BY mes DESC LIMIT 12")->fetchAll();
        $topCourses = $db->query('SELECT c.nome, COUNT(m.id) AS vendas FROM cursos c LEFT JOIN matriculas m ON m.curso_id = c.id GROUP BY c.id ORDER BY vendas DESC LIMIT 8')->fetchAll();
        $license = \App\Services\LicenseService::check();
        $this->view('admin/dashboard', compact('metrics', 'monthly', 'topCourses', 'license') + ['title' => 'Dashboard administrativo'], 'dashboard');
    }

    public function genericIndex(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        $search = trim((string) input('q', ''));
        $conditions = [];
        if ($search !== '') {
            $parts = [];
            $paramsSql = [];
            foreach ($config['search'] ?? ['id'] as $column) {
                $parts[] = "{$column} LIKE ?";
                $paramsSql[] = '%' . $search . '%';
            }
            $where = 'WHERE ' . implode(' OR ', $parts);
        } else {
            $where = '';
            $paramsSql = [];
        }
        $page = max(1, (int) input('page', 1));
        $countStmt = db()->prepare("SELECT COUNT(*) FROM {$config['table']} {$where}");
        $countStmt->execute($paramsSql);
        $total = (int) $countStmt->fetchColumn();
        $info = paginateInfo($total, $page, 15);
        $stmt = db()->prepare("SELECT * FROM {$config['table']} {$where} ORDER BY id DESC LIMIT {$info['perPage']} OFFSET {$info['offset']}");
        $stmt->execute($paramsSql);
        $this->view('admin/generic-index', [
            'title' => $config['label'], 'key' => $key, 'config' => $config,
            'rows' => $stmt->fetchAll(), 'info' => $info, 'search' => $search,
        ], 'dashboard');
    }

    public function genericCreate(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        $this->view('admin/generic-form', [
            'title' => 'Novo: ' . $config['label'], 'key' => $key, 'config' => $config, 'row' => null,
        ], 'dashboard');
    }

    public function genericEdit(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        $model = new Model();
        $row = $model->rawOne("SELECT * FROM {$config['table']} WHERE id = ? LIMIT 1", [$params['id']]);
        if (!$row) {
            abort(404);
        }
        $this->view('admin/generic-form', [
            'title' => 'Editar: ' . $config['label'], 'key' => $key, 'config' => $config, 'row' => $row,
        ], 'dashboard');
    }

    public function genericStore(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        $data = $this->collect($config, null);
        if ($key === 'usuarios') {
            if (mb_strlen((string) ($data['senha'] ?? '')) < 8) {
                flash('danger', 'A senha deve ter ao menos 8 caracteres.');
                redirect('admin/usuarios/criar');
            }
            $data['senha_hash'] = password_hash((string) $data['senha'], PASSWORD_BCRYPT);
            unset($data['senha']);
            $data['email'] = mb_strtolower((string) $data['email']);
            if ((new \App\Models\UserModel())->findByEmail((string) $data['email'])) {
                flash('danger', 'E-mail já cadastrado.');
                redirect('admin/usuarios/criar');
            }
        }
        $model = new Model();
        try {
            $id = $model->raw('SELECT id FROM ' . $config['table'] . ' LIMIT 0')[0] ?? null;
            $stmt = $this->insertStatement($config['table'], $data);
            $stmt->execute(array_values($data));
            $id = (int) db()->lastInsertId();
            logActivity('Cadastro criado', $config['label'], ['id' => $id]);
            flash('success', 'Registro criado com sucesso.');
        } catch (\Throwable $e) {
            flash('danger', 'Erro: ' . $e->getMessage());
        }
        redirect('admin/' . $key);
    }

    public function genericUpdate(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        $model = new Model();
        $existing = $model->rawOne("SELECT * FROM {$config['table']} WHERE id = ? LIMIT 1", [$params['id']]);
        if (!$existing) {
            abort(404);
        }
        $data = $this->collect($config, $existing);
        if ($key === 'usuarios' && !empty($data['senha'])) {
            $data['senha_hash'] = password_hash((string) $data['senha'], PASSWORD_BCRYPT);
        }
        unset($data['senha']);
        try {
            $sets = [];
            foreach (array_keys($data) as $column) {
                $sets[] = "{$column} = ?";
            }
            $sql = 'UPDATE ' . $config['table'] . ' SET ' . implode(', ', $sets) . ' WHERE id = ?';
            $paramsSql = array_values($data);
            $paramsSql[] = $params['id'];
            db()->prepare($sql)->execute($paramsSql);
            logActivity('Registro atualizado', $config['label'], ['id' => $params['id']]);
            flash('success', 'Registro atualizado.');
        } catch (\Throwable $e) {
            flash('danger', 'Erro: ' . $e->getMessage());
        }
        redirect('admin/' . $key);
    }

    public function genericDelete(array $params): void
    {
        $key = (string) $params['entity'];
        $config = $this->entities()[$key] ?? null;
        if (!$config) {
            abort(404);
        }
        try {
            db()->prepare("DELETE FROM {$config['table']} WHERE id = ?")->execute([$params['id']]);
            logActivity('Registro excluído', $config['label'], ['id' => $params['id']]);
            flash('success', 'Registro excluído.');
        } catch (\Throwable $e) {
            flash('danger', 'Não foi possível excluir: ' . $e->getMessage());
        }
        redirect('admin/' . $key);
    }

    public function permissionsForm(array $params): void
    {
        $userId = (int) $params['id'];
        $user = (new \App\Models\UserModel())->withProfile($userId);
        if (!$user) {
            abort(404);
        }
        $all = db()->query('SELECT * FROM permissoes ORDER BY modulo, nome')->fetchAll();
        $assigned = (new \App\Models\UserModel())->permissions($userId);
        $this->view('admin/permissions', [
            'title' => 'Permissões de ' . $user['nome'], 'user' => $user,
            'permissoes' => $all, 'atribuidas' => $assigned,
        ], 'dashboard');
    }

    public function permissionsSave(array $params): void
    {
        $userId = (int) $params['id'];
        $selected = array_map('intval', (array) input('permissoes', []));
        db()->prepare('DELETE FROM usuarios_permissoes WHERE usuario_id = ?')->execute([$userId]);
        $stmt = db()->prepare('INSERT INTO usuarios_permissoes (usuario_id, permissao_id) VALUES (?, ?)');
        foreach ($selected as $permissionId) {
            $stmt->execute([$userId, $permissionId]);
        }
        logActivity('Permissões alteradas', 'usuarios', ['usuario_id' => $userId]);
        flash('success', 'Permissões salvas.');
        redirect('admin/usuarios');
    }

    public function settings(): void
    {
        $settings = db()->query('SELECT * FROM configuracoes ORDER BY grupo, chave')->fetchAll();
        $grouped = [];
        foreach ($settings as $row) {
            $grouped[$row['grupo']][] = $row;
        }
        $this->view('admin/settings', ['title' => 'Configurações', 'settings' => $grouped], 'dashboard');
    }

    public function settingsSave(): void
    {
        $posted = request();
        unset($posted['_csrf'], $posted['_method']);
        foreach ($posted as $key => $value) {
            if (preg_match('/^[a-zA-Z0-9_]+$/', (string) $key)) {
                setSetting((string) $key, is_array($value) ? json_encode($value) : $value);
            }
        }
        logActivity('Configurações atualizadas', 'configuracoes', ['campos' => array_keys($posted)]);
        flash('success', 'Configurações salvas.');
        redirect('admin/configuracoes');
    }

    public function logs(): void
    {
        $page = max(1, (int) input('page', 1));
        $stmt = db()->query('SELECT l.*, u.nome AS usuario_nome FROM logs l LEFT JOIN usuarios u ON u.id = l.usuario_id ORDER BY l.id DESC LIMIT 100');
        $this->view('admin/logs', ['title' => 'Logs do sistema', 'logs' => $stmt->fetchAll(), 'page' => $page], 'dashboard');
    }

    public function backup(): void
    {
        $dir = STORAGE_PATH . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = $dir . '/backup_' . date('Ymd_His') . '.sql';
        $cfg = require CONFIG_PATH . '/database.php';
        $mysqldump = (string) setting('mysqldump_path', 'C:\\xampp\\mysql\\bin\\mysqldump.exe');
        $ok = false;
        if (is_file($mysqldump)) {
            $cmd = '"' . $mysqldump . '" --host=' . escapeshellarg($cfg['host']) . ' --port=' . escapeshellarg($cfg['port']) .
                ' --user=' . escapeshellarg($cfg['username']) .
                ($cfg['password'] !== '' ? ' --password=' . escapeshellarg($cfg['password']) : '') .
                ' --databases ' . escapeshellarg($cfg['database']) . ' > "' . $file . '" 2>&1';
            exec($cmd, $output, $code);
            $ok = $code === 0 && filesize($file) > 100;
        }
        if (!$ok) {
            $pdo = db();
            $sql = "-- Backup W&D ERP " . date('c') . "\n";
            foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $sql .= "\nDROP TABLE IF EXISTS `{$table}`;\n";
                $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
                $sql .= ($create[1] ?? '') . ";\n";
                foreach ($pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $columns = array_map(static fn($c) => '`' . $c . '`', array_keys($row));
                    $values = array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                    $sql .= 'INSERT INTO `' . $table . '` (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n";
                }
            }
            file_put_contents($file, $sql);
        }
        logActivity('Backup criado', 'backup', ['arquivo' => basename($file)]);
        flash('success', 'Backup gerado: ' . basename($file));
        redirect('admin/backup');
    }

    public function backupDownload(array $params): void
    {
        $name = basename((string) $params['file']);
        $file = STORAGE_PATH . '/backups/' . $name;
        if (!is_file($file)) {
            abort(404);
        }
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public function backupIndex(): void
    {
        $files = glob(STORAGE_PATH . '/backups/backup_*.sql') ?: [];
        rsort($files);
        $this->view('admin/backups', ['title' => 'Backups', 'files' => $files], 'dashboard');
    }

    private function collect(array $config, ?array $existing): array
    {
        $data = [];
        foreach ($config['fields'] as $field) {
            $type = $config['types'][$field] ?? 'text';
            if ($type === 'file') {
                $path = uploadFile($_FILES[$field] ?? [], PUBLIC_PATH . ($config['uploads'][$field] ?? '/uploads'), ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'zip', 'ppt', 'pptx']);
                if ($path !== null) {
                    $data[$field] = $path;
                    if ($existing && !empty($existing[$field])) {
                        deleteUpload((string) $existing[$field]);
                    }
                }
                continue;
            }
            if ($type === 'checkbox') {
                $data[$field] = input($field) ? 1 : 0;
                continue;
            }
            $value = input($field);
            if ($value === null) {
                continue;
            }
            $value = is_string($value) ? trim($value) : $value;
            if (in_array($type, ['datetime-local'], true) && $value !== '') {
                $value = str_replace('T', ' ', (string) $value);
            }
            if (in_array($field, ['preco', 'valor', 'valor_minimo'], true) && $value === '') {
                $value = 0;
            }
            if (in_array($field, ['slug'], true) && $value === '' && !empty(input('nome'))) {
                $value = slugify((string) input('nome')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            }
            $data[$field] = $value;
        }
        return $data;
    }

    private function insertStatement(string $table, array $data): \PDOStatement
    {
        $columns = array_keys($data);
        $marks = array_fill(0, count($columns), '?');
        return db()->prepare('INSERT INTO ' . $table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $marks) . ')');
    }
}
