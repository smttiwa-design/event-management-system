<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/login-throttle.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/programme.php';
require_once __DIR__ . '/views.php';

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Kolkata');

// Refresh account details and permissions, including sessions from older versions.
refresh_session_user();
