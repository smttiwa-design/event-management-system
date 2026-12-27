<?php
declare(strict_types=1);

// Shared page layout, form fields and event cards.

// Decorative, local icons keep the theme usable without a CDN or icon font.
function theme_icon(string $name): string
{
    $paths = [
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="4"/><path d="M7 3v4m10-4v4M3 11h18m-14 5h3m4 0h3"/>',
        'ticket' => '<path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4Z"/><path d="M15 5v2m0 4v2m0 4v2"/>',
        'sparkles' => '<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z"/><path d="m20 2 .5 1.5L22 4l-1.5.5L20 6l-.5-1.5L18 4l1.5-.5Z"/>',
        'technology' => '<rect x="2" y="4" width="20" height="14" rx="3"/><path d="M8 22h8m-4-4v4M9 8l-3 3 3 3m6-6 3 3-3 3"/>',
        'design' => '<path d="M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 1-3.7 1.7 1.7 0 0 1 1-3.1h3A3 3 0 0 0 21 11a9 9 0 0 0-9-8Z"/><path d="M7 9h.01M11 6.5h.01M16 8h.01M6 14h.01" stroke-width="3"/>',
        'music' => '<path d="M9 18V5l11-2v13M9 9l11-2"/><ellipse cx="6" cy="18" rx="3" ry="3"/><ellipse cx="17" cy="16" rx="3" ry="3"/>',
        'sports' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3v18M5.6 5.6c8 1 11.8 4.8 12.8 12.8M18.4 5.6c-8 1-11.8 4.8-12.8 12.8"/>',
        'business' => '<rect x="3" y="7" width="18" height="14" rx="3"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12c5 4 13 4 18 0m-9 1v4"/>',
        'culture' => '<path d="m3 10 9-7 9 7H3Zm2 0v9m7-9v9m7-9v9M3 21h18"/>',
        'community' => '<circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2m2-16a3 3 0 0 1 0 6m4 10v-2a6 6 0 0 0-4-5.7"/>',
    ];
    return '<svg class="theme-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name] ?? $paths['calendar']).'</svg>';
}

function render_header(?string $pageTitle = null): void
{
?>
<?php
$pageTitle = $pageTitle ?? 'Event Management System';
$current = basename($_SERVER['PHP_SELF']);
$isAdmin = can_manage('overview');
$watchForFeedback = logged_in() && !$isAdmin && in_array($current, ['user-dashboard.php','my-events.php','event-detail.php'], true);
$headerPhotoUrl = logged_in() ? profile_photo_url(profile_photo_meta((int)user()['id']), (int)user()['id']) : null;
$navItems = $isAdmin ? [
 ['admin/dashboard.php','Overview','◫','overview'],['admin/events.php','Events','▦','events'],['admin/check-in.php','Check-in','⌁','check-in'],
 ['admin/registrations.php','Registrations','▤','registrations'],['admin/users.php','Users','♧','users'],['admin/feedback.php','Feedback','☆','feedback'],['admin/reports.php','Reports','▥','reports']
] : [['user-dashboard.php','Dashboard','◫'],['events.php','Explore events','▦'],['booking-history.php','Booking History','▤'],['my-events.php','My events','♡'],['campus.php','Campus planner','▦'],['interests.php','My interests','♡'],['feedback.php','Feedback','☆']];
if ($isAdmin) $navItems = array_filter($navItems, fn($item) => can_manage($item[3]));
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Discover college events, reserve your place and take your QR pass."><title><?= e($pageTitle) ?> · Event Management System</title>
<meta name="theme-color" content="#E2E8E1">
<meta name="color-scheme" content="light">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Event Management System">
<meta property="og:title" content="<?= e($pageTitle) ?> · Event Management System">
<meta property="og:description" content="Discover events, reserve your place and carry your QR pass.">
<meta name="twitter:card" content="summary">
<link rel="icon" href="<?= e(url('assets/favicon.svg')) ?>" type="image/svg+xml">
<link href="<?= e(url('assets/fonts/fonts.css')) ?>" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=8-theme')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/theme.css?v=24-smooth-intro')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/programme.css?v=5-sakura-qr')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/interface.css?v=12-recovery-theme')) ?>">
<script defer src="<?= e(url('assets/js/programme.js?v=4')) ?>"></script>
<noscript><style>.page-home.intro-pending{overflow:auto!important}.page-home.intro-pending .site-header,.page-home.intro-pending .sidebar,.page-home.intro-pending .site-footer,.page-home.intro-pending #main-content>:not(.fan-scene),.page-home.intro-pending .fan-scene .lp-hero-inner,.page-home.intro-pending .fan-scene .lp-strip{visibility:visible!important}.page-home.intro-pending .fan-scene{position:relative!important;inset:auto!important;z-index:auto!important}.fan-scene .peacock-backdrop{visibility:visible!important}.lp-hero .rv,[data-observe],.reveal{opacity:1!important;transform:none!important;filter:none!important}.giant-word{display:none!important}.lp-hero-media video{display:none!important}</style></noscript>
</head>
<body class="<?= logged_in() ? 'app-shell' : 'public-shell' ?><?= $current === 'index.php' ? ' page-home intro-pending' : '' ?>"<?= $watchForFeedback ? ' data-feedback-check-url="'.e(url('feedback-status.php')).'"' : '' ?>>
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if (logged_in()): ?>
<aside class="sidebar"><a class="brand" href="<?= e(url('dashboard.php')) ?>"><img class="campus-mark" src="<?= e(url('assets/images/campus-mark.svg')) ?>" alt="" width="30" height="37"><span>Event Management<small>System</small></span></a>
<span class="sidebar-label"><?= $isAdmin ? 'WORKSPACE' : 'YOUR SPACE' ?></span>
<nav class="main-nav" aria-label="Main navigation">
<?php foreach($navItems as [$path,$label,$symbol]): $active = $current === basename($path); ?><a class="<?= $active?'active':'' ?>" <?= $active?'aria-current="page"':'' ?> href="<?= e(url($path)) ?>"><span class="nav-icon" aria-hidden="true"><?= $symbol ?></span><?= e($label) ?></a><?php endforeach; ?>
</nav><div class="sidebar-bottom"><a href="<?= e(url('profile.php')) ?>">Account settings <span>↗</span></a><form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="sign-out-button" type="submit">Sign out <span>→</span></button></form><small><?= $isAdmin ? 'ADMIN WORKSPACE' : 'ATTENDEE WORKSPACE' ?></small></div></aside>
<header class="site-header"><button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button><span class="header-title"><?= e($pageTitle) ?></span><a class="header-account" href="<?= e(url('profile.php')) ?>"><?php if ($headerPhotoUrl): ?><img class="avatar avatar-small" src="<?= e($headerPhotoUrl) ?>" alt="" width="35" height="35"><?php else: ?><span class="avatar avatar-small"><?= e(mb_strtoupper(mb_substr(user()['name'],0,1))) ?></span><?php endif; ?><span><strong><?= e(user()['name']) ?></strong></span></a></header>
<?php else: ?>
<header class="site-header">
<a class="brand" href="<?= e(url('')) ?>"><span class="brand-eye" aria-hidden="true"><svg width="28" height="36" viewBox="0 0 34 40" fill="none"><path d="M17 22v13" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><ellipse cx="17" cy="13" rx="12" ry="9" fill="#B8862A"/><ellipse cx="17" cy="13" rx="8" ry="6" fill="#0E7A5F"/><ellipse cx="17" cy="13" rx="4" ry="3.2" fill="#1F55A8"/></svg></span><span class="brand-words"><strong>Event Management</strong><small>System</small></span></a>
<button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-controls="primary-nav" aria-expanded="false">☰</button>
<nav class="main-nav" id="primary-nav" aria-label="Primary">
<a <?= $current === 'index.php' ? 'aria-current="page"' : '' ?> href="<?= e(url('')) ?>">Home</a>
<a  href="<?= e(url('events.php')) ?>">Events</a>
<a href="<?= e(url('campus.php')) ?>">Campus planner</a>
<a href="<?= e(url('index.php#field-notes')) ?>">How it works</a>
<a class="login-link" href="<?= e(url('login.php')) ?>">Login</a>
<a class="button button-small button-dark" href="<?= e(url('register.php')) ?>">Sign up <span aria-hidden="true">↗</span></a>
</nav>
</header>
<?php endif; ?>
<main id="main-content">
<?php foreach(pull_flashes() as $flashMessage): ?><div class="flash flash-<?= e($flashMessage['type']) ?>" role="alert"><span><?= e($flashMessage['message']) ?></span><button type="button" aria-label="Dismiss">×</button></div><?php endforeach; ?>
<?php
}

function render_footer(): void
{
?>
</main><footer class="site-footer">
        <div class="footer-grid">
        <div class="footer-identity">
            <a class="brand" href="<?= e(url('')) ?>"><span class="brand-eye" aria-hidden="true"><svg width="28" height="36" viewBox="0 0 34 40" fill="none"><path d="M17 22v13" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><ellipse cx="17" cy="13" rx="12" ry="9" fill="#B8862A"/><ellipse cx="17" cy="13" rx="8" ry="6" fill="#0E7A5F"/><ellipse cx="17" cy="13" rx="4" ry="3.2" fill="#1F55A8"/></svg></span><span class="brand-words"><strong>Event Management</strong><small>System</small></span></a>
            <h2 class="footer-word">Good experiences start <em>here.</em></h2>
            <p>One calm place for the whole programme — discovery, registration, QR entry and the feedback that makes the next event better.</p>
        </div>
        <div class="footer-col">
            <b>Explore</b>
            <a href="<?= e(url('index.php#programme')) ?>">Programme</a>
            <a href="<?= e(url('events.php')) ?>">All events</a>
            <a href="<?= e(url('index.php#field-notes')) ?>">How it works</a>
                            <a href="<?= e(url('register.php')) ?>">Create account</a>
                    </div>
        <div class="footer-col">
            <b>Your space</b>
            <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(url('my-events.php')) ?>">My passes</a>
                        <a href="<?= e(url('index.php#field-notes')) ?>">Field notes</a>
        </div>
    </div>
        <div class="footer-bottom">
        <span>© <?= date("Y") ?> Event Management System</span>
        <a href="<?= e(url('privacy.php')) ?>">Privacy Policy</a>
        <a href="#main-content">Back to top ↑</a>
    </div>
</footer><script src="<?= e(url('assets/js/app.js?v=11-profile-triggers')) ?>"></script><script src="<?= e(url('assets/js/theme.js?v=13-fan-scene')) ?>"></script></body></html>
<?php
}

function render_account_fields(array $account, array $errors = [], bool $showPhone = false): void
{
?>
<label>Full name
    <input type="text" name="name" value="<?= e($account['name']) ?>" autocomplete="name" minlength="2" maxlength="100" required>
    <small class="field-error"><?= e($errors['name'] ?? '') ?></small>
</label>
<label>Student ID / roll number
    <input type="text" name="roll_number" value="<?= e($account['roll_number']) ?>" autocomplete="username" autocapitalize="characters" spellcheck="false" maxlength="50" placeholder="e.g. 2026/CSE/001" required>
    <small>Use this or your email address to sign in. Your profile UID is separate.</small>
    <small class="field-error"><?= e($errors['roll_number'] ?? '') ?></small>
</label>
<label>College name
    <input type="text" name="college" value="<?= e($account['college']) ?>" autocomplete="organization" minlength="2" maxlength="190" required>
    <small class="field-error"><?= e($errors['college'] ?? '') ?></small>
</label>
<label>Email address
    <input type="email" name="email" value="<?= e($account['email']) ?>" autocomplete="email" maxlength="190" required>
    <small class="field-error"><?= e($errors['email'] ?? '') ?></small>
</label>
<?php if ($showPhone ?? false): ?>
<label>Phone <span class="muted">(optional)</span>
    <input type="tel" name="phone" value="<?= e($account['phone'] ?? '') ?>" autocomplete="tel" maxlength="30">
    <small class="field-error"><?= e($errors['phone'] ?? '') ?></small>
</label>
<?php endif; ?>
<?php
}

function render_account_avatar(int $userId, string $name, ?string $version, string $class = 'avatar avatar-small'): string
{
    $initial = mb_strtoupper(mb_substr(trim($name) !== '' ? $name : '?', 0, 1));
    $photoUrl = $version ? profile_photo_url(['version' => $version], $userId) : null;
    if ($photoUrl !== null) {
        return '<span class="' . e($class) . '"><img src="' . e($photoUrl) . '" alt="" loading="lazy" decoding="async"></span>';
    }
    return '<span class="' . e($class) . '" aria-hidden="true">' . e($initial) . '</span>';
}

function render_interest_fields(array $interests = []): void
{
?>
<fieldset class="interest-field">
    <legend>Your interests <span class="muted">(optional)</span></legend>
    <div class="interest-options">
    <?php foreach (event_categories() as $category): ?>
        <label><input type="checkbox" name="interests[]" value="<?= e($category) ?>" <?= in_array($category, $interests ?? [], true) ? 'checked' : '' ?>><span><?= e($category) ?></span></label>
    <?php endforeach; ?>
    </div>
</fieldset>
<?php
}

function render_event_card(array $event): void
{
?>
<?php $liveState=event_live_state($event); $imageUrl=event_image_url($event['image_path'] ?? null); ?>
<article class="event-card">
<a class="event-card-media category-<?= e(strtolower($event['category'])) ?>" href="<?= e(url('event-detail.php?id='.$event['id'])) ?>"><?php if($imageUrl): ?><img src="<?= e($imageUrl) ?>" alt="<?= e($event['title']) ?>" loading="lazy"><?php else: ?><span class="event-art"><span class="event-art-icon"><?= theme_icon(strtolower($event['category'])) ?></span><small>FIND YOUR NEXT EXPERIENCE</small><strong><?= e($event['category']) ?></strong></span><?php endif; ?><?php if(!empty($event['interest_match'])): ?><span class="recommendation-badge">✦ For you</span><?php endif; ?><span class="media-date"><?= date('d',strtotime($event['starts_at'])) ?><small><?= date('M',strtotime($event['starts_at'])) ?></small></span></a>
<div class="event-card-body"><div class="event-card-top"><span class="category-label"><?= e($event['category']) ?></span><span class="<?= e(status_class($liveState)) ?>" data-live-status data-start="<?= e(event_iso($event['starts_at'])) ?>" data-end="<?= e(event_iso($event['ends_at'])) ?>"><?= e(status_label($liveState)) ?></span></div><h3><a href="<?= e(url('event-detail.php?id='.$event['id'])) ?>"><?= e($event['title']) ?></a></h3><div class="event-meta"><span><?= theme_icon('calendar') ?> <?= date('D, d M · g:i A',strtotime($event['starts_at'])) ?></span><span><span class="venue-pin" aria-hidden="true">⌖</span> <?= e($event['venue']) ?></span></div><?php render_seat_meter($event); ?><a class="card-link" href="<?= e(url('event-detail.php?id='.$event['id'])) ?>">View details <span aria-hidden="true">↗</span></a></div></article>
<?php
}
