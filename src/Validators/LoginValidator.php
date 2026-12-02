<?php

declare(strict_types=1);

namespace E2060\Validators;

/**
 * Login Validator
 * 
 * Validates login form input.
 */
class LoginValidator extends Validator
{
    public function validate(): bool
    {
        $identifier = $this->data['identifier'] ?? null;
        if (!is_string($identifier) || trim($identifier) === '') {
            $this->errors['identifier'] = 'Email or admission number is required';
        } else {
            $identifier = trim($identifier);
            if (strlen($identifier) > 255 || preg_match('/[\x00-\x1F\x7F]/', $identifier)) {
                $this->errors['identifier'] = 'Enter a valid email address or admission number';
            } else {
                $this->data['identifier'] = $identifier;
            }
        }

        $password = $this->data['password'] ?? null;
        if (!is_string($password) || $password === '') {
            $this->errors['password'] = 'Password is required';
        }

        return empty($this->errors);
    }
}
