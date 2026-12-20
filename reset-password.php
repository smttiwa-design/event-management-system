<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/password-reset.php';

$role = password_reset_role();
if (!isset($_POST['role']) && !isset($_GET['role']) && logged_in()) {
    $role = user()['role'];
}
$state = $_SESSION['password_reset'] ?? null;
if (!is_array($state) || ($state['role'] ?? '') !== $role) {
    flash('error', 'Request a password reset code first.');
    redirect(password_reset_request_path($role));
}

$userId = (int)$state['user_id'];
$verifiedId = (int)($state['verified_id'] ?? 0);
$error = '';
$resetPath = 'reset-password.php' . ($role === 'any' ? '' : '?role=' . $role);
$jsonRequest = is_post() && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (is_post()) {
    verify_csrf();
    if (!$verifiedId && post_text('action') === 'verify') {
        $code = post_text('code');
        if (!preg_match('/\A[0-9]{6}\z/', $code)) {
            $error = 'Enter the 6-digit code from the email.';
        } elseif (!action_throttle('password-reset-verify', 20, 900)) {
            http_response_code(429);
            $error = 'Too many attempts. Please try again later.';
        } else {
            $result = password_reset_verify_code($userId, $role, $code);
            if (is_int($result)) {
                $_SESSION['password_reset']['verified_id'] = $result;
                session_regenerate_id(true);
                if ($jsonRequest) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['verified' => true, 'next' => url($resetPath)]);
                    exit;
                }
                redirect($resetPath);
            }
            $error = $userId ? $result : 'That code is invalid or has expired. Request a new one.';
        }
    } elseif ($verifiedId && post_text('action') === 'set-password') {
        $password = post_text('password');
        if ($password !== post_text('password_confirm')) {
            $error = 'The two passwords do not match.';
        } elseif (!valid_account_password($password)) {
            $error = 'Use a password of at least 8 characters, up to 72 bytes.';
        } elseif (!action_throttle('password-reset-finish', 10, 900)) {
            http_response_code(429);
            $error = 'Too many attempts. Please try again later.';
        } else {
            $result = password_reset_finish_verified($userId, $role, $verifiedId, $password);
            if ($result === true) {
                unset($_SESSION['password_reset']);
                flash('success', 'Your password has been updated.');
                redirect(logged_in() ? 'profile.php' : password_reset_login_path($role));
            }
            unset($_SESSION['password_reset']['verified_id']);
            flash('error', $result);
            redirect(password_reset_request_path($role));
        }
    }
}
if ($jsonRequest) {
    header('Content-Type: application/json; charset=utf-8');
    if (http_response_code() < 400) http_response_code(422);
    echo json_encode(['verified' => false, 'error' => $error ?: 'Refresh the page and try again.']);
    exit;
}
render_header('Reset password');
?>
<section class="auth-shell container reset-shell">
    <div class="auth-copy">
        <span class="eyebrow">Account recovery</span>
        <h1><?= $verifiedId ? 'Make a fresh start.' : 'Check your inbox.' ?></h1>
        <p><?= $verifiedId ? 'Your one-time code is verified. Choose a new password for your account.' : 'If your account is registered, a six-digit code was sent to your registered email address.' ?></p>
        <div class="mini-orbit"><i></i><b><?= $verifiedId ? '✓' : '6' ?></b></div>
        <ul class="reset-assurance"><li>Codes expire after 15 minutes</li><li>Your password is never included in email</li><li>One code works for one reset</li></ul>
    </div>
    <form class="form-card reset-card otp-form" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <input type="hidden" name="action" value="<?= $verifiedId ? 'set-password' : 'verify' ?>">
        <?php render_reset_progress($verifiedId ? 3 : 2); ?>
        <?php if (!$verifiedId): ?>
            <div class="form-heading"><h2>Enter your code</h2><p>Check your email, including the spam folder.</p></div>
            <div class="otp-recipient">Registered email</div>
            <label for="recovery-code">6-digit verification code</label>
            <div class="otp-inputs<?= $error ? ' is-error' : '' ?>" data-recovery-otp>
                <input id="recovery-code" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required aria-describedby="otp-error">
            </div>
            <p id="otp-error" class="field-error" role="alert"><?= e($error) ?></p>
            <p class="otp-hint">Your code is valid for 15 minutes.</p>
            <button class="button button-full" type="submit">Verify code</button>
        <?php else: ?>
            <div class="form-heading"><h2>Choose a new password</h2><p>Use at least 8 characters.</p></div>
            <div class="button otp-verified" role="status"><span>CODE VERIFIED</span></div>
            <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <label>New password<div class="password-field"><input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password">Show</button></div></label>
            <label>Confirm new password<div class="password-field"><input id="reset-password-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password-confirm">Show</button></div></label>
            <button class="button button-full" type="submit">Update password</button>
        <?php endif; ?>
        <a class="form-alt-link" href="<?= e(url(password_reset_request_path($role))) ?>">Send a new code</a>
        <a class="form-alt-link" href="<?= e(url(logged_in() ? 'profile.php' : password_reset_login_path($role))) ?>">Back to <?= logged_in() ? 'profile' : 'login' ?></a>
    </form>
</section>
<script src="<?= e(url('assets/js/recovery.js?v=5')) ?>" defer></script>
<?php render_footer(); ?>
