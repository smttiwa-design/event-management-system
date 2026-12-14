<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$response = ['feedback_url' => null, 'event_title' => null];
if (!logged_in() || user()['role'] !== 'user') {
    echo json_encode($response, JSON_UNESCAPED_SLASHES);
    exit;
}

$now = date('Y-m-d H:i:s');
$statement = db()->prepare(
    "SELECT e.id, e.title
     FROM event_registrations r
     JOIN events e ON e.id = r.event_id
     LEFT JOIN feedback f ON f.event_id = e.id AND f.user_id = r.user_id
     WHERE r.user_id = ?
       AND r.interest_status = 'registered'
       AND f.id IS NULL
       AND (e.status = 'completed' OR e.ends_at <= ?)
     ORDER BY e.ends_at DESC
     LIMIT 1"
);
$statement->execute([user()['id'], $now]);
$event = $statement->fetch();

if ($event) {
    $response['feedback_url'] = url('feedback.php?event_id=' . $event['id'] . '&completed=1');
    $response['event_title'] = $event['title'];
}

echo json_encode($response, JSON_UNESCAPED_SLASHES);
