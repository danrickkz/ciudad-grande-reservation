<?php
// Sends email over SMTP with PHPMailer, using mail-config.php.
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';
const MAILER = true;

/**
 * Returns true when the SMTP server accepted the message. Failures are logged, never shown to visitors.
 * $images: cid => file path, shown in the HTML as <img src="cid:...">.
 */
function send_mail(string $toEmail, string $toName, string $subject, string $html, string $text, array $images = []): bool
{
    $cfg = require __DIR__ . '/mail-config.php';
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = $cfg['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['username'];
        $mail->Password = $cfg['password'];
        $mail->SMTPSecure = $cfg['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 15;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        $mail->setFrom($cfg['from_email'], $cfg['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = $text;
        foreach ($images as $cid => $path) $mail->addEmbeddedImage($path, $cid);
        $mail->send();
        $GLOBALS['MAIL_LAST_ERROR'] = null;
        return true;
    } catch (MailException $e) {
        error_log('mail to ' . $toEmail . ' failed: ' . $mail->ErrorInfo);
        $GLOBALS['MAIL_LAST_ERROR'] = $mail->ErrorInfo ?: $e->getMessage(); // saved in mail_failures by reservation-mail.php
        return false;
    }
}
