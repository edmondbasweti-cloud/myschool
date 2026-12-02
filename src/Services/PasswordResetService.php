<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Config;
use E2060\Core\Logger;
use E2060\Repositories\PasswordResetRepository;
use E2060\Repositories\UserRepository;
use Throwable;

class PasswordResetService
{
    public function __construct(
        private UserRepository $users,
        private PasswordResetRepository $resets,
        private EmailService $email,
        private Config $config,
        private Logger $logger
    ) {
    }

    public function requestReset(string $emailAddress): void
    {
        $emailAddress = trim($emailAddress);
        if (strlen($emailAddress) > 255 || !filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $user = $this->users->findByEmail($emailAddress);
        if (!$user || empty($user['is_active'])) {
            return;
        }

        $recipient = trim((string)($user['email'] ?? ''));
        if (!$this->isDeliverableAddress($recipient)) {
            return;
        }

        $userId = (int)$user['id'];
        if ($this->resets->wasRecentlyRequested($userId)) {
            return;
        }

        $baseUrl = $this->resetUrlBase();
        if ($baseUrl === null) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $this->resets->storeToken($userId, $tokenHash);

        $resetUrl = htmlspecialchars(
            $baseUrl . '/reset-password?token=' . rawurlencode($token),
            ENT_QUOTES,
            'UTF-8'
        );
        $firstName = htmlspecialchars(trim((string)($user['first_name'] ?? '')), ENT_QUOTES, 'UTF-8');
        $greeting = $firstName !== '' ? 'Hello ' . $firstName . ',' : 'Hello,';
        $body = '<p>' . $greeting . '</p>'
            . '<p>We received a request to reset your EBAS SOFTWARES account password.</p>'
            . '<p><a href="' . $resetUrl . '">Reset your password</a></p>'
            . '<p>If the button does not work, copy and paste this link into your browser:<br>' . $resetUrl . '</p>'
            . '<p>This link expires in 60 minutes and can only be used once. If you did not request this, you can ignore this email.</p>';

        try {
            $result = $this->email->send($recipient, 'Reset your EBAS SOFTWARES password', $body);
        } catch (Throwable $exception) {
            $this->resets->deleteToken($userId, $tokenHash);
            throw $exception;
        }

        if (empty($result['success'])) {
            $this->resets->deleteToken($userId, $tokenHash);
            $this->logger->error('Password reset email delivery failed.', [
                'configured' => (bool)($result['configured'] ?? false),
                'reason' => (string)($result['message'] ?? 'Unknown email delivery error.'),
            ]);
        }
    }

    public function isTokenValid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return false;
        }

        return $this->resets->hasValidToken(hash('sha256', $token));
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)
            || mb_strlen($newPassword) < 8
            || mb_strlen($newPassword) > 128) {
            return false;
        }

        return $this->resets->consumeToken(
            hash('sha256', $token),
            password_hash($newPassword, PASSWORD_ARGON2ID)
        );
    }

    private function isDeliverableAddress(string $emailAddress): bool
    {
        if (!filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $domain = strtolower(substr(strrchr($emailAddress, '@') ?: '', 1));
        return $domain !== '' && !preg_match('/\.(?:local|test|invalid|localhost)$/', $domain);
    }

    private function resetUrlBase(): ?string
    {
        $baseUrl = rtrim(trim((string)$this->config->get('app.url', '')), '/');
        $parts = parse_url($baseUrl);
        $isLocalHost = is_array($parts)
            && in_array(strtolower((string)($parts['host'] ?? '')), ['localhost', '127.0.0.1', '::1'], true);

        if (!is_array($parts)
            || !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || (strtolower((string)$parts['scheme']) !== 'https' && !$isLocalHost)) {
            $this->logger->error('Password reset email cannot be sent because APP_URL is invalid or not HTTPS.');
            return null;
        }

        return $baseUrl;
    }
}
