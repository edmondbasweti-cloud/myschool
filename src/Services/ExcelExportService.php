<?php

declare(strict_types=1);

namespace E2060\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class ExcelExportService
{
    private const MAX_SHEETS = 10;
    private const MAX_ROWS_PER_SHEET = 25000;

    public function __construct(private PermissionService $permissions)
    {
    }

    public function generate(array $sheets, string $permission): string
    {
        if (!$this->permissions->can($permission)) {
            throw new RuntimeException('You are not authorized to export this information.');
        }
        if ($sheets === [] || count($sheets) > self::MAX_SHEETS) {
            throw new \InvalidArgumentException('An Excel export must contain between one and ten worksheets.');
        }

        $workbook = new Spreadsheet();
        $usedTitles = [];

        foreach (array_values($sheets) as $sheetIndex => $sheetData) {
            $headers = array_values($sheetData['headers'] ?? []);
            $rows = array_values($sheetData['rows'] ?? []);
            if ($headers === [] || count($headers) > 100 || count($rows) > self::MAX_ROWS_PER_SHEET) {
                throw new \InvalidArgumentException('Worksheet headers or row count are outside supported limits.');
            }

            $sheet = $sheetIndex === 0 ? $workbook->getActiveSheet() : $workbook->createSheet();
            $sheet->setTitle($this->uniqueSheetTitle((string)($sheetData['title'] ?? 'Data'), $usedTitles));
            $sheet->getTabColor()->setRGB('087A48');
            $sheet->freezePane('A2');

            foreach ($headers as $columnIndex => $header) {
                $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
                $cell = $column . '1';
                $sheet->setCellValueExplicit($cell, (string)$header, DataType::TYPE_STRING);
                $width = $sheetData['widths'][$columnIndex + 1] ?? 18;
                $sheet->getColumnDimension($column)->setWidth(max(8, min(60, (float)$width)));
            }

            $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '087A48'],
                ],
                'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(24);

            foreach ($rows as $rowIndex => $row) {
                $values = array_values($row);
                if (count($values) !== count($headers)) {
                    throw new \InvalidArgumentException('Every exported row must match its worksheet header count.');
                }

                foreach ($values as $columnIndex => $value) {
                    $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . ($rowIndex + 2);
                    if (is_string($value)) {
                        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($cell, $value);
                    }
                }
            }

            $sheet->setAutoFilter('A1:' . $lastColumn . max(1, count($rows) + 1));
            foreach (($sheetData['formats'] ?? []) as $columnIndex => $format) {
                $column = Coordinate::stringFromColumnIndex((int)$columnIndex);
                $sheet->getStyle($column . '2:' . $column . max(2, count($rows) + 1))
                    ->getNumberFormat()->setFormatCode((string)$format);
            }
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'e2060-xlsx-');
        if ($temporaryFile === false) {
            $workbook->disconnectWorksheets();
            throw new RuntimeException('Unable to allocate a temporary file for the Excel export.');
        }

        try {
            (new Xlsx($workbook))->save($temporaryFile);
            $contents = file_get_contents($temporaryFile);
            if ($contents === false) {
                throw new RuntimeException('Unable to read the generated Excel export.');
            }
            return $contents;
        } finally {
            $workbook->disconnectWorksheets();
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    private function uniqueSheetTitle(string $title, array &$usedTitles): string
    {
        $base = trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $title) ?? '');
        $base = substr($base === '' ? 'Data' : $base, 0, 31);
        $candidate = $base;
        $suffix = 1;
        while (in_array(mb_strtolower($candidate), $usedTitles, true)) {
            $tail = ' ' . $suffix++;
            $candidate = substr($base, 0, 31 - strlen($tail)) . $tail;
        }
        $usedTitles[] = mb_strtolower($candidate);
        return $candidate;
    }
}
