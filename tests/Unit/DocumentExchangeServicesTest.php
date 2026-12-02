<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Config;
use E2060\Services\ExcelExportService;
use E2060\Services\PdfExportService;
use E2060\Services\PermissionService;
use E2060\Services\SpreadsheetImportService;
use E2060\Services\SchoolInformationService;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DocumentExchangeServicesTest extends TestCase
{
    public function testPdfExportProducesA4LandscapePdfWhenAuthorized(): void
    {
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')->with('students.export')->willReturn(true);
        $service = new PdfExportService(new Config([
            'documents' => [
                'school_name' => 'Example School',
                'school_code' => 'SCH-01',
                'school_motto' => 'Learn, grow, and lead',
                'principal_name' => 'School Principal',
                'school_email' => 'office@example.test',
                'school_phone' => '+254 700 000 000',
                'school_address' => "Nairobi\nKenya",
            ],
        ]), $permissions);

        $contents = $service->render(
            'Student roster',
            '<h1>Student roster</h1>',
            'students.export',
            'L',
            ['Prepared by', 'Approved by']
        );

        self::assertStringStartsWith('%PDF-', $contents);
    }

    public function testExcelExportCreatesFormattedMultipleWorksheets(): void
    {
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')->with('students.export')->willReturn(true);
        $service = new ExcelExportService($permissions);

        $contents = $service->generate([
            [
                'title' => 'Students',
                'headers' => ['Admission No.', 'Name'],
                'rows' => [['0012', '=not-a-formula']],
                'widths' => [1 => 24],
            ],
            [
                'title' => 'Summary',
                'headers' => ['Count'],
                'rows' => [[1]],
            ],
        ], 'students.export');
        $path = tempnam(sys_get_temp_dir(), 'e2060-xlsx-test-');
        self::assertNotFalse($path);

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::createReader('Xlsx')->load($path);
            try {
                self::assertCount(2, $workbook->getAllSheets());
                self::assertSame('0012', $workbook->getSheetByName('Students')->getCell('A2')->getValue());
                self::assertSame('=not-a-formula', $workbook->getSheetByName('Students')->getCell('B2')->getValue());
                self::assertSame('A1:B2', $workbook->getSheetByName('Students')->getAutoFilter()->getRange());
                self::assertSame('A2', $workbook->getSheetByName('Students')->getFreezePane());
            } finally {
                $workbook->disconnectWorksheets();
            }
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testImportPreviewFlagsFormulaCellsAndReportsRowErrors(): void
    {
        $path = $this->createWorkbook([
            ['admission_number', 'first_name'],
            ['=1+1', 'Amina'],
        ]);
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')->with('students.import')->willReturn(true);
        $service = new SpreadsheetImportService($permissions);

        try {
            $preview = $service->previewXlsx(
                $path,
                'students.import',
                ['admission_number', 'first_name'],
                [],
                static fn(array $row): array => []
            );
            self::assertSame(1, $preview['error_count']);
            self::assertSame(['Formula cells are not allowed.'], $preview['rows'][0]['errors']);
        } finally {
            unlink($path);
        }
    }

    public function testImportAndExportRejectUnauthorizedAccess(): void
    {
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')->willReturn(false);

        try {
            (new ExcelExportService($permissions))->generate([
                ['title' => 'Students', 'headers' => ['Name'], 'rows' => []],
            ], 'students.export');
            self::fail('Expected export permission check to fail.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('not authorized', $exception->getMessage());
        }

        $path = $this->createWorkbook([['admission_number'], ['A001']]);
        try {
            $this->expectException(RuntimeException::class);
            (new SpreadsheetImportService($permissions))->previewXlsx(
                $path,
                'students.import',
                ['admission_number'],
                [],
                static fn(array $row): array => []
            );
        } finally {
            unlink($path);
        }
    }

    public function testImportRejectsDuplicateOrUnsupportedHeaders(): void
    {
        $path = $this->createWorkbook([['admission_number', 'admission_number'], ['A001', 'A002']]);
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')->willReturn(true);

        try {
            $this->expectException(InvalidArgumentException::class);
            (new SpreadsheetImportService($permissions))->previewXlsx(
                $path,
                'students.import',
                ['admission_number'],
                [],
                static fn(array $row): array => []
            );
        } finally {
            unlink($path);
        }
    }

    public function testSchoolInformationPersistsAndReplacesLetterheadDetails(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'e2060-school-info-test-');
        self::assertNotFalse($path);
        $service = new SchoolInformationService($path);
        $information = [
            'name' => 'École Example',
            'code' => 'SCH-01',
            'motto' => "Learn, grow, and lead",
            'principal' => "O'Connor",
            'email' => 'office@example.test',
            'phone' => '+254 700 000 000',
            'address' => "Nairobi\nKenya",
        ];

        try {
            $service->save($information);
            self::assertSame($information, $service->get());
            self::assertFalse($service->isSetupComplete());

            $information['motto'] = 'Knowledge and service';
            $service->save($information, true);
            self::assertSame($information, $service->get());
            self::assertTrue($service->isSetupComplete());

            file_put_contents($path, json_encode($information, JSON_THROW_ON_ERROR));
            self::assertTrue($service->isSetupComplete());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function createWorkbook(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'e2060-import-test-');
        self::assertNotFalse($path);

        $workbook = new Spreadsheet();
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1) . ($rowIndex + 1);
                $cell = $workbook->getActiveSheet()->getCell($coordinate);
                if ($rowIndex > 0 && is_string($value) && str_starts_with($value, '=')) {
                    $cell->setValue($value);
                } else {
                    $cell->setValue($value);
                }
            }
        }
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return $path;
    }
}
