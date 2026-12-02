<?php

declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Security\RoutePermissionPolicy;
use E2060\Services\PermissionService;
use E2060\Core\ErrorPage;

final class PermissionMiddleware
{
    public function __construct(private PermissionService $permissions, private RoutePermissionPolicy $policy) {}

    public function handle(callable $next): void
    {
        if ($this->allows($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/')) {
            $next();
            return;
        }

        echo ErrorPage::respond(403);
    }

    public function allows(string $method, string $uri): bool
    {
        // Strip the sub-folder base path so policy rules written as '/dashboard'
        // still match when the app runs at http://localhost/myschool/.
        $rawUri   = $uri;
        $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        if ($basePath !== '') {
            $uriPath = parse_url($rawUri, PHP_URL_PATH) ?: '/';
            if (str_starts_with($uriPath, $basePath)) {
                $stripped = substr($uriPath, strlen($basePath));
                $rawUri   = ($stripped === '' ? '/' : $stripped)
                    . (($qs = parse_url($rawUri, PHP_URL_QUERY)) ? "?$qs" : '');
            }
        }

        $permission = $this->policy->permissionFor($method, $rawUri);
        $authorized = $permission === '';
        if ($permission !== null && $permission !== '') {
            $path = parse_url($rawUri, PHP_URL_PATH) ?: '/';
            if ($path === '/report-cards') {
                $authorized = $this->permissions->canAny(['transcripts.view', 'system.view_dashboard']);
            } elseif ($permission === 'finance.student_records.view') {
                $authorized = $this->permissions->canAny(['finance.view', 'finance.manage', 'finance.payments.view', 'finance.parent_view']);
            } else {
                $authorized = $permission === 'finance.class_view'
                    ? $this->permissions->canAny(['finance.class_view', 'finance.parent_view'])
                    : $this->permissions->can($permission);
            }
        }

        return $authorized;
    }
}
