<?php
declare(strict_types=1);

// General helpers and session setup
if (getenv('DB_SESSION') === '1') {
    require_once __DIR__ . '/session.php';
    session_set_save_handler(new EmsDbSessionHandler(db()), true);
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax',
        'cookie_secure' => getenv('RENDER') === 'true' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'), 'use_strict_mode' => true]);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $configured = getenv('APP_URL');
    if ($configured) {
        $base = rtrim($configured, '/');
    } else {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = str_contains($script, '/admin/') ? dirname(dirname($script)) : dirname($script);
        $base = $base === '/' ? '' : rtrim($base, '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page, and try again.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    return $date && $date->format('Y-m-d\TH:i') === $value;
}

function status_label(string $status): string
{
    return match ($status) {
        'draft' => 'Pending',
        'published' => 'Approved',
        'pending' => 'Pending',
        'upcoming' => 'Upcoming',
        'ongoing' => 'Ongoing',
        'completed' => 'Completed',
        'interested' => 'Interested',
        'registered' => 'Registered',
        'cancelled' => 'Cancelled',
        default => ucfirst($status),
    };
}

function event_live_state(array $event): string
{
    if (($event['status'] ?? 'draft') === 'draft') {
        return 'pending';
    }

    if (($event['status'] ?? '') === 'completed') {
        return 'completed';
    }

    // Fail safely when a custom query does not include both schedule fields.
    if (empty($event['starts_at']) || empty($event['ends_at'])) {
        return 'upcoming';
    }

    $now = time();
    $startsAt = strtotime((string)$event['starts_at']);
    $endsAt = strtotime((string)$event['ends_at']);

    if ($now >= $endsAt) {
        return 'completed';
    }
    if ($now >= $startsAt && $now < $endsAt) {
        return 'ongoing';
    }
    return 'upcoming';
}

function event_iso(string $date): string
{
    return date(DATE_ATOM, strtotime($date));
}

function event_image_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }
    // New uploads live in the database so they survive serverless deployments.
    if (preg_match('#^db:([a-f0-9]{32})$#', $path, $matches)) {
        return url('event-image.php?name=' . $matches[1]);
    }
    // Existing local XAMPP uploads keep working.
    if (!preg_match('#^uploads/events/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        return null;
    }
    if (!is_file(dirname(__DIR__) . '/' . $path)) {
        return null;
    }
    return url($path);
}

function validate_event_image_upload(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'The image could not be uploaded. Try a smaller JPG, PNG or WebP file.';
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > 4 * 1024 * 1024) {
        return 'The event image must be smaller than 4 MB.';
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return 'The uploaded image is invalid.';
    }
    if (!class_exists('finfo')) {
        return 'Image uploads require the PHP fileinfo extension to be enabled.';
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensions = @getimagesize($file['tmp_name']);
    if (!in_array($mime, $allowed, true) || !$dimensions) {
        return 'Only genuine JPG, PNG and WebP images are allowed.';
    }
    if ($dimensions[0] > 12000 || $dimensions[1] > 12000) {
        return 'The image dimensions are too large.';
    }
    return null;
}

function store_event_image(array $file): string
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Unsupported event image type.');
    }

    $data = file_get_contents($file['tmp_name']);
    if ($data === false) {
        throw new RuntimeException('The event image could not be read.');
    }

    $name = bin2hex(random_bytes(16));
    $statement = db()->prepare('INSERT INTO event_images (name, mime, bytes, data) VALUES (?, ?, ?, ?)');
    $statement->bindValue(1, $name);
    $statement->bindValue(2, $mime);
    $statement->bindValue(3, strlen($data), PDO::PARAM_INT);
    $statement->bindValue(4, $data, PDO::PARAM_LOB);
    $statement->execute();
    return 'db:' . $name;
}

function delete_event_image(?string $path): void
{
    if (!$path) {
        return;
    }
    if (preg_match('#^db:([a-f0-9]{32})$#', $path, $matches)) {
        try {
            db()->prepare('DELETE FROM event_images WHERE name = ?')->execute([$matches[1]]);
        } catch (PDOException $exception) {
            // Older databases without the event_images table can still delete events.
        }
        return;
    }
    if (!preg_match('#^uploads/events/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        return;
    }
    $absolutePath = dirname(__DIR__) . '/' . $path;
    if (is_file($absolutePath)) {
        unlink($absolutePath);
    }
}

// Profile photos are stored in the database for the same reason as event
// covers: Vercel's function filesystem does not keep uploaded files.
function validate_profile_photo_upload(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Choose a photo to upload.';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'The photo could not be uploaded. Use a JPG, PNG or WebP file smaller than 2 MB.';
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > 2 * 1024 * 1024) {
        return 'The profile photo must be 2 MB or smaller.';
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return 'The uploaded photo is invalid.';
    }
    if (!class_exists('finfo')) {
        return 'Photo uploads require the PHP fileinfo extension to be enabled.';
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensions = @getimagesize($file['tmp_name']);
    if (!in_array($mime, $allowed, true) || !$dimensions) {
        return 'Only genuine JPG, PNG and WebP photos are allowed.';
    }
    if ($dimensions[0] < 32 || $dimensions[1] < 32) {
        return 'The photo is too small. Choose an image at least 32 x 32 pixels.';
    }
    if ($dimensions[0] > 10000 || $dimensions[1] > 10000) {
        return 'The photo dimensions are too large.';
    }
    return null;
}

function store_profile_photo(int $userId, array $file): void
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Unsupported profile photo type.');
    }

    $data = file_get_contents($file['tmp_name']);
    if ($data === false || $data === '') {
        throw new RuntimeException('The profile photo could not be read.');
    }

    $statement = db()->prepare('INSERT INTO profile_photos (user_id, version, mime, bytes, data)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE version = VALUES(version), mime = VALUES(mime), bytes = VALUES(bytes), data = VALUES(data)');
    $statement->bindValue(1, $userId, PDO::PARAM_INT);
    $statement->bindValue(2, bin2hex(random_bytes(6)));
    $statement->bindValue(3, $mime);
    $statement->bindValue(4, strlen($data), PDO::PARAM_INT);
    $statement->bindValue(5, $data, PDO::PARAM_LOB);
    $statement->execute();
}

function delete_profile_photo(int $userId): void
{
    db()->prepare('DELETE FROM profile_photos WHERE user_id = ?')->execute([$userId]);
}

function profile_photo_meta(int $userId): ?array
{
    try {
        $statement = db()->prepare('SELECT version, mime, bytes FROM profile_photos WHERE user_id = ? LIMIT 1');
        $statement->execute([$userId]);
        $photo = $statement->fetch();
        return $photo ?: null;
    } catch (PDOException $exception) {
        // Older databases without the profile_photos table still load normally.
        return null;
    }
}

function profile_photo_url(?array $photo, int $userId): ?string
{
    if (!$photo || empty($photo['version'])) {
        return null;
    }
    return url('avatar.php?u=' . $userId . '&v=' . rawurlencode((string)$photo['version']));
}

function profile_photo_versions(array $userIds): array
{
    $ids = [];
    foreach ($userIds as $userId) {
        $userId = (int)$userId;
        if ($userId > 0) {
            $ids[$userId] = true;
        }
    }
    if (!$ids) {
        return [];
    }
    $ids = array_keys($ids);
    try {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = db()->prepare("SELECT user_id, version FROM profile_photos WHERE user_id IN ({$placeholders})");
        $statement->execute($ids);
        $versions = [];
        foreach ($statement->fetchAll() as $photo) {
            $versions[(int)$photo['user_id']] = (string)$photo['version'];
        }
        return $versions;
    } catch (PDOException $exception) {
        // Older databases without the profile_photos table still load normally.
        return [];
    }
}

function status_class(string $status): string
{
    return 'status status-' . preg_replace('/[^a-z-]/', '', strtolower($status));
}

// Authentication and route permissions
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function logged_in(): bool
{
    return isset($_SESSION['user']);
}

function authenticate_session(array $account): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['auth_fingerprint'] = hash('sha256', $account['role'] . ':' . $account['password']);
    unset($account['password']);
    $_SESSION['user'] = $account;
}

function refresh_password_session(int $userId, string $hash): void
{
    if (logged_in() && (int)user()['id'] === $userId) {
        $_SESSION['auth_fingerprint'] = hash('sha256', user()['role'] . ':' . $hash);
        session_regenerate_id(true);
    }
}

const ACCOUNT_ROLES = [
    'user' => 'User',
    'co-head' => 'Co-head',
    'head' => 'Head',
    'convener' => 'Convener',
    'admin' => 'Admin',
];

function role_can(string $role, string $permission): bool
{
    $permissions = [
        'co-head' => ['overview', 'check-in', 'registrations'],
        'head' => ['overview', 'events', 'check-in', 'registrations', 'feedback'],
        'convener' => ['overview', 'events', 'check-in', 'registrations', 'feedback', 'reports'],
    ];
    return $role === 'admin' || in_array($permission, $permissions[$role] ?? [], true);
}

function can_manage(string $permission): bool
{
    return logged_in() && role_can(user()['role'], $permission);
}

function require_permission(string $permission): void
{
    header('X-Robots-Tag: noindex, nofollow');
    require_login();
    if (!can_manage($permission)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function require_login(?string $role = null): void
{
    header('Cache-Control: private, no-store');
    if ($role === 'admin') header('X-Robots-Tag: noindex, nofollow');
    if (!logged_in()) {
        flash('error', 'Please sign in to continue.');
        redirect('login.php');
    }

    if ($role !== null && user()['role'] !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function guest_only(): void
{
    if (logged_in()) {
        redirect('dashboard.php');
    }
}

function refresh_session_user(): void
{
    if (!logged_in()) {
        return;
    }
    $statement = db()->prepare('SELECT id, name, roll_number, college, email, phone, role, created_at, password FROM users WHERE id = ?');
    $statement->execute([user()['id']]);
    $fresh = $statement->fetch();
    $fingerprint = $_SESSION['auth_fingerprint'] ?? '';
    if ($fresh && is_string($fingerprint) && hash_equals(hash('sha256', $fresh['role'] . ':' . $fresh['password']), $fingerprint)) {
        unset($fresh['password']);
        $_SESSION['user'] = $fresh;
    } else {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

// Sign-in accepts either the account email or the roll/student ID.
function find_login_account(string $identifier, string $role = 'any'): ?array
{
    if (!in_array($role, ['any', 'user', 'admin'], true)) {
        return null;
    }
    $identifier = trim($identifier);
    if ($identifier === '') {
        return null;
    }
    $statement = db()->prepare('SELECT id, name, roll_number, college, email, phone, password, role, created_at
        FROM users WHERE (? = \'any\' OR role = ?) AND (roll_number = ? OR email = ?)
        ORDER BY (email = ?) DESC LIMIT 1');
    $statement->execute([$role, $role, normalize_roll_number($identifier), strtolower($identifier), strtolower($identifier)]);
    return $statement->fetch() ?: null;
}

// Account input and validation
function post_text(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : $default;
}

function get_text(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : $default;
}

function normalize_roll_number(string $value): string
{
    // Keep leading zeroes and punctuation: a roll number is an identifier, not an integer.
    return strtoupper(trim($value));
}

function account_input(array $defaults = []): array
{
    return [
        'name' => trim(post_text('name', $defaults['name'] ?? '')),
        'roll_number' => normalize_roll_number(post_text('roll_number', $defaults['roll_number'] ?? '')),
        'college' => trim(post_text('college', $defaults['college'] ?? '')),
        'email' => strtolower(trim(post_text('email', $defaults['email'] ?? ''))),
        'phone' => trim(post_text('phone', $defaults['phone'] ?? '')),
    ];
}

function account_errors(array $account, ?int $excludeId = null): array
{
    $errors = [];
    if (mb_strlen($account['name']) < 2 || mb_strlen($account['name']) > 100) {
        $errors['name'] = 'Name must be between 2 and 100 characters.';
    }
    if (!preg_match('/\A[A-Z0-9][A-Z0-9.\/_-]{0,49}\z/', $account['roll_number'])) {
        $errors['roll_number'] = 'Use 1 to 50 letters or numbers; dots, slashes, hyphens and underscores are allowed. No spaces.';
    }
    if (mb_strlen($account['college']) < 2 || mb_strlen($account['college']) > 190) {
        $errors['college'] = 'Enter your college name using 2 to 190 characters.';
    }
    if (strlen($account['email']) > 190 || !filter_var($account['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address (up to 190 characters).';
    }
    if ($account['phone'] !== '' && !preg_match('/\A[0-9+()\-\s]{7,30}\z/', $account['phone'])) {
        $errors['phone'] = 'Enter a valid phone number.';
    }
    if (!$errors) {
        $errors = account_duplicate_errors($account, $excludeId);
    }
    return $errors;
}

function account_duplicate_errors(array $account, ?int $excludeId = null): array
{
    $errors = [];
    foreach (['roll_number' => 'roll number', 'email' => 'email address'] as $column => $label) {
        $statement = db()->prepare("SELECT id FROM users WHERE {$column} = ? AND id <> ? LIMIT 1");
        $statement->execute([$account[$column], $excludeId ?? 0]);
        if ($statement->fetch()) {
            $errors[$column] = 'An account already uses this ' . $label . '.';
        }
    }
    return $errors;
}

function account_save_errors(PDOException $exception, array $account, ?int $excludeId = null): array
{
    // The database also enforces uniqueness when two requests arrive together.
    if ((int)($exception->errorInfo[1] ?? 0) !== 1062) {
        throw $exception;
    }
    return account_duplicate_errors($account, $excludeId)
        ?: ['roll_number' => 'This roll number or email was just used. Please try another.'];
}

function valid_account_password(string $password): bool
{
    return mb_strlen($password) >= 8 && strlen($password) <= 72 && !str_contains($password, "\0");
}

function connect_pending_google_account(array $account): bool
{
    $pending = $_SESSION['google_pending'] ?? null;
    if (!is_array($pending) || ($pending['expires'] ?? 0) < time()
        || ($pending['role'] ?? '') !== ($account['role'] ?? '')
        || strcasecmp((string)($pending['email'] ?? ''), (string)($account['email'] ?? '')) !== 0
        || empty($pending['sub'])) return false;
    $statement = db()->prepare('INSERT IGNORE INTO google_accounts (subject, user_id) VALUES (?, ?)');
    $statement->execute([$pending['sub'], $account['id']]);
    $linked = db()->prepare('SELECT user_id FROM google_accounts WHERE subject = ?');
    $linked->execute([$pending['sub']]);
    if ((int)$linked->fetchColumn() !== (int)$account['id']) return false;
    unset($_SESSION['google_pending']);
    return true;
}
