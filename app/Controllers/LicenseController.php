<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\LicenseService;

final class LicenseController extends Controller
{
    public function dashboard(): void
    {
        requireRole('proprietario');
        $license = LicenseService::current() ?? [];
        $status = LicenseService::check();
        $this->view('owner/license', [
            'title' => 'Licenciamento', 'licenca' => $license, 'status' => $status,
            'historico' => LicenseService::history((int) ($license['id'] ?? 0)),
        ], 'dashboard');
    }

    public function activate(): void
    {
        requireRole('proprietario');
        $option = (string) input('periodo', '30');
        $days = $option === 'personalizado' ? max(1, (int) input('dias', 30)) : (int) $option;
        if ($days < 1) {
            flash('danger', 'Informe uma quantidade válida de dias.');
            redirect('proprietario/licencas');
        }
        LicenseService::activate($days, 'ativa');
        flash('success', "Licença ativada por {$days} dias.");
        redirect('proprietario/licencas');
    }

    public function unlimited(): void
    {
        requireRole('proprietario');
        LicenseService::activate(0, 'ativa', 'proprietario', 'ativar_ilimitado');
        flash('success', 'Licença ativada sem vencimento.');
        redirect('proprietario/licencas');
    }

    public function suspend(): void
    {
        requireRole('proprietario');
        LicenseService::suspend();
        flash('warning', 'Licença suspensa.');
        redirect('proprietario/licencas');
    }

    public function reactivate(): void
    {
        requireRole('proprietario');
        $license = LicenseService::current();
        $days = $license && $license['data_vencimento'] && new \DateTime($license['data_vencimento']) < new \DateTime()
            ? 30
            : (int) ($license['dias_contratados'] ?? 30);
        LicenseService::activate($days > 0 ? $days : 30, 'ativa', 'proprietario', 'reativar');
        flash('success', 'Licença reativada.');
        redirect('proprietario/licencas');
    }

    public function saveData(): void
    {
        requireRole('proprietario');
        $data = [
            'instituicao' => trim((string) input('instituicao')),
            'cnpj_cpf' => trim((string) input('cnpj_cpf')),
            'responsavel' => trim((string) input('responsavel')),
            'email_contato' => trim((string) input('email_contato')),
        ];
        if ($data['instituicao'] === '' || $data['responsavel'] === '' || !filter_var($data['email_contato'], FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Preencha instituição, responsável e e-mail válido.');
            redirect('proprietario/licencas');
        }
        $sets = [];
        foreach (array_keys($data) as $key) {
            $sets[] = "{$key} = ?";
        }
        $params = array_values($data);
        $license = LicenseService::current();
        $params[] = $license['id'];
        db()->prepare('UPDATE licencas SET ' . implode(', ', $sets) . ', assinatura_hash = ? WHERE id = ?')->execute([
            ...array_values($data), LicenseService::signature(array_merge($license, $data)), $license['id'],
        ]);
        foreach ($data as $key => $value) {
            setSetting('licenca_' . $key, $value, 'licenciamento');
        }
        logActivity('Dados da licença alterados', 'licenciamento', $data);
        flash('success', 'Dados da licença atualizados.');
        redirect('proprietario/licencas');
    }
}
