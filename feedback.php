<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login('user');

$errors = [];
$eventId = is_post() ? ($_POST['event_id'] ?? '') : ($_GET['event_id'] ?? '');
$rating = $_POST['rating'] ?? '';
$message = trim($_POST['message'] ?? '');
$completedPrompt = isset($_GET['completed']) || isset($_POST['completed_prompt']);
$now = date('Y-m-d H:i:s');

$eventsStatement = db()->prepare("SELECT e.id, e.title, e.ends_at FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.user_id = ? AND r.interest_status = 'registered' AND (e.status = 'completed' OR e.ends_at <= ?) ORDER BY e.ends_at DESC");
$eventsStatement->execute([user()['id'], $now]);
$events = $eventsStatement->fetchAll();

if (is_post()) {
    verify_csrf();
    if ($eventId !== '' && !filter_var($eventId, FILTER_VALIDATE_INT)) {
        $errors['event_id'] = 'Choose a valid completed event.';
    }
    if ($eventId !== '' && !isset($errors['event_id'])) {
        $eventCheck = db()->prepare("SELECT e.id FROM events e JOIN event_registrations r ON r.event_id = e.id WHERE e.id = ? AND r.user_id = ? AND r.interest_status = 'registered' AND (e.status = 'completed' OR e.ends_at <= ?)");
        $eventCheck->execute([$eventId, user()['id'], $now]);
        if (!$eventCheck->fetch()) {
            $errors['event_id'] = 'Feedback opens after a registered event is completed.';
        } else {
            $duplicate = db()->prepare('SELECT id FROM feedback WHERE user_id = ? AND event_id = ? LIMIT 1');
            $duplicate->execute([user()['id'], $eventId]);
            if ($duplicate->fetch()) $errors['event_id'] = 'You have already reviewed this event.';
        }
    }
    if (!in_array((int)$rating, [1, 2, 3, 4, 5], true)) $errors['rating'] = 'Choose a rating from 1 to 5.';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 1500) $errors['message'] = 'Feedback must be between 10 and 1,500 characters.';

    if (!$errors) {
        $statement = db()->prepare('INSERT INTO feedback (user_id, event_id, rating, message) VALUES (?, ?, ?, ?)');
        $statement->execute([user()['id'], $eventId ?: null, (int)$rating, $message]);
        if ($eventId !== '') unset($_SESSION['feedback_prompted'][(int)$eventId]);
        flash('success', 'Thank you—your feedback has been shared with the event team.');
        redirect($completedPrompt ? 'user-dashboard.php' : 'feedback.php');
    }
}

$selectedEvent = null;
foreach ($events as $event) {
    if ((string)$event['id'] === (string)$eventId) $selectedEvent = $event;
}
$pageTitle = 'Feedback';
render_header($pageTitle);
?>
<section class="feedback-hero container">
    <div><span class="eyebrow"><?= $completedPrompt ? 'Event completed' : 'Your voice' ?></span><h1><?= $completedPrompt ? 'That’s a wrap. How was it?' : 'Make the next event even better.' ?></h1><p><?= $selectedEvent ? e($selectedEvent['title']) . ' has finished. Share the moments that worked—and what could improve.' : 'Your feedback goes directly to the event team.' ?></p></div>
    <div class="feedback-signal" aria-hidden="true"><span>★</span><i></i><i></i><i></i></div>
</section>
<section class="container feedback-form-layout section-tight">
    <aside><span>01</span><h3>Choose the event</h3><p>Completed registrations appear automatically.</p><span>02</span><h3>Add a rating</h3><p>Pick from one to five stars.</p><span>03</span><h3>Share the details</h3><p>A specific comment is the most useful.</p></aside>
    <form class="form-card" method="post" novalidate><?= csrf_field() ?><?php if ($completedPrompt): ?><input type="hidden" name="completed_prompt" value="1"><?php endif; ?><label>Completed event <span class="muted">optional for general feedback</span><select name="event_id"><option value="">General feedback</option><?php foreach ($events as $event): ?><option value="<?= (int)$event['id'] ?>" <?= (string)$eventId === (string)$event['id'] ? 'selected' : '' ?>><?= e($event['title']) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['event_id'] ?? '') ?></small></label><fieldset class="rating-field"><legend>How would you rate it?</legend><div><?php for ($i = 5; $i >= 1; $i--): ?><input id="star<?= $i ?>" type="radio" name="rating" value="<?= $i ?>" <?= (string)$rating === (string)$i ? 'checked' : '' ?>><label for="star<?= $i ?>" aria-label="<?= $i ?> stars">★</label><?php endfor; ?></div><small class="field-error"><?= e($errors['rating'] ?? '') ?></small></fieldset><label>Your feedback<textarea name="message" rows="6" placeholder="What did you enjoy? What should be different next time?" required><?= e($message) ?></textarea><small class="field-error"><?= e($errors['message'] ?? '') ?></small></label><button class="button button-full" type="submit">Send feedback <span>↗</span></button></form>
</section>
<?php render_footer(); ?>
