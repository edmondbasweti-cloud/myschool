<?php
declare(strict_types=1);

namespace E2060\Core;

/**
 * Session Manager
 *
 * Handles secure session management.
 * Supports per-tenant session isolation via the 'save_path' config key.
 */
class Session
{
    private bool $started = false;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Middleware handler — start session for each request
     */
    public function handle(callable $next): void
    {
        $this->start();
        $next();
    }

    /**
     * Start the session
     */
    public function start(): void
    {
        if ($this->started) {
            return;
        }

        ini_set('session.cookie_httponly', $this->config['httponly'] ? '1' : '0');
        ini_set('session.cookie_secure', $this->config['secure'] ? '1' : '0');
        ini_set('session.cookie_samesite', $this->config['samesite']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string)($this->config['lifetime'] * 60));
        session_name('EBAS_SESS');

        $driver = $this->config['driver'] ?? 'file';
        if (!in_array($driver, ['database', 'file'], true)) {
            throw new \RuntimeException('Unsupported session driver.');
        }

        if ($driver === 'database') {
            $handler = $this->config['handler'] ?? null;
            if (!$handler instanceof \SessionHandlerInterface) {
                throw new \RuntimeException('Database session driver requires a session handler.');
            }
            if (!session_set_save_handler($handler, true)) {
                throw new \RuntimeException('Unable to register the database session handler.');
            }
        } else {
            // Use tenant-specific path if provided, otherwise fall back to default.
            if (!empty($this->config['save_path'])) {
                $sessionPath = $this->config['save_path'];
            } else {
                $sessionPath = BASE_PATH . '/storage/sessions/_default';
            }

            if (!is_dir($sessionPath)) {
                mkdir($sessionPath, 0755, true);
            }

            session_save_path($sessionPath);
        }
        session_start();

        $this->started = true;

        // Idle timeout — destroy session if inactive beyond lifetime
        $idleLimit = $this->config['lifetime'] * 60;
        if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > $idleLimit) {
            $this->destroy();
            $this->start();
            return;
        }
        $_SESSION['_last_activity'] = time();

        if (!$this->has('_last_regeneration')) {
            $this->regenerate();
        } elseif (time() - $this->get('_last_regeneration') > 300) {
            $this->regenerate();
        }
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function all(): array
    {
        return $_SESSION;
    }

    public function clear(): void
    {
        $_SESSION = [];
    }

    public function destroy(): void
    {
        if ($this->started) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
            $this->started = false;
        }
    }

    public function regenerate(bool $deleteOld = true): void
    {
        session_regenerate_id($deleteOld);
        $this->set('_last_regeneration', time());
    }

    public function flash(string $key, mixed $value): void
    {
        $this->set('_flash', array_merge(
            $this->get('_flash', []),
            [$key => $value]
        ));
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $flash = $this->get('_flash', []);
        $value = $flash[$key] ?? $default;
        unset($flash[$key]);
        $this->set('_flash', $flash);
        return $value;
    }
}
