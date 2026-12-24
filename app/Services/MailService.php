<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class MailService
{
    public function sendAlert(string $subject, string $body): bool
    {
        if (!Config::bool('MAIL_ENABLED', false)) {
            return false;
        }

        $to = (string) Config::get('MAIL_ALERT_TO', '');
        $from = (string) Config::get('MAIL_FROM', 'fleettrack@localhost');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAIL_ALERT_TO and MAIL_FROM must be valid email addresses.');
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string) Config::get('SMTP_HOST', '127.0.0.1');
            $mail->Port = (int) Config::get('SMTP_PORT', 1025);
            $mail->SMTPAuth = Config::bool('SMTP_AUTH', false);
            if ($mail->SMTPAuth) {
                $mail->Username = (string) Config::get('SMTP_USERNAME', '');
                $mail->Password = (string) Config::get('SMTP_PASSWORD', '');
            }
            $mail->SMTPSecure = (string) Config::get('SMTP_ENCRYPTION', '');
            if ($mail->SMTPSecure === '') {
                $mail->SMTPSecure = '';
            }
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($from, (string) Config::get('APP_NAME', 'FleetTrack'));
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->isHTML(false);
            return $mail->send();
        } catch (Throwable $e) {
            error_log('FleetTrack alert email failed: ' . $e->getMessage());
            return false;
        }
    }
}


