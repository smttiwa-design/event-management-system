<?php
require_once __DIR__ . '/includes/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
guest_only();
$error = '';
$identifier = trim(post_text('identifier'));
if ($identifier === '') $identifier = trim(post_text('roll_number'));
if (is_post()) {
    verify_csrf();
    if (login_throttle_blocked($identifier, 'admin')) {
        $error = login_throttle_message();
    } else {
        $account = find_login_account($identifier, 'admin');
        if ($account && password_verify(post_text('password'), $account['password'])) {
            login_throttle_clear($identifier, 'admin');
            if (password_needs_rehash($account['password'], PASSWORD_DEFAULT)) {
                $rehash = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
                $rehash->execute([password_hash(post_text('password'), PASSWORD_DEFAULT), $account['id']]);
            }
            connect_pending_google_account($account);
            unset($account['password']);
            session_regenerate_id(true);
            $_SESSION['user'] = $account;
            flash('success', 'Admin access granted.');
            redirect('admin/dashboard.php');
        }
        login_throttle_record_failure($identifier, 'admin');
        $error = 'Admin email, roll number, or password is incorrect.';
    }
    flash('error', $error);
}
$pageTitle = 'Admin login';
render_header($pageTitle);
?>
<section class="auth-shell auth-shell-compact container">
    <div class="auth-copy"><span class="eyebrow">Operations console</span><h1>Run every event with confidence.</h1><p>Sign in with your admin email or roll number and password to manage schedules, registrations, users and feedback.</p><div class="mini-orbit"><i></i><b>A</b></div></div>
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-heading"><h2>Admin login</h2><p>Secure management access</p></div>
        <a class="button button-ghost button-full" href="<?= e(url('google.php?role=admin' . (!empty($next) ? '&next=' . rawurlencode($next) : ''))) ?>">Continue with Google</a>
        <label>Admin email or roll number<input type="text" name="identifier" value="<?= e($identifier) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="190" placeholder="Enter your admin email or roll number" required></label>
        <label>Password<div class="password-field"><input id="admin-password" type="password" name="password" autocomplete="current-password" required><button type="button" data-toggle-password="admin-password">Show</button></div></label>
        <button class="button button-full" type="submit">Open admin panel</button>
        <a class="form-alt-link" href="<?= e(url('forgot-password.php?role=admin')) ?>">Forgot password?</a>
        <a class="form-alt-link" href="<?= e(url('login.php')) ?>">Attendee? Use user login →</a>
    </form>
</section>
<?php render_footer(); ?>
