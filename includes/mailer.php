<?php
declare(strict_types=1);

function system_mail_ready(): bool
{
    if (getenv('MAIL_ENABLED') !== '1' || !filter_var(getenv('MAIL_FROM'), FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return (getenv('MAIL_TRANSPORT') ?: 'smtp') === 'brevo'
        ? (bool)getenv('BREVO_API_KEY')
        : (bool)getenv('SMTP_HOST');
}

// Returns true when the configured provider accepts the message.
function send_system_mail(string $recipient, string $subject, string $body): bool
{
    if (!system_mail_ready() || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    try {
        if (getenv('MAIL_TRANSPORT') === 'brevo') {
            $payload = json_encode([
                'sender' => ['email' => getenv('MAIL_FROM'), 'name' => 'Event Management System'],
                'to' => [['email' => $recipient]],
                'subject' => $subject,
                'textContent' => $body,
            ], JSON_THROW_ON_ERROR);
            $handle = curl_init('https://api.brevo.com/v3/smtp/email');
            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'api-key: ' . getenv('BREVO_API_KEY')],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
            ]);
            $response = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            curl_close($handle);
            if ($response === false || $status !== 201) {
                error_log('Transactional email provider rejected delivery (HTTP ' . $status . ').');
                return false;
            }
            return true;
        }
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
