<?php
require_once __DIR__ . '/includes/bootstrap.php';
guest_only();
$errors = [];
$account = account_input();
if (!is_post() && !empty($_SESSION['google_pending']) && $_SESSION['google_pending']['expires'] >= time()) {
    $account['email'] = $_SESSION['google_pending']['email'];
}
$interests = interest_input();
$next = post_text('next', get_text('next'));
if (!preg_match('/^event-detail\.php\?id=\d+$/', $next)) $next = '';

if (is_post()) {
    verify_csrf();
    if (!action_throttle('register', 10, 3600)) {
        http_response_code(429);
        $errors['form'] = 'Too many registration attempts. Please try again later.';
    }
    $password = post_text('password');
    $confirm = post_text('confirm_password');
    if (!$errors) $errors = account_errors($account);
    if (!valid_account_password($password)) $errors['password'] = 'Use a password of at least 8 characters, up to 72 bytes.';
    if ($password !== $confirm) $errors['confirm_password'] = 'Passwords do not match.';

    if (!$errors) {
        try {
            db()->beginTransaction();
            $statement = db()->prepare("INSERT INTO users (name, roll_number, college, email, password, role) VALUES (?, ?, ?, ?, ?, 'user')");
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $statement->execute([$account['name'], $account['roll_number'], $account['college'], $account['email'], $passwordHash]);
            $account['id'] = (int)db()->lastInsertId();
            $account['role'] = 'user';
            save_interests($account['id'], $interests);
            $googleLinked = connect_pending_google_account($account);
            db()->commit();
            if ($googleLinked) {
                $account['password'] = $passwordHash;
                authenticate_session($account);
                redirect($next ?: 'user-dashboard.php');
            }
            flash('success', 'Account created. Sign in with your roll number or email and your password.');
            redirect('login.php' . ($next ? '?next=' . rawurlencode($next) : ''));
        } catch (PDOException $exception) {
            if (db()->inTransaction()) db()->rollBack();
            $errors = account_save_errors($exception, $account);
        }
    }
}
$pageTitle = 'Create account';
render_header($pageTitle);
?>
<section class="auth-shell container">
    <div class="auth-copy"><span class="eyebrow">Event Management System</span><h1>Your next experience starts here.</h1><p>Choose your interests. Discover events. Make memories.</p><div class="mini-orbit"><i></i><b>E</b></div></div>
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <?php if (isset($errors['form'])): ?><p class="field-error"><?= e($errors['form']) ?></p><?php endif; ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-heading"><h2>Create your account</h2><p>Already a member? <a href="<?= e(url('login.php' . ($next ? '?next=' . rawurlencode($next) : ''))) ?>">Sign in</a></p></div>
        <a class="button button-ghost button-full" href="<?= e(url('google.php?role=user' . (!empty($next) ? '&next=' . rawurlencode($next) : ''))) ?>">Continue with Google</a>
        <?php render_account_fields($account, $errors, $showPhone ?? false); ?>
        <?php render_interest_fields($interests ?? []); ?>
        <div class="form-row"><label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><small class="field-error"><?= e($errors['password'] ?? '') ?></small></label><label>Confirm password<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required><small class="field-error"><?= e($errors['confirm_password'] ?? '') ?></small></label></div>
        <button class="button button-full" type="submit">Create account</button>
    </form>
</section>
<?php render_footer(); ?>
