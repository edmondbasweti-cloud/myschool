<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SchoolRegistrationFormTest extends TestCase
{
    public function testFormCapturesSchoolSizeLocationAndContactPerson(): void
    {
        $html = $this->renderForm();

        self::assertMatchesRegularExpression('/<input type="number" name="student_count" required min="0"/', $html);
        self::assertMatchesRegularExpression('/<input type="number" name="teacher_count" required min="0"/', $html);
        self::assertMatchesRegularExpression('/<input type="text" name="school_location" required/', $html);
        self::assertMatchesRegularExpression('/<input type="text" name="contact_person" required/', $html);
        self::assertMatchesRegularExpression('/<input type="tel" name="contact_phone" required maxlength="30"/', $html);
    }

    public function testPublicCopyDescribesSharedDatabaseAndTenantIsolation(): void
    {
        $html = $this->renderForm();

        self::assertStringContainsString('shared platform database', strtolower($html));
        self::assertStringContainsString('unique tenant id', strtolower($html));
        self::assertStringNotContainsString('dedicated database per school', strtolower($html));
        self::assertStringNotContainsString('each school gets its own database', strtolower($html));
    }

    private function renderForm(): string
    {
        $title = 'Register Your School';
        $plans = [];
        $companyDetails = [];
        $success = null;
        $error = null;

        ob_start();
        try {
            require BASE_PATH . '/views/school-registration.php';
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
