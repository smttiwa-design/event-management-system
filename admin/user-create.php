<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$account = account_input();
$role = post_text('role', 'user');
$errors = [];
if (is_post()) {
    verify_csrf();
    $errors = account_errors($account);
    if (!in_array($role, ['user', 'admin'], true)) $errors['role'] = 'Choose a valid role.';
    $password = post_text('password');
    if (!valid_account_password($password)) $errors['password'] = 'Use a password of at least 8 characters, up to 72 bytes.';
    if ($password !== post_text('confirm_password')) $errors['confirm_password'] = 'Passwords do not match.';
    if (!$errors) {
        try {
            $statement = db()->prepare('INSERT INTO users (name, roll_number, college, email, password, role) VALUES (?, ?, ?, ?, ?, ?)');
            $statement->execute([$account['name'], $account['roll_number'], $account['college'], $account['email'], password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('success', ucfirst($role) . ' account created.');
            redirect('admin/users.php');
        } catch (PDOException $exception) {
            $errors = account_save_errors($exception, $account);
        }
    }
}
$pageTitle = 'Create account';
render_header($pageTitle);
?>
<section class="page-head container"><a class="back-link" href="<?= e(url('admin/users.php')) ?>">← User management</a><span class="eyebrow">Admin / Accounts</span><h1>Create an account.</h1><p>Add a user or another administrator with their own roll number and college details.</p></section>
<section class="container narrow section-tight">
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <label>Account role<select name="role"><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select><small class="field-error"><?= e($errors['role'] ?? '') ?></small></label>
        <?php render_account_fields($account, $errors, $showPhone ?? false); ?>
        <div class="form-row"><label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><small class="field-error"><?= e($errors['password'] ?? '') ?></small></label><label>Confirm password<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required><small class="field-error"><?= e($errors['confirm_password'] ?? '') ?></small></label></div>
        <div class="form-actions"><a class="button button-ghost" href="<?= e(url('admin/users.php')) ?>">Cancel</a><button class="button" type="submit">Create account</button></div>
    </form>
</section>
<?php render_footer(); ?>
