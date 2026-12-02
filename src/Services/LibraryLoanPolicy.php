<?php

declare(strict_types=1);

namespace E2060\Services;

use DateTimeImmutable;

class LibraryLoanPolicy
{
    public function resolveDueDate(string $memberType, string $checkoutDate, string $requestedDueDate): ?string
    {
        if (!in_array($memberType, ['Student', 'Teacher', 'Staff'], true)) {
            return null;
        }

        $checkout = $this->parseDate($checkoutDate);
        if ($checkout === null) {
            return null;
        }

        if ($requestedDueDate === '') {
            if ($memberType === 'Student') {
                return null;
            }
            return $checkout->modify('+1 year')->format('Y-m-d');
        }

        $due = $this->parseDate($requestedDueDate);
        if ($due === null || $due <= $checkout) {
            return null;
        }

        return $due->format('Y-m-d');
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date;
    }
}
