<?php
require_once __DIR__.'/includes/bootstrap.php';
$map = ($_GET['view'] ?? '') === 'map';
$now = new DateTimeImmutable();
$firstUpcoming = db()->prepare("SELECT MIN(GREATEST(starts_at,?)) FROM events WHERE status='published' AND ends_at>?");
$firstUpcoming->execute([$now->format('Y-m-d H:i:s'),$now->format('Y-m-d H:i:s')]);
$default = substr($firstUpcoming->fetchColumn() ?: $now->format('Y-m-d'),0,10);
$input = is_string($_GET['day'] ?? null) ? $_GET['day'] : $default;
$day = preg_match('/^\d{4}-\d{2}-\d{2}$/D',$input) ? DateTimeImmutable::createFromFormat('!Y-m-d',$input) : false;
if (!$day || $day->format('Y-m-d') !== $input) $day = new DateTimeImmutable($default);
$month = $day->modify('first day of this month')->setTime(0,0);
$next = $month->modify('+1 month');
$query = db()->prepare("SELECT e.*,l.landmark FROM events e LEFT JOIN event_landmarks l ON l.event_id=e.id
    WHERE ".($map ? "e.status='published' AND e.ends_at>?" : "e.status IN ('published','completed') AND e.starts_at<? AND e.ends_at>?")." ORDER BY e.starts_at,e.id");
$query->execute($map ? [$now->format('Y-m-d H:i:s')] : [$next->format('Y-m-d'),$month->format('Y-m-d')]);
$events = $query->fetchAll();
$dates = $venues = [];
foreach ($events as $event) {
    if ($map) { $venues[$event['venue']][] = $event; continue; }
    $start = max($month,new DateTimeImmutable(substr($event['starts_at'],0,10)));
    $end = min($next,new DateTimeImmutable($event['ends_at']));
    for ($d=$start; $d<$end; $d=$d->modify('+1 day')) $dates[$d->format('Y-m-d')][] = $event;
}
$selected = is_string($_GET['venue'] ?? null) && isset($venues[$_GET['venue']]) ? $_GET['venue'] : array_key_first($venues);
render_header($map ? 'Campus map' : 'Campus calendar');
?>
<section class="page-head container"><span class="eyebrow">Programme</span><h1><?= $map?'Campus map':'Campus calendar' ?></h1>
<div class="filter-tabs"><a href="?view=calendar" class="<?= !$map?'active':'' ?>">Calendar</a><a href="?view=map" class="<?= $map?'active':'' ?>">Venue map</a></div></section>
<section class="container section-tight planner">
<?php if (!$map): ?>
<div class="calendar-panel"><div class="calendar-month"><a aria-label="Previous month" href="?day=<?= $month->modify('-1 month')->format('Y-m-d') ?>">←</a><h2><?= $month->format('F Y') ?></h2><a aria-label="Next month" href="?day=<?= $next->format('Y-m-d') ?>">→</a></div>
<div class="month-grid"><?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $weekday): ?><small><?= $weekday ?></small><?php endforeach; ?>
<?php for ($pad=1;$pad<(int)$month->format('N');$pad++): ?><span></span><?php endfor; ?>
<?php for ($d=$month;$d<$next;$d=$d->modify('+1 day')): $key=$d->format('Y-m-d'); ?>
<a class="calendar-day" <?= $key===$day->format('Y-m-d')?'aria-current="date"':'' ?> href="?day=<?= $key ?>" aria-label="<?= e($d->format('j F').', '.count($dates[$key]??[]).' events') ?>"><?= $d->format('j') ?><span>
<?php foreach (array_unique(array_column($dates[$key]??[],'category')) as $category): ?><i class="cal-dot <?= e(strtolower($category)) ?>"></i><?php endforeach; ?></span></a>
<?php endfor; ?></div></div>
<div class="planner-list"><h2><?= $day->format('l, j F') ?></h2>
<?php $list=$dates[$day->format('Y-m-d')]??[]; if (!$list): ?><p>No events scheduled for this date.</p><?php endif; ?>
<?php else: ?>
<div class="venue-map"><h2>Campus venues</h2><p>Programme diagram · not to scale</p><div class="venue-pins">
<?php $n=0; foreach ($venues as $name=>$items): ?><a href="?view=map&amp;venue=<?= rawurlencode($name) ?>" <?= $name===$selected?'aria-current="location"':'' ?>><b><?= ++$n ?></b><?= e($name) ?></a><?php endforeach; ?></div></div>
<div class="planner-list"><h2><?= e($selected ?? 'No upcoming venues') ?></h2>
<?php $list=$venues[$selected]??[]; if ($list): ?><small>Next at this venue</small><?php endif; ?>
<?php endif; ?>
<?php foreach ($list as $event): ?><article><small><i class="cal-dot <?= e(strtolower($event['category'])) ?>"></i><?= e($event['category']) ?></small><h3><a href="<?= e(url('event-detail.php?id='.$event['id'])) ?>"><?= e($event['title']) ?> ↗</a></h3>
<p><?= date('d M Y · g:i A',strtotime($event['starts_at'])) ?> · <?= e($event['venue']) ?></p>
<?php if ($map && $event['landmark']): ?><p>Landmark · <?= e($event['landmark']) ?></p><?php endif; ?></article><?php endforeach; ?></div></section>
<?php render_footer(); ?>
