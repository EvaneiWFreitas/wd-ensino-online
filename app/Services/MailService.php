<?php
declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

final class MailService
{
    public static function send(string $to, string $name, string $subject, string $html, string $alt = ''): bool
    {
        $host = (string) setting('mail_host', '');
        $user = (string) setting('mail_user', '');
        $pass = (string) setting('mail_pass', '');
        $port = (int) setting('mail_port', 587);
        $crypto = (string) setting('mail_crypto', 'tls');
        $from = (string) setting('mail_from', 'contato@wdensino.com.br');
        $fromName = (string) setting('mail_from_name', 'W&D Ensino Online');

        if (!class_exists(PHPMailer::class)) {
            logActivity('PHPMailer não instalado; e-mail não enviado', 'email', ['destinatario' => $to, 'assunto' => $subject]);
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = $user !== '';
            $mail->Username = $user;
            $mail->Password = $pass;
            $mail->SMTPSecure = $crypto === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $port;
            $mail->setFrom($from, $fromName);
            $mail->addAddress($to, $name);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $alt !== '' ? $alt : strip_tags($html);
            $mail->send();
            logActivity('E-mail enviado', 'email', ['destinatario' => $to, 'assunto' => $subject]);
            return true;
        } catch (MailException | \Throwable $e) {
            logActivity('Falha ao enviar e-mail', 'email', ['destinatario' => $to, 'erro' => $e->getMessage()]);
            return false;
        }
    }

    public static function template(string $title, string $body): string
    {
        $institution = e((string) setting('instituicao_nome', 'W&D Ensino Online'));
        return "<div style='font-family:Arial,sans-serif;background:#f4f6fb;padding:24px'>
            <div style='max-width:600px;margin:auto;background:#fff;border-radius:12px;padding:28px'>
              <h2 style='color:#4f46e5'>{$institution}</h2>
              <h3>" . e($title) . "</h3><div style='color:#374151;line-height:1.6'>{$body}</div>
              <hr><small style='color:#6b7280'>Mensagem automática — não responda.</small>
            </div></div>";
    }
}
