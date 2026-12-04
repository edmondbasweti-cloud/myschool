<?php
declare(strict_types=1);

namespace E2060\Core;

use PDO;
use PDOException;
use PDOStatement;
use Exception;

/**
 * Database Connection Manager
 *
 * Provides secure PDO database connectivity with prepared statements.
 * Supports dynamic tenant switching for multitenant operation.
 */
class Database
{
    private ?PDO $pdo = null;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    // ----------------------------------------------------------------
    // Multitenant support
    // ----------------------------------------------------------------

    /**
     * Switch to a different tenant database.
     * Closes the current connection so the next query opens a fresh one.
     */
    public function switchTenant(array $tenantDbConfig): void
    {
        $this->config = $tenantDbConfig;
        $this->pdo    = null; // force reconnect on next use
    }

    /**
     * Return the name of the currently configured database.
     */
    public function currentDatabase(): string
    {
        return $this->config['database'] ?? '';
    }

    public function useSharedConnection(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    // ----------------------------------------------------------------
    // Connection
    // ----------------------------------------------------------------

    /**
     * Get PDO connection (lazy loading)
     */
    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }

    /**
     * Establish database connection
     */
    private function connect(): void
    {
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['connection'],
            $this->config['host'],
            $this->config['port'],
            $this->config['database'],
            $this->config['charset']
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                DatabaseConnectionOptions::forHost($this->config['host'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ])
            );
        } catch (PDOException $e) {
            $isProduction = strtolower((string)($_ENV['APP_ENV'] ?? '')) === 'production';
            throw new Exception($isProduction
                ? 'Database connection failed. Please contact the administrator.'
                : 'Database connection failed: ' . $e->getMessage()
            );
        }
    }

    // ----------------------------------------------------------------
    // Query helpers
    // ----------------------------------------------------------------

    /**
     * Execute a SELECT query and return all rows.
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a SELECT query and return a single row.
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Execute an INSERT, UPDATE, or DELETE query.
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        return $stmt->rowCount();
    }

    private function prepareAndExecute(string $sql, array $params): PDOStatement
    {
        $stmt = $this->getConnection()->prepare($sql);
        $position = 1;

        foreach ($params as $key => $value) {
            $parameter = is_int($key)
                ? $position++
                : ':' . ltrim((string)$key, ':');
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value) => PDO::PARAM_INT,
                is_resource($value) => PDO::PARAM_LOB,
                default => PDO::PARAM_STR,
            };

            $stmt->bindValue($parameter, $value, $type);
        }

        $stmt->execute();
        return $stmt;
    }

    /**
     * Get last insert ID.
     */
    public function lastInsertId(): string
    {
        return $this->getConnection()->lastInsertId();
    }

    // ----------------------------------------------------------------
    // Transactions
    // ----------------------------------------------------------------

    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    public function rollback(): bool
    {
        return $this->getConnection()->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->getConnection()->inTransaction();
    }
}
