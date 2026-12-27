<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$pass = pass_record($id);
if (!$pass || (user()['role'] !== 'admin' && (int)$pass['user_id'] !== (int)user()['id'])) {
    http_response_code(404);
    $pageTitle = 'Pass not found';
    render_header($pageTitle);
    echo '<section class="empty-state container"><h1>Pass not found</h1><a class="button" href="' . e(url('dashboard.php')) . '">Dashboard</a></section>';
    render_footer();
    exit;
}
ensure_event_pass($id);
$pass = pass_record($id);
$state = admission_state($pass);
$qr = ($state === 'Valid pass' || ($state === 'Checked in' && $pass['event_status'] === 'published' && strtotime($pass['ends_at']) > time())) ? pass_qr_data($pass['pass_token']) : null;
$ref = db()->prepare('SELECT id FROM booking_history WHERE registration_id=? AND user_id=?');
$ref->execute([$id,$pass['user_id']]);
$bookingNumber = $ref->fetchColumn();
$justBooked = ($_SESSION['new_ticket'] ?? null) === $id;
if ($justBooked) unset($_SESSION['new_ticket']);
$pageTitle = 'Event pass';
render_header($pageTitle);
?>
<section class="page-head container no-print"><span class="eyebrow">Your booking</span><h1>Event pass</h1><p>Print this pass or show it at the entrance.</p></section>
<section class="pass-layout container section-tight">
    <article class="event-pass<?= $justBooked ? ' ticket-arrival' : '' ?>">
        <div class="pass-brand"><span class="brand-mark">E</span><strong>Event Management System</strong><span><?= $bookingNumber ? 'Booking #'.(int)$bookingNumber : 'ADMISSION' ?></span></div>
        <div class="pass-main"><span class="eyebrow"><?= e($pass['category']) ?> / EV<?= str_pad((string)$pass['event_id'], 4, '0', STR_PAD_LEFT) ?></span><h2><?= e($pass['title']) ?></h2>
            <div class="pass-attendee"><small>ATTENDEE</small><h3><?= e($pass['attendee_name'] ?: $pass['name']) ?></h3><p>UID: <?= e(account_uid((int)$pass['user_id'])) ?></p></div>
            <dl class="pass-details"><div><dt>Date & time</dt><dd><?= date('d M Y · g:i A', strtotime($pass['starts_at'])) ?><small>Ends <?= date('d M Y · g:i A', strtotime($pass['ends_at'])) ?></small></dd></div><div><dt>Venue</dt><dd><?= e($pass['venue']) ?></dd></div></dl>
        </div>
        <div class="pass-bottom"><div class="pass-qr"><?php if ($qr): ?><img id="pass-qr" src="<?= e($qr) ?>" width="210" height="210" alt="QR code for event entry"><?php else: ?><strong><?= e($state) ?></strong><?php endif; ?></div><div><span class="status <?= $state === 'Valid pass' ? 'status-registered' : 'status-completed' ?>"><?= e($state) ?></span><h3>Scan at the entrance</h3><p>One pass. One entry.</p><small>PASS CODE</small><strong class="pass-code"><?= e($pass['pass_code'] ?: 'REVOKED') ?></strong></div></div>
    </article>
    <aside class="pass-tools no-print"><h2>Your ticket</h2><?php if (user()['role']==='user'): ?><a class="button button-full" href="<?= e(url('booking-history.php')) ?>">Booking History</a><?php endif; ?><?php if ($qr): ?><button class="button button-ghost button-full" type="button" data-replay-qr hidden>Replay QR animation</button><?php endif; ?><button class="button button-full" type="button" data-print>Print / Save PDF</button><a class="button button-ghost button-full" href="<?= e(url('event-detail.php?id=' . $pass['event_id'])) ?>">Event details</a><a class="text-link" href="<?= e(url(user()['role'] === 'admin' ? 'admin/events.php' : 'my-events.php')) ?>">← Back to events</a><p>Keep your QR private. Entry opens two hours before the event.</p></aside>
</section>
<?php if ($qr): ?><script defer src="<?= e(url('assets/js/sakura-qr.js?v=1')) ?>"></script><?php endif; ?>
<?php render_footer(); ?>
