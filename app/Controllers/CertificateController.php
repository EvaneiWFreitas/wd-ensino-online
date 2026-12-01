<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\CertificateService;

final class CertificateController extends Controller
{
    public function adminIndex(): void
    {
        $rows = db()->query('SELECT ce.*, c.nome AS curso, u.nome AS aluno FROM certificados ce JOIN cursos c ON c.id = ce.curso_id JOIN alunos a ON a.id = ce.aluno_id JOIN usuarios u ON u.id = a.usuario_id ORDER BY ce.id DESC')->fetchAll();
        $this->view('admin/certificates', ['title' => 'Certificados', 'certificados' => $rows], 'dashboard');
    }

    public function invalidate(array $params): void
    {
        db()->prepare('UPDATE certificados SET valido = 0 WHERE id = ?')->execute([$params['id']]);
        logActivity('Certificado invalidado', 'certificados', ['id' => $params['id']]);
        flash('success', 'Certificado invalidado.');
        redirect('admin/certificados');
    }

    public function verify(): void
    {
        $code = trim((string) input('codigo', ''));
        $result = $code !== '' ? CertificateService::verify($code) : ['ok' => false, 'message' => ''];
        $this->view('public/verify-certificate', ['title' => 'Verificar certificado', 'code' => $code, 'result' => $result], 'public');
    }

    public function download(array $params): void
    {
        $file = CertificateService::download((string) $params['codigo']);
        if (!$file) {
            http_response_code(404);
            echo 'Certificado não encontrado.';
            return;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}
