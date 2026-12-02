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
                
                $this->analytics->trackRequest((int)$tenant['id'], $userId ? (int)$userId : null);
            } catch (\Throwable $e) {
                // Don't break the request if analytics fail
                error_log("Analytics tracking failed: {$e->getMessage()}");
            }
        }

        $next();
    }
}
