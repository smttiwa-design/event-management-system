<?php
require_once __DIR__ . '/includes/bootstrap.php';
guest_only();

function google_response(string $endpoint, array $options): array
{
    $handle = curl_init($endpoint);
    curl_setopt_array($handle, $options + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $body = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);
    if ($status !== 200 || !is_string($body)) throw new RuntimeException('Sign-in failed');
    return json_decode($body, true, 16, JSON_THROW_ON_ERROR);
}

$client = getenv('GOOGLE_CLIENT_ID');
$secret = getenv('GOOGLE_CLIENT_SECRET');
$callback = getenv('GOOGLE_REDIRECT_URI');
if (!$client || !$secret || !$callback) {
    flash('error', 'Google sign-in is available after the local administrator configures it. You can sign in with your email or student ID.');
    redirect(($_GET['role'] ?? '') === 'admin' ? 'admin-login.php' : 'login.php');
}

if (!isset($_GET['state'], $_GET['code']) && !isset($_GET['error'])) {
    $role = ($_GET['role'] ?? '') === 'admin' ? 'admin' : 'user';
    $state = bin2hex(random_bytes(32));
    $verifier = bin2hex(random_bytes(32));
    $next = is_string($_GET['next'] ?? null) && preg_match('/^event-detail\.php\?id=\d+$/D', $_GET['next']) ? $_GET['next'] : '';
    $_SESSION['google_attempt'] = compact('state', 'role', 'verifier', 'next') + ['expires' => time() + 600];
    $params = ['client_id' => $client, 'redirect_uri' => $callback, 'response_type' => 'code',
        'scope' => 'openid email profile', 'state' => $state, 'code_challenge_method' => 'S256',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    exit;
}

$attempt = $_SESSION['google_attempt'] ?? [];
unset($_SESSION['google_attempt']);
$login = ($attempt['role'] ?? '') === 'admin' ? 'admin-login.php' : 'login.php';
try {
    if (!$attempt || time() > $attempt['expires'] || !is_string($_GET['state'] ?? null)
        || !hash_equals($attempt['state'], $_GET['state']) || !is_string($_GET['code'] ?? null)) {
        throw new RuntimeException('Invalid sign-in attempt');
    }
    $token = google_response('https://oauth2.googleapis.com/token', [CURLOPT_POSTFIELDS => http_build_query([
        'client_id' => $client, 'client_secret' => $secret, 'code' => $_GET['code'],
        'grant_type' => 'authorization_code', 'redirect_uri' => $callback, 'code_verifier' => $attempt['verifier']])]);
    if (empty($token['access_token'])) throw new RuntimeException('Missing token');
    $info = google_response('https://openidconnect.googleapis.com/v1/userinfo', [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']]]);
    if (empty($info['sub']) || ($info['email_verified'] ?? false) !== true || !filter_var($info['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Unverified Google identity');
    }
    $stmt = db()->prepare('SELECT u.id, u.name, u.roll_number, u.college, u.email, u.phone, u.role, u.created_at FROM google_accounts g JOIN users u ON u.id=g.user_id WHERE g.subject=? AND u.role=?');
    $stmt->execute([$info['sub'], $attempt['role']]);
    if ($account = $stmt->fetch()) {
        session_regenerate_id(true);
        $_SESSION['user'] = $account;
        redirect($account['role'] === 'admin' ? 'admin/dashboard.php' : ($attempt['next'] ?: 'user-dashboard.php'));
    }
    $_SESSION['google_pending'] = ['email' => strtolower($info['email']), 'sub' => $info['sub'], 'role' => $attempt['role'], 'expires' => time()+600];
    $exists = db()->prepare('SELECT id FROM users WHERE email=? AND role=?');
    $exists->execute([$info['email'], $attempt['role']]);
    if (!$exists->fetchColumn() && $attempt['role'] === 'user') {
        flash('success', 'Complete your attendee profile to finish setting up Google sign-in.');
        redirect('register.php' . ($attempt['next'] ? '?next='.rawurlencode($attempt['next']) : ''));
    }
    flash('success', 'Sign in with your password once to connect your Google account.');
} catch (Throwable $error) {
    flash('error', 'Google sign-in could not be completed. Try again or use your password.');
}
redirect($login . (!empty($attempt['next']) ? '?next='.rawurlencode($attempt['next']) : ''));
