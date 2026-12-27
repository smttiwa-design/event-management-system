<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('registrations');
$eventId = filter_input(INPUT_GET,'event_id',FILTER_VALIDATE_INT) ?: 0;
$statement = db()->prepare("SELECT r.*,u.name,u.college,e.title FROM event_registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE (?=0 OR e.id=?) AND r.interest_status='registered' ORDER BY r.created_at DESC");
$statement->execute([$eventId,$eventId]);
$items=$statement->fetchAll();
$photoVersions = can_manage('users') ? profile_photo_versions(array_column($items, 'user_id')) : [];
if (($_GET['export'] ?? '') === 'csv') {
    require_permission('reports');
    csv_download('attendees.csv',['UID','Name','College','Event','Checked in'],array_map(fn($r)=>[account_uid((int)$r['user_id']),$r['attendee_name'] ?: $r['name'],$r['college'],$r['title'],$r['checked_in_at']],$items));
}
$events=db()->query('SELECT id,title FROM events ORDER BY starts_at DESC')->fetchAll();
$pageTitle='Registrations';
render_header($pageTitle);
?>
<section class="dashboard-head container"><div><span class="eyebrow">Attendees</span><h1>Registrations</h1><p><?= count($items) ?> confirmed places</p></div><?php if (can_manage('reports')): ?><a class="button button-ghost" href="?event_id=<?= $eventId ?>&amp;export=csv">Export CSV</a><?php endif; ?></section>
<section class="container section-tight"><form class="toolbar" method="get"><label class="sort-box">Event<select name="event_id"><option value="0">All events</option><?php foreach($events as $event): ?><option value="<?= (int)$event['id'] ?>" <?= $eventId===(int)$event['id']?'selected':'' ?>><?= e($event['title']) ?></option><?php endforeach; ?></select></label><button class="button button-small">Apply</button></form><div class="table-wrap"><table><thead><tr><th>Attendee / UID</th><th>Event</th><th>Entry</th><th>Pass</th></tr></thead><tbody>
<?php foreach($items as $item): ?><tr><td><div class="person-cell"><?= render_account_avatar((int)$item['user_id'], $item['attendee_name'] ?: $item['name'], $photoVersions[(int)$item['user_id']] ?? null) ?><div><strong><?= e($item['attendee_name'] ?: $item['name']) ?></strong><small>UID: <?= e(account_uid((int)$item['user_id'])) ?></small></div></div></td><td><?= e($item['title']) ?></td><td><span class="status <?= $item['checked_in_at']?'status-registered':'status-upcoming' ?>"><?= $item['checked_in_at']?'Checked in':'Not arrived' ?></span></td><td><?php if (can_manage('users')): ?><a class="table-action" href="<?= e(url('event-pass.php?id='.$item['id'])) ?>">View pass →</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$items): ?><tr><td colspan="4" class="table-empty">No registrations yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php render_footer(); ?>
