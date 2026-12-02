<?php
declare(strict_types=1);

namespace E2060\Core;

/**
 * Cache
 *
 * Simple file-based key-value cache.
 * Tenant-scoped automatically when a tenant slug is provided.
 * Use for permissions, school config, dashboard stats — anything
 * that is expensive to recompute on every request.
 */
class Cache implements CacheStore
{
    private string $basePath;
    private string $tenantSlug;

    public function __construct(string $basePath, string $tenantSlug = '')
    {
        $this->basePath   = rtrim($basePath, '/\\');
        $this->tenantSlug = $tenantSlug;
    }

    /**
     * Store a value with an optional TTL in seconds (0 = forever).
     */
    public function set(string $key, mixed $value, int $ttl = 0): void
    {
        $path = $this->path($key);
        $dir  = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $payload = serialize([
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'value'   => $value,
        ]);

        file_put_contents($path, $payload, LOCK_EX);
    }

    /**
     * Retrieve a value. Returns $default if missing or expired.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->path($key);

        if (!is_file($path)) {
            return $default;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return $default;
        }

        $payload = @unserialize($raw);
        if (!is_array($payload)) {
            return $default;
        }

        if ($payload['expires'] > 0 && time() > $payload['expires']) {
            @unlink($path);
            return $default;
        }

        return $payload['value'];
    }

    /**
     * Check whether a non-expired key exists.
     */
    public function has(string $key): bool
    {
        return $this->get($key, "\0__MISS__\0") !== "\0__MISS__\0";
    }

    /**
     * Delete a single key.
     */
    public function forget(string $key): void
    {
        $path = $this->path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Delete all cache entries for the current tenant.
     */
    public function flush(): void
    {
        $dir = $this->tenantDir();
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*.cache') ?: [] as $file) {
            @unlink($file);
        }
    }

    // ----------------------------------------------------------------
    // Private
    // ----------------------------------------------------------------

    private function path(string $key): string
    {
        return $this->tenantDir() . '/' . hash('sha256', $key) . '.cache';
    }

    private function tenantDir(): string
    {
        $slug = $this->tenantSlug !== '' ? $this->tenantSlug : '_global';
        return $this->basePath . '/' . $slug;
    }
}
