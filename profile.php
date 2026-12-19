<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$errors = [];
$account = account_input(user());
$photo = profile_photo_meta((int)user()['id']);
$photoUrl = profile_photo_url($photo, (int)user()['id']);
if (is_post()) {
    verify_csrf();
    $action = post_text('action');

    if ($action === 'photo-remove') {
        try {
            delete_profile_photo((int)user()['id']);
            flash('success', 'Profile photo removed.');
        } catch (Throwable $exception) {
            flash('error', 'The profile photo could not be removed. Please try again.');
        }
        redirect('profile.php');
    }

    if (isset($_FILES['photo'])) {
        $photoError = validate_profile_photo_upload($_FILES['photo']);
        if ($photoError !== null) {
            flash('error', $photoError);
            redirect('profile.php');
        }
        try {
            store_profile_photo((int)user()['id'], $_FILES['photo']);
            flash('success', 'Profile photo updated.');
        } catch (Throwable $exception) {
            flash('error', 'The profile photo could not be saved. Try a smaller JPG, PNG or WebP file.');
        }
        redirect('profile.php');
    }

    $errors = account_errors($account, (int)user()['id']);
    $emailChanged = strcasecmp($account['email'], user()['email']) !== 0;
    if (!$errors && $emailChanged) {
        if (!action_throttle('profile-email:' . (int)user()['id'], 10, 900)) {
            $errors['current_password'] = 'Too many attempts. Try again in 15 minutes.';
        } else {
            $check = db()->prepare('SELECT password FROM users WHERE id = ?');
            $check->execute([user()['id']]);
            if (!password_verify(post_text('current_password'), (string)$check->fetchColumn())) {
                $errors['current_password'] = 'Enter your current password to change your sign-in email.';
            }
        }
    }
    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $values = [$account['name'], $account['roll_number'], $account['college'], $account['email'], $account['phone'] ?: null];
            $values[] = user()['id'];
            $statement = $pdo->prepare('UPDATE users SET name = ?, roll_number = ?, college = ?, email = ?, phone = ? WHERE id = ?');
            $statement->execute($values);
            if ($emailChanged) {
                $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')->execute([user()['id']]);
            }
            $pdo->commit();
            refresh_session_user();
            flash('success', 'Profile updated.');
            redirect('profile.php');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors = account_save_errors($exception, $account, (int)user()['id']);
        }
    }
}
$pageTitle = 'Profile';
render_header($pageTitle);
?>
<section class="page-head container"><span class="eyebrow">Account</span><h1>Your profile.</h1><p>Manage your details and sign-in email.</p></section>
<section class="container section-tight">
    <div class="profile-panel">
        <header class="profile-summary">
            <button class="profile-photo-trigger" type="button" data-photo-dialog-open aria-haspopup="dialog" aria-label="<?= $photoUrl ? 'Change profile picture' : 'Add profile picture' ?>" title="<?= $photoUrl ? 'Change profile picture' : 'Add profile picture' ?>">
                <?php if ($photoUrl): ?>
                    <img class="avatar profile-photo" src="<?= e($photoUrl) ?>" alt="" width="66" height="66">
                <?php else: ?>
                    <span class="avatar profile-photo" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(user()['name'], 0, 1))) ?></span>
                <?php endif; ?>
                <span class="profile-photo-badge" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 8.5h3.2L9 6h6l1.8 2.5H20v9.5H4z"></path><circle cx="12" cy="13" r="3.2"></circle></svg>
                </span>
            </button>
            <div class="profile-summary-copy">
                <h2><?= e(user()['name']) ?></h2>
                <p>UID: <?= e(account_uid((int)user()['id'])) ?></p>
                <button type="button" class="profile-edit-photo button button-ghost button-small" data-photo-dialog-open>Change profile photo</button>
                <noscript>
                    <form class="profile-photo-fallback" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <label>Profile photo <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                        <div class="actions">
                            <button class="button button-small button-ghost" type="submit">Upload photo</button>
                            <?php if ($photoUrl): ?>
                                <button class="link-danger" type="submit" name="action" value="photo-remove" formnovalidate>Remove</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </noscript>
            </div>
            <div class="profile-summary-meta">
                <span class="<?= e(status_class(user()['role'])) ?>"><?= e(ucfirst(user()['role'])) ?></span>
                <small>Member since <?= date('F Y', strtotime(user()['created_at'])) ?></small>
            </div>
        </header>
        <form class="profile-form" method="post" novalidate>
            <?= csrf_field() ?>
            <section class="profile-section">
                <div class="profile-section-head">
                    <h3>Personal details</h3>
                    <p>These details appear on your event registrations and passes.</p>
                </div>
                <div class="profile-fields"><?php render_account_fields($account, $errors, true); ?>
                    <label>Current password (only when changing email)
                        <input type="password" name="current_password" autocomplete="current-password">
                        <small>Confirms your identity before changing the recovery email.</small>
                        <small class="field-error"><?= e($errors['current_password'] ?? '') ?></small>
                    </label>
                </div>
            </section>
            <section class="profile-section">
                <div class="profile-section-head">
                    <h3>Sign-in and security</h3>
                    <p>Sign in with either your student ID or email address. Changing either one here updates your sign-in immediately.</p>
                </div>
                <div class="profile-security">
                    <span class="profile-security-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="4" y="10" width="16" height="10" rx="2.5"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path><path d="M12 14v2"></path></svg>
                    </span>
                    <div class="profile-security-copy">
                        <span class="security-eyebrow">Password</span>
                        <strong>Change your password</strong>
                        <p>Confirm your current password, then choose a new one. If you have forgotten it, use an email code without leaving this page.</p>
                        <div class="security-chips">
                            <span><b aria-hidden="true">✓</b> Current password</span>
                            <span><b aria-hidden="true">✓</b> Email code fallback</span>
                        </div>
                    </div>
                    <a class="button button-ghost" href="<?= e(url('forgot-password.php' . (user()['role'] === 'admin' ? '?role=admin' : ''))) ?>" data-password-dialog-open>Change password <span aria-hidden="true">→</span></a>
                </div>
                <p class="profile-security-tip"><span aria-hidden="true">ⓘ</span> We will never ask for your password or sign-in code over email or chat.</p>
            </section>
            <div class="profile-actions"><button class="button" type="submit">Save changes</button></div>
        </form>
    </div>
</section>
<dialog class="photo-dialog" data-photo-dialog aria-labelledby="photo-dialog-title">
    <div class="photo-dialog-card">
        <header class="photo-dialog-head">
            <button class="photo-dialog-close" type="button" data-photo-dialog-close aria-label="Close">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12"></path><path d="M18 6L6 18"></path></svg>
            </button>
            <h2 id="photo-dialog-title"><?= $photoUrl ? 'Change profile picture' : 'Add profile picture' ?></h2>
        </header>
        <section class="photo-dialog-preview-panel" aria-label="Profile photo preview">
            <h3>Profile photo</h3>
            <div class="photo-dialog-preview">
                <?php if ($photoUrl): ?>
                    <img src="<?= e($photoUrl) ?>" alt="Current profile picture" width="116" height="116">
                <?php else: ?>
                    <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr(user()['name'], 0, 1))) ?></span>
                <?php endif; ?>
            </div>
        </section>
        <section class="photo-camera" data-photo-camera hidden aria-label="Camera">
            <div class="photo-camera-stage">
                <video data-photo-camera-video autoplay playsinline muted></video>
                <img data-photo-camera-preview alt="Captured photo preview" hidden>
            </div>
            <p class="photo-camera-status" data-photo-camera-status role="status"></p>
            <div class="photo-camera-actions">
                <button class="button" type="button" data-photo-camera-capture disabled>Capture photo</button>
                <button class="button button-ghost" type="button" data-photo-camera-retake hidden>Retake</button>
                <button class="button button-ghost" type="button" data-photo-camera-cancel>Cancel</button>
            </div>
        </section>
        <div class="photo-dialog-list">
            <form class="photo-dialog-form" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <label class="photo-dialog-row">
                    <span class="photo-dialog-row-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 16V4"></path><path d="M7 9l5-5 5 5"></path><path d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"></path></svg>
                    </span>
                    <span class="photo-dialog-row-label">Upload from device</span>
                    <input class="sr-only" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-upload>
                </label>
            </form>
            <button class="photo-dialog-row" type="button" data-photo-camera-open>
                <span class="photo-dialog-row-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 8.5h3.2L9 6h6l1.8 2.5H20v9.5H4z"></path><circle cx="12" cy="13" r="3.2"></circle></svg>
                </span>
                <span class="photo-dialog-row-label">Take a picture</span>
            </button>
            <?php if ($photoUrl): ?>
                <form class="photo-dialog-form" method="post">
                    <?= csrf_field() ?>
                    <button class="photo-dialog-row photo-dialog-row-danger" type="submit" name="action" value="photo-remove" formnovalidate>
                        <span class="photo-dialog-row-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 7h16"></path><path d="M9 7V5h6v2"></path><path d="M6.5 7l.8 13h9.4l.8-13"></path><path d="M10 11v6m4-6v6"></path></svg>
                        </span>
                        <span class="photo-dialog-row-label">Remove photo</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <form class="photo-dialog-form photo-camera-form" method="post" enctype="multipart/form-data" data-photo-camera-form hidden>
            <?= csrf_field() ?>
            <input type="file" name="photo" accept="image/*" capture="user" data-photo-camera-native>
        </form>
        <p class="photo-dialog-note">
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"></rect><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"></path></svg>
            <span>JPG, PNG or WebP, up to 2 MB. Visible to you and event admins for verification.</span>
        </p>
    </div>
</dialog>
<dialog class="photo-dialog password-dialog" data-password-dialog aria-labelledby="password-dialog-title">
    <div class="photo-dialog-card">
        <header class="photo-dialog-head">
            <button class="photo-dialog-close" type="button" data-password-dialog-close aria-label="Close">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12"></path><path d="M18 6L6 18"></path></svg>
            </button>
            <h2 id="password-dialog-title">Change password</h2>
        </header>
        <div class="password-dialog-body">
            <div data-password-change-view>
                <p class="password-dialog-intro">Enter your current password, then choose a new one. New passwords need at least 8 characters.</p>
                <form class="password-form" method="post" action="<?= e(url('password-action.php')) ?>" data-password-change-form novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change">
                    <label for="password-current">Current password</label>
                    <div class="password-field">
                        <input id="password-current" type="password" name="current_password" autocomplete="current-password" required>
                        <button type="button" data-toggle-password="password-current">Show</button>
                    </div>
                    <label for="password-change-new">New password</label>
                    <div class="password-field">
                        <input id="password-change-new" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button type="button" data-toggle-password="password-change-new">Show</button>
                    </div>
                    <label for="password-change-confirm">Confirm new password</label>
                    <div class="password-field">
                        <input id="password-change-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button type="button" data-toggle-password="password-change-confirm">Show</button>
                    </div>
                    <p class="password-error" data-password-change-error role="alert" hidden></p>
                    <button class="button button-full" type="submit">Update password</button>
                </form>
                <button class="password-forgot" type="button" data-password-forgot>Forgot your current password?</button>
            </div>
            <div data-password-reset-view hidden>
                <button class="password-back" type="button" data-password-back><span aria-hidden="true">←</span> Back to change password</button>
                <p class="password-dialog-intro password-dialog-intro-tight" data-password-reset-intro>We will email a 6-digit code to</p>
                <p class="password-dialog-email"><?= e(user()['email']) ?></p>
                <p class="password-dialog-expiry">It expires in 15 minutes.</p>
                <p class="password-status" data-password-reset-status role="status" hidden></p>
                <button class="button button-full" type="button" data-password-send>Email me a code</button>
                <form class="password-form" method="post" action="<?= e(url('password-action.php')) ?>" data-password-reset-form novalidate hidden>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="forgot-reset">
                    <label for="password-code">6-digit code</label>
                    <input id="password-code" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required>
                    <label for="password-reset-new">New password</label>
                    <div class="password-field">
                        <input id="password-reset-new" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button type="button" data-toggle-password="password-reset-new">Show</button>
                    </div>
                    <label for="password-reset-confirm">Confirm new password</label>
                    <div class="password-field">
                        <input id="password-reset-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button type="button" data-toggle-password="password-reset-confirm">Show</button>
                    </div>
                    <p class="password-error" data-password-reset-error role="alert" hidden></p>
                    <button class="button button-full" type="submit">Reset password</button>
                </form>
            </div>
            <div class="password-success" data-password-success-view hidden>
                <span class="password-success-icon" aria-hidden="true">✓</span>
                <h3>Password updated</h3>
                <p data-password-success-message>Your password has been changed. Use it the next time you sign in.</p>
                <button class="button button-full" type="button" data-password-done>Done</button>
            </div>
        </div>
    </div>
</dialog>
<?php render_footer(); ?>
