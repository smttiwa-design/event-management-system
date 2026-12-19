<?php
declare(strict_types=1);

// Serves event cover images stored in the database. Keeping images in TiDB
// means uploads survive Vercel's read-only, ephemeral function filesystem.

require_once __DIR__ . '/includes/bootstrap.php';

$name = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
if (!preg_match('/^[a-f0-9]{32}$/', $name)) {
    http_response_code(404);
    exit('Image not found');
}

$statement = db()->prepare("SELECT i.mime, i.data FROM event_images i WHERE i.name = ?
    AND EXISTS (SELECT 1 FROM events e WHERE e.image_path = ? AND (e.status IN ('published', 'completed') OR ? = 'admin')) LIMIT 1");
$statement->execute([$name, 'db:' . $name, user()['role'] ?? 'guest']);
$image = $statement->fetch();

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!$image || !in_array($image['mime'], $allowed, true)) {
    http_response_code(404);
    exit('Image not found');
}

header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . strlen($image['data']));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $image['data'];
