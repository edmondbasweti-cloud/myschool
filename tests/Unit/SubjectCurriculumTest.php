<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Support\SubjectCurriculum;
use PHPUnit\Framework\TestCase;

class SubjectCurriculumTest extends TestCase
{
    public function testGradeNamesMapToTheirCurriculumGroups(): void
    {
        self::assertSame('pre-primary', SubjectCurriculum::groupForGrade('Play Group', 1));
        self::assertSame('pre-primary', SubjectCurriculum::groupForGrade('PP1', 2));
        self::assertSame('lower-primary', SubjectCurriculum::groupForGrade('Grade 1', 4));
        self::assertSame('upper-primary', SubjectCurriculum::groupForGrade('Grade 4', 7));
        self::assertSame('junior-school', SubjectCurriculum::groupForGrade('Grade 7', 10));
    }

    public function testGradeLevelsProvideTheCorrectFallbackGroups(): void
    {
        self::assertSame('pre-primary', SubjectCurriculum::groupForGrade('Early Years', 3));
        self::assertSame('lower-primary', SubjectCurriculum::groupForGrade('Primary', 6));
        self::assertSame('upper-primary', SubjectCurriculum::groupForGrade('Primary', 9));
        self::assertSame('junior-school', SubjectCurriculum::groupForGrade('Secondary', 12));
        self::assertNull(SubjectCurriculum::groupForGrade('Unmapped', 20));
    }

    public function testOnlyTheSubjectsPageCurriculumDepartmentsAreAssignable(): void
    {
        self::assertSame('pre-primary', SubjectCurriculum::groupForDepartment('Pre-Primary'));
        self::assertSame('lower-primary', SubjectCurriculum::groupForDepartment('Lower Primary'));
        self::assertSame('upper-primary', SubjectCurriculum::groupForDepartment('Upper Primary'));
        self::assertSame('junior-school', SubjectCurriculum::groupForDepartment('Junior School'));
        self::assertNull(SubjectCurriculum::groupForDepartment(null));
        self::assertNull(SubjectCurriculum::groupForDepartment('Other subjects'));
    }
}
