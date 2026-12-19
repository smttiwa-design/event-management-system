<?php
declare(strict_types=1);

// Optional local configuration. Real server environment variables take precedence.
// This parser accepts literal KEY=value lines; it never evaluates or expands values.
$envPath = __DIR__ . '/.env';
if (is_file($envPath) && is_readable($envPath)) {
    $allowed = ['APP_URL','APP_TIMEZONE','DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS','DB_SSL_CA','DB_SESSION',
        'GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GOOGLE_REDIRECT_URI','MAIL_ENABLED','MAIL_FROM','MAIL_TRANSPORT','BREVO_API_KEY','SMTP_HOST','SMTP_PORT','SMTP_USER','SMTP_PASS','SMTP_SECURE'];
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (!in_array($key, $allowed, true) || getenv($key) !== false) continue;
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"'))
            || ($value[0] === "'" && str_ends_with($value, "'")))) $value = substr($value, 1, -1);
        putenv($key . '=' . $value);
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (getenv('RENDER') === 'true') {
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_SSL_CA'] as $required) {
            if (getenv($required) === false || getenv($required) === '') {
                error_log('Required production database configuration is missing: ' . $required);
                http_response_code(503);
                exit('The service is temporarily unavailable. Please try again later.');
            }
        }
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'event_management_local';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // TiDB Cloud and other managed MySQL hosts require TLS.
    $sslCa = getenv('DB_SSL_CA');
    if ($sslCa) {
        if (!str_starts_with($sslCa, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $sslCa)) {
            $sslCa = __DIR__ . '/' . ltrim($sslCa, '/\\');
        }
        if (!is_file($sslCa) || !is_readable($sslCa)) {
            throw new RuntimeException('The configured database TLS certificate is unavailable.');
        }
        // PHP 8.5 moved the MySQL PDO constants to Pdo\Mysql and deprecated
        // the old names. Keep the old constants for PHP 8.1-8.4.
        $sslCaOption = PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
        $sslVerifyOption = PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
        $options[$sslCaOption] = $sslCa;
        $options[$sslVerifyOption] = true;
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            $options
        );
    } catch (PDOException $exception) {
        http_response_code(500);
        exit('Database connection failed. Check config.php / .env and the database installation.');
    }

    // Match the app's long-standing local MySQL SQL mode. TiDB enables
    // ONLY_FULL_GROUP_BY, which rejects the primary-key grouping used across
    // the dashboard and event queries.
    try {
        $pdo->exec("SET SESSION sql_mode = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
    } catch (PDOException $exception) {
        // Keep the server default if the account cannot change the session mode.
    }

    // TiDB defaults to UTC while the application displays Asia/Kolkata time.
    // Match the database session to the app timezone so TIMESTAMP columns and
    // reset-code cooldowns are read consistently.
    try {
        $timezone = new DateTimeZone(getenv('APP_TIMEZONE') ?: 'Asia/Kolkata');
        $offset = (new DateTimeImmutable('now', $timezone))->format('P');
        $pdo->exec('SET time_zone = ' . $pdo->quote($offset));
    } catch (Throwable $exception) {
        // Keep the server default if the timezone cannot be changed.
    }

    return $pdo;
}
