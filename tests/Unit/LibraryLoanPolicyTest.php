<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Services\LibraryLoanPolicy;
use PHPUnit\Framework\TestCase;

class LibraryLoanPolicyTest extends TestCase
{
    private LibraryLoanPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new LibraryLoanPolicy();
    }

    public function testStudentsMustHaveAManuallyEnteredDueDate(): void
    {
        self::assertNull($this->policy->resolveDueDate('Student', '2026-11-14', ''));
        self::assertSame(
            '2026-12-01',
            $this->policy->resolveDueDate('Student', '2026-11-14', '2026-12-01')
        );
    }

    public function testTeacherAndStaffLoansDefaultToOneYearAndAllowOverrides(): void
    {
        self::assertSame(
            '2027-11-14',
            $this->policy->resolveDueDate('Teacher', '2026-11-14', '')
        );
        self::assertSame(
            '2027-01-15',
            $this->policy->resolveDueDate('Staff', '2026-11-14', '2027-01-15')
        );
    }

    public function testRejectsInvalidOrNonFutureDueDates(): void
    {
        self::assertNull($this->policy->resolveDueDate('Student', '2026-11-14', '2026-11-14'));
        self::assertNull($this->policy->resolveDueDate('Student', '2026-02-30', '2026-12-01'));
        self::assertNull($this->policy->resolveDueDate('Parent', '2026-11-14', '2026-12-01'));
    }
}
