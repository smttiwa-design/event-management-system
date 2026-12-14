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

$email = (string)$state['email'];
$userId = (int)$state['user_id'];
$error = '';

if (is_post()) {
    verify_csrf();
    $code = (string)preg_replace('/\D+/', '', post_text('code'));
    $password = post_text('password');
    $confirm = post_text('password_confirm');
    if (!preg_match('/\A\d{6}\z/', $code)) {
        $error = 'Enter the 6-digit code from the email.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } elseif (!valid_account_password($password)) {
        $error = 'Use a password of at least 8 characters, up to 72 bytes.';
    } else {
        $result = password_reset_complete($userId, $role, $code, $password);
        if ($result === true) {
            unset($_SESSION['password_reset']);
            flash('success', 'Your password has been updated.');
            redirect(logged_in() ? 'profile.php' : password_reset_login_path($role));
        }
        $error = $result;
    }
}

if ($error !== '') {
    flash('error', $error);
}
$pageTitle = 'Reset password';
render_header($pageTitle);
?>
<section class="auth-shell auth-shell-compact container">
    <div class="auth-copy">
        <span class="eyebrow">Almost there</span>
        <h1>Check your inbox.</h1>
        <p>We sent a 6-digit code to <strong><?= e($email) ?></strong>. Enter it below with your new password. The code is valid for 15 minutes.</p>
        <div class="mini-orbit"><i></i><b>6</b></div>
    </div>
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <div class="form-heading"><h2>Reset password</h2><p>Didn't get the email? Check your spam folder, or request a new code.</p></div>
        <label>Email address<input type="email" value="<?= e($email) ?>" autocomplete="email" readonly></label>
        <label>6-digit code<input type="text" name="code" value="<?= e(post_text('code')) ?>" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required></label>
        <label>New password<div class="password-field"><input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password">Show</button></div></label>
        <label>Confirm new password<div class="password-field"><input id="reset-password-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required><button type="button" data-toggle-password="reset-password-confirm">Show</button></div></label>
        <button class="button button-full" type="submit">Update password</button>
        <a class="form-alt-link" href="<?= e(url(password_reset_request_path($role))) ?>">Send a new code</a>
        <a class="form-alt-link" href="<?= e(url(logged_in() ? 'profile.php' : password_reset_login_path($role))) ?>">Back to <?= logged_in() ? 'profile' : ($role === 'admin' ? 'admin ' : '') . 'login' ?></a>
    </form>
</section>
<?php render_footer(); ?>
