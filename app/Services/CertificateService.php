<?php
declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;

final class CertificateService
{
    public static function issue(int $studentId, int $courseId): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT u.id, u.nome AS aluno, u.email FROM alunos a JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = ?');
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        $stmt = $db->prepare('SELECT * FROM cursos WHERE id = ? LIMIT 1');
        $stmt->execute([$courseId]);
        $course = $stmt->fetch();
        if (!$student || !$course) {
            return ['ok' => false, 'message' => 'Aluno ou curso não encontrado.'];
        }
        if (!$course['certificado']) {
            return ['ok' => false, 'message' => 'Este curso não disponibiliza certificado.'];
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM aulas a JOIN modulos m ON m.id = a.modulo_id WHERE m.curso_id = ? AND a.obrigatoria = 1");
        $stmt->execute([$courseId]);
        $required = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT COUNT(*) FROM progresso_aulas pa JOIN aulas a ON a.id = pa.aula_id JOIN modulos m ON m.id = a.modulo_id WHERE pa.aluno_id = ? AND m.curso_id = ? AND pa.concluida = 1 AND a.obrigatoria = 1');
        $stmt->execute([$studentId, $courseId]);
        $done = (int) $stmt->fetchColumn();
        if ($required === 0 || $done < $required) {
            return ['ok' => false, 'message' => "Conclua todas as aulas obrigatórias ({$done}/{$required}) para receber o certificado."];
        }

        $stmt = $db->prepare('SELECT ra.id FROM resultados_avaliacoes ra JOIN avaliacoes av ON av.id = ra.avaliacao_id WHERE ra.aluno_id = ? AND av.curso_id = ? AND ra.aprovado = 1 LIMIT 1');
        $stmt->execute([$studentId, $courseId]);
        $approvedQuiz = $stmt->fetchColumn();
        $quizStmt = $db->prepare('SELECT COUNT(*) FROM avaliacoes WHERE curso_id = ? AND ativo = 1');
        $quizStmt->execute([$courseId]);
        if ((int) $quizStmt->fetchColumn() > 0 && !$approvedQuiz) {
            return ['ok' => false, 'message' => 'É necessário ser aprovado na avaliação do curso.'];
        }

        $stmt = $db->prepare("SELECT * FROM certificados WHERE aluno_id = ? AND curso_id = ? AND valido = 1 ORDER BY id DESC LIMIT 1");
        $stmt->execute([$studentId, $courseId]);
        $existing = $stmt->fetch();
        if ($existing) {
            return ['ok' => true, 'already' => true, 'certificate' => $existing, 'code' => $existing['codigo']];
        }

        $code = 'WD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
        $institution = (string) setting('instituicao_nome', 'W&D Ensino Online');
        $signer = (string) setting('certificado_assinatura', 'Coordenação Pedagógica');
        $stmt = $db->prepare('INSERT INTO certificados (aluno_id, curso_id, codigo, carga_horaria, nome_aluno_snapshot, nome_curso_snapshot, instituicao_snapshot, assinatura_snapshot, emitido_em, valido) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)');
        $stmt->execute([$studentId, $courseId, $code, $course['carga_horaria'], $student['aluno'], $course['nome'], $institution, $signer]);
        $certId = (int) $db->lastInsertId();

        $file = self::renderPdf($code, (string) $student['aluno'], (string) $course['nome'], (int) $course['carga_horaria'], $institution, $signer);
        $filename = $code . '.pdf';
        $path = STORAGE_PATH . '/certificates/' . $filename;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, $file);
        $db->prepare('UPDATE certificados SET arquivo = ? WHERE id = ?')->execute([$filename, $certId]);

        notify((int) $student['id'], 'Certificado disponível', "Seu certificado do curso {$course['nome']} está disponível.", 'success', 'aluno/certificados');
        MailService::send(
            (string) $student['email'], (string) $student['aluno'], 'Certificado disponível',
            MailService::template('Certificado disponível', "Parabéns! Seu certificado está disponível.<br>Código: <strong>" . e($code) . "</strong><br><a href='" . e(url('aluno/certificados')) . "'>Baixar certificado</a>")
        );
        logActivity('Certificado emitido', 'certificados', ['codigo' => $code]);
        return self::verify($code) + ['ok' => true];
    }

    public static function verify(string $code): array
    {
        $stmt = db()->prepare('SELECT c.*, u.nome AS aluno_nome FROM certificados c JOIN alunos a ON a.id = c.aluno_id JOIN usuarios u ON u.id = a.usuario_id WHERE c.codigo = ? LIMIT 1');
        $stmt->execute([strtoupper(trim($code))]);
        $row = $stmt->fetch();
        if (!$row || !$row['valido']) {
            return ['ok' => false, 'message' => 'Certificado não encontrado ou invalidado.'];
        }
        return ['ok' => true, 'certificate' => $row, 'code' => $row['codigo']];
    }

    public static function download(string $code): ?string
    {
        $result = self::verify($code);
        if (!$result['ok']) {
            return null;
        }
        $file = STORAGE_PATH . '/certificates/' . basename((string) $result['certificate']['arquivo']);
        return is_file($file) ? $file : null;
    }

    public static function renderPdf(string $code, string $student, string $course, int $hours, string $institution, string $signer): string
    {
        $verifyUrl = url('certificado/verificar?codigo=' . urlencode($code));
        $qr = self::qrDataUri($verifyUrl);
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            @page { size: A4 landscape; margin: 0; }
            body { margin:0; font-family: DejaVu Sans, Arial, sans-serif; color:#1f2937; }
            .wrap { border:14px solid #4f46e5; height:100%; box-sizing:border-box; padding:38px 55px; position:relative; }
            .brand { color:#4f46e5; font-size:24px; font-weight:bold; }
            h1 { text-align:center; font-size:34px; margin:20px 0 6px; }
            p { text-align:center; font-size:16px; }
            .name { font-size:25px; font-weight:bold; color:#312e81; }
            .footer { position:absolute; bottom:40px; left:55px; right:55px; display:flex; justify-content:space-between; font-size:12px; }
            .sign { border-top:1px solid #374151; padding-top:6px; min-width:280px; text-align:center; }
            img.qr { width:88px; height:88px; }
        </style></head><body><div class="wrap">
            <div class="brand">' . e($institution) . '</div>
            <div style="text-align:right;margin-top:-24px;font-size:12px">CERTIFICADO DIGITAL</div>
            <h1>Certificado de Conclusão</h1>
            <p>Certificamos que</p>
            <p class="name">' . e($student) . '</p>
            <p>concluiu com aproveitamento o curso</p>
            <p class="name">' . e($course) . '</p>
            <p>com carga horária de ' . (int) $hours . ' horas, em ' . e(date('d/m/Y')) . '.</p>
            <div class="footer">
              <div><div style="font-weight:bold">Código de autenticidade</div>' . e($code) . '<br>' . e($verifyUrl) . '</div>
              <div class="sign">' . e($signer) . '<br>Responsável legal</div>
              ' . ($qr !== '' ? '<img class="qr" src="' . $qr . '" alt="QR Code">' : '') . '
            </div>
        </div></body></html>';

        if (class_exists(Dompdf::class)) {
            $dompdf = new Dompdf(['isRemoteEnabled' => false]);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            return $dompdf->output();
        }

        return self::simplePdf([
            $institution,
            'CERTIFICADO DE CONCLUSAO',
            'Certificamos que ' . $student . ' concluiu o curso ' . $course,
            'Carga horaria: ' . $hours . ' horas - Data: ' . date('d/m/Y'),
            'Codigo: ' . $code,
            'Validacao: ' . $verifyUrl,
            'Responsavel: ' . $signer,
        ]);
    }

    private static function qrDataUri(string $text): string
    {
        $builderClass = 'Endroid\\QrCode\\Builder\\Builder';
        if (!class_exists($builderClass)) {
            return '';
        }
        try {
            if (method_exists($builderClass, 'create')) {
                $qr = $builderClass::create()->data($text)->size(180)->margin(8)->build();
                return method_exists($qr, 'getDataUri')
                    ? $qr->getDataUri()
                    : 'data:image/png;base64,' . base64_encode($qr->getString());
            }

            $writerClass = extension_loaded('gd')
                ? 'Endroid\\QrCode\\Writer\\PngWriter'
                : 'Endroid\\QrCode\\Writer\\SvgWriter';
            $writer = new $writerClass();
            $builder = new $builderClass(
                writer: $writer,
                data: $text,
                size: 180,
                margin: 8
            );
            return $builder->build()->getDataUri();
        } catch (\Throwable) {
            return '';
        }
    }

    /** Gerador PDF mínimo usado quando Dompdf não está instalado. */
    private static function simplePdf(array $lines): string
    {
        $content = "BT /F1 20 Tf 50 500 Td 26 TL\n";
        foreach ($lines as $i => $line) {
            if ($i === 1) {
                $content .= "/F1 26 Tf\n";
            }
            $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $line) ?: $line;
            $encoded = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
            $content .= '(' . $encoded . ") Tj T*\n";
        }
        $content .= "ET";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => '<< /Length ' . strlen($content) . ' >>' . "\nstream\n" . $content . "\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref\n0 ' . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        return $pdf;
    }
}
