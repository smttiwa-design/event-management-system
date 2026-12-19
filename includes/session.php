<?php
declare(strict_types=1);

// Database-backed sessions for serverless hosting. Registered from
// includes/functions.php when DB_SESSION=1. Local XAMPP keeps file sessions.

final class EmsDbSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $statement = $this->pdo->prepare('SELECT data FROM php_sessions WHERE id = ? AND expires_at > ?');
        $statement->execute([$id, time()]);
        $data = $statement->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    public function validateId(string $id): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM php_sessions WHERE id = ? AND expires_at > ?');
        $statement->execute([$id, time()]);
        return (bool)$statement->fetchColumn();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $statement = $this->pdo->prepare('UPDATE php_sessions SET expires_at = ? WHERE id = ? AND expires_at > ?');
        return $statement->execute([time() + 3600, $id, time()]);
    }

    public function write(string $id, string $data): bool
    {
        $expires = time() + 3600;
        $statement = $this->pdo->prepare('INSERT INTO php_sessions (id, data, expires_at) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE data = ?, expires_at = ?');
        $written = $statement->execute([$id, $data, $expires, $data, $expires]);
        // Serverless PHP runs GC unpredictably; prune expired sessions
        // occasionally so the table does not grow without bound.
        if ($written && random_int(1, 100) === 1) {
            $this->gc(0);
        }
        return $written;
    }

    public function destroy(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
        return $statement->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->pdo->prepare('DELETE FROM php_sessions WHERE expires_at <= ?');
        $statement->execute([time()]);
        return $statement->rowCount();
    }
}
