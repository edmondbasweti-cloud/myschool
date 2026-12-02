<?php

declare(strict_types=1);

namespace E2060\Services;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

class SchoolInformationService
{
    private const FIELDS = [
        'name',
        'code',
        'motto',
        'principal',
        'email',
        'phone',
        'address',
    ];

    private bool $setupComplete = true;

    public function __construct(private ?string $path = null)
    {
        // If no path given, use per-tenant storage if a tenant is active,
        // otherwise fall back to the default location.
        if ($this->path === null) {
            $slug = $_ENV['TENANT_SLUG'] ?? '';
            if ($slug !== '') {
                $tenantConfigDir = BASE_PATH . '/storage/tenants/' . $slug . '/config';
                $tenantPath      = $tenantConfigDir . '/school.json';
                // If tenant-specific file exists, use it; otherwise fall back
                // so existing single-school deployments keep working.
                $this->path = is_file($tenantPath)
                    ? $tenantPath
                    : BASE_PATH . '/storage/config/school.json';
            } else {
                $this->path = BASE_PATH . '/storage/config/school.json';
            }
        }
    }

    public function get(): array
    {
        if (!is_file($this->path)) {
            $this->setupComplete = false;
            return [];
        }

        $contents = file_get_contents($this->path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read the saved school information.');
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The saved school information is invalid.', 0, $exception);
        }

        if (!is_array($data)) {
            throw new RuntimeException('The saved school information must be a JSON object.');
        }
        if (array_key_exists('setup_complete', $data) && !is_bool($data['setup_complete'])) {
            throw new RuntimeException('The school setup status has an invalid value.');
        }
        $this->setupComplete = array_key_exists('setup_complete', $data)
            ? $data['setup_complete']
            : true;

        $information = [];
        foreach (self::FIELDS as $field) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                throw new RuntimeException('A saved school information field has an invalid value.');
            }
            $information[$field] = trim($data[$field] ?? '');
        }

        return $information;
    }

    public function isSetupComplete(): bool
    {
        $this->get();
        return $this->setupComplete;
    }

    public function save(array $information, bool $setupComplete = false): void
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $information) || !is_string($information[$field])) {
                throw new InvalidArgumentException("The school information field '{$field}' is required.");
            }
            $data[$field] = trim($information[$field]);
        }
        $data['setup_complete'] = $setupComplete;

        $preserveBackup = false;
        try {
            $contents = json_encode(
                $data,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ) . PHP_EOL;
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to encode the school information.', 0, $exception);
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the private school configuration directory.');
        }

        $temporaryPath = tempnam($directory, '.school-info-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Unable to create a temporary school information file.');
        }

        try {
            $writtenBytes = file_put_contents($temporaryPath, $contents, LOCK_EX);
            if ($writtenBytes !== strlen($contents)) {
                throw new RuntimeException('Unable to write the complete school information file.');
            }

            if (is_file($this->path) && !rename($this->path, $temporaryPath . '.previous')) {
                throw new RuntimeException('Unable to replace the saved school information.');
            }

            $previousPath = $temporaryPath . '.previous';
            if (!rename($temporaryPath, $this->path)) {
                if (is_file($previousPath) && !rename($previousPath, $this->path)) {
                    $preserveBackup = true;
                    throw new RuntimeException('Unable to save school information or restore the previous file.');
                }
                throw new RuntimeException('Unable to save the school information.');
            }

            if (is_file($previousPath) && !unlink($previousPath)) {
                throw new RuntimeException('School information was saved, but its temporary backup could not be removed.');
            }
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
            if (!$preserveBackup && is_file($temporaryPath . '.previous')) {
                unlink($temporaryPath . '.previous');
            }
        }
    }
}
