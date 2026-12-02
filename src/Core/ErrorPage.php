<?php

declare(strict_types=1);

namespace E2060\Core;

final class ErrorPage
{
    private const DETAILS = [
        400 => ['Bad request', 'The request could not be understood. Check the information and try again.'],
        401 => ['Sign in required', 'Please sign in to continue.'],
        403 => ['Access denied', 'You do not have permission to access this resource.'],
        404 => ['Page not found', 'We could not find the page you requested. It may have moved or the address may be incorrect.'],
        405 => ['Method not allowed', 'This action is not available for this page.'],
        419 => ['Session expired', 'Your session may have expired. Return to the previous page and try again.'],
        422 => ['Unable to process request', 'Please check the information you entered and try again.'],
        429 => ['Too many requests', 'Please wait a moment before trying again.'],
        500 => ['Something went wrong', 'An unexpected error occurred. Please try again or contact your school administrator.'],
        503 => ['Service unavailable', 'The service is temporarily unavailable. Please try again shortly.'],
    ];

    public static function respond(int $status, ?string $message = null, array $options = []): string
    {
        http_response_code($status);
        $details = self::DETAILS[$status] ?? ['Request failed', 'The request could not be completed.'];
        $title = (string)($options['title'] ?? $details[0]);
        $message = $message ?? $details[1];
        $helpText = (string)($options['help_text'] ?? 'If you need help, contact your school administrator.');
        $primaryAction = array_key_exists('primary_action', $options)
            ? $options['primary_action']
            : ($status === 401 ? '/login' : '/dashboard');
        $primaryLabel = array_key_exists('primary_label', $options)
            ? $options['primary_label']
            : ($status === 401 ? 'Sign in' : 'Go to dashboard');

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            return (string) json_encode(['error' => $title, 'message' => $message, 'status' => $status]);
        }

        header('Content-Type: text/html; charset=utf-8');
        $viewPath = BASE_PATH . '/views/errors/http.php';
        ob_start();
        require $viewPath;
        return (string) ob_get_clean();
    }
}
