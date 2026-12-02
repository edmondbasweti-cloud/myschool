<?php

declare(strict_types=1);

namespace E2060\Services;

use PDO;
use RuntimeException;

final class PlatformSettingsService
{
    private ?PDO $registryPdo = null;

    public function defaults(): array
    {
        return [
            'company_name' => trim((string)($_ENV['BILLING_COMPANY_NAME'] ?? 'EBAS SOFTWARES')),
            'company_email' => trim((string)($_ENV['BILLING_CONTACT_EMAIL'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? '')),
            'support_email' => trim((string)($_ENV['BILLING_SUPPORT_EMAIL'] ?? $_ENV['BILLING_CONTACT_EMAIL'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? '')),
            'support_phone' => trim((string)($_ENV['BILLING_SUPPORT_PHONE'] ?? $_ENV['BILLING_CONTACT_PHONE'] ?? '')),
            'company_address' => trim((string)($_ENV['BILLING_COMPANY_ADDRESS'] ?? '')),
            'company_website' => trim((string)($_ENV['BILLING_COMPANY_WEBSITE'] ?? '')),
            'business_registration' => trim((string)($_ENV['BILLING_BUSINESS_REGISTRATION'] ?? '')),
            'mpesa_paybill' => trim((string)($_ENV['MPESA_PAYBILL_NUMBER'] ?? '')),
            'mpesa_account_name' => trim((string)($_ENV['MPESA_ACCOUNT_NAME'] ?? '')),
            'mpesa_phone' => trim((string)($_ENV['MPESA_PHONE'] ?? '')),
            'invoice_due_days' => trim((string)($_ENV['BILLING_INVOICE_DUE_DAYS'] ?? '7')),
        ];
    }

    public function get(): array
    {
        $settings = $this->defaults();
        $rows = $this->registry()->query(
            'SELECT setting_key, setting_value FROM platform_settings'
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $key = (string)$row['setting_key'];
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (string)$row['setting_value'];
            }
        }

        return $settings;
    }

    public function save(array $settings, string $actorEmail): void
    {
        $allowedKeys = array_keys($this->defaults());
        if (array_diff($allowedKeys, array_keys($settings)) !== []) {
            throw new \InvalidArgumentException('Platform settings are incomplete.');
        }

        $pdo = $this->registry();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare("
                INSERT INTO platform_settings (setting_key, setting_value, updated_by)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by),
                    updated_at = CURRENT_TIMESTAMP
            ");
            foreach ($allowedKeys as $key) {
                if (!is_string($settings[$key])) {
                    throw new \InvalidArgumentException("The {$key} platform setting must be text.");
                }
                $statement->execute([$key, trim($settings[$key]), $actorEmail]);
            }

            $event = $pdo->prepare("
                INSERT INTO platform_security_events
                    (event_type, outcome, actor_email, ip_address, user_agent, details)
                VALUES ('settings.updated', 'success', ?, ?, ?, ?)
            ");
            $event->execute([
                $actorEmail,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'Updated platform company, invoice, or payment settings.',
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $host = $_ENV['REGISTRY_DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost';
        $port = (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT'] ?? 3306);
        $database = $_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry';
        $username = $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '';

        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
            throw new RuntimeException('Invalid registry database name.');
        }

        $this->registryPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return $this->registryPdo;
    }
}
