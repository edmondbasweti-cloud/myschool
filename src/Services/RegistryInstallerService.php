<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use RuntimeException;
use Throwable;

class RegistryInstallerService
{
    /**
     * Preview SQL statement counts without connecting to MySQL.
     *
     * @return array{database:string,host:string,port:int,files:array<string,int>}
     */
    public function preview(): array
    {
        $config = $this->configuration();
        $scripts = $this->loadScripts($config['database']);
        $files = [];
        foreach ($scripts as $path => $statements) {
            $files[$path] = count($statements);
        }

        return [
            'database' => $config['database'],
            'host' => $config['host'],
            'port' => $config['port'],
            'files' => $files,
        ];
    }

    /**
     * Create the registry and apply its base, analytics, billing, and security schemas.
     *
     * @return array{database:string,files:array<string,int>}
     */
    public function install(): array
    {
        $config = $this->configuration();
        $scripts = $this->loadScripts($config['database']);

        $pdo = new PDO(
            "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
            $config['username'],
            $config['password'],
            DatabaseConnectionOptions::forHost($config['host'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ])
        );

        $applied = [];
        foreach ($scripts as $path => $statements) {
            foreach ($statements as $index => $statement) {
                try {
                    $pdo->exec($statement);
                } catch (Throwable $e) {
                    throw new RuntimeException(
                        sprintf('%s, statement %d: %s', $path, $index + 1, $e->getMessage()),
                        0,
                        $e
                    );
                }
            }
            $applied[$path] = count($statements);
        }

        return ['database' => $config['database'], 'files' => $applied];
    }

    private function configuration(): array
    {
        $database = trim((string)($_ENV['DB_DATABASE'] ?? 'e2060_school'));
        $legacyRegistryDatabase = trim((string)($_ENV['REGISTRY_DB_NAME'] ?? ''));
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = (int)($_ENV['DB_PORT'] ?? 3306);

        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
            throw new RuntimeException('Invalid DB_DATABASE. Use 1-64 letters, numbers, or underscores.');
        }
        if ($legacyRegistryDatabase !== '' && $legacyRegistryDatabase !== $database) {
            throw new RuntimeException('REGISTRY_DB_NAME must match DB_DATABASE in single-database mode.');
        }
        if ($host === '' || !preg_match('/^[A-Za-z0-9.-]+$/D', $host)) {
            throw new RuntimeException('Invalid DB_HOST in .env.');
        }
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('Invalid DB_PORT in .env.');
        }

        return [
            'database' => $database,
            'host' => $host,
            'port' => $port,
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? '',
        ];
    }

    private function loadScripts(string $database): array
    {
        $sqlFiles = [
            'tenant_registry.sql',
            'migrations/025_tenant_analytics.sql',
            'migrations/026_billing_system.sql',
            'migrations/027_registry_admin_seed_password.sql',
            'migrations/028_plan_pricing.sql',
            'migrations/029_school_registration_requests.sql',
            'migrations/030_platform_settings_security.sql',
            'migrations/031_platform_security_ip_blocks.sql',
            'migrations/032_school_registration_details.sql',
            'migrations/033_school_registration_contact_phone.sql',
            'migrations/034_billing_manual_payment_fields.sql',
        ];
        $scripts = [];
        $databasePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database';
        foreach ($sqlFiles as $relativePath) {
            $path = $databasePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException("Unable to read SQL file: {$path}");
            }

            $scripts[$relativePath] = $this->splitSqlStatements($sql);
        }

        return $scripts;
    }

    /**
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;
        $statements = [];
        $current = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($quote !== null) {
                $current .= $char;
                if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                    $current .= $sql[++$i];
                    continue;
                }
                if ($char === $quote) {
                    if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                        $current .= $sql[++$i];
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $current .= $char;
            } elseif ($char === ';') {
                $statement = trim($current);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $current = '';
            } else {
                $current .= $char;
            }
        }

        $statement = trim($current);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }
}
