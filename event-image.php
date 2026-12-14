<?php
declare(strict_types=1);

// Serves event cover images stored in the database. Keeping images in TiDB
// means uploads survive Vercel's read-only, ephemeral function filesystem.

require_once __DIR__ . '/config.php';

$name = (string)($_GET['name'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $name)) {
    http_response_code(404);
    exit('Image not found');
}

$statement = db()->prepare('SELECT mime, data FROM event_images WHERE name = ? LIMIT 1');
$statement->execute([$name]);
$image = $statement->fetch();

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!$image || !in_array($image['mime'], $allowed, true)) {
    http_response_code(404);
    exit('Image not found');
}

header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . strlen($image['data']));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo $image['data'];
