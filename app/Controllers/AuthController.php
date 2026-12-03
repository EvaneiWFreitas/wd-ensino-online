<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CourseModel;
use App\Models\EnrollmentModel;
use App\Models\UserModel;
use App\Services\EnrollmentService;
use App\Services\MailService;
use App\Services\SubscriptionService;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $curso = $this->requestedCourse();
        if (isAuthenticated()) {
            $this->redirect($curso ? 'curso/' . $curso['slug'] : $this->homeFor(userRole()));
        }
        $this->view('auth/login', ['title' => 'Entrar', 'license' => \App\Services\LicenseService::check(), 'curso' => $curso], 'auth');
    }

    public function login(): void
    {
        $cursoId = (int) input('curso_id', 0);
        $loginUrl = 'login' . ($cursoId > 0 ? '?curso_id=' . $cursoId : '');
        $email = mb_strtolower(trim((string) input('email')));
        $password = (string) input('senha');
        $users = new UserModel();
        $user = $users->findByEmail($email);

        if (!$user || !password_verify($password, (string) $user['senha_hash'])) {
            if ($user) {
                $attempts = (int) $user['tentativas_login'] + 1;
                $blockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null;
                $users->update((int) $user['id'], ['tentativas_login' => $attempts, 'bloqueado_ate' => $blockedUntil]);
            }
            setOld(['email' => $email]);
            flash('danger', 'E-mail ou senha incorretos.');
            $this->redirect($loginUrl);
        }

        if (!(bool) $user['ativo']) {
            flash('danger', 'Usuário desativado. Procure o administrador.');
            $this->redirect($loginUrl);
        }
        if (!empty($user['bloqueado_ate']) && new \DateTime($user['bloqueado_ate']) > new \DateTime()) {
            flash('danger', 'Muitas tentativas. Tente novamente em 15 minutos.');
            $this->redirect($loginUrl);
        }

        $full = $users->withProfile((int) $user['id']);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $full['id'],
            'nome' => $full['nome'],
            'email' => $full['email'],
            'foto' => $full['foto'],
            'perfil_slug' => $full['perfil_slug'],
            'perfil_nome' => $full['perfil_nome'],
        ];
        $_SESSION['permissions'] = $users->permissions((int) $user['id']);
        $users->update((int) $user['id'], ['tentativas_login' => 0, 'bloqueado_ate' => null, 'ultimo_login' => date('Y-m-d H:i:s')]);
        logActivity('Login realizado', 'autenticacao');

        $course = $this->requestedCourse();
        if ($course && (string) $full['perfil_slug'] === 'aluno') {
            $studentId = (new EnrollmentModel())->studentIdByUser((int) $full['id']);
            if ($studentId) {
                if ((int) $course['gratuito'] === 1) {
                    if (!(new EnrollmentModel())->active($studentId, (int) $course['id'])) {
                        EnrollmentService::grant($studentId, (int) $course['id'], 'gratuita');
                        flash('success', 'Matrícula realizada! Bons estudos.');
                    }
                    $this->redirect('aluno/cursos');
                }
                flash('info', 'Agora adicione este curso ao carrinho para concluir sua matrícula.');
                $this->redirect('curso/' . $course['slug']);
            }
        }

        $this->redirect($this->homeFor((string) $full['perfil_slug']));
    }

    public function logout(): void
    {
        logActivity('Logout', 'autenticacao');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login');
    }

    public function registerForm(): void
    {
        $curso = $this->requestedCourse();
        $plano = $this->requestedFreePlan();
        if (isAuthenticated()) {
            $this->redirect($curso ? 'curso/' . $curso['slug'] : $this->homeFor(userRole()));
        }
        $this->view('auth/register', ['title' => 'Criar conta', 'curso' => $curso, 'plano' => $plano], 'auth');
    }

    public function register(): void
    {
        $cursoId = (int) input('curso_id', 0);
        $planoId = (int) input('plano_id', 0);
        $registroUrl = 'registrar' . ($cursoId > 0 ? '?curso_id=' . $cursoId : ($planoId > 0 ? '?plano_id=' . $planoId : ''));
        $nome = trim((string) input('nome'));
        $email = mb_strtolower(trim((string) input('email')));
        $senha = (string) input('senha');
        $consent = input('consentimento_lgpd');

        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($senha) < 8 || !$consent) {
            setOld(['nome' => $nome, 'email' => $email]);
            flash('danger', 'Preencha todos os campos, aceite a política de privacidade e use uma senha com ao menos 8 caracteres.');
            $this->redirect($registroUrl);
        }

        $users = new UserModel();
        if ($users->findByEmail($email)) {
            flash('danger', 'Este e-mail já está cadastrado.');
            $this->redirect($registroUrl);
        }

        $db = db();
        $profile = $db->prepare("SELECT id FROM perfis WHERE slug = 'aluno' LIMIT 1");
        $profile->execute();
        $profileId = (int) $profile->fetchColumn();
        $userId = 0;
        $studentId = 0;

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('INSERT INTO usuarios (perfil_id, nome, email, senha_hash, telefone, cpf_cnpj, consentimento_lgpd, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())');
            $stmt->execute([
                $profileId, $nome, $email, password_hash($senha, PASSWORD_BCRYPT),
                trim((string) input('telefone')) ?: null, trim((string) input('cpf')) ?: null,
            ]);
            $userId = (int) $db->lastInsertId();
            $stmt = $db->prepare('INSERT INTO alunos (usuario_id, cpf, data_nascimento, cidade, estado) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $userId,
                trim((string) input('cpf')) ?: null,
                trim((string) input('data_nascimento')) ?: null,
                trim((string) input('cidade')) ?: null,
                strtoupper(substr(trim((string) input('estado')), 0, 2)) ?: null,
            ]);
            $studentId = (int) $db->lastInsertId();
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            flash('danger', 'Não foi possível criar a conta: ' . $e->getMessage());
            $this->redirect($registroUrl);
        }

        notify(null, 'Novo aluno cadastrado', "{$nome} ({$email}) criou uma conta.", 'info', 'admin/usuarios');
        MailService::send($email, $nome, 'Bem-vindo à plataforma', MailService::template('Conta criada', "Olá, " . e($nome) . "! Sua conta foi criada com sucesso."));

        $full = $users->withProfile($userId);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $full['id'],
            'nome' => $full['nome'],
            'email' => $full['email'],
            'foto' => $full['foto'],
            'perfil_slug' => $full['perfil_slug'],
            'perfil_nome' => $full['perfil_nome'],
        ];
        $_SESSION['permissions'] = $users->permissions($userId);
        $users->update($userId, ['tentativas_login' => 0, 'bloqueado_ate' => null, 'ultimo_login' => date('Y-m-d H:i:s')]);
        logActivity('Cadastro de aluno realizado', 'autenticacao', ['usuario_id' => $userId]);

        $course = $this->requestedCourse();
        if ($course && $studentId > 0) {
            if ((int) $course['gratuito'] === 1) {
                EnrollmentService::grant($studentId, (int) $course['id'], 'gratuita');
                flash('success', 'Conta criada e matrícula realizada! Bons estudos.');
                $this->redirect('aluno/cursos');
            }
            flash('success', 'Conta criada! Agora adicione este curso ao carrinho para concluir sua matrícula.');
            $this->redirect('curso/' . $course['slug']);
        }

        $plan = $this->requestedFreePlan();
        if ($plan && $studentId > 0 && SubscriptionService::activateFree($studentId, (int) $plan['id'])) {
            flash('success', 'Conta criada e plano gratuito ativado! Bons estudos.');
            $this->redirect('aluno/cursos');
        }

        flash('success', 'Conta criada! Você já está logado.');
        $this->redirect('aluno');
    }

    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['title' => 'Recuperar senha'], 'auth');
    }

    public function forgot(): void
    {
        $email = mb_strtolower(trim((string) input('email')));
        $user = (new UserModel())->findByEmail($email);
        if (!$user) {
            flash('success', 'Se o e-mail existir, enviaremos as instruções.');
            $this->redirect('recuperar-senha');
        }

        $token = bin2hex(random_bytes(32));
        $stmt = db()->prepare('INSERT INTO password_resets (usuario_id, token_hash, expira_em, created_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())');
        $stmt->execute([$user['id'], hash('sha256', $token)]);
        $link = url('redefinir-senha?token=' . $token);
        MailService::send($email, (string) $user['nome'], 'Recuperação de senha', MailService::template('Recuperação de senha', "Recebemos um pedido de recuperação.<br><a href='" . e($link) . "'>Redefinir senha</a><br>Este link expira em 1 hora."));
        flash('success', 'Se o e-mail existir, enviaremos as instruções.');
        $this->redirect('recuperar-senha');
    }

    public function resetForm(): void
    {
        $token = (string) input('token');
        $this->view('auth/reset', ['title' => 'Nova senha', 'token' => $token], 'auth');
    }

    public function reset(): void
    {
        $token = (string) input('token');
        $senha = (string) input('senha');
        if (mb_strlen($senha) < 8) {
            flash('danger', 'A senha deve ter ao menos 8 caracteres.');
            $this->redirect('redefinir-senha?token=' . urlencode($token));
        }
        $stmt = db()->prepare('SELECT pr.* FROM password_resets pr WHERE pr.token_hash = ? AND pr.usado = 0 AND pr.expira_em > NOW() ORDER BY pr.id DESC LIMIT 1');
        $stmt->execute([hash('sha256', $token)]);
        $reset = $stmt->fetch();
        if (!$reset) {
            flash('danger', 'Link inválido ou expirado.');
            $this->redirect('recuperar-senha');
        }
        db()->beginTransaction();
        try {
            db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_BCRYPT), $reset['usuario_id']]);
            db()->prepare('UPDATE password_resets SET usado = 1 WHERE id = ?')->execute([$reset['id']]);
            db()->commit();
        } catch (\Throwable $e) {
            db()->rollBack();
            flash('danger', 'Erro ao redefinir senha.');
            $this->redirect('recuperar-senha');
        }
        logActivity('Senha redefinida', 'autenticacao', ['usuario_id' => $reset['usuario_id']]);
        flash('success', 'Senha alterada. Faça login.');
        $this->redirect('login');
    }

    private function requestedCourse(): ?array
    {
        $courseId = (int) input('curso_id', 0);
        if ($courseId <= 0) {
            return null;
        }
        $course = (new CourseModel())->find($courseId);
        return $course && (string) $course['status'] === 'publicado' ? $course : null;
    }

    private function requestedFreePlan(): ?array
    {
        $planId = (int) input('plano_id', 0);
        if ($planId <= 0) {
            return null;
        }
        $stmt = db()->prepare("SELECT id, nome, tipo, preco, periodo_dias FROM planos WHERE id = ? AND ativo = 1 LIMIT 1");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        if (!$plan || ((string) $plan['tipo'] !== 'gratuito' && ((float) $plan['preco'] > 0 || (string) $plan['tipo'] === 'personalizado'))) {
            return null;
        }
        return $plan;
    }

    private function homeFor(string $role): string
    {
        return match ($role) {
            'proprietario' => 'proprietario',
            'professor' => 'professor',
            'aluno' => 'aluno',
            default => 'admin',
        };
    }
}
