<?php
require_once __DIR__ . '/includes/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');

// Old links and already opened forms remain usable after the login merger.
if (is_post()) {
    require __DIR__ . '/login.php';
} else {
    redirect('login.php');
}
