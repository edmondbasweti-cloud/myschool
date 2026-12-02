<?php

declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\Session;
use E2060\Core\TenantManager;
use E2060\Repositories\UserRepository;
use E2060\Services\AuthService;

/**
 * Authentication Middleware
 * 
 * Ensures user is authenticated before accessing protected routes.
 */
class AuthMiddleware
{
    private Session $session;
    private TenantManager $tenantManager;
    private UserRepository $users;

    public function __construct(Session $session, TenantManager $tenantManager, UserRepository $users)
    {
        $this->session = $session;
        $this->tenantManager = $tenantManager;
        $this->users = $users;
    }

    public function handle(callable $next): void
    {
        if (!$this->session->has('user_id')) {
            $this->rejectUnauthenticated();
        }

        if (
            $this->tenantManager->hasTenant()
            && $this->session->get('tenant_slug') !== $this->tenantManager->slug()
        ) {
            $this->session->clear();
            $this->session->regenerate();
            $this->rejectUnauthenticated();
        }

        $userId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
        $user = $userId ? $this->users->findById((int)$userId) : null;
        if (!$user) {
            $this->session->clear();
            $this->session->regenerate();
            $this->rejectUnauthenticated();
        }

        $this->session->set('role_id', (int)$user['role_id']);

        $isStudent = strtolower((string)($user['role_name'] ?? '')) === 'student';
        $usesRetiredStudentPassword = $isStudent
            && !$this->session->get('_retired_student_password_checked', false)
            && AuthService::usesRetiredStudentPassword($user);
        if ($isStudent) {
            $this->session->set('_retired_student_password_checked', true);
        }
        $requiresPasswordChange = (bool)($user['must_change_password'] ?? false) || $usesRetiredStudentPassword;
        $this->session->set('must_change_password', $requiresPasswordChange);
        if ($this->session->get('must_change_password', false)) {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            // Strip base path before comparing to route names
            $appUrl   = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
            $basePath = rtrim((string)parse_url($appUrl, PHP_URL_PATH), '/');
            if ($basePath !== '' && str_starts_with($path, $basePath)) {
                $path = substr($path, strlen($basePath));
            }
            if (!in_array($path, ['/account/security', '/account/password', '/logout'], true)) {
                header('Location: ' . app_path('/account/security'));
                exit;
            }
        }

        $next();
    }

    private function isJsonRequest(): bool
    {
        return isset($_SERVER['HTTP_ACCEPT']) && 
               str_contains($_SERVER['HTTP_ACCEPT'], 'application/json');
    }

    private function rejectUnauthenticated(): never
    {
        if ($this->isJsonRequest()) {
            http_response_code(401);
            header('Content-Type: application/json');
            exit(json_encode(['error' => 'Unauthorized']));
        }

        header('Location: ' . app_path('/login'));
        exit;
    }
}
