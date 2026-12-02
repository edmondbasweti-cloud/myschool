<?php

declare(strict_types=1);

namespace E2060\Core;

/**
 * Application Logger
 * 
 * Handles application logging with different severity levels.
 */
class Logger
{
    private const EMERGENCY = 0;
    private const ALERT = 1;
    private const CRITICAL = 2;
    private const ERROR = 3;
    private const WARNING = 4;
    private const NOTICE = 5;
    private const INFO = 6;
    private const DEBUG = 7;

    private string $logPath;
    private int $logLevel;
    private string $tenantSlug;

    public function __construct(array $config)
    {
        $this->logPath    = $config['path'];
        $this->logLevel   = $this->parseLogLevel($config['level']);
        $this->tenantSlug = $config['tenant_slug'] ?? '';

        // Use per-tenant log directory if a slug is set
        if ($this->tenantSlug !== '') {
            $this->logPath = rtrim($this->logPath, '/\\') . '/' . $this->tenantSlug;
        }

        // Ensure log directory exists
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }

    /**
     * Log an emergency message
     */
    public function emergency(string $message, array $context = []): void
    {
        $this->log(self::EMERGENCY, $message, $context);
    }

    /**
     * Log an alert message
     */
    public function alert(string $message, array $context = []): void
    {
        $this->log(self::ALERT, $message, $context);
    }

    /**
     * Log a critical message
     */
    public function critical(string $message, array $context = []): void
    {
        $this->log(self::CRITICAL, $message, $context);
    }

    /**
     * Log an error message
     */
    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    /**
     * Log a warning message
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    /**
     * Log a notice message
     */
    public function notice(string $message, array $context = []): void
    {
        $this->log(self::NOTICE, $message, $context);
    }

    /**
     * Log an info message
     */
    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    /**
     * Log a debug message
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    /**
     * Write log entry
     */
    private function log(int $level, string $message, array $context = []): void
    {
        if ($level > $this->logLevel) {
            return;
        }

        $levelName = $this->getLevelName($level);
        $timestamp = date('Y-m-d H:i:s');
        $contextString = !empty($context) ? ' ' . json_encode($context) : '';
        
        $logEntry = "[{$timestamp}] {$levelName}: {$message}{$contextString}" . PHP_EOL;
        
        $filename = $this->logPath . '/app-' . date('Y-m-d') . '.log';
        file_put_contents($filename, $logEntry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Parse log level from string
     */
    private function parseLogLevel(string $level): int
    {
        return match (strtolower($level)) {
            'emergency' => self::EMERGENCY,
            'alert' => self::ALERT,
            'critical' => self::CRITICAL,
            'error' => self::ERROR,
            'warning' => self::WARNING,
            'notice' => self::NOTICE,
            'info' => self::INFO,
            'debug' => self::DEBUG,
            default => self::WARNING,
        };
    }

    /**
     * Get level name
     */
    private function getLevelName(int $level): string
    {
        return match ($level) {
            self::EMERGENCY => 'EMERGENCY',
            self::ALERT => 'ALERT',
            self::CRITICAL => 'CRITICAL',
            self::ERROR => 'ERROR',
            self::WARNING => 'WARNING',
            self::NOTICE => 'NOTICE',
            self::INFO => 'INFO',
            self::DEBUG => 'DEBUG',
            default => 'UNKNOWN',
        };
    }
}
