<?php

declare(strict_types=1);

namespace E2060\Validators;

/**
 * Base Validator
 * 
 * Provides validation functionality for user input.
 */
abstract class Validator
{
    protected array $data;
    protected array $errors = [];
    protected array $rules = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Validate the data
     */
    abstract public function validate(): bool;

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get validated data
     */
    public function validated(): array
    {
        return $this->data;
    }

    /**
     * Check if field is required
     */
    protected function required(string $field, string $message = null): bool
    {
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field] = $message ?? "{$field} is required";
            return false;
        }
        return true;
    }

    /**
     * Validate email format
     */
    protected function email(string $field, string $message = null): bool
    {
        if (!filter_var($this->data[$field] ?? '', FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "{$field} must be a valid email";
            return false;
        }
        return true;
    }

    /**
     * Validate minimum length
     */
    protected function minLength(string $field, int $length, string $message = null): bool
    {
        if (strlen($this->data[$field] ?? '') < $length) {
            $this->errors[$field] = $message ?? "{$field} must be at least {$length} characters";
            return false;
        }
        return true;
    }

    /**
     * Validate maximum length
     */
    protected function maxLength(string $field, int $length, string $message = null): bool
    {
        if (strlen($this->data[$field] ?? '') > $length) {
            $this->errors[$field] = $message ?? "{$field} must not exceed {$length} characters";
            return false;
        }
        return true;
    }

    /**
     * Sanitize string input
     */
    protected function sanitize(string $field): void
    {
        if (isset($this->data[$field])) {
            $this->data[$field] = htmlspecialchars(trim($this->data[$field]), ENT_QUOTES, 'UTF-8');
        }
    }
}
