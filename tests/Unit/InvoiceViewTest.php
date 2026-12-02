<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class InvoiceViewTest extends TestCase
{
    public function testInvoiceRendersBrandingPaymentReferenceAndPrintAction(): void
    {
        $companyDetails = [
            'company_name' => 'EBAS SOFTWARES',
            'company_email' => 'billing@example.test',
            'support_email' => 'support@example.test',
            'support_phone' => '+254700000000',
            'company_address' => 'Nairobi, Kenya',
            'company_website' => 'https://example.test',
            'business_registration' => 'REG-12345',
            'mpesa_paybill' => '123456',
            'mpesa_account_name' => 'EBAS',
            'mpesa_phone' => '',
        ];
        $html = $this->renderInvoice($companyDetails, $this->invoiceFixture());

        self::assertStringContainsString('EBAS SOFTWARES', $html);
        self::assertStringContainsString('<strong>Email:</strong> billing@example.test', $html);
        self::assertStringContainsString('<strong>Support email:</strong> support@example.test', $html);
        self::assertStringContainsString('<strong>Support phone:</strong> +254700000000', $html);
        self::assertStringContainsString('<strong>Registration:</strong> REG-12345', $html);
        self::assertStringContainsString('<strong>Website:</strong> https://example.test', $html);
        self::assertStringNotContainsString('School management platform subscription', $html);
        self::assertStringContainsString('Example School', $html);
        self::assertStringContainsString('EBAS-INV-20260601-ABCD1234', $html);
        self::assertStringContainsString('M-Pesa Paybill:</strong> 123456', $html);
        self::assertStringContainsString('Use invoice number EBAS-INV-20260601-ABCD1234', $html);
        self::assertStringContainsString('Print / Save as PDF', $html);
    }

    public function testLetterheadDoesNotRepeatBrandOrSharedContactEmail(): void
    {
        $companyDetails = [
            'company_name' => 'EBAS SOFTWARES',
            'company_email' => 'info@example.test',
            'support_email' => 'info@example.test',
        ];
        $html = $this->renderInvoice($companyDetails, $this->invoiceFixture());

        self::assertStringContainsString('alt="EBAS SOFTWARES logo"', $html);
        self::assertStringContainsString('<div class="company-name" hidden>EBAS SOFTWARES</div>', $html);
        self::assertStringNotContainsString('<div class="company-name">EBAS SOFTWARES</div>', $html);
        self::assertSame(1, substr_count($html, 'info@example.test'));
        self::assertStringContainsString('<strong>Email / support:</strong> info@example.test', $html);
    }

    private function renderInvoice(array $companyDetails, array $invoice): string
    {
        ob_start();
        try {
            require BASE_PATH . '/views/subscription/invoice.php';
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function invoiceFixture(): array
    {
        return [
            'invoice_number' => 'EBAS-INV-20260601-ABCD1234',
            'created_at' => '2026-06-01 10:00:00',
            'due_date' => '2026-06-08',
            'display_status' => 'sent',
            'school_name' => 'Example School',
            'slug' => 'example-school',
            'plan_name' => 'Starter',
            'plan_description' => 'Core school platform',
            'billing_cycle' => 'monthly',
            'currency' => 'KES',
            'amount' => '1000.00',
        ];
    }
}
