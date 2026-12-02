<?php
$status = 404;
$title = $title ?? 'Page not found';
$message = $message ?? 'We could not find the page you requested. It may have moved or the address may be incorrect.';
require __DIR__ . '/http.php';
