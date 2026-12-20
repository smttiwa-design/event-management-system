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
$prefill = is_array($state) && ($state['role'] ?? '') === $role ? (string)($state['identifier'] ?? $state['email'] ?? '') : '';
if ($prefill === '' && logged_in()) {
    $prefill = user()['email'];
}
if (isset($_GET['restart'])) {
    $prefill = '';
}

if (is_post()) {
    verify_csrf();
    $email = strtolower(trim(post_text('identifier', post_text('email'))));
    if (!action_throttle('password-reset-request', 10, 3600)) {
        http_response_code(429);
        $error = 'Too many reset requests. Please try again later.';
    } elseif ($email === '' || strlen($email) > 190 || (!filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/\A[A-Z0-9][A-Z0-9.\/_-]{0,49}\z/', normalize_roll_number($email)))) {
        $error = 'Enter a valid email address or roll number.';
    } elseif (!$mailReady) {
        $error = 'Email delivery is temporarily unavailable. Please try again later.';
    } else {
        $result = password_reset_request($email, $role);
        $_SESSION['password_reset'] = [
            'user_id' => $result['user_id'],
            'identifier' => $email,
            'role' => $role,
            'requested_at' => time(),
        ];
        flash('success', 'If that account is registered, a 6-digit code is on its way. It expires in 15 minutes.');
        redirect('reset-password.php' . ($role === 'any' ? '' : '?role=' . $role));
    }
}

if ($error !== '') {
    flash('error', $error);
}
$pageTitle = 'Forgot password';
render_header($pageTitle);
?>
<section class="auth-shell container reset-shell">
    <div class="auth-copy">
        <span class="eyebrow">Account recovery</span>
        <h1><?= $role === 'admin' ? 'Restore admin access.' : 'Forgot your password?' ?></h1>
        <p>No problem. Verify your account with a one-time code and choose a new password in a few moments.</p>
        <div class="mini-orbit"><i></i><b><?= $role === 'admin' ? 'A' : 'U' ?></b></div>
        <ul class="reset-assurance"><li>Codes expire after 15 minutes</li><li>Your password is never included in email</li><li>One code works for one reset</li></ul>
    </div>
    <form class="form-card reset-card" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <?php render_reset_progress(1); ?>
        <div class="form-heading"><h2>Reset your password</h2><p>Enter your registered email or roll number. This works for students and administrators.</p></div>
        <?php if (!$mailReady): ?><p class="field-error">Email delivery is temporarily unavailable. Please try again later.</p><?php endif; ?>
        <label>Roll number or email<input type="text" name="identifier" value="<?= e(post_text('identifier', $prefill)) ?>" autocomplete="username" maxlength="190" required></label>
        <button class="button button-full" type="submit">Send one-time code</button>
        <a class="form-alt-link" href="<?= e(url(logged_in() ? 'profile.php' : password_reset_login_path($role))) ?>">Back to <?= logged_in() ? 'profile' : ($role === 'admin' ? 'admin ' : '') . 'login' ?></a>
    </form>
</section>
<?php render_footer(); ?>
