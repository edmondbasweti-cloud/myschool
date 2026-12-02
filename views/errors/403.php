<?php
$status = 403;
$title = $title ?? 'Access denied';
$message = $message ?? 'You do not have permission to access this resource.';
require __DIR__ . '/http.php';
