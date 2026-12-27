<?php
require_once __DIR__ . '/includes/bootstrap.php';
guest_only();
$error = '';
$identifier = trim(post_text('identifier'));
if ($identifier === '') $identifier = trim(post_text('roll_number'));
$next = post_text('next', get_text('next'));
if (!preg_match('/^event-detail\.php\?id=\d+$/', $next)) $next = '';
if (is_post()) {
    verify_csrf();
    if (login_throttle_blocked($identifier, 'any')) {
        $error = login_throttle_message();
    } else {
        $account = find_login_account($identifier);
        if ($account && password_verify(post_text('password'), $account['password'])) {
            login_throttle_clear($identifier, 'any');
            if (password_needs_rehash($account['password'], PASSWORD_DEFAULT)) {
                $rehash = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
                $account['password'] = password_hash(post_text('password'), PASSWORD_DEFAULT);
                $rehash->execute([$account['password'], $account['id']]);
            }
            connect_pending_google_account($account);
            authenticate_session($account);
            flash('success', 'Welcome back, ' . $account['name'] . '.');
            redirect(role_can($account['role'], 'overview') ? 'admin/dashboard.php' : ($next ?: 'user-dashboard.php'));
        }
        login_throttle_record_failure($identifier, 'any');
        $error = 'Email, student ID, or password is incorrect.';
    }
    flash('error', $error);
}
$pageTitle = 'Sign in';
render_header($pageTitle);
?>
<section class="auth-shell auth-shell-compact container">
    <div class="auth-copy"><span class="eyebrow">Welcome back</span><h1>Good events are waiting.</h1><p>Sign in with your roll number or email and your password to register for events and manage your interests.</p><div class="mini-orbit"><i></i><b>U</b></div></div>
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-heading"><h2>Sign in</h2><p>Need an account? <a href="<?= e(url('register.php' . ($next ? '?next=' . rawurlencode($next) : ''))) ?>">Register</a></p></div>
        <a class="button button-ghost button-full" href="<?= e(url('google.php' . (!empty($next) ? '?next=' . rawurlencode($next) : ''))) ?>">Continue with Google</a>
        <label>Email or account ID<input type="text" name="identifier" value="<?= e($identifier) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190" placeholder="Enter your email or account ID" required></label>
        <label>Password<div class="password-field"><input id="user-password" type="password" name="password" autocomplete="current-password" required><button type="button" data-toggle-password="user-password">Show</button></div></label>
        <button class="button button-full" type="submit">Sign in to dashboard</button>
        <a class="form-alt-link" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
    </form>
</section>
<?php render_footer(); ?>
