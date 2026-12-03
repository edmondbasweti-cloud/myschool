<?php
declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\TenantManager;
use E2060\Services\TenantAnalyticsService;
use E2060\Core\Session;

/**
 * AnalyticsMiddleware
 *
 * Tracks each request for usage analytics.
 * Runs after TenantMiddleware (requires tenant to be resolved).
 */
class AnalyticsMiddleware
{
    private const MODULE_BY_ROUTE = [
        'dashboard' => 'dashboard',
        'students' => 'students',
        'admissions' => 'students',
        'teachers' => 'staff',
        'staff' => 'staff',
        'hr' => 'staff',
        'assessments' => 'academics',
        'grading' => 'academics',
        'classes' => 'academics',
        'departments' => 'academics',
        'subjects' => 'academics',
        'transcripts' => 'academics',
        'report-cards' => 'academics',
        'attendance' => 'attendance',
        'finance' => 'finance',
        'library' => 'library',
        'transport' => 'transport',
        'reports' => 'reports',
        'elearning' => 'learning',
        'resources' => 'learning',
        'discipline' => 'student_support',
        'communication' => 'communication',
        'messages' => 'communication',
        'notifications' => 'communication',
        'announcements' => 'communication',
        'sms' => 'communication',
        'timetable' => 'timetables',
        'timetables' => 'timetables',
        'events' => 'events',
        'system' => 'administration',
        'account' => 'administration',
        'users' => 'administration',
        'roles' => 'administration',
        'data-exchange' => 'administration',
    ];

    public function __construct(
        private TenantManager $tenantManager,
        private TenantAnalyticsService $analytics,
        private Session $session
    ) {}

    public function handle(callable $next): void
    {
        // Only track if a tenant is active
        if ($this->tenantManager->hasTenant()) {
            try {
                $tenant = $this->tenantManager->current();
                $userId = $this->session->get('user_id');
                $module = $userId
                    ? self::moduleForPath(
                        (string)($_SERVER['REQUEST_URI'] ?? '/'),
                        (string)($_ENV['APP_URL'] ?? '')
                    )
                    : null;

                $this->analytics->trackRequest(
                    (int)$tenant['id'],
                    $userId ? (int)$userId : null,
                    $module
                );
            } catch (\Throwable $e) {
                // Don't break the request if analytics fail
                error_log("Analytics tracking failed: {$e->getMessage()}");
            }
        }

        $next();
    }

    public static function moduleForPath(string $requestUri, string $appUrl = ''): ?string
    {
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path)) {
            return null;
        }

        $basePath = rtrim((string)parse_url(rtrim($appUrl, '/'), PHP_URL_PATH), '/');
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath));
        }

        $segments = array_values(array_filter(explode('/', trim($path, '/')), static fn(string $part): bool => $part !== ''));
        if (($segments[0] ?? null) === 'api') {
            array_shift($segments);
        }

        return self::MODULE_BY_ROUTE[strtolower($segments[0] ?? '')] ?? null;
    }
}
