<?php
declare(strict_types=1);

namespace E2060\Core;

use PDO;
use RuntimeException;

final class DatabaseConnectionOptions
{
    public static function forHost(string $host, array $options = []): array
    {
        $host = strtolower(trim($host, " \t\n\r\0\x0B[]"));
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return $options;
        }

        $configuredCaPath = $_ENV['DB_SSL_CA'] ?? getenv('DB_SSL_CA');
        $caPath = is_string($configuredCaPath) && trim($configuredCaPath) !== ''
            ? trim($configuredCaPath)
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'certs' . DIRECTORY_SEPARATOR . 'isrgrootx1.pem';

        if (!is_file($caPath) || !is_readable($caPath)) {
            throw new RuntimeException('Database TLS CA certificate is missing or unreadable. Set DB_SSL_CA to a readable CA certificate path.');
        }

        if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            throw new RuntimeException('The pdo_mysql extension must support verified TLS connections.');
        }

        $options[constant('PDO::MYSQL_ATTR_SSL_CA')] = $caPath;
        $options[constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')] = true;

        return $options;
    }
}
