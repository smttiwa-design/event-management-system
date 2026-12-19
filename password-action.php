<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/password-reset.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function password_action_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!is_post()) {
    password_action_response(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

if (!logged_in()) {
    password_action_response(401, ['ok' => false, 'message' => 'Please sign in again to continue.']);
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    password_action_response(419, ['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}

$action = post_text('action');
$userId = (int)user()['id'];
$role = (string)user()['role'];

try {
    if ($action === 'change') {
        if (!action_throttle('password-change:' . $userId, 10, 900)) {
            password_action_response(429, ['ok' => false, 'message' => 'Too many password change attempts. Try again in 15 minutes.']);
        }
        $current = post_text('current_password');
        $password = post_text('password');
        $confirm = post_text('password_confirm');

        if ($current === '') {
            password_action_response(422, ['ok' => false, 'message' => 'Enter your current password.']);
        }
        if ($password !== $confirm) {
            password_action_response(422, ['ok' => false, 'message' => 'The two new passwords do not match.']);
        }
        if (!valid_account_password($password)) {
            password_action_response(422, ['ok' => false, 'message' => 'Use a password of at least 8 characters, up to 72 bytes.']);
        }

        $statement = db()->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $account = $statement->fetch();
        if (!$account || !password_verify($current, (string)$account['password'])) {
            password_action_response(422, ['ok' => false, 'message' => 'That current password is incorrect. Use the email code option below if you have forgotten it.']);
        }
        if (password_verify($password, (string)$account['password'])) {
            password_action_response(422, ['ok' => false, 'message' => 'Choose a new password that is different from your current one.']);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $update = db()->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?');
        $update->execute([$passwordHash, $userId, $account['password']]);
        if ($update->rowCount() !== 1) {
            password_action_response(409, ['ok' => false, 'message' => 'Your password changed. Sign in again and retry.']);
        }
        db()->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
            ->execute([$userId]);
        refresh_password_session($userId, $passwordHash);

        password_action_response(200, [
            'ok' => true,
            'message' => 'Your password has been updated. Use it the next time you sign in.',
        ]);
    }

    if ($action === 'forgot-send') {
        if (!action_throttle('password-reset-request', 10, 3600)) {
            password_action_response(429, ['ok' => false, 'message' => 'Too many reset requests. Try again later.']);
        }
        if (!password_reset_mail_ready()) {
            password_action_response(503, ['ok' => false, 'message' => 'Email delivery is not configured yet. Please contact the site administrator.']);
        }

        $email = trim((string)(user()['email'] ?? ''));
        if ($email === '') {
            password_action_response(422, ['ok' => false, 'message' => 'Your account does not have an email address. Refresh the page and try again.']);
        }

        $result = password_reset_request($email, $role);
        if ((int)$result['user_id'] < 1) {
            password_action_response(422, ['ok' => false, 'message' => 'We could not find the email address for this account. Refresh the page and try again.']);
        }
        if (!empty($result['recent'])) {
            password_action_response(200, [
                'ok' => true,
                'email' => $result['email'],
                'message' => 'A code was sent to ' . $result['email'] . ' in the last minute. Check your inbox or spam folder.',
            ]);
        }
        if (empty($result['sent'])) {
            password_action_response(502, ['ok' => false, 'message' => 'The email could not be sent right now. Please try again in a minute.']);
        }

        password_action_response(200, [
            'ok' => true,
            'email' => $result['email'],
            'message' => 'A 6-digit code is on its way to ' . $result['email'] . '.',
        ]);
    }

    if ($action === 'forgot-reset') {
        $code = (string)preg_replace('/\D+/', '', post_text('code'));
        $password = post_text('password');
        $confirm = post_text('password_confirm');

        if (!preg_match('/\A\d{6}\z/', $code)) {
            password_action_response(422, ['ok' => false, 'message' => 'Enter the 6-digit code from the email.']);
        }
        if ($password !== $confirm) {
            password_action_response(422, ['ok' => false, 'message' => 'The two new passwords do not match.']);
        }
        if (!valid_account_password($password)) {
            password_action_response(422, ['ok' => false, 'message' => 'Use a password of at least 8 characters, up to 72 bytes.']);
        }

        $result = password_reset_complete($userId, $role, $code, $password);
        if ($result !== true) {
            password_action_response(422, ['ok' => false, 'message' => $result]);
        }

        unset($_SESSION['password_reset']);
        password_action_response(200, [
            'ok' => true,
            'message' => 'Your password has been reset. Use it the next time you sign in.',
        ]);
    }

    password_action_response(400, ['ok' => false, 'message' => 'Unknown password action.']);
} catch (Throwable $exception) {
    error_log('Password action failed: ' . $exception->getMessage());
    password_action_response(500, ['ok' => false, 'message' => 'Something went wrong. Please try again.']);
}
