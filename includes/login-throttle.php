<?php
declare(strict_types=1);

// Small database-backed brute-force guard for the two sign-in forms.
// Attempts are scoped to both the account identifier and the client IP so a
// failed login cannot lock the whole site for everyone behind one address.
const LOGIN_THROTTLE_WINDOW_SECONDS = 900;
const LOGIN_THROTTLE_ACCOUNT_LIMIT = 10;
const LOGIN_THROTTLE_IP_LIMIT = 30;

function login_throttle_ip(): string
{
    // Vercel overwrites x-forwarded-for with the real client address. The
    // x-vercel-forwarded-for variant survives an extra proxy in front of it.
    foreach (['HTTP_X_VERCEL_FORWARDED_FOR', 'HTTP_X_FORWARDED_FOR'] as $key) {
        $value = $_SERVER[$key] ?? '';
        if (!is_string($value) || $value === '') {
            continue;
        }
        foreach (explode(',', $value) as $candidate) {
            $candidate = trim($candidate);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($remote) && filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function login_throttle_hash(string $value): string
{
    $packed = @inet_pton($value);
    return hash('sha256', $packed !== false ? $packed : $value);
}

function login_throttle_identifier_hash(string $identifier, string $role): string
{
    return hash('sha256', $role . '|' . strtolower(trim($identifier)));
}

function login_throttle_blocked(string $identifier, string $role): bool
{
    $identifierHash = login_throttle_identifier_hash($identifier, $role);
    $ipHash = login_throttle_hash(login_throttle_ip());
    $since = date('Y-m-d H:i:s', time() - LOGIN_THROTTLE_WINDOW_SECONDS);

    try {
        $statement = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier_hash = ? AND ip_hash = ? AND attempted_at >= ?');
        $statement->execute([$identifierHash, $ipHash, $since]);
        if ((int)$statement->fetchColumn() >= LOGIN_THROTTLE_ACCOUNT_LIMIT) {
            return true;
        }

        $statement = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND attempted_at >= ?');
        $statement->execute([$ipHash, $since]);
        return (int)$statement->fetchColumn() >= LOGIN_THROTTLE_IP_LIMIT;
    } catch (PDOException $exception) {
        // Never take sign-in down if an older database has not run the
        // upgrade script yet.
        error_log('Login throttle check failed: ' . $exception->getMessage());
        return false;
    }
}

function login_throttle_record_failure(string $identifier, string $role): void
{
    try {
        $statement = db()->prepare('INSERT INTO login_attempts (identifier_hash, ip_hash) VALUES (?, ?)');
        $statement->execute([
            login_throttle_identifier_hash($identifier, $role),
            login_throttle_hash(login_throttle_ip()),
        ]);

        // Keep the table tiny without adding work to every sign-in.
        if (random_int(1, 50) === 1) {
            db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
                ->execute([date('Y-m-d H:i:s', time() - 7 * 86400)]);
        }
    } catch (PDOException $exception) {
        error_log('Login throttle write failed: ' . $exception->getMessage());
    }
}

function login_throttle_clear(string $identifier, string $role): void
{
    try {
        db()->prepare('DELETE FROM login_attempts WHERE identifier_hash = ? AND ip_hash = ?')
            ->execute([
                login_throttle_identifier_hash($identifier, $role),
                login_throttle_hash(login_throttle_ip()),
            ]);
    } catch (PDOException $exception) {
        error_log('Login throttle clear failed: ' . $exception->getMessage());
    }
}

function login_throttle_message(): string
{
    return 'Too many sign-in attempts. Please wait 15 minutes and try again.';
}
