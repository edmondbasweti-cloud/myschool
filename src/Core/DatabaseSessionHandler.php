<?php
declare(strict_types=1);

namespace E2060\Core;

use PDO;
use RuntimeException;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private bool $tableReady = false;
    private string $scope;

    public function __construct(
        private PDO $pdo,
        string $scope
    ) {
        $this->scope = trim($scope) !== '' ? trim($scope) : '_default';
    }

    public function open(string $path, string $name): bool
    {
        $this->ensureTable();
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $statement = $this->pdo->prepare(
            'SELECT session_data FROM app_sessions WHERE session_key = ?'
        );
        $statement->execute([$this->sessionKey($id)]);
        $data = $statement->fetchColumn();

        if ($data === false) {
            return '';
        }
        if (is_resource($data)) {
            $data = stream_get_contents($data);
        }

        return is_string($data) ? $data : '';
    }

    public function write(string $id, string $data): bool
    {
        $statement = $this->pdo->prepare(
            'REPLACE INTO app_sessions (session_key, session_data, last_activity) VALUES (?, ?, ?)'
        );

        return $statement->execute([
            $this->sessionKey($id),
            $data,
            time(),
        ]);
    }

    public function destroy(string $id): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM app_sessions WHERE session_key = ?'
        );

        return $statement->execute([$this->sessionKey($id)]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM app_sessions WHERE last_activity < ?'
        );
        $statement->execute([time() - max(0, $max_lifetime)]);

        return $statement->rowCount();
    }

    public function validateId(string $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM app_sessions WHERE session_key = ?'
        );
        $statement->execute([$this->sessionKey($id)]);

        return $statement->fetchColumn() !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE app_sessions SET last_activity = ? WHERE session_key = ?'
        );
        $statement->execute([time(), $this->sessionKey($id)]);

        return $statement->rowCount() > 0 || $this->write($id, $data);
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) {
            return;
        }

        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS app_sessions (
                    session_key CHAR(64) PRIMARY KEY,
                    session_data BLOB NOT NULL,
                    last_activity INTEGER NOT NULL
                )'
            );
            $this->pdo->exec(
                'CREATE INDEX IF NOT EXISTS idx_app_sessions_last_activity
                 ON app_sessions (last_activity)'
            );
        } elseif ($driver === 'mysql') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS app_sessions (
                    session_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    session_data MEDIUMBLOB NOT NULL,
                    last_activity BIGINT UNSIGNED NOT NULL,
                    PRIMARY KEY (session_key),
                    KEY idx_app_sessions_last_activity (last_activity)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        } else {
            throw new RuntimeException('Database sessions require MySQL or SQLite.');
        }

        $this->tableReady = true;
    }

    private function sessionKey(string $id): string
    {
        return hash('sha256', $this->scope . "\0" . $id);
    }
}
