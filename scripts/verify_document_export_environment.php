<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

$requiredExtensions = [
    'ctype', 'dom', 'fileinfo', 'filter', 'gd', 'iconv', 'libxml',
    'mbstring', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'zlib',
];
$missingExtensions = array_values(array_filter(
    $requiredExtensions,
    static fn(string $extension): bool => !extension_loaded($extension)
));

if (PHP_VERSION_ID < 80200) {
    fwrite(STDERR, "PHP 8.2 or newer is required; found " . PHP_VERSION . ".\n");
    exit(1);
}
if ($missingExtensions !== []) {
    fwrite(STDERR, 'Missing PHP extensions: ' . implode(', ', $missingExtensions) . "\n");
    exit(1);
}
if (!class_exists(Mpdf\Mpdf::class) || !class_exists(PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
    fwrite(STDERR, "Composer dependencies are not installed. Run composer install.\n");
    exit(1);
}

$pdfTempDirectory = BASE_PATH . '/storage/cache/mpdf';
if (!is_dir($pdfTempDirectory) && !mkdir($pdfTempDirectory, 0750, true) && !is_dir($pdfTempDirectory)) {
    fwrite(STDERR, "Unable to create storage/cache/mpdf.\n");
    exit(1);
}
if (!is_writable($pdfTempDirectory)) {
    fwrite(STDERR, "storage/cache/mpdf is not writable by the PHP user.\n");
    exit(1);
}

$pdf = new Mpdf\Mpdf([
    'format' => 'A4',
    'orientation' => 'P',
    'tempDir' => $pdfTempDirectory,
]);
$pdf->WriteHTML('<h1>e2060 SCHOOL export check</h1><p>PDF engine ready.</p>');
$pdfContents = $pdf->Output('', Mpdf\Output\Destination::STRING_RETURN);
if (!str_starts_with($pdfContents, '%PDF-')) {
    fwrite(STDERR, "mPDF did not produce a valid PDF signature.\n");
    exit(1);
}

$temporaryFile = tempnam(sys_get_temp_dir(), 'e2060-xlsx-check-');
if ($temporaryFile === false) {
    fwrite(STDERR, "Unable to create an Excel test file in the system temp directory.\n");
    exit(1);
}

try {
    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getActiveSheet()->setCellValue('A1', 'e2060 SCHOOL export check');
    (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($temporaryFile);
    $spreadsheet->disconnectWorksheets();

    $loaded = PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx')->load($temporaryFile);
    $value = $loaded->getActiveSheet()->getCell('A1')->getValue();
    $loaded->disconnectWorksheets();
    if ($value !== 'e2060 SCHOOL export check') {
        fwrite(STDERR, "PhpSpreadsheet did not complete the XLSX round trip.\n");
        exit(1);
    }
} finally {
    if (is_file($temporaryFile)) {
        unlink($temporaryFile);
    }
}

echo 'Document export environment OK (PHP ' . PHP_VERSION . ").\n";
