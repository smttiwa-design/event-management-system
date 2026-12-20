<?php
declare(strict_types=1);

// Email-code password recovery for user and admin accounts.
// Loaded only by forgot-password.php and reset-password.php.

function password_reset_role(): string
{
    $role = $_POST['role'] ?? $_GET['role'] ?? 'any';
    return is_string($role) && in_array($role, ['user', 'admin'], true) ? $role : 'any';
}

function password_reset_login_path(string $role): string
{
    return 'login.php';
}

function password_reset_request_path(string $role): string
{
    return 'forgot-password.php' . ($role === 'any' ? '' : '?role=' . $role);
}

function password_reset_mail_ready(): bool
{
    return system_mail_ready();
}

function password_reset_find_user(string $email, string $role): ?array
{
    $statement = db()->prepare("SELECT id, name, email, role FROM users WHERE (email = ? OR roll_number = ?) AND (? = 'any' OR role = ?) ORDER BY (email = ?) DESC LIMIT 1");
    $statement->execute([strtolower($email), normalize_roll_number($email), $role, $role, strtolower($email)]);
    return $statement->fetch() ?: null;
}

// Always reports success to the browser so the page cannot be used to discover accounts.
function password_reset_request(string $email, string $role): array
{
    $user = password_reset_find_user($email, $role);
    if (!$user) {
        return ['user_id' => 0, 'email' => $email, 'sent' => false, 'recent' => false];
    }

    $code = (string)random_int(100000, 999999);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Serialize issuance for the same account and keep the existing code during cooldown.
        $lock = $pdo->prepare('SELECT id, email, role FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([$user['id']]);
        $lockedUser = $lock->fetch();
        if (!$lockedUser || strcasecmp($lockedUser['email'], $user['email']) !== 0 || $lockedUser['role'] !== $user['role']) {
            $pdo->rollBack();
            return ['user_id' => 0, 'email' => $email, 'sent' => false, 'recent' => false];
        }
        $recent = $pdo->prepare('SELECT created_at FROM password_resets WHERE user_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
        $recent->execute([$user['id']]);
        $last = $recent->fetchColumn();
        if ($last && strtotime((string)$last) > time() - 60) {
            $pdo->commit();
            return ['user_id' => (int)$user['id'], 'email' => $user['email'], 'sent' => false, 'recent' => true];
        }
        $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')->execute([$user['id']]);
        $insert = $pdo->prepare('INSERT INTO password_resets (user_id, code_hash, expires_at) VALUES (?, ?, ?)');
        $insert->execute([$user['id'], password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + 900)]);
        $resetId = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $sent = password_reset_send_code($user, $code, $user['role']);
    if (!$sent) {
        // Do not leave a code behind that the recipient never received.
        db()->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = ? AND used_at IS NULL')->execute([$resetId]);
    }

    return ['user_id' => (int)$user['id'], 'email' => $user['email'], 'sent' => $sent, 'recent' => false];
}

function password_reset_send_code(array $user, string $code, string $role): bool
{
    if (!system_mail_ready()) {
        error_log('Password reset email was not sent: mail transport is not configured.');
        return false;
    }

    $label = $role === 'admin' ? 'administrator' : 'user';
    $body = 'Hello ' . $user['name'] . ",\n\n"
        . 'Use this code to reset the ' . $label . ' password for your Event Management System account:' . "\n\n"
        . '    ' . $code . "\n\n"
        . "The code expires in 15 minutes. If you did not request a password reset, you can ignore this email.\n\n"
        . 'Event Management System';

    return send_system_mail($user['email'], 'Password reset code', $body);
}

// Returns true on success or a user-facing error message.
function password_reset_verify_code(int $userId, string $role, string $code): int|string
{
    $pdo = db();
    $account = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
    $account->execute([$userId]);
    $user = $account->fetch();
    if (!$user || ($role !== 'any' && $user['role'] !== $role)) {
        return 'That reset request is no longer valid. Start again.';
    }

    $query = $pdo->prepare('SELECT id, code_hash, expires_at, attempts FROM password_resets
        WHERE user_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
    $query->execute([$userId]);
    $reset = $query->fetch();
    if (!$reset) {
        return 'That code is invalid or has expired. Request a new one.';
    }
    if (strtotime((string)$reset['expires_at']) < time()) {
        $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$reset['id']]);
        return 'That code has expired. Request a new one.';
    }
    if ((int)$reset['attempts'] >= 5) {
        $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$reset['id']]);
        return 'Too many incorrect attempts. Request a new code.';
    }
    if (!password_verify($code, $reset['code_hash'])) {
        $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ? AND used_at IS NULL AND attempts < 5')->execute([$reset['id']]);
        return 'That code is incorrect. Check the email and try again.';
    }

    return (int)$reset['id'];
}

function password_reset_finish_verified(int $userId, string $role, int $resetId, string $password): string|true
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $accountLock = $pdo->prepare('SELECT role FROM users WHERE id = ? FOR UPDATE');
        $accountLock->execute([$userId]);
        $currentRole = $accountLock->fetchColumn();
        if (!$currentRole || ($role !== 'any' && $currentRole !== $role)) {
            $pdo->rollBack();
            return 'That reset request is no longer valid. Start again.';
        }
        // Claim this code atomically before changing the password.
        $claim = $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND used_at IS NULL AND attempts < 5 AND expires_at >= ?');
        $claim->execute([$resetId, $userId, date('Y-m-d H:i:s')]);
        if ($claim->rowCount() !== 1) {
            $pdo->rollBack();
            return 'That code is invalid or has expired. Request a new one.';
        }
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$passwordHash, $userId]);
        $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')->execute([$userId]);
        $pdo->commit();
        refresh_password_session($userId, $passwordHash);
        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function password_reset_complete(int $userId, string $role, string $code, string $password): string|true
{
    $verified = password_reset_verify_code($userId, $role, $code);
    return is_int($verified) ? password_reset_finish_verified($userId, $role, $verified, $password) : $verified;
}

function render_reset_progress(int $step): void
{
    ?>
    <ol class="reset-progress" aria-label="Password reset progress">
        <?php foreach (['Account', 'Code', 'New password'] as $index => $label):
            $number = $index + 1; ?>
            <li class="<?= $number === $step ? 'active' : ($number < $step ? 'done' : '') ?>" <?= $number === $step ? 'aria-current="step"' : '' ?>><span><?= $number < $step ? '✓' : $number ?></span><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
    <?php
}
