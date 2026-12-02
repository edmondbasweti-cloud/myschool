# Redis Cache Setup

Redis provides better performance than file cache when serving 100+ schools.

## Installation

### Windows (Recommended: Memurai)
Memurai is a Redis-compatible server for Windows.

1. Download: https://www.memurai.com/get-memurai
2. Install: Run the installer
3. Start: Memurai runs as a Windows service automatically

### Windows (Alternative: Redis via WSL)
```bash
wsl --install
wsl
sudo apt update
sudo apt install redis-server
sudo service redis-server start
```

### Linux
```bash
sudo apt update
sudo apt install redis-server
sudo systemctl start redis
sudo systemctl enable redis
```

### macOS
```bash
brew install redis
brew services start redis
```

## Enable Redis in Your App

1. Install PHP Redis extension:

**Windows (XAMPP):**
- Download `php_redis.dll` for your PHP version: https://pecl.php.net/package/redis
- Copy to `C:\xampp\php\ext\`
- Edit `C:\xampp\php\php.ini`, add: `extension=redis`
- Restart Apache

**Linux:**
```bash
sudo apt install php-redis
sudo systemctl restart apache2
```

2. Update `.env`:
```env
REDIS_ENABLED=true
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

3. Test connection:
```bash
php -r "var_dump(extension_loaded('redis'));"
# Should output: bool(true)
```

## Verify Redis is Working

```bash
redis-cli ping
# Should return: PONG
```

## Monitor Redis

```bash
redis-cli monitor
```

Then access your app — you'll see cache operations in real-time.

## Performance Comparison

| Operation | File Cache | Redis |
|-----------|-----------|-------|
| Write (1 key) | 2-5ms | 0.1-0.5ms |
| Read (1 key) | 1-3ms | 0.05-0.2ms |
| Flush (100 keys) | 50-200ms | 5-10ms |

**Redis is 10-20x faster than file cache.**

## Fallback Behavior

If Redis is unavailable, the system automatically falls back to file cache with no errors.
