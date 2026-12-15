<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/password-reset.php';

$role = password_reset_role();
if (!isset($_POST['role']) && !isset($_GET['role']) && logged_in()) {
    $role = user()['role'];
}
$error = '';
$mailReady = password_reset_mail_ready();
$state = $_SESSION['password_reset'] ?? null;
$prefill = is_array($state) && ($state['role'] ?? '') === $role ? (string)($state['email'] ?? '') : '';
if ($prefill === '' && logged_in()) {
    $prefill = user()['email'];
}

if (is_post()) {
    verify_csrf();
    $email = strtolower(trim(post_text('email')));
    if (!action_throttle('password-reset-request', 10, 3600)) {
        http_response_code(429);
        $error = 'Too many reset requests. Please try again later.';
    } elseif ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!$mailReady) {
        $error = 'Email delivery is not configured yet. Add SMTP settings in .env and set MAIL_ENABLED=1.';
    } else {
        $result = password_reset_request($email, $role);
        $_SESSION['password_reset'] = [
            'user_id' => $result['user_id'],
            'email' => $result['email'],
            'role' => $role,
            'requested_at' => time(),
        ];
        flash('success', 'If that email is registered, a 6-digit code is on its way. It expires in 15 minutes.');
        redirect('reset-password.php' . ($role === 'admin' ? '?role=admin' : ''));
    }
}

if ($error !== '') {
    flash('error', $error);
}
$pageTitle = 'Forgot password';
render_header($pageTitle);
?>
<section class="auth-shell auth-shell-compact container">
    <div class="auth-copy">
        <span class="eyebrow">Password recovery</span>
        <h1><?= $role === 'admin' ? 'Restore admin access.' : 'Forgot your password?' ?></h1>
        <p>Enter the email address on your <?= $role === 'admin' ? 'administrator' : 'user' ?> account and we will send a 6-digit reset code. The code expires after 15 minutes.</p>
        <div class="mini-orbit"><i></i><b><?= $role === 'admin' ? 'A' : 'U' ?></b></div>
    </div>
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <div class="form-heading"><h2>Send reset code</h2><p>Use the same email that is saved on your account.</p></div>
        <?php if (!$mailReady): ?><p class="field-error">Email delivery is not configured yet. Add SMTP settings in .env and set MAIL_ENABLED=1.</p><?php endif; ?>
        <label>Email address<input type="email" name="email" value="<?= e(post_text('email', $prefill)) ?>" autocomplete="email" maxlength="190" required></label>
        <button class="button button-full" type="submit">Email me a code</button>
        <a class="form-alt-link" href="<?= e(url(logged_in() ? 'profile.php' : password_reset_login_path($role))) ?>">Back to <?= logged_in() ? 'profile' : ($role === 'admin' ? 'admin ' : '') . 'login' ?></a>
    </form>
</section>
<?php render_footer(); ?>
