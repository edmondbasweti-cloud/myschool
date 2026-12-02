<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Repositories\UserRepository;
use E2060\Repositories\AuditLogRepository;
use E2060\Core\Session;
use E2060\Core\Logger;

/**
 * Authentication Service
 * 
 * Handles user authentication logic.
 */
class AuthService
{
    private const RETIRED_STUDENT_PASSWORD = '12345678';

    private UserRepository $userRepository;
    private AuditLogRepository $auditRepository;
    private Session $session;
    private Logger $logger;

    public function __construct(
        UserRepository $userRepository,
        AuditLogRepository $auditRepository,
        Session $session,
        Logger $logger
    ) {
        $this->userRepository = $userRepository;
        $this->auditRepository = $auditRepository;
        $this->session = $session;
        $this->logger = $logger;
    }

    /**
     * Authenticate a user
     */
    public function login(string $identifier, string $password, string $ipAddress): array
    {
        $user = $this->userRepository->findByEmail($identifier)
            ?? $this->userRepository->findByAdmissionNumber($identifier);

        if (!$user) {
            $this->logFailedAttempt($identifier, $ipAddress, 'User not found');
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        if (!$user['is_active']) {
            $this->logFailedAttempt($identifier, $ipAddress, 'Account inactive');
            return ['success' => false, 'message' => 'Account is inactive'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $this->logFailedAttempt($identifier, $ipAddress, 'Invalid password');
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        if (strtolower((string)($user['role_name'] ?? '')) === 'student'
            && hash_equals(self::RETIRED_STUDENT_PASSWORD, $password)) {
            $this->logFailedAttempt($identifier, $ipAddress, 'Retired shared student password');
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        // Check if password needs rehashing (algorithm update)
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            $this->userRepository->updatePassword($user['id'], $newHash);
        }

        // Update last login
        $this->userRepository->updateLastLogin($user['id'], $ipAddress);

        // Set session data
        $this->session->clear();
        $this->session->regenerate();
        $this->session->set('user_id', $user['id']);
        $this->session->set('user_email', $user['email']);
        $this->session->set('user_name', $user['first_name'] . ' ' . $user['last_name']);
        $this->session->set('role_id', $user['role_id']);
        $this->session->set('must_change_password', (bool)($user['must_change_password'] ?? false));
        $this->session->set('pwa_login_at', time());
        if (strtolower((string)($user['role_name'] ?? '')) === 'student') {
            $this->session->set('_retired_student_password_checked', true);
        }

        // Log successful login
        $this->auditRepository->log(
            $user['id'],
            'auth.login',
            'User logged in successfully',
            ['ip_address' => $ipAddress]
        );

        $this->logger->info("User logged in: {$user['email']}", ['user_id' => $user['id']]);

        return ['success' => true, 'user' => $this->getUserData($user)];
    }

    /**
     * Logout current user
     */
    public function logout(): void
    {
        $userId = $this->session->get('user_id');
        
        if ($userId) {
            $this->auditRepository->log(
                $userId,
                'auth.logout',
                'User logged out',
                ['ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']
            );

            $this->logger->info("User logged out", ['user_id' => $userId]);
        }

        $this->session->destroy();
    }

    /**
     * Get current authenticated user
     */
    public function getCurrentUser(): ?array
    {
        $userId = $this->session->get('user_id');
        
        if (!$userId) {
            return null;
        }

        $user = $this->userRepository->findById($userId);
        return $user ? $this->getUserData($user) : null;
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool
    {
        return $this->session->has('user_id');
    }

    public function completeRequiredPasswordChange(): void
    {
        $this->session->set('must_change_password', false);
    }

    public static function usesRetiredStudentPassword(array $user): bool
    {
        return strtolower((string)($user['role_name'] ?? '')) === 'student'
            && password_verify(self::RETIRED_STUDENT_PASSWORD, (string)($user['password_hash'] ?? ''));
    }

    /**
     * Log failed login attempt
     */
    private function logFailedAttempt(string $identifier, string $ipAddress, string $reason): void
    {
        $this->auditRepository->logAnonymous(
            'auth.login_failed',
            "Failed login attempt for: {$identifier}",
            [
                'identifier' => $identifier,
                'ip_address' => $ipAddress,
                'reason' => $reason
            ]
        );

        $this->logger->warning("Failed login attempt: {$identifier}", [
            'ip' => $ipAddress,
            'reason' => $reason
        ]);
    }

    /**
     * Get sanitized user data
     */
    private function getUserData(array $user): array
    {
        return [
            'id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'role_id' => $user['role_id'],
            'role_name' => $user['role_name'] ?? null,
            'is_class_teacher' => (bool)($user['is_class_teacher'] ?? false),
            'must_change_password' => (bool)($user['must_change_password'] ?? false),
            'is_first_login' => empty($user['last_login_at']),
            'photo_path' => $user['photo_path'] ?? null,
        ];
    }
}
