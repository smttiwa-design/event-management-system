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
    // Render's Cloudflare edge replaces this header. Enable it only on that
    // trusted deployment; never use caller-controlled X-Forwarded-For.
    if (getenv('RENDER') === 'true') {
        $forwarded = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
        if (is_string($forwarded) && filter_var($forwarded, FILTER_VALIDATE_IP)) {
            return $forwarded;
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
        error_log('Login throttle check failed: ' . $exception->getMessage());
        // Authentication must not silently become unlimited when this table
        // is missing or the database is temporarily unavailable.
        return true;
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
        throw new RuntimeException('Sign-in is temporarily unavailable.', 0, $exception);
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

function action_throttle(string $action, int $limit, int $windowSeconds): bool
{
    $identifierHash = hash('sha256', 'action|' . $action);
    // Keep action counters separate from the sign-in IP limit in the shared table.
    $ipHash = hash('sha256', 'action|' . $action . '|' . login_throttle_ip());
    $since = date('Y-m-d H:i:s', time() - $windowSeconds);
    try {
        $statement = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier_hash = ? AND ip_hash = ? AND attempted_at >= ?');
        $statement->execute([$identifierHash, $ipHash, $since]);
        if ((int)$statement->fetchColumn() >= $limit) return false;
        db()->prepare('INSERT INTO login_attempts (identifier_hash, ip_hash) VALUES (?, ?)')
            ->execute([$identifierHash, $ipHash]);
        return true;
    } catch (PDOException $exception) {
        error_log('Action throttle failed: ' . $exception->getMessage());
        return false;
    }
}
