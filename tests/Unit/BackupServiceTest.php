<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Services\BackupService;
use PHPUnit\Framework\TestCase;

final class BackupServiceTest extends TestCase
{
    public function testEmptyUploadDirectoryCreatesAValidCompressedArchive(): void
    {
        $slug = 'backup-test-' . bin2hex(random_bytes(6));
        $uploadDirectory = BASE_PATH . '/public/uploads/' . $slug;
        if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            self::fail('The temporary upload directory could not be created.');
        }

        $filename = null;
        try {
            $filename = (new BackupService())->backupFiles($slug);
            $archivePath = BASE_PATH . '/storage/backups/' . $filename;
            self::assertFileExists($archivePath);

            $archive = gzopen($archivePath, 'rb');
            self::assertIsResource($archive);
            $header = gzread($archive, 512);
            gzclose($archive);

            self::assertIsString($header);
            self::assertGreaterThan(0, strlen($header));
            self::assertSame('uploads', substr($header, 0, 7));
            self::assertSame('5', $header[156]);
        } finally {
            if (is_string($filename)) {
                $archivePath = BASE_PATH . '/storage/backups/' . $filename;
                if (is_file($archivePath)) {
                    unlink($archivePath);
                }
            }
            if (is_dir($uploadDirectory)) {
                rmdir($uploadDirectory);
            }
        }
    }
}
