<?php

declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\Session;
use E2060\Core\ErrorPage;

/**
 * CSRF Protection Middleware
 * 
 * Protects against Cross-Site Request Forgery attacks.
 */
class CsrfMiddleware
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function handle(callable $next): void
    {
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $appUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
            $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $requestPath === '/mpesa/callback') {
            $next();
            return;
        }

        // Generate CSRF token if it doesn't exist
        if (!$this->session->has('csrf_token')) {
            $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        }

        // Verify CSRF token on state-changing requests
        if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            
            if (!hash_equals($this->session->get('csrf_token'), $token)) {
                echo ErrorPage::respond(419, 'Your security token is missing or expired. Reload the page and try again.');
                return;
            }
        }

        $next();
    }

    /**
     * Get the current CSRF token
     */
    public static function token(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }
}
