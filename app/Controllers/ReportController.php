<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class ReportController extends Controller
{
    private function filters(): array
    {
        $from = trim((string) input('de', date('Y-m-01')));
        $to = trim((string) input('ate', date('Y-m-d')));
        return [
            'de' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-01'),
            'ate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : date('Y-m-d'),
        ];
    }

    private function data(array $filters): array
    {
        $db = db();
        $params = [$filters['de'] . ' 00:00:00', $filters['ate'] . ' 23:59:59'];
        $queries = [
            'alunos' => ['SELECT COUNT(*) FROM usuarios WHERE perfil_id = (SELECT id FROM perfis WHERE slug = "aluno") AND created_at BETWEEN ? AND ?', $params],
            'matriculas' => ['SELECT COUNT(*) FROM matriculas WHERE created_at BETWEEN ? AND ?', $params],
            'concluidos' => ['SELECT COUNT(*) FROM matriculas WHERE status = "concluida" AND updated_at BETWEEN ? AND ?', $params],
            'receitas' => ['SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE status = "aprovado" AND paid_at BETWEEN ? AND ?', $params],
            'pendentes' => ['SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE status = "pendente" AND created_at BETWEEN ? AND ?', $params],
            'despesas' => ['SELECT COALESCE(SUM(valor),0) FROM despesas WHERE data BETWEEN ? AND ?', [$filters['de'], $filters['ate']]],
            'comissoes' => ['SELECT COALESCE(SUM(valor),0) FROM comissoes WHERE created_at BETWEEN ? AND ?', $params],
            'certificados' => ['SELECT COUNT(*) FROM certificados WHERE emitido_em BETWEEN ? AND ?', $params],
        ];
        $result = [];
        foreach ($queries as $key => [$sql, $bind]) {
            $stmt = $db->prepare($sql);
            $stmt->execute($bind);
            $result[$key] = $stmt->fetchColumn();
        }
        $result['lucro'] = (float) $result['receitas'] - (float) $result['despesas'];

        $stmt = $db->prepare('SELECT c.nome, COUNT(m.id) AS total FROM cursos c LEFT JOIN matriculas m ON m.curso_id = c.id AND m.created_at BETWEEN ? AND ? GROUP BY c.id ORDER BY total DESC LIMIT 15');
        $stmt->execute($params);
        $result['cursos'] = $stmt->fetchAll();
        return $result;
    }

    public function index(): void
    {
        $filters = $this->filters();
        $this->view('admin/reports', [
            'title' => 'Relatórios gerenciais', 'filtros' => $filters, 'dados' => $this->data($filters),
        ], 'dashboard');
    }

    public function export(array $params): void
    {
        $format = (string) ($params['format'] ?? 'pdf');
        $filters = $this->filters();
        $data = $this->data($filters);
        $rows = [];
        foreach ($data as $key => $value) {
            if (!is_array($value)) {
                $rows[] = [ucfirst(str_replace('_', ' ', $key)), is_float($value) ? number_format($value, 2, ',', '.') : $value];
            }
        }
        foreach ($data['cursos'] as $course) {
            $rows[] = ['Curso: ' . $course['nome'], $course['total']];
        }
        $filename = 'relatorio_' . date('Ymd_His');

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
            exit;
        }

        if ($format === 'xls') {
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            echo '<table border="1"><tr><th>Indicador</th><th>Valor</th></tr>';
            foreach ($rows as $row) {
                echo '<tr><td>' . e($row[0]) . '</td><td>' . e($row[1]) . '</td></tr>';
            }
            echo '</table>';
            exit;
        }

        $html = '<h1>Relatório gerencial W&D ERP</h1><p>Período: ' . e($filters['de']) . ' a ' . e($filters['ate']) . '</p><table border="1" cellpadding="6"><tr><th>Indicador</th><th>Valor</th></tr>';
        foreach ($rows as $row) {
            $html .= '<tr><td>' . e($row[0]) . '</td><td>' . e($row[1]) . '</td></tr>';
        }
        $html .= '</table>';
        if (class_exists(\Dompdf\Dompdf::class)) {
            $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
            $pdf->loadHtml($html);
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            $pdf->stream($filename . '.pdf', ['Attachment' => true]);
            exit;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
        echo "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
        exit;
    }
}
