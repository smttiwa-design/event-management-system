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
$restartPath = password_reset_request_path($role) . ($role === 'any' ? '?' : '&') . 'restart=1';
$requestedAt = (int)($state['requested_at'] ?? time());
$resendIn = max(0, $requestedAt + 60 - time());
$expiresIn = max(0, $requestedAt + 900 - time());
$jsonRequest = is_post() && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (is_post()) {
    verify_csrf();
    if (!$verifiedId && post_text('action') === 'resend') {
        $identifier = (string)($state['identifier'] ?? $state['email'] ?? '');
        if ($resendIn > 0) {
            flash('error', 'Please wait before requesting another code.');
        } elseif (!action_throttle('password-reset-request', 10, 3600)) {
            flash('error', 'Too many reset requests. Please try again later.');
        } elseif (!$identifier || !password_reset_mail_ready()) {
            flash('error', 'Email delivery is temporarily unavailable. Please try again later.');
        } else {
            $result = password_reset_request($identifier, $role);
            $_SESSION['password_reset']['user_id'] = $result['user_id'];
            $_SESSION['password_reset']['requested_at'] = time();
            flash('success', 'If that account is registered, a code is on its way. It expires in 15 minutes.');
        }
        redirect($resetPath);
    } elseif (!$verifiedId && post_text('action') === 'verify') {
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
        <h1><?= $role === 'admin' ? 'Restore admin access.' : 'Forgot your password?' ?></h1>
        <p>No problem. Verify your account with a one-time code and choose a new password in a few moments.</p>
        <div class="mini-orbit"><i></i><b><?= $role === 'admin' ? 'A' : 'U' ?></b></div>
        <ul class="reset-assurance"><li>Codes expire after 15 minutes</li><li>Your password is never included in email</li><li>One code works for one reset</li></ul>
    </div>
    <form class="form-card reset-card otp-form" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <input type="hidden" name="action" value="<?= $verifiedId ? 'set-password' : 'verify' ?>">
        <?php render_reset_progress($verifiedId ? 3 : 2); ?>
        <?php if (!$verifiedId): ?>
            <div class="form-heading"><h2>Enter your code</h2><p>If the account matches, check your registered inbox for a six-digit code. If nothing arrives, check the spelling or try your roll number.</p></div>
            <div class="otp-recipient" aria-label="Registered email address is hidden">••••@••••.•••</div>
            <div class="otp-inputs<?= $error ? ' is-error' : '' ?>" data-recovery-otp>
                <input id="recovery-code" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required aria-label="Six-digit email code" aria-describedby="otp-error">
            </div>
            <p id="otp-error" class="field-error" role="alert"><?= e($error) ?></p>
            <p class="otp-hint">The code expires in <strong data-otp-timer data-seconds="<?= $expiresIn ?>"><?= gmdate('i:s', $expiresIn) ?></strong>. Check your spam folder if it hasn't arrived.</p>
            <button class="button button-full" type="submit">Verify code</button>
            <div class="otp-actions">
                <button class="link-button" type="submit" form="otp-resend" data-resend-seconds="<?= $resendIn ?>" <?= $resendIn ? 'disabled' : '' ?>><?= $resendIn ? 'Resend code in ' . $resendIn . 's' : 'Send code again' ?></button>
                <a href="<?= e(url($restartPath)) ?>">Use a different account</a>
            </div>
        <?php else: ?>
            <div class="form-heading"><h2>Choose a new password</h2><p>Use at least 8 characters.</p></div>
            <div class="button otp-verified" role="status"><span>CODE VERIFIED</span></div>
            <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <label>New password<div class="password-field"><input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password">Show</button></div></label>
            <label>Confirm new password<div class="password-field"><input id="reset-password-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password-confirm">Show</button></div></label>
            <button class="button button-full" type="submit">Update password</button>
            <a class="form-alt-link" href="<?= e(url($restartPath)) ?>">Use a different account</a>
        <?php endif; ?>
    </form>
    <?php if (!$verifiedId): ?>
        <form id="otp-resend" method="post" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <input type="hidden" name="action" value="resend">
        </form>
    <?php endif; ?>
</section>
<script src="<?= e(url('assets/js/recovery.js?v=8')) ?>" defer></script>
<?php render_footer(); ?>
