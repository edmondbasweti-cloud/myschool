<?php
declare(strict_types=1);

namespace E2060\Core;

use Redis;

/**
 * RedisCache
 *
 * High-performance Redis-based cache for multitenant system.
 * Automatically prefixes keys with tenant slug for isolation.
 * Falls back to file cache if Redis is unavailable.
 */
class RedisCache implements CacheStore
{
    private ?Redis $redis = null;
    private string $tenantSlug;
    private bool $connected = false;
    private ?CacheStore $fallbackCache = null;

    public function __construct(string $tenantSlug = '', ?CacheStore $fallbackCache = null)
    {
        $this->tenantSlug     = $tenantSlug;
        $this->fallbackCache  = $fallbackCache;
        $this->connect();
    }

    /**
     * Connect to Redis server.
     */
    private function connect(): void
    {
        if (!extension_loaded('redis')) {
            error_log('Redis extension not loaded. Using file cache fallback.');
            return;
        }

        try {
            $this->redis = new Redis();
            $host = $_ENV['REDIS_HOST'] ?? '127.0.0.1';
            $port = (int)($_ENV['REDIS_PORT'] ?? 6379);
            $timeout = (float)($_ENV['REDIS_TIMEOUT'] ?? 2.0);

            $this->connected = $this->redis->connect($host, $port, $timeout);

            if ($this->connected) {
                // Set key prefix for this tenant
                $prefix = $this->tenantSlug !== '' ? "tenant:{$this->tenantSlug}:" : 'global:';
                $this->redis->setOption(Redis::OPT_PREFIX, $prefix);

                // Optional: Redis password
                $password = $_ENV['REDIS_PASSWORD'] ?? '';
                if ($password !== '' && $this->connected) {
                    $this->redis->auth($password);
                }
            }
        } catch (\Throwable $e) {
            error_log("Redis connection failed: {$e->getMessage()}. Using file cache fallback.");
            $this->connected = false;
        }
    }

    /**
     * Store a value with optional TTL in seconds (0 = forever).
     */
    public function set(string $key, mixed $value, int $ttl = 0): void
    {
        if ($this->connected && $this->redis) {
            try {
                $serialized = serialize($value);
                if ($ttl > 0) {
                    $this->redis->setex($key, $ttl, $serialized);
                } else {
                    $this->redis->set($key, $serialized);
                }
                return;
            } catch (\Throwable $e) {
                error_log("Redis set failed: {$e->getMessage()}");
            }
        }

        // Fallback to file cache
        if ($this->fallbackCache) {
            $this->fallbackCache->set($key, $value, $ttl);
        }
    }

    /**
     * Retrieve a value. Returns $default if missing or expired.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->connected && $this->redis) {
            try {
                $value = $this->redis->get($key);
                if ($value === false) {
                    return $default;
                }
                return unserialize($value);
            } catch (\Throwable $e) {
                error_log("Redis get failed: {$e->getMessage()}");
            }
        }

        // Fallback to file cache
        if ($this->fallbackCache) {
            return $this->fallbackCache->get($key, $default);
        }

        return $default;
    }

    /**
     * Check whether a key exists.
     */
    public function has(string $key): bool
    {
        if ($this->connected && $this->redis) {
            try {
                return $this->redis->exists($key) > 0;
            } catch (\Throwable $e) {
                error_log("Redis has failed: {$e->getMessage()}");
            }
        }

        if ($this->fallbackCache) {
            return $this->fallbackCache->has($key);
        }

        return false;
    }

    /**
     * Delete a single key.
     */
    public function forget(string $key): void
    {
        if ($this->connected && $this->redis) {
            try {
                $this->redis->del($key);
                return;
            } catch (\Throwable $e) {
                error_log("Redis forget failed: {$e->getMessage()}");
            }
        }

        if ($this->fallbackCache) {
            $this->fallbackCache->forget($key);
        }
    }

    /**
     * Delete all cache entries for the current tenant.
     */
    public function flush(): void
    {
        if ($this->connected && $this->redis) {
            try {
                // Get all keys with current prefix
                $prefix = $this->tenantSlug !== '' ? "tenant:{$this->tenantSlug}:" : 'global:';
                $keys   = $this->redis->keys('*');
                if (!empty($keys)) {
                    $this->redis->del($keys);
                }
                return;
            } catch (\Throwable $e) {
                error_log("Redis flush failed: {$e->getMessage()}");
            }
        }

        if ($this->fallbackCache) {
            $this->fallbackCache->flush();
        }
    }

    /**
     * Increment a counter.
     */
    public function increment(string $key, int $step = 1): int
    {
        if ($this->connected && $this->redis) {
            try {
                return (int)$this->redis->incrBy($key, $step);
            } catch (\Throwable $e) {
                error_log("Redis increment failed: {$e->getMessage()}");
            }
        }

        // File cache doesn't support increment
        return 0;
    }

    /**
     * Decrement a counter.
     */
    public function decrement(string $key, int $step = 1): int
    {
        if ($this->connected && $this->redis) {
            try {
                return (int)$this->redis->decrBy($key, $step);
            } catch (\Throwable $e) {
                error_log("Redis decrement failed: {$e->getMessage()}");
            }
        }

        return 0;
    }

    /**
     * Check if Redis is connected.
     */
    public function isConnected(): bool
    {
        return $this->connected;
    }

    /**
     * Get Redis instance (for advanced operations).
     */
    public function getRedis(): ?Redis
    {
        return $this->redis;
    }
}
