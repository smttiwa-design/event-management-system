<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the Sign out button to end your session.');
}
verify_csrf();
if (logged_in()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    flash('success', 'You have been signed out.');
}
redirect('index.php');
