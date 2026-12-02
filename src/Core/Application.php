<?php
declare(strict_types=1);

namespace E2060\Core;

use E2060\Controllers\Controller;
use E2060\Middleware\CsrfMiddleware;
use E2060\Middleware\AuthMiddleware;
use E2060\Middleware\RateLimitMiddleware;
use E2060\Middleware\SecurityHeadersMiddleware;
use E2060\Middleware\PermissionMiddleware;
use E2060\Middleware\TenantMiddleware;
use E2060\Middleware\AnalyticsMiddleware;
use E2060\Services\AuthService;
use E2060\Services\BillingService;

/**
 * Main Application Class
 *
 * Orchestrates the request lifecycle and manages core services.
 * TenantMiddleware resolves tenant context before application middleware
 * and controllers. Login POSTs are rate-limited before credential lookup.
 */
class Application
{
    private Container $container;
    private array $middleware = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->registerMiddleware();
    }

    /**
     * Register global middleware (login POSTs prepend rate limiting).
     */
    private function registerMiddleware(): void
    {
        $this->middleware = [
            TenantMiddleware::class,       // 1. Resolve tenant & switch DB
            SecurityHeadersMiddleware::class, // 2. Set security headers
            Session::class,                // 3. Start tenant-scoped session
            CsrfMiddleware::class,         // 4. CSRF protection
            AnalyticsMiddleware::class,    // 5. Track tenant usage
        ];
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        $router = $this->container->get(Router::class);
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Strip sub-folder prefix so routes registered as '/login' match
        // whether the app runs at http://localhost/myschool/ or at the domain root.
        // Derive base path from APP_URL (e.g. http://localhost/myschool → /myschool).
        $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }
        if ($uri === '' || $uri === false) {
            $uri = '/';
        }

        $route = $router->match($method, $uri);

        if (!$route) {
            $this->handleNotFound();
            return;
        }

        $routeMiddleware = $route['middleware'] ?? [];
        $middleware = $this->middleware;
        $isLoginPost = $method === 'POST' && in_array(
            $uri,
            ['/login', '/login/', '/super-admin/login', '/super-admin/login/'],
            true
        );
        if ($isLoginPost || $this->isHighVolumeRoute($method, $uri)) {
            array_unshift($middleware, RateLimitMiddleware::class);
            $routeMiddleware = array_values(array_filter(
                $routeMiddleware,
                static fn(string $middlewareClass): bool => $middlewareClass !== RateLimitMiddleware::class
            ));
        }
        $middleware = array_merge($middleware, $routeMiddleware);

        if (in_array(AuthMiddleware::class, $route['middleware'] ?? [], true)) {
            $middleware[] = PermissionMiddleware::class;
        }

        $this->executeMiddleware($middleware, $route);
    }

    private function isHighVolumeRoute(string $method, string $uri): bool
    {
        $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
        if ($method === 'GET' && (
            preg_match('#/(?:search|suggestions)$#i', $path)
            || preg_match('#\.(?:pdf|xlsx|csv)$#i', $path)
            || preg_match('#/api/grading/export/\d+$#i', $path)
        )) {
            return true;
        }

        return $method === 'POST' && (bool)preg_match(
            '#/(?:data-exchange/students/import/(?:preview|commit|credentials)|api/grading/bulk-import)$#i',
            $path
        );
    }

    /**
     * Execute middleware chain
     */
    private function executeMiddleware(array $middleware, array $route): void
    {
        if (empty($middleware)) {
            $this->dispatchRoute($route);
            return;
        }

        $middlewareClass    = array_shift($middleware);
        $middlewareInstance = $this->container->get($middlewareClass);
        $next               = fn() => $this->executeMiddleware($middleware, $route);

        $middlewareInstance->handle($next);
    }

    /**
     * Dispatch the matched route
     */
    private function dispatchRoute(array $route): void
    {
        [$controllerClass, $method] = $route['handler'];

        foreach ($route['params'] ?? [] as $key => $value) {
            $_GET[$key] = $value;
        }

        $controller = $this->container->get($controllerClass);
        if ($controller instanceof Controller) {
            $controller->setViewUserProvider(
                fn(): ?array => $this->container->get(AuthService::class)->getCurrentUser()
            );
            $controller->setViewBillingDueProvider(function (?array $user): bool {
                $role = strtolower(trim((string)($user['role_name'] ?? '')));
                if (!in_array($role, ['superadmin', 'super admin', 'admin'], true)) {
                    return false;
                }

                $tenantManager = $this->container->get(TenantManager::class);
                if (!$tenantManager->hasTenant()) {
                    return false;
                }

                return $this->container->get(BillingService::class)
                    ->hasPaymentDue((int)$tenantManager->current()['id']);
            });
            $routeAccess = $this->container->get(PermissionMiddleware::class);
            $controller->setViewNavigationAccessProvider(
                static fn(string $path): bool => $routeAccess->allows('GET', $path)
            );
        }
        $response   = $controller->$method();

        if (is_string($response)) {
            echo $response;
        } elseif (is_array($response)) {
            header('Content-Type: application/json');
            echo json_encode($response);
        }
    }

    /**
     * Handle 404 Not Found
     */
    private function handleNotFound(): void
    {
        echo ErrorPage::respond(404);
    }

    /**
     * Get the container instance
     */
    public function getContainer(): Container
    {
        return $this->container;
    }
}
