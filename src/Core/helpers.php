<?php

declare(strict_types=1);

/**
 * Global helper functions
 */

if (!function_exists('app_path')) {
    /**
     * Prepend the sub-folder base path to an app-relative path.
     *
     * Usage:  header('Location: ' . app_path('/login'));
     *
     * With APP_URL=http://localhost/myschool:
     *   app_path('/login')     → '/myschool/login'
     *   app_path('/dashboard') → '/myschool/dashboard'
     *
     * With APP_URL=http://myschool.com (no sub-folder):
     *   app_path('/login')     → '/login'
     */
    function app_path(string $path = '/'): string
    {
        static $base = null;
        if ($base === null) {
            $appUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
            $base   = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        }
        return $base . $path;
    }
}
