<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Repositories\AuditLogRepository;
use E2060\Repositories\ElearningRepository;
use E2060\Repositories\OnlineExamRepository;
use E2060\Repositories\TranscriptRepository;
use E2060\Services\FinanceService;
use E2060\Services\PayrollService;
use E2060\Services\SmsService;
use E2060\Services\TransportService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TenantIsolationRepositoryTest extends TestCase
{
    public function testPayrollRunLookupIsRestrictedToTheCurrentTenant(): void
    {
        $tenantManager = $this->tenantManager(7);
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('queryOne')
            ->with(
                $this->stringContains('WHERE pr.id=? AND pr.tenant_id=?'),
                [42, 7]
            )
            ->willReturn(null);
        $database->expects($this->never())->method('query');

        $service = new PayrollService($database, $this->createMock(FinanceService::class), $tenantManager);

        self::assertNull($service->run(42));
    }

    public function testTranscriptCreationRejectsAStudentFromAnotherTenant(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('queryOne')
            ->with(
                'SELECT id FROM students WHERE id=? AND tenant_id=?',
                [15, 7]
            )
            ->willReturn(null);
        $database->expects($this->never())->method('query');

        $repository = new TranscriptRepository($database, $this->tenantManager(7));

        $this->expectException(RuntimeException::class);
        $repository->create(['student_id' => 15]);
    }

    public function testCampaignRecipientsAreRestrictedToTheCurrentTenant(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('query')
            ->with(
                $this->stringContains('WHERE s.tenant_id=?'),
                [7]
            )
            ->willReturn([]);

        $service = new SmsService($database, $this->tenantManager(7));

        self::assertSame([], $service->resolveCampaignRecipients('parents'));
    }

    public function testElearningCourseUpdateRejectsForeignTenantCourses(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('queryOne')
            ->with(
                $this->stringContains('WHERE ec.id=? AND c.tenant_id=?'),
                [42, 7]
            )
            ->willReturn(null);
        $database->expects($this->never())->method('getConnection');

        $repository = new ElearningRepository($database, $this->tenantManager(7));

        $this->expectException(RuntimeException::class);
        $repository->updateCourse(42, ['title' => 'Course', 'curriculum' => 'CBC', 'description' => null], 5);
    }

    public function testOnlineExamResultsAreRestrictedToTheCurrentTenant(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('query')
            ->with(
                $this->stringContains('c.tenant_id=? AND s.tenant_id=c.tenant_id'),
                [42, 7]
            )
            ->willReturn([]);

        $repository = new OnlineExamRepository($database, $this->tenantManager(7));

        self::assertSame([], $repository->results(42));
    }

    public function testTransportTripAttendanceIsRestrictedToTheCurrentTenant(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->once())
            ->method('query')
            ->with(
                $this->stringContains('WHERE ta.trip_id=? AND ta.tenant_id=?'),
                [42, 7]
            )
            ->willReturn([]);

        $service = new TransportService(
            $database,
            $this->createMock(FinanceService::class),
            $this->createMock(AuditLogRepository::class),
            $this->tenantManager(7)
        );

        self::assertSame([], $service->tripAttendance(42, false));
    }

    public function testTransportFeeSummaryScopesPaymentReviewsThroughPayments(): void
    {
        $database = $this->createMock(Database::class);
        $database->expects($this->exactly(7))
            ->method('queryOne')
            ->willReturnCallback(static function (string $sql, array $params): array {
                if (str_contains($sql, 'AS billed')) {
                    self::assertStringContainsString('p.tenant_id=allocated_item.tenant_id', $sql);
                    self::assertStringNotContainsString('r.tenant_id', $sql);
                    self::assertSame([7, 7], $params);
                    return ['billed' => 0, 'collected' => 0];
                }
                return ['total' => 0];
            });
        $database->expects($this->exactly(3))->method('query')->willReturn([]);

        $service = new TransportService(
            $database,
            $this->createMock(FinanceService::class),
            $this->createMock(AuditLogRepository::class),
            $this->tenantManager(7)
        );

        $service->dashboard();
    }

    private function tenantManager(int $tenantId): TenantManager
    {
        $manager = new TenantManager([]);
        $tenantProperty = new \ReflectionProperty(TenantManager::class, 'tenant');
        $tenantProperty->setValue($manager, ['id' => $tenantId, 'slug' => 'tenant-' . $tenantId]);
        return $manager;
    }
}
