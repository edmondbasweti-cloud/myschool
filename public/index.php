<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedFile = is_string($requestPath)
        ? realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($requestPath, '/\\'))
        : false;
    $publicRoot = realpath(__DIR__);
    $publicPrefix = $publicRoot === false ? '' : $publicRoot . DIRECTORY_SEPARATOR;

    if ($requestedFile !== false
        && is_file($requestedFile)
        && $publicPrefix !== ''
        && strncasecmp($requestedFile, $publicPrefix, strlen($publicPrefix)) === 0
        && preg_match('/\.(?:css|gif|html?|ico|jpe?g|js|json|png|svg|txt|webp|woff2?)$/i', $requestedFile)) {
        return false;
    }
}

/**
 * EBAS SOFTWARES - Application Entry Point
 * 
 * All HTTP requests are routed through this file.
 * This ensures a single entry point and proper bootstrapping.
 */

// Define base paths
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', __DIR__);
}

// Register the autoloader
require BASE_PATH . '/vendor/autoload.php';

// Bootstrap the application
$app = require BASE_PATH . '/bootstrap/app.php';

// Handle the incoming request
try {
    $app->run();
} catch (Throwable $e) {
    // Keep implementation details in the server log; never expose traces in the response.
    error_log(sprintf(
        '[%s] FATAL: %s in %s:%d',
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        echo \E2060\Core\ErrorPage::respond(500);
    }
}
