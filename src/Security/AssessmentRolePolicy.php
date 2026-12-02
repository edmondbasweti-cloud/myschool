<?php

declare(strict_types=1);

namespace E2060\Security;

final class AssessmentRolePolicy
{
    public static function canLock(array $user): bool
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));

        return in_array($role, ['superadmin', 'super admin', 'admin'], true)
            || str_contains($role, 'dean')
            || str_contains($role, 'deput');
    }
}
