<?php
declare(strict_types=1);

// Serves a profile photo from the database to the signed-in owner and to
// admins, who use it to verify attendees at events. Other attendees cannot
// view each other's photos.

require_once __DIR__ . '/includes/bootstrap.php';

$userId = filter_input(INPUT_GET, 'u', FILTER_VALIDATE_INT) ?: 0;
$viewer = logged_in() ? user() : null;
$isAdmin = $viewer !== null && ($viewer['role'] ?? '') === 'admin';
if ($viewer === null || $userId < 1 || ($userId !== (int)$viewer['id'] && !$isAdmin)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Image not found');
}

try {
    $statement = db()->prepare('SELECT mime, data FROM profile_photos WHERE user_id = ? LIMIT 1');
    $statement->execute([$userId]);
    $photo = $statement->fetch();
} catch (PDOException $exception) {
    $photo = false;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!$photo || !in_array($photo['mime'], $allowed, true) || $photo['data'] === '') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Image not found');
}

header('Content-Type: ' . $photo['mime']);
header('Content-Length: ' . strlen($photo['data']));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $photo['data'];
