<?php declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\TenantManager;
use E2060\Core\TenantDeactivatedException;
use E2060\Core\TenantNotFoundException;
use E2060\Core\Database;
use E2060\Core\ErrorPage;

/**
 * TenantMiddleware
 *
 * Resolves the current tenant from the request.
 * Single-DB architecture: no DB switching needed — all queries
 * are scoped by tenant_id at the repository/service layer.
 */
class TenantMiddleware
{
    public function __construct(
        private TenantManager $tenantManager,
        private Database $database
    ) {}

    public function handle(callable $next): void
    {
        $rawPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
        $requestPath = ($basePath !== '' && str_starts_with($rawPath, $basePath))
            ? substr($rawPath, strlen($basePath))
            : $rawPath;
        if ($requestPath === '' || $requestPath === false) {
            $requestPath = '/';
        }
        $isCentralLoginPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            && in_array($requestPath, ['/login', '/login/', '/super-admin/login', '/super-admin/login/'], true);

        // Platform routes bypass tenant resolution
        $isPlatformRequest = $requestPath === '/setup/registry'
            || $requestPath === '/register-school'
            || (
                ($requestPath === '/super-admin' || str_starts_with($requestPath, '/super-admin/'))
                && !in_array($requestPath, ['/super-admin/login', '/super-admin/login/'], true)
            );
        if ($isPlatformRequest) {
            $next();
            return;
        }

        try {
            $this->tenantManager->resolve();
        } catch (TenantDeactivatedException) {
            echo ErrorPage::respond(403, 'Your school has been deactivated. Please contact support.', [
                'title'          => 'School deactivated',
                'help_text'      => 'Please contact platform support if you believe this is an error.',
                'primary_action' => null,
                'primary_label'  => null,
            ]);
            return;
        } catch (TenantNotFoundException) {
            echo ErrorPage::respond(404, 'The school portal you requested could not be found or is inactive.');
            return;
        } catch (\RuntimeException $e) {
            if (\E2060\Controllers\SetupController::isLocalAccessAllowed()
                && str_contains($e->getMessage(), 'Unknown database')) {
                header('Location: ' . app_path('/setup/registry'), true, 302);
                return;
            }
            throw $e;
        }

        if ($this->tenantManager->hasTenant() || $isCentralLoginPost) {
            $this->database->useSharedConnection($this->tenantManager->databaseConnection());
        }

        // Remember tenant in cookie for central-host logins
        if ($this->tenantManager->hasTenant()
            && $this->tenantManager->isCentralHost()
            && !$isCentralLoginPost) {
            setcookie('ebas_tenant_slug', $this->tenantManager->slug(), [
                'expires'  => time() + 30 * 24 * 60 * 60,
                'path'     => '/',
                'secure'   => isset($_SERVER['HTTPS'])
                    && !in_array(strtolower((string)$_SERVER['HTTPS']), ['', 'off', '0'], true),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        // Single-DB: no connection switching needed.
        // tenant_id is available via $tenantManager->tenantId() in all services.

        $next();
    }
}
