<?php
declare(strict_types=1);

namespace E2060\Core;

interface CacheStore
{
    public function set(string $key, mixed $value, int $ttl = 0): void;

    public function get(string $key, mixed $default = null): mixed;

    public function has(string $key): bool;

    public function forget(string $key): void;

    public function flush(): void;
}
