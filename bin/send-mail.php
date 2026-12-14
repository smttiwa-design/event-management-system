<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config.php';
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../includes/mailer.php';
if (getenv('MAIL_ENABLED') !== '1') exit("Email is disabled. Configure SMTP and MAIL_ENABLED first.\n");
foreach (['SMTP_HOST', 'MAIL_FROM'] as $key) {
    if (!getenv($key)) exit("Missing setting: {$key}\n");
}
$pdo = db();
// One worker per database: prevents concurrent sends without holding a transaction over SMTP.
if (!$pdo->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':ems-mail'), 0)")->fetchColumn()) exit("A mail worker is already running.\n");
try {
    // Retire confirmations for cancelled/replaced passes before attempting delivery.
    $pdo->exec("UPDATE email_outbox m LEFT JOIN event_registrations r ON r.id=m.registration_id
        SET m.status='skipped' WHERE m.status='pending'
        AND (r.id IS NULL OR r.interest_status <> 'registered' OR m.dedupe_key <> CONCAT('registration:',r.pass_code))");
    $items = $pdo->query("SELECT * FROM email_outbox WHERE status='pending' AND attempts < 3 ORDER BY id LIMIT 20")->fetchAll();
    foreach ($items as $item) {
        $pdo->prepare('UPDATE email_outbox SET attempts=attempts+1 WHERE id=?')->execute([$item['id']]);
        if (send_system_mail($item['recipient'], $item['subject'], $item['body'])) {
            $pdo->prepare("UPDATE email_outbox SET status='sent',sent_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$item['id']]);
            echo 'Sent queue item ' . $item['id'] . "\n";
        } else {
            // No credentials or message bodies in output.
            echo 'Delivery failed for queue item ' . $item['id'] . "; check SMTP settings.\n";
        }
    }
} finally {
    $pdo->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':ems-mail'))");
}
