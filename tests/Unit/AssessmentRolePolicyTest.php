<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Security\AssessmentRolePolicy;
use PHPUnit\Framework\TestCase;

final class AssessmentRolePolicyTest extends TestCase
{
    public function testSuperadminDeanAndDeputiesCanLockAssessments(): void
    {
        foreach (['Superadmin', 'Super Admin', 'Dean', 'Dean of Studies', 'Deputy Headteacher', 'Deputy Principal', 'Admin'] as $role) {
            self::assertTrue(AssessmentRolePolicy::canLock(['role_name' => $role]), $role . ' should be able to lock assessments.');
        }
    }

    public function testTeachersAndNonDeputyLeadersCannotLockAssessments(): void
    {
        foreach (['Teacher', 'Headteacher', 'Principal', 'Bursar'] as $role) {
            self::assertFalse(AssessmentRolePolicy::canLock(['role_name' => $role]), $role . ' should not be able to lock assessments.');
        }
    }
}
