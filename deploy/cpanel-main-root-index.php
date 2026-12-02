<?php

declare(strict_types=1);

$applicationPath = dirname(__DIR__) . '/repositories/myschool';
$entryPoint = $applicationPath . '/public/index.php';

if (!is_file($entryPoint)) {
    error_log('The private school application entry point is missing.');
    http_response_code(500);
    exit('The application is temporarily unavailable.');
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', $applicationPath);
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', __DIR__ . '/public');
}

require $entryPoint;
