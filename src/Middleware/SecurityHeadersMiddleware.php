<?php

declare(strict_types=1);

namespace E2060\Middleware;

use E2060\Core\Config;

/**
 * Security Headers Middleware
 * 
 * Sets security-related HTTP headers.
 */
class SecurityHeadersMiddleware
{
    public function __construct(private Config $config)
    {
    }

    public function handle(callable $next): void
    {
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        
        // Prevent XSS attacks
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Permissions policy
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');

        // Remove server fingerprinting headers
        header_remove('X-Powered-By');
        header_remove('Server');
        
        $scheme = parse_url((string)$this->config->get('app.url', ''), PHP_URL_SCHEME);
        if (strtolower((string)$this->config->get('app.env', '')) === 'production'
            && strtolower((string)$scheme) === 'https') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }

        $next();
    }
}
