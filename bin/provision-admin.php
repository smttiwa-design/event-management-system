<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';

$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Usage: php bin/provision-admin.php admin@example.com\n");
    exit(1);
}

$secret = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
$statement = db()->prepare("UPDATE users SET email = ?, password = ? WHERE roll_number = 'ADMIN001' AND role = 'admin' AND password = '!unprovisioned!'");
$statement->execute([strtolower($email), password_hash($secret, PASSWORD_DEFAULT)]);
if ($statement->rowCount() !== 1) {
    fwrite(STDERR, "No unprovisioned administrator found. Existing credentials were not changed.\n");
    exit(1);
}
fwrite(STDOUT, "Administrator ID: ADMIN001\nInitial password: {$secret}\nSave it privately; this value is shown only once.\n");
