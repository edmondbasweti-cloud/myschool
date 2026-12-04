<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\PasswordResetService;
use E2060\Services\PdfExportService;
use E2060\Services\SchoolInformationService;
use E2060\Services\PlatformSecurityService;
use E2060\Validators\LoginValidator;
use E2060\Core\Session;
use E2060\Core\TenantManager;

/**
 * Authentication Controller
 * 
 * Handles login, logout, and authentication views.
 */
class AuthController extends Controller
{
    private const USER_MANUAL_EXPIRES_AT = '2026-11-29T12:33:05+03:00';

    private AuthService $authService;
    private PasswordResetService $passwordResetService;
    private Session $session;
    private PdfExportService $pdf;
    private TenantManager $tenantManager;
    private PlatformSecurityService $platformSecurity;

    public function __construct(
        AuthService $authService,
        Session $session,
        PdfExportService $pdf,
        PasswordResetService $passwordResetService,
        TenantManager $tenantManager,
        ?PlatformSecurityService $platformSecurity = null
    ) {
        $this->authService = $authService;
        $this->passwordResetService = $passwordResetService;
        $this->session = $session;
        $this->pdf = $pdf;
        $this->tenantManager = $tenantManager;
        $this->platformSecurity = $platformSecurity ?? new PlatformSecurityService();
    }

    /**
     * Show login form
     */
    public function showLogin(): string
    {
        if ($this->session->get('super_admin_authenticated')) {
            header('Location: ' . app_path('/super-admin/dashboard'));
            exit;
        }

        // Redirect if already logged in
        if ($this->authService->isAuthenticated()) {
            header('Location: ' . app_path('/dashboard'));
            exit;
        }

        if ($this->tenantManager->hasTenant()) {
            $schoolInformation = $this->schoolInformation();
            $schoolName = trim((string)($schoolInformation['name'] ?? ''));
            if ($schoolName === '') {
                $schoolName = trim((string)($_ENV['SCHOOL_NAME'] ?? '')) ?: 'School Name';
            }
        } else {
            $schoolName = 'EBAS SOFTWARES';
        }

        $manualExpiresAt = $this->userManualExpiresAt();

        return $this->view('auth/login', [
            'title' => 'Login - EBAS SOFTWARES',
            'error' => $this->session->getFlash('error'),
            'success' => $this->session->getFlash('success'),
            'schoolName' => $schoolName,
            'showUserManual' => new \DateTimeImmutable('now') < $manualExpiresAt,
            'userManualExpiresAt' => $manualExpiresAt->format('j M Y, g:i A') . ' EAT',
        ]);
    }

    /** Download the temporary public user guide. */
    public function downloadUserManual(): never
    {
        if (new \DateTimeImmutable('now') >= $this->userManualExpiresAt()) {
            http_response_code(404);
            echo \E2060\Core\ErrorPage::respond(404);
            exit;
        }

        $schoolInformation = $this->schoolInformation();
        $schoolName = trim((string)($schoolInformation['name'] ?? ''));
        if ($schoolName === '') {
            $schoolName = trim((string)($_ENV['SCHOOL_NAME'] ?? '')) ?: 'School Name';
        }

        $html = $this->view('auth/user-manual-pdf', ['schoolName' => $schoolName]);
        $pdf = $this->pdf->renderPublic('EBAS SOFTWARES User Manual', $html);
        $filename = 'EBAS-SOFTWARES-User-Manual.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store, private, max-age=0');
        echo $pdf;
        exit;
    }

    /**
     * Handle login request
     */
    public function login(): void
    {
        $loginInput = $_POST;
        if (!isset($loginInput['identifier']) && isset($loginInput['email'])) {
            $loginInput['identifier'] = $loginInput['email'];
        }
        $validator = new LoginValidator($loginInput);
        
        if (!$validator->validate()) {
            $this->session->flash('error', implode(', ', $validator->getErrors()));
            header('Location: ' . app_path('/login'));
            exit;
        }

        $data = $validator->validated();
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($this->authenticateSuperAdmin($data['identifier'], $data['password'])) {
            $this->recordPlatformLogin(true, true, $data['identifier']);
            $this->session->clear();
            $this->session->regenerate();
            $this->session->set('super_admin_email', strtolower(trim($data['identifier'])));
            $this->session->set('super_admin_authenticated', true);
            setcookie('ebas_tenant_slug', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS'])
                    && !in_array(strtolower((string)$_SERVER['HTTPS']), ['', 'off', '0'], true),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            header('Location: ' . app_path('/super-admin/dashboard'));
            exit;
        }

        if (!$this->tenantManager->hasTenant()) {
            $resolutionError = $this->tenantManager->centralLoginResolutionError();
            $message = match ($resolutionError) {
                'ambiguous' => 'These credentials match more than one school. Contact platform support to resolve the duplicate login.',
                'unavailable' => 'School login is temporarily unavailable. Please try again shortly.',
                default => 'Invalid credentials.',
            };
            $this->recordCentralLoginFailure(
                $data['identifier'],
                $resolutionError === null
                    ? 'Central-host sign-in failed.'
                    : 'Central-host sign-in could not be resolved.'
            );
            $this->session->flash('error', $message);
            header('Location: ' . app_path('/login'));
            exit;
        }

        $result = $this->authService->login($data['identifier'], $data['password'], $ipAddress);
        $loginIdentifier = $result['success']
            ? (string)($result['user']['email'] ?? $data['identifier'])
            : $data['identifier'];
        $isFailedCentralLogin = !$this->tenantManager->hasTenant() && !$result['success'];
        $this->recordPlatformLogin(
            $isFailedCentralLogin,
            (bool)$result['success'],
            $loginIdentifier,
            $result['success']
                ? 'School account sign-in succeeded.'
                : ($isFailedCentralLogin ? 'Central-host sign-in failed.' : 'School account sign-in failed.')
        );

        if ($result['success']) {
            $this->session->remove('super_admin_email');
            $this->session->remove('super_admin_authenticated');
            $this->session->set('tenant_slug', $this->tenantManager->slug());
            if ($this->tenantManager->isCentralHost()) {
                setcookie('ebas_tenant_slug', $this->tenantManager->slug(), [
                    'expires' => time() + 30 * 24 * 60 * 60,
                    'path' => '/',
                    'secure' => isset($_SERVER['HTTPS'])
                        && !in_array(strtolower((string)$_SERVER['HTTPS']), ['', 'off', '0'], true),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            $destination = !empty($result['user']['must_change_password'])
                ? '/account/security'
                : (!empty($result['user']['is_first_login']) && $this->needsSchoolSetup($result['user'])
                    ? '/system/settings?tab=school'
                    : '/dashboard');
            header('Location: ' . app_path($destination));
        } else {
            $this->session->flash('error', $result['message']);
            header('Location: ' . app_path('/login'));
        }
        exit;
    }

    public function showForgotPassword(): string
    {
        return $this->view('auth/forgot-password', [
            'title' => 'Forgot password - EBAS SOFTWARES',
            'error' => $this->session->getFlash('error'),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function requestPasswordReset(): void
    {
        $email = $_POST['email'] ?? null;
        if (!is_string($email) || strlen(trim($email)) > 255 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $this->session->flash('error', 'Enter a valid email address.');
            header('Location: ' . app_path('/forgot-password'));
            exit;
        }

        $this->passwordResetService->requestReset($email);
        $this->session->flash(
            'success',
            'If an active account uses that email address, a reset link will be sent when email delivery is configured. Check your inbox and spam folder.'
        );
        header('Location: ' . app_path('/forgot-password'));
        exit;
    }

    public function showResetPassword(): string
    {
        $token = $_GET['token'] ?? '';
        $token = is_string($token) ? $token : '';
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');

        return $this->view('auth/reset-password', [
            'title' => 'Reset password - EBAS SOFTWARES',
            'token' => $this->passwordResetService->isTokenValid($token) ? $token : '',
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function resetPassword(): void
    {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            $this->session->flash('error', 'This password reset link is invalid or has expired. Request a new link.');
            header('Location: ' . app_path('/forgot-password'));
            exit;
        }

        if (!is_string($password) || mb_strlen($password) < 8 || mb_strlen($password) > 128) {
            $this->session->flash('error', 'Use a password between 8 and 128 characters.');
            header('Location: ' . app_path('/reset-password?token=' . rawurlencode($token)));
            exit;
        }

        if (!is_string($confirmation) || $password !== $confirmation) {
            $this->session->flash('error', 'The password confirmation does not match.');
            header('Location: ' . app_path('/reset-password?token=' . rawurlencode($token)));
            exit;
        }

        if (!$this->passwordResetService->resetPassword($token, $password)) {
            $this->session->flash('error', 'This password reset link is invalid or has expired. Request a new link.');
            header('Location: ' . app_path('/forgot-password'));
            exit;
        }

        $this->session->flash('success', 'Your password has been reset. Sign in with your new password.');
        header('Location: ' . app_path('/login'));
        exit;
    }

    /**
     * Handle logout request
     */
    public function logout(): void
    {
        $this->authService->logout();
        header('Location: ' . app_path('/login?logged_out=' . time()));
        exit;
    }

    private function userManualExpiresAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::USER_MANUAL_EXPIRES_AT);
    }

    private function schoolInformation(): array
    {
        return $this->schoolInformationService()->get();
    }

    private function needsSchoolSetup(array $user): bool
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        return $this->tenantManager->hasTenant()
            && in_array($role, ['admin', 'superadmin', 'super admin'], true)
            && !$this->schoolInformationService()->isSetupComplete();
    }

    private function schoolInformationService(): SchoolInformationService
    {
        $slug = $this->tenantManager->slug();
        if ($slug === '') {
            return new SchoolInformationService();
        }
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new \RuntimeException('Unable to read school information because the tenant slug is invalid.');
        }

        $path = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        return new SchoolInformationService($path);
    }

    private function authenticateSuperAdmin(string $email, string $password): bool
    {
        return $this->tenantManager->verifyPlatformAdminCredentials($email, $password);
    }

    private function recordPlatformLogin(
        bool $isSuperAdmin,
        bool $succeeded,
        string $identifier,
        ?string $details = null
    ): void {
        try {
            $this->platformSecurity->useSharedConnection($this->tenantManager->databaseConnection());
            $this->platformSecurity->recordLogin($isSuperAdmin, $succeeded, $identifier, $details);
        } catch (\Throwable $exception) {
            error_log('Unable to record platform login event: ' . $exception->getMessage());
        }
    }

    private function recordCentralLoginFailure(string $identifier, string $details): void
    {
        try {
            $this->platformSecurity->useSharedConnection($this->tenantManager->databaseConnection());
            $this->platformSecurity->recordCentralLoginFailure($identifier, $details);
        } catch (\Throwable $exception) {
            error_log('Unable to record central-host login event: ' . $exception->getMessage());
        }
    }
}
