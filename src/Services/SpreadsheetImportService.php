<?php

declare(strict_types=1);

namespace E2060\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use RuntimeException;

class SpreadsheetImportService
{
    private const MAX_FILE_BYTES = 5 * 1024 * 1024;
    private const MAX_DATA_ROWS = 1000;
    private const MAX_COLUMNS = 20;
    private const MAX_CELL_LENGTH = 2000;

    public function __construct(private PermissionService $permissions)
    {
    }

    public function previewXlsx(
        string $path,
        string $permission,
        array $requiredHeaders,
        array $optionalHeaders,
        callable $validateRow
    ): array {
        if (!$this->permissions->can($permission)) {
            throw new RuntimeException('You are not authorized to import this information.');
        }
        if (!is_file($path) || !is_readable($path) || filesize($path) > self::MAX_FILE_BYTES) {
            throw new \InvalidArgumentException('The workbook is missing, unreadable, or larger than 5 MB.');
        }

        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(false);
        try {
            $workbook = $reader->load($path);
        } catch (SpreadsheetReaderException $e) {
            throw new \InvalidArgumentException('The uploaded file is not a readable XLSX workbook.', 0, $e);
        }

        try {
            return $this->readPreview($workbook, $requiredHeaders, $optionalHeaders, $validateRow);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    private function readPreview(
        Spreadsheet $workbook,
        array $requiredHeaders,
        array $optionalHeaders,
        callable $validateRow
    ): array {
        $sheet = $workbook->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow < 1 || $highestRow > self::MAX_DATA_ROWS + 1 || $highestColumn > self::MAX_COLUMNS) {
            throw new \InvalidArgumentException('The workbook exceeds the supported row or column limit.');
        }

        $allowedHeaders = array_map('strtolower', array_merge($requiredHeaders, $optionalHeaders));
        $headerCells = $sheet->rangeToArray(
            'A1:' . Coordinate::stringFromColumnIndex($highestColumn) . '1',
            null,
            false,
            false,
            false
        )[0];
        $headers = [];
        foreach ($headerCells as $columnIndex => $header) {
            $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($columnIndex + 1) . '1');
            if ($cell->isFormula()) {
                throw new \InvalidArgumentException('Formula cells are not allowed in workbook headers.');
            }
            $normalized = strtolower(trim((string)$header));
            if ($normalized === '' || !in_array($normalized, $allowedHeaders, true)) {
                throw new \InvalidArgumentException('The workbook contains a blank or unsupported column heading.');
            }
            if (in_array($normalized, $headers, true)) {
                throw new \InvalidArgumentException('The workbook contains duplicate column headings.');
            }
            $headers[] = $normalized;
        }

        $missingHeaders = array_diff(array_map('strtolower', $requiredHeaders), $headers);
        if ($missingHeaders !== []) {
            throw new \InvalidArgumentException('Missing required columns: ' . implode(', ', $missingHeaders) . '.');
        }

        $rows = [];
        $errorCount = 0;
        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $data = [];
            $errors = [];
            $isBlank = true;

            foreach ($headers as $columnIndex => $header) {
                $cell = $sheet->getCell(
                    Coordinate::stringFromColumnIndex($columnIndex + 1) . $rowNumber
                );
                if ($cell->isFormula()) {
                    $errors[] = 'Formula cells are not allowed.';
                }
                $value = $cell->getValue();
                if ($value !== null && trim((string)$value) !== '') {
                    $isBlank = false;
                }
                if (is_numeric($value) && ExcelDate::isDateTime($cell)) {
                    $value = ExcelDate::excelToDateTimeObject((float)$value)->format('Y-m-d');
                }
                if (is_string($value) && mb_strlen($value) > self::MAX_CELL_LENGTH) {
                    $errors[] = 'A cell exceeds the maximum length of 2,000 characters.';
                    $value = mb_substr($value, 0, self::MAX_CELL_LENGTH);
                }
                $data[$header] = $value;
            }

            if ($isBlank) {
                continue;
            }

            $validationErrors = $validateRow($data, $rowNumber);
            if (!is_array($validationErrors)) {
                throw new \LogicException('The import row validator must return an array of errors.');
            }
            $errors = array_values(array_unique(array_merge($errors, $validationErrors)));
            if ($errors !== []) {
                $errorCount++;
            }
            $rows[] = [
                'row_number' => $rowNumber,
                'data' => $data,
                'errors' => $errors,
            ];
        }

        if ($rows === []) {
            throw new \InvalidArgumentException('The workbook contains no student data rows.');
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'row_count' => count($rows),
            'error_count' => $errorCount,
            'valid_count' => count($rows) - $errorCount,
        ];
    }
}
