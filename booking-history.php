<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login('user');
header('Cache-Control: private, no-store');
$owner = (int)user()['id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$sql = "SELECT h.id, h.registration_id, h.booked_at, h.cancelled,
    COALESCE(r.attendee_name,h.attendee_name) attendee_name,
    COALESCE(e.title,h.title) title, COALESCE(e.venue,h.venue) venue,
    COALESCE(e.starts_at,h.starts_at) starts_at, COALESCE(e.ends_at,h.ends_at) ends_at,
    COALESCE(r.checked_in_at,h.checked_in_at) checked_in_at, e.status event_status
    FROM booking_history h LEFT JOIN event_registrations r ON r.id=h.registration_id AND r.user_id=h.user_id
    LEFT JOIN events e ON e.id=r.event_id WHERE h.user_id=?";
$query = db()->prepare($sql . ($id ? ' AND h.id=?' : '') . ' ORDER BY h.booked_at DESC,h.id DESC');
$query->execute($id ? [$owner,$id] : [$owner]);
$groups = ['Current'=>[], 'Past'=>[], 'Cancelled'=>[]];
foreach ($query as $row) {
    $past = $row['event_status'] === 'completed' || strtotime($row['ends_at']) <= time();
    $group = $row['cancelled'] || (!$row['registration_id'] && !$past) ? 'Cancelled' : ($past ? 'Past' : 'Current');
    $row['status'] = $row['checked_in_at'] ? 'Checked in' : ($group === 'Past' ? 'Expired' : ($group === 'Current' ? ($row['event_status']==='draft'?'Unavailable':'Confirmed') : 'Cancelled'));
    $groups[$group][] = $row;
    $booking = $row;
}
if ($id && !isset($booking)) http_response_code(404);
render_header('Booking History');
?>
<section class="container page-head"><span class="eyebrow">My tickets</span><h1>Booking History</h1></section>
<section class="container section-tight booking-history">
<?php if ($id): ?>
    <a class="text-link" href="<?= e(url('booking-history.php')) ?>">← All bookings</a>
    <?php if (isset($booking)): ?>
    <article class="history-ticket"><span class="eyebrow">Booking #<?= (int)$booking['id'] ?></span>
        <h2><?= e($booking['title']) ?></h2><strong><?= e($booking['status']) ?></strong>
        <dl><dt>Attendee</dt><dd><?= e($booking['attendee_name']) ?></dd>
        <dt>Date and time</dt><dd><?= date('d M Y, g:i A',strtotime($booking['starts_at'])) ?> – <?= date('d M Y, g:i A',strtotime($booking['ends_at'])) ?></dd>
        <dt>Venue</dt><dd><?= e($booking['venue']) ?></dd>
        <?php if ($booking['checked_in_at']): ?><dt>Checked in</dt><dd><?= e($booking['checked_in_at']) ?></dd><?php endif; ?></dl>
        <?php if ($booking['registration_id']): ?><a class="button" href="<?= e(url('event-pass.php?id='.$booking['registration_id'])) ?>">Open ticket</a><?php endif; ?>
    </article>
    <?php else: ?><h2>Booking not found</h2><?php endif; ?>
<?php else: ?>
    <?php foreach ($groups as $label=>$rows): ?>
        <h2><?= e($label) ?> <small>(<?= count($rows) ?>)</small></h2>
        <?php if (!$rows): ?><p>No <?= strtolower($label) ?> bookings.</p><?php endif; ?>
        <?php foreach ($rows as $row): ?>
        <a class="history-row" href="<?= e(url($row['registration_id'] ? 'event-pass.php?id='.$row['registration_id'] : 'booking-history.php?id='.$row['id'])) ?>">
            <span><small>Booking #<?= (int)$row['id'] ?> · <?= e($row['status']) ?></small><strong><?= e($row['title']) ?></strong>
            <?= date('d M Y · g:i A',strtotime($row['starts_at'])) ?> · <?= e($row['venue']) ?></span><span>View ticket ↗</span></a>
        <?php endforeach; ?>
    <?php endforeach; ?>
<?php endif; ?></section>
<?php render_footer(); ?>
