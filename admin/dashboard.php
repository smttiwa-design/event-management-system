<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('overview');

$stats = [
    'events' => (int)db()->query('SELECT COUNT(*) FROM events')->fetchColumn(),
    'users' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
    'registrations' => (int)db()->query("SELECT COUNT(*) FROM event_registrations WHERE interest_status = 'registered'")->fetchColumn(),
    'feedback' => (int)db()->query('SELECT COUNT(*) FROM feedback')->fetchColumn(),
];
$events = db()->query("SELECT e.id, e.title, e.starts_at, e.ends_at, e.status, COUNT(CASE WHEN r.interest_status = 'registered' THEN 1 END) registered_count FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id GROUP BY e.id ORDER BY e.created_at DESC LIMIT 5")->fetchAll();
$attended=(int)db()->query("SELECT COUNT(*) FROM event_registrations WHERE interest_status='registered' AND checked_in_at IS NOT NULL")->fetchColumn();
$pageTitle='Overview'; render_header($pageTitle);
?>
<section class="dashboard-head container"><div><span class="eyebrow"><?= e(strtoupper(ACCOUNT_ROLES[user()['role']])) ?> OVERVIEW</span><h1><?= e(user()['name']) ?></h1></div><?php if (can_manage('events')): ?><a class="button" href="<?= e(url('admin/event-form.php')) ?>">+ Create event</a><?php endif; ?></section>
<section class="stats-grid stats-grid-four container"><article><span>Events <i>▦</i></span><strong><?= $stats['events'] ?></strong></article><article><span>Users <i>♧</i></span><strong><?= $stats['users'] ?></strong></article><article><span>Registrations <i>▤</i></span><strong><?= $stats['registrations'] ?></strong></article><article><span>Checked in <i>✓</i></span><strong><?= $attended ?></strong></article></section>
<section class="section container"><div class="quick-actions"><a href="<?= e(url('admin/check-in.php')) ?>"><span class="quick-icon">⌁</span><span><strong>Event check-in</strong><small>Scan a pass at the entrance</small></span><b>↗</b></a><?php if (can_manage('reports')): ?><a href="<?= e(url('admin/reports.php')) ?>"><span class="quick-icon">▥</span><span><strong>Event reports</strong><small>Attendance and feedback</small></span><b>↗</b></a><?php endif; ?></div></section>
<?php if (can_manage('events')): ?><section class="section container"><div class="section-heading"><h2>Recent events</h2><a class="text-link" href="<?= e(url('admin/events.php')) ?>">Manage events →</a></div><div class="table-wrap"><table><thead><tr><th>Event</th><th>Date</th><th>Registered</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($events as $event): $liveState=event_live_state($event); ?><tr><td><strong><?= e($event['title']) ?></strong><small>EV<?= str_pad((string)$event['id'],4,'0',STR_PAD_LEFT) ?></small></td><td><?= date('d M Y',strtotime($event['starts_at'])) ?></td><td><?= (int)$event['registered_count'] ?></td><td><span class="<?= e(status_class($liveState)) ?>" data-live-status data-start="<?= e(event_iso($event['starts_at'])) ?>" data-end="<?= e(event_iso($event['ends_at'])) ?>"><?= e(status_label($liveState)) ?></span></td><td><a class="table-action" href="<?= e(url('admin/event-view.php?id='.$event['id'])) ?>">Manage ↗</a></td></tr><?php endforeach; ?><?php if(!$events): ?><tr><td colspan="5" class="table-empty">Create your first event to get started.</td></tr><?php endif; ?>
</tbody></table></div></section><?php endif; ?>
<?php render_footer(); ?>
