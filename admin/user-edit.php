<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = db()->prepare('SELECT id, name, roll_number, college, email, phone, role, created_at FROM users WHERE id = ?');
$statement->execute([$id ?: 0]);
$account = $statement->fetch();
if (!$account) {
    flash('error', 'User not found.');
    redirect('admin/users.php');
}
$errors = [];
if (is_post()) {
    verify_csrf();
    $account = array_merge($account, account_input());
    $account['role'] = post_text('role');
    $errors = account_errors($account, (int)$id);
    if (!in_array($account['role'], array_keys(ACCOUNT_ROLES), true)) $errors['role'] = 'Choose a valid role.';
    if ((int)$id === (int)user()['id'] && $account['role'] !== 'admin') $errors['role'] = 'You cannot remove your own admin access.';
    if (!$errors) {
        try {
            $statement = db()->prepare('UPDATE users SET name = ?, roll_number = ?, college = ?, email = ?, phone = ?, role = ? WHERE id = ?');
            $statement->execute([$account['name'], $account['roll_number'], $account['college'], $account['email'], $account['phone'] ?: null, $account['role'], $id]);
            if ((int)$id === (int)user()['id']) refresh_session_user();
            flash('success', 'Account updated.');
            redirect('admin/users.php');
        } catch (PDOException $exception) {
            $errors = account_save_errors($exception, $account, (int)$id);
        }
    }
}
$photo = profile_photo_meta((int)$account['id']);
$photoUrl = profile_photo_url($photo, (int)$account['id']);
$pageTitle = 'Edit account';
render_header($pageTitle);
?>
<section class="page-head container"><a class="back-link" href="<?= e(url('admin/users.php')) ?>">← User management</a><span class="eyebrow">Account record</span><h1>Edit account.</h1><p>Update the name, roll number, college and access for this account.</p></section>
<section class="container narrow section-tight">
    <form class="form-card" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="admin-photo-panel">
            <?= render_account_avatar((int)$account['id'], $account['name'], $photo['version'] ?? null, 'avatar admin-photo') ?>
            <div>
                <h3>Profile photo</h3>
                <p>Use this photo to verify the attendee at check-in.</p>
                <?php if ($photoUrl): ?><a class="text-link" href="<?= e($photoUrl) ?>" target="_blank" rel="noopener">Open full size →</a><?php else: ?><span class="muted">No photo uploaded.</span><?php endif; ?>
            </div>
        </div>
        <?php $showPhone = true; render_account_fields($account, $errors, $showPhone ?? false); ?>
        <label>Role<select name="role"><?php foreach (ACCOUNT_ROLES as $key => $label): ?><option value="<?= e($key) ?>" <?= $account['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['role'] ?? '') ?></small></label>
        <div class="form-actions"><a class="button button-ghost" href="<?= e(url('admin/users.php')) ?>">Cancel</a><button class="button" type="submit">Save changes</button></div>
    </form>
</section>
<?php render_footer(); ?>
