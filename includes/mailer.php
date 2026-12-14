<?php
declare(strict_types=1);

// Shared SMTP delivery for password-reset codes and registration confirmations.
// Returns true when the SMTP server accepted the message, false otherwise.
function send_system_mail(string $recipient, string $subject, string $body): bool
{
    if (getenv('MAIL_ENABLED') !== '1' || !getenv('MAIL_FROM')) {
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = getenv('SMTP_HOST') ?: 'localhost';
        $mail->Port = (int)(getenv('SMTP_PORT') ?: 587);
        $mail->SMTPAuth = (bool)getenv('SMTP_USER');
        $mail->Username = getenv('SMTP_USER') ?: '';
        $mail->Password = getenv('SMTP_PASS') ?: '';
        $secure = getenv('SMTP_SECURE') ?: '';
        if ($secure === 'ssl' || $secure === 'tls') {
            $mail->SMTPSecure = $secure;
        }
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(getenv('MAIL_FROM'), 'Event Management System');
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
        return true;
    } catch (Throwable $exception) {
        error_log('Email delivery failed: ' . $exception->getMessage());
        return false;
    }
}
