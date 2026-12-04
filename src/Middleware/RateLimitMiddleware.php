<?php

declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\Config;
use E2060\Core\ErrorPage;
use E2060\Services\PlatformSecurityService;
use RuntimeException;

/**
 * Rate Limiting Middleware
 * 
 * Prevents brute force attacks and API abuse.
 */
class RateLimitMiddleware
{
    private Config $config;
    private string $storePath;

    public function __construct(Config $config, private PlatformSecurityService $security)
    {
        $this->config = $config;
        $this->storePath = BASE_PATH . '/storage/rate_limits';

        if (!is_dir($this->storePath)
            && !mkdir($this->storePath, 0755, true)
            && !is_dir($this->storePath)) {
            throw new RuntimeException('Unable to create the rate-limit storage directory.');
        }
    }

    public function handle(callable $next): void
    {
        $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if ($this->security->isIpBlocked($ipAddress)) {
            echo ErrorPage::respond(429);
            return;
        }

        $identifier = $this->getIdentifier();
        $limit = $this->getLimit();
        
        if (!$this->checkRateLimit($identifier, $limit)) {
            echo ErrorPage::respond(429);
            return;
        }

        $next();
    }
    
    /**
     * Generate beautiful HTML popup for rate limit error
     */
    private function getRateLimitHtml(int $remaining): string
    {
        $resetTime = 60; // seconds
        return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Too Many Login Attempts</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #087A48 0%, #059669 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            z-index: 1000;
        }
        
        .popup {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 450px;
            width: 100%;
            padding: 40px;
            position: relative;
            animation: slideIn 0.4s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .icon-wrapper {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #FEE2E2, #FECACA);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: bounce 0.6s ease;
        }
        
        @keyframes bounce {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }
        
        .icon {
            width: 48px;
            height: 48px;
            color: #DC2626;
        }
        
        h1 {
            font-size: 24px;
            color: #1F2937;
            text-align: center;
            margin-bottom: 12px;
            font-weight: 700;
        }
        
        .subtitle {
            font-size: 14px;
            color: #6B7280;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .info-box {
            background: linear-gradient(135deg, #F0FDF4, #DCFCE7);
            border-left: 4px solid #087A48;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        
        .info-title {
            font-size: 13px;
            font-weight: 600;
            color: #087A48;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-message {
            font-size: 14px;
            color: #047857;
            line-height: 1.5;
        }
        
        .timer {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 12px;
        }
        
        .timer-label {
            font-size: 12px;
            color: #059669;
            font-weight: 500;
        }
        
        .timer-value {
            font-size: 24px;
            font-weight: 700;
            color: #087A48;
            min-width: 40px;
            text-align: center;
            font-family: 'Courier New', monospace;
        }
        
        .warning-box {
            background: #FEF3C7;
            border: 1px solid #FCD34D;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        
        .warning-text {
            font-size: 13px;
            color: #92400E;
            margin: 0;
        }
        
        .action-group {
            display: flex;
            gap: 12px;
            flex-direction: column;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #087A48, #059669);
            color: white;
            box-shadow: 0 4px 12px rgba(8, 122, 72, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(8, 122, 72, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #087A48;
            border: 2px solid #087A48;
        }
        
        .btn-secondary:hover {
            background: #F0FDF4;
        }
        
        .footer-text {
            font-size: 12px;
            color: #9CA3AF;
            text-align: center;
            margin-top: 20px;
        }
        
        .loader {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(8, 122, 72, 0.2);
            border-radius: 50%;
            border-top-color: #087A48;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="popup-overlay">
        <div class="popup">
            <div class="icon-wrapper">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            
            <h1>Too Many Login Attempts</h1>
            <p class="subtitle">Please wait before trying again</p>
            
            <div class="info-box">
                <div class="info-title">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533L8.93 6.588zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/>
                    </svg>
                    Security Notice
                </div>
                <div class="info-message">
                    For your account security, we limit login attempts to protect against unauthorized access.
                </div>
                <div class="timer">
                    <span class="timer-label">Wait to retry:</span>
                    <span class="timer-value" id="countdown">60</span>
                    <span class="timer-label">seconds</span>
                </div>
            </div>
            
            <div class="warning-box">
                <p class="warning-text">
                    ⚠️ <strong>Tip:</strong> Make sure you're using the correct email and password. Check for CAPS LOCK or spaces.
                </p>
            </div>
            
            <div class="action-group">
                <button class="btn btn-primary" id="retryBtn" disabled>
                    <span class="loader"></span>
                    Retry Login (60s)
                </button>
                <button class="btn btn-secondary" onclick="location.href='/'">
                    ← Back to Home
                </button>
            </div>
            
            <p class="footer-text">
                🔒 Your account is protected by EBAS SOFTWARES
            </p>
        </div>
    </div>

    <script>
        let secondsRemaining = 60;
        const countdownEl = document.getElementById('countdown');
        const retryBtn = document.getElementById('retryBtn');
        
        function updateCountdown() {
            countdownEl.textContent = secondsRemaining;
            retryBtn.textContent = secondsRemaining > 1 ? 
                `Retry Login (${secondsRemaining}s)` : 
                'Retry Login Now';
            
            if (secondsRemaining <= 0) {
                retryBtn.disabled = false;
                retryBtn.style.cursor = 'pointer';
                retryBtn.textContent = 'Retry Login Now ✓';
                retryBtn.onclick = () => window.location.href = '/login';
                return;
            }
            
            secondsRemaining--;
            setTimeout(updateCountdown, 1000);
        }
        
        updateCountdown();
    </script>
</body>
</html>
HTML;
    }
    
    /**
     * The network address and route define a stable bucket; client headers are not trusted as identity.
     */
    private function getIdentifier(): string
    {
        $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $ipAddress = filter_var($ipAddress, FILTER_VALIDATE_IP) !== false ? $ipAddress : 'unknown';
        $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $isLoginRoute = (bool)preg_match('#/(?:super-admin/)?login/?$#i', $path);
        $scope = $isLoginRoute ? 'login' : ($this->getRateLimitCategory() ?? strtolower($path));

        return hash('sha256', strtolower($ipAddress) . "\0" . $scope);
    }

    /**
     * Get rate limit based on route
     */
    private function getLimit(): int
    {
        $uri = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');

        if (preg_match('#/(?:super-admin/)?login/?$#i', $uri)) {
            return 10;
        }

        $category = $this->getRateLimitCategory();
        if ($category === 'search') {
            return 120;
        }
        if ($category === 'exports') {
            return 30;
        }
        if ($category === 'imports') {
            return 10;
        }
        
        if (str_contains($uri, '/login')
            || str_contains($uri, '/forgot-password')
            || str_contains($uri, '/reset-password')
            || str_contains($uri, '/auth')
        ) {
            return $this->config->get('rate_limit.login', 50);
        }
        
        return $this->config->get('rate_limit.api', 60);
    }

    private function getRateLimitCategory(): ?string
    {
        $path = strtolower((string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''));
        if (preg_match('#/(?:search|suggestions)$#', $path)) {
            return 'search';
        }
        if (preg_match('#/(?:data-exchange/students/import/(?:preview|commit|credentials)|api/grading/bulk-import)$#', $path)) {
            return 'imports';
        }
        if (preg_match('#\.(?:pdf|xlsx|csv)$#', $path) || preg_match('#/api/grading/export/\d+$#', $path)) {
            return 'exports';
        }

        return null;
    }

    private function getWindow(): int
    {
        $uri = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');

        return preg_match('#/(?:super-admin/)?login/?$#i', $uri) ? 900 : 60;
    }

    /**
     * Check if request is within rate limit
     */
    private function checkRateLimit(string $identifier, int $limit): bool
    {
        $file = $this->storePath . '/' . $identifier;
        $now = time();
        $window = $this->getWindow();
        
        // Clean old files periodically
        if (rand(1, 100) === 1) {
            $this->cleanOldFiles($now - $window);
        }

        $handle = fopen($file, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Unable to open rate-limit storage.');
        }
        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            throw new RuntimeException('Unable to lock rate-limit storage.');
        }

        try {
            rewind($handle);
            $contents = stream_get_contents($handle);
            if ($contents === false) {
                throw new RuntimeException('Unable to read rate-limit storage.');
            }
            if (trim($contents) === '') {
                $requests = [];
            } else {
                $decoded = json_decode($contents, true);
                if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
                    throw new RuntimeException('Rate-limit storage contains invalid data.');
                }
                $requests = array_values(array_filter(
                    $decoded,
                    static fn($timestamp): bool => is_int($timestamp) && $timestamp > $now - $window
                ));
            }

            if (count($requests) >= $limit) {
                return false;
            }

            $requests[] = $now;
            $encoded = json_encode($requests, JSON_THROW_ON_ERROR);
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, $encoded) === false || !fflush($handle)) {
                throw new RuntimeException('Unable to update rate-limit storage.');
            }

            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Clean old rate limit files
     */
    private function cleanOldFiles(int $threshold): void
    {
        $files = glob($this->storePath . '/*');
        foreach ($files as $file) {
            if (filemtime($file) < $threshold) {
                @unlink($file);
            }
        }
    }
}
