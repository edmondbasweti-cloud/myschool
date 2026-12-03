<?php
declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Middleware\AnalyticsMiddleware;
use PHPUnit\Framework\TestCase;

final class AnalyticsMiddlewareTest extends TestCase
{
    public function testClassifiesSchoolRouteAndStripsApplicationBasePath(): void
    {
        self::assertSame(
            'students',
            AnalyticsMiddleware::moduleForPath(
                '/myschool/students/42?tab=attendance',
                'http://localhost/myschool'
            )
        );
    }

    public function testGroupsRelatedRoutesIntoTheirSchoolModule(): void
    {
        self::assertSame('academics', AnalyticsMiddleware::moduleForPath('/grading/performance'));
        self::assertSame('finance', AnalyticsMiddleware::moduleForPath('/api/finance/invoices'));
        self::assertSame('staff', AnalyticsMiddleware::moduleForPath('/hr/payroll'));
        self::assertSame('student_support', AnalyticsMiddleware::moduleForPath('/discipline'));
    }

    public function testDoesNotClassifyUnknownRoutesAsSchoolActivity(): void
    {
        self::assertNull(AnalyticsMiddleware::moduleForPath('/unknown/route'));
        self::assertNull(AnalyticsMiddleware::moduleForPath('/super-admin/analytics'));
        self::assertNull(AnalyticsMiddleware::moduleForPath('/myschool/dashboard', 'http://localhost/myschool-old'));
    }
}
