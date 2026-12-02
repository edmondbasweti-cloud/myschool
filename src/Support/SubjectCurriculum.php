<?php

declare(strict_types=1);

namespace E2060\Support;

final class SubjectCurriculum
{
    public static function groupForGrade(string $name, int $level): ?string
    {
        $name = strtolower(trim($name));
        if (str_contains($name, 'play') || preg_match('/^pp\s*[12]$/', $name)) {
            return 'pre-primary';
        }

        if (preg_match('/^grade\s*(\d+)$/', $name, $matches)) {
            $gradeNumber = (int)$matches[1];
            if ($gradeNumber >= 1 && $gradeNumber <= 3) {
                return 'lower-primary';
            }
            if ($gradeNumber >= 4 && $gradeNumber <= 6) {
                return 'upper-primary';
            }
            if ($gradeNumber >= 7 && $gradeNumber <= 9) {
                return 'junior-school';
            }
        }

        return match (true) {
            $level >= 1 && $level <= 3 => 'pre-primary',
            $level >= 4 && $level <= 6 => 'lower-primary',
            $level >= 7 && $level <= 9 => 'upper-primary',
            $level >= 10 && $level <= 12 => 'junior-school',
            default => null,
        };
    }

    public static function groupForDepartment(?string $department): ?string
    {
        $department = preg_replace('/[^a-z0-9]+/', ' ', strtolower(trim($department ?? '')));

        return match (trim($department)) {
            'pre primary' => 'pre-primary',
            'lower primary' => 'lower-primary',
            'upper primary' => 'upper-primary',
            'junior school' => 'junior-school',
            default => null,
        };
    }
}
