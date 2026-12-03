<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AssessmentController;
use App\Controllers\AuthController;
use App\Controllers\CertificateController;
use App\Controllers\CommentController;
use App\Controllers\CourseController;
use App\Controllers\EnrollmentController;
use App\Controllers\FinanceController;
use App\Controllers\LicenseController;
use App\Controllers\NotificationController;
use App\Controllers\PublicController;
use App\Controllers\ReportController;
use App\Controllers\StudentController;
use App\Controllers\TeacherController;

/** @var App\Core\Router $router */
/** @var string $securityMiddleware */
/** @var string $licenseMiddleware */
/** @var string $auth */

$public = [$securityMiddleware, $licenseMiddleware];
$logged = [$securityMiddleware, $licenseMiddleware, $auth];
$adminMw = [$securityMiddleware, $licenseMiddleware, $auth, new App\Middleware\RoleMiddleware(['administrador', 'gerente'])];
$financeMw = [$securityMiddleware, $licenseMiddleware, $auth, new App\Middleware\RoleMiddleware(['administrador', 'gerente', 'financeiro'])];
$ownerMw = [$securityMiddleware, $licenseMiddleware, $auth, new App\Middleware\RoleMiddleware('proprietario')];
$professorMw = [$securityMiddleware, $licenseMiddleware, $auth, new App\Middleware\RoleMiddleware(['professor', 'administrador', 'gerente'])];
$alunoMw = [$securityMiddleware, $licenseMiddleware, $auth, new App\Middleware\RoleMiddleware('aluno')];

/* ---------------- Site público ---------------- */
$router->get('/', [PublicController::class, 'home'], $public);
$router->get('/buscar', [PublicController::class, 'busca'], $public);
$router->get('/curso/{slug}', [PublicController::class, 'curso'], $public);
$router->get('/categoria/{slug}', [PublicController::class, 'categoria'], $public);
$router->get('/p/{slug}', [PublicController::class, 'pagina'], $public);
$router->post('/contato', [PublicController::class, 'contato'], $public);
$router->get('/certificado/verificar', [CertificateController::class, 'verify'], $public);
$router->get('/certificado/download/{codigo}', [CertificateController::class, 'download'], $public);

/* ---------------- Autenticação ---------------- */
$router->get('/login', [AuthController::class, 'loginForm'], [$securityMiddleware]);
$router->post('/login', [AuthController::class, 'login'], [$securityMiddleware]);
$router->get('/logout', [AuthController::class, 'logout'], [$securityMiddleware]);
$router->get('/registrar', [AuthController::class, 'registerForm'], [$securityMiddleware]);
$router->post('/registrar', [AuthController::class, 'register'], [$securityMiddleware]);
$router->get('/recuperar-senha', [AuthController::class, 'forgotForm'], [$securityMiddleware]);
$router->post('/recuperar-senha', [AuthController::class, 'forgot'], [$securityMiddleware]);
$router->get('/redefinir-senha', [AuthController::class, 'resetForm'], [$securityMiddleware]);
$router->post('/redefinir-senha', [AuthController::class, 'reset'], [$securityMiddleware]);

/* ---------------- Carrinho, checkout e webhooks ---------------- */
$router->get('/carrinho', [FinanceController::class, 'cart'], $public);
$router->post('/carrinho/adicionar/{id}', [FinanceController::class, 'addToCart'], $logged);
$router->post('/carrinho/adicionar/{id}/{slug}', [FinanceController::class, 'addToCart'], $logged);
$router->post('/carrinho/adicionar-plano/{id}', [FinanceController::class, 'addPlanToCart'], $logged);
$router->post('/carrinho/remover/{key}', [FinanceController::class, 'removeFromCart'], $logged);
$router->get('/checkout', [FinanceController::class, 'checkoutForm'], $logged);
$router->post('/checkout', [FinanceController::class, 'checkout'], $alunoMw);
$router->get('/pedido/{id}', [FinanceController::class, 'order'], $logged);
$router->post('/webhooks/pagamentos/{gateway}', [FinanceController::class, 'webhook'], [$securityMiddleware]);

/* ---------------- Admin: dashboard e configurações ---------------- */
$router->get('/admin', [AdminController::class, 'dashboard'], $adminMw);
$router->get('/admin/configuracoes', [AdminController::class, 'settings'], $adminMw);
$router->post('/admin/configuracoes', [AdminController::class, 'settingsSave'], $adminMw);
$router->get('/admin/identidade', [AdminController::class, 'appearance'], $adminMw);
$router->post('/admin/identidade', [AdminController::class, 'appearanceSave'], $adminMw);
$router->get('/admin/logs', [AdminController::class, 'logs'], $adminMw);
$router->get('/admin/backup', [AdminController::class, 'backupIndex'], $adminMw);
$router->post('/admin/backup/gerar', [AdminController::class, 'backup'], $adminMw);
$router->get('/admin/backup/download/{file}', [AdminController::class, 'backupDownload'], $adminMw);
$router->get('/admin/permissoes/{id}', [AdminController::class, 'permissionsForm'], $adminMw);
$router->post('/admin/permissoes/{id}', [AdminController::class, 'permissionsSave'], $adminMw);

/* ---------------- Admin: professores responsáveis ---------------- */
$router->get('/admin/professores', [AdminController::class, 'teachers'], $adminMw);
$router->get('/admin/professores/criar', [AdminController::class, 'teacherCreate'], $adminMw);
$router->post('/admin/professores', [AdminController::class, 'teacherStore'], $adminMw);
$router->get('/admin/professores/{id}/editar', [AdminController::class, 'teacherEdit'], $adminMw);
$router->post('/admin/professores/{id}', [AdminController::class, 'teacherUpdate'], $adminMw);
$router->post('/admin/professores/{id}/excluir', [AdminController::class, 'teacherDelete'], $adminMw);

/* ---------------- Admin: cursos, módulos e aulas ---------------- */
$router->get('/admin/cursos', [CourseController::class, 'index'], $adminMw);
$router->get('/admin/cursos/criar', [CourseController::class, 'create'], $adminMw);
$router->post('/admin/cursos', [CourseController::class, 'store'], $adminMw);
$router->get('/admin/cursos/{id}/editar', [CourseController::class, 'edit'], $adminMw);
$router->post('/admin/cursos/{id}', [CourseController::class, 'update'], $adminMw);
$router->post('/admin/cursos/{id}/excluir', [CourseController::class, 'delete'], $adminMw);
$router->post('/admin/cursos/{id}/duplicar', [CourseController::class, 'duplicate'], $adminMw);
$router->post('/admin/cursos/{id}/publicar', [CourseController::class, 'publish'], $adminMw);
$router->get('/admin/cursos/{id}/estrutura', [CourseController::class, 'structure'], $adminMw);
$router->post('/admin/cursos/{id}/modulos', [CourseController::class, 'moduleStore'], $adminMw);
$router->post('/admin/cursos/{id}/modulos/{mid}', [CourseController::class, 'moduleUpdate'], $adminMw);
$router->post('/admin/cursos/{id}/modulos/{mid}/excluir', [CourseController::class, 'moduleDelete'], $adminMw);
$router->post('/admin/cursos/{id}/modulos/{mid}/aulas', [CourseController::class, 'lessonStore'], $adminMw);
$router->post('/admin/cursos/{id}/aulas/{lid}', [CourseController::class, 'lessonUpdate'], $adminMw);
$router->post('/admin/cursos/{id}/aulas/{lid}/excluir', [CourseController::class, 'lessonDelete'], $adminMw);
$router->post('/admin/cursos/{id}/aulas/{lid}/materiais', [CourseController::class, 'materialStore'], $adminMw);
$router->post('/admin/cursos/{id}/materiais/{mid}/excluir', [CourseController::class, 'materialDelete'], $adminMw);
$router->post('/admin/ordenar/{type}', [CourseController::class, 'reorder'], $adminMw);

/* ---------------- Admin: matrículas ---------------- */
$router->get('/admin/matriculas', [EnrollmentController::class, 'adminIndex'], $adminMw);
$router->post('/admin/matriculas', [EnrollmentController::class, 'create'], $adminMw);
$router->post('/admin/matriculas/lote', [EnrollmentController::class, 'batch'], $adminMw);
$router->post('/admin/matriculas/{id}/status', [EnrollmentController::class, 'status'], $adminMw);
$router->get('/admin/matriculas/aluno/{id}', [EnrollmentController::class, 'history'], $adminMw);

/* ---------------- Admin: financeiro ---------------- */
$router->get('/admin/pedidos', [FinanceController::class, 'adminOrders'], $financeMw);
$router->get('/admin/pagamentos', [FinanceController::class, 'adminPayments'], $financeMw);
$router->post('/admin/pagamentos/{id}/aprovar', [FinanceController::class, 'approve'], $financeMw);
$router->post('/admin/pagamentos/{id}/recusar', [FinanceController::class, 'refuse'], $financeMw);
$router->post('/admin/pagamentos/{id}/reembolsar', [FinanceController::class, 'refund'], $financeMw);
$router->get('/admin/assinaturas', [FinanceController::class, 'adminSubscriptions'], $financeMw);
$router->post('/admin/assinaturas/{id}/status', [FinanceController::class, 'subscriptionStatus'], $financeMw);
$router->get('/admin/comissoes', [FinanceController::class, 'adminCommissions'], $financeMw);
$router->post('/admin/comissoes/{id}/pagar', [FinanceController::class, 'payCommission'], $financeMw);

/* ---------------- Admin: avaliações e certificados ---------------- */
$router->get('/admin/avaliacoes', [AssessmentController::class, 'adminIndex'], $adminMw);
$router->get('/admin/avaliacoes/criar', [AssessmentController::class, 'adminForm'], $adminMw);
$router->post('/admin/avaliacoes', [AssessmentController::class, 'adminStore'], $adminMw);
$router->get('/admin/avaliacoes/{id}/editar', [AssessmentController::class, 'adminForm'], $adminMw);
$router->post('/admin/avaliacoes/{id}', [AssessmentController::class, 'adminUpdate'], $adminMw);
$router->post('/admin/avaliacoes/{id}/excluir', [AssessmentController::class, 'adminDelete'], $adminMw);
$router->post('/admin/avaliacoes/{id}/questoes', [AssessmentController::class, 'questionStore'], $adminMw);
$router->post('/admin/avaliacoes/{id}/questoes/{qid}/excluir', [AssessmentController::class, 'questionDelete'], $adminMw);
$router->get('/admin/avaliacoes/resultados', [AssessmentController::class, 'adminResults'], $adminMw);
$router->get('/admin/certificados', [CertificateController::class, 'adminIndex'], $adminMw);
$router->post('/admin/certificados/{id}/invalidar', [CertificateController::class, 'invalidate'], $adminMw);
$router->get('/admin/comentarios', [CommentController::class, 'adminIndex'], $adminMw);
$router->post('/admin/comentarios/{type}/{id}/moderar', [CommentController::class, 'moderate'], $adminMw);

/* ---------------- Admin: notificações e relatórios ---------------- */
$router->get('/admin/notificacoes', [NotificationController::class, 'index'], $adminMw);
$router->get('/admin/notificacoes/{id}', [NotificationController::class, 'show'], $adminMw);
$router->post('/admin/notificacoes', [NotificationController::class, 'store'], $adminMw);
$router->post('/admin/notificacoes/{id}/ler', [NotificationController::class, 'markAsRead'], $adminMw);
$router->post('/admin/notificacoes/{id}/excluir', [NotificationController::class, 'delete'], $adminMw);
$router->get('/admin/relatorios', [ReportController::class, 'index'], $financeMw);
$router->get('/admin/relatorios/exportar/{format}', [ReportController::class, 'export'], $financeMw);

/* ---------------- Professor ---------------- */
$router->get('/professor', [TeacherController::class, 'dashboard'], $professorMw);
$router->get('/professor/cursos', [CourseController::class, 'index'], $professorMw);
$router->get('/professor/cursos/criar', [CourseController::class, 'create'], $professorMw);
$router->post('/professor/cursos', [CourseController::class, 'store'], $professorMw);
$router->get('/professor/cursos/{id}/editar', [CourseController::class, 'edit'], $professorMw);
$router->post('/professor/cursos/{id}', [CourseController::class, 'update'], $professorMw);
$router->post('/professor/cursos/{id}/excluir', [CourseController::class, 'delete'], $professorMw);
$router->post('/professor/cursos/{id}/duplicar', [CourseController::class, 'duplicate'], $professorMw);
$router->post('/professor/cursos/{id}/publicar', [CourseController::class, 'publish'], $professorMw);
$router->get('/professor/cursos/{id}/estrutura', [CourseController::class, 'structure'], $professorMw);
$router->post('/professor/cursos/{id}/modulos', [CourseController::class, 'moduleStore'], $professorMw);
$router->post('/professor/cursos/{id}/modulos/{mid}', [CourseController::class, 'moduleUpdate'], $professorMw);
$router->post('/professor/cursos/{id}/modulos/{mid}/excluir', [CourseController::class, 'moduleDelete'], $professorMw);
$router->post('/professor/cursos/{id}/modulos/{mid}/aulas', [CourseController::class, 'lessonStore'], $professorMw);
$router->post('/professor/cursos/{id}/aulas/{lid}', [CourseController::class, 'lessonUpdate'], $professorMw);
$router->post('/professor/cursos/{id}/aulas/{lid}/excluir', [CourseController::class, 'lessonDelete'], $professorMw);
$router->post('/professor/cursos/{id}/aulas/{lid}/materiais', [CourseController::class, 'materialStore'], $professorMw);
$router->post('/professor/cursos/{id}/materiais/{mid}/excluir', [CourseController::class, 'materialDelete'], $professorMw);
$router->post('/professor/ordenar/{type}', [CourseController::class, 'reorder'], $professorMw);
$router->get('/professor/alunos', [TeacherController::class, 'students'], $professorMw);
$router->get('/professor/duvidas', [TeacherController::class, 'questions'], $professorMw);
$router->post('/professor/duvidas/{id}/responder', [TeacherController::class, 'answerQuestion'], $professorMw);
$router->get('/professor/avaliacoes', [TeacherController::class, 'reviews'], $professorMw);
$router->post('/professor/comentarios/{id}/moderar', [TeacherController::class, 'moderateComment'], $professorMw);
$router->get('/professor/relatorios', [TeacherController::class, 'reports'], $professorMw);
$router->get('/professor/comissoes', [TeacherController::class, 'commissions'], $professorMw);
$router->get('/professor/perfil', [TeacherController::class, 'profile'], $professorMw);
$router->post('/professor/perfil', [TeacherController::class, 'profileSave'], $professorMw);

/* ---------------- Aluno ---------------- */
$router->get('/aluno', [StudentController::class, 'dashboard'], $alunoMw);
$router->get('/aluno/cursos', [StudentController::class, 'courses'], $alunoMw);
$router->post('/aluno/matricular/{id}', [StudentController::class, 'enrollFree'], $alunoMw);
$router->get('/aluno/aula/{id}', [StudentController::class, 'lesson'], $alunoMw);
$router->post('/aluno/progresso', [StudentController::class, 'saveProgress'], $alunoMw);
$router->post('/aluno/anotacoes', [StudentController::class, 'noteStore'], $alunoMw);
$router->post('/aluno/anotacoes/{id}/excluir', [StudentController::class, 'noteDelete'], $alunoMw);
$router->post('/aluno/favoritos', [StudentController::class, 'favorite'], $alunoMw);
$router->post('/aluno/desejos', [StudentController::class, 'wishlist'], $alunoMw);
$router->get('/aluno/listas', [StudentController::class, 'lists'], $alunoMw);
$router->get('/aluno/avaliacoes', [AssessmentController::class, 'studentList'], $alunoMw);
$router->get('/aluno/avaliacoes/{id}/fazer', [AssessmentController::class, 'take'], $alunoMw);
$router->post('/aluno/avaliacoes/{id}/responder', [AssessmentController::class, 'submit'], $alunoMw);
$router->post('/aluno/avaliar', [StudentController::class, 'reviewStore'], $alunoMw);
$router->post('/aluno/comentarios', [StudentController::class, 'commentStore'], $alunoMw);
$router->post('/aluno/duvidas', [StudentController::class, 'questionStore'], $alunoMw);
$router->get('/aluno/certificados', [StudentController::class, 'certificates'], $alunoMw);
$router->post('/aluno/certificados/{id}/emitir', [StudentController::class, 'issueCertificate'], $alunoMw);
$router->get('/aluno/certificados/{codigo}/download', [StudentController::class, 'downloadCertificate'], $alunoMw);
$router->get('/aluno/financeiro', [StudentController::class, 'finance'], $alunoMw);
$router->get('/aluno/notificacoes', [StudentController::class, 'notifications'], $alunoMw);
$router->post('/aluno/notificacoes/{id}/ler', [StudentController::class, 'markNotification'], $logged);
$router->get('/aluno/perfil', [StudentController::class, 'profile'], $alunoMw);
$router->post('/aluno/perfil', [StudentController::class, 'profileSave'], $alunoMw);
$router->post('/aluno/senha', [StudentController::class, 'passwordSave'], $alunoMw);

/* ---------------- Proprietário do sistema ---------------- */
$router->get('/proprietario', [LicenseController::class, 'dashboard'], $ownerMw);
$router->get('/proprietario/licencas', [LicenseController::class, 'dashboard'], $ownerMw);
$router->post('/proprietario/licencas/ativar', [LicenseController::class, 'activate'], $ownerMw);
$router->post('/proprietario/licencas/ilimitado', [LicenseController::class, 'unlimited'], $ownerMw);
$router->post('/proprietario/licencas/suspender', [LicenseController::class, 'suspend'], $ownerMw);
$router->post('/proprietario/licencas/reativar', [LicenseController::class, 'reactivate'], $ownerMw);
$router->post('/proprietario/licencas/dados', [LicenseController::class, 'saveData'], $ownerMw);

/* ---------------- CRUD genérico administrativo (deve vir por último) ---------------- */
$router->get('/admin/{entity}', [AdminController::class, 'genericIndex'], $adminMw);
$router->get('/admin/{entity}/criar', [AdminController::class, 'genericCreate'], $adminMw);
$router->post('/admin/{entity}', [AdminController::class, 'genericStore'], $adminMw);
$router->get('/admin/{entity}/{id}/editar', [AdminController::class, 'genericEdit'], $adminMw);
$router->post('/admin/{entity}/{id}', [AdminController::class, 'genericUpdate'], $adminMw);
$router->post('/admin/{entity}/{id}/excluir', [AdminController::class, 'genericDelete'], $adminMw);
