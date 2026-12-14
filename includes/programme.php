<?php
function render_day_pass(): void
{
    if ((user()['role'] ?? '') !== 'user') return;
    $today = new DateTimeImmutable('today');
    $query = db()->prepare("SELECT e.title,e.venue,e.starts_at,r.id FROM events e JOIN event_registrations r ON r.event_id=e.id
        WHERE r.user_id=? AND r.interest_status='registered' AND e.status='published' AND e.starts_at<? AND e.ends_at>?
        ORDER BY e.starts_at,e.id LIMIT 1");
    $query->execute([user()['id'],$today->modify('+1 day')->format('Y-m-d H:i:s'),date('Y-m-d H:i:s')]);
    if (!$event = $query->fetch()) return;
    ?>
    <section class="container next-pass"><div><small>My next event · Today</small><h2><?= e($event['title']) ?></h2>
    <p><?= date('g:i A',strtotime($event['starts_at'])) ?> · <?= e($event['venue']) ?></p></div>
    <a class="button" href="<?= e(url('event-pass.php?id='.$event['id'])) ?>">Show my QR pass</a></section>
    <?php
}

function render_seat_meter(array $event): void
{
    $capacity = (int)$event['capacity'];
    $booked = (int)$event['registered_count'];
    $filled = $capacity ? (int)round(9 * min(1, $booked / $capacity)) : 0;
    ?>
    <span class="seat-meter"><svg viewBox="0 0 100 58" width="52" height="30" aria-hidden="true">
    <?php for ($i=0; $i<9; ++$i): ?><g transform="rotate(<?= ($i-4)*18 ?> 50 53)" fill="<?= $i<$filled?'#147763':'#d7ddd1' ?>">
        <path d="M50 53 Q46 33 47 18 Q50 7 53 18 Q54 33 50 53Z"/><ellipse cx="50" cy="18" rx="2" ry="3" fill="<?= $i<$filled?'#c9973e':'#a4b0a1' ?>"/></g><?php endfor; ?>
    </svg><small><?= max(0,$capacity-$booked) ?> seats left</small></span>
    <?php
}
