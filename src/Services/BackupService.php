<?php
declare(strict_types=1);

namespace E2060\Services;

use RuntimeException;

/**
 * BackupService
 *
 * Automated platform backups:
 * - One MySQL dump containing the shared database and all school records
 * - File storage (uploads, documents)
 * - Configurable retention (auto-delete old backups)
 */
class BackupService
{
    private string $backupPath;
    private int $retentionDays;

    public function __construct()
    {
        $this->backupPath    = BASE_PATH . '/storage/backups';
        $this->retentionDays = (int)($_ENV['BACKUP_RETENTION_DAYS'] ?? 30);

        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0750, true);
        }
    }

    // ----------------------------------------------------------------
    // Database Backups
    // ----------------------------------------------------------------

    /**
     * Backup the shared school database (single-DB architecture).
     * All tenant data lives in one DB — back it up once.
     */
    public function backupDatabase(string $slug, string $dbName = '', array $databaseConfig = []): string
    {
        // Single-DB: always use the main DB from config
        $dbName   = $_ENV['DB_DATABASE'] ?? $dbName;
        $host     = $_ENV['DB_HOST']     ?? 'localhost';
        $port     = (int)($_ENV['DB_PORT'] ?? 3306);
        $username = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)
            || !preg_match('/^[A-Za-z0-9_$-]+$/D', $dbName)) {
            throw new RuntimeException('The school slug or database name is invalid for backup.');
        }

        $timestamp = date('Y-m-d_His');
        $filename = "{$slug}_db_{$timestamp}.sql.gz";
        $filepath = $this->backupPath . DIRECTORY_SEPARATOR . $filename;
        $workDirectory = $this->backupPath . DIRECTORY_SEPARATOR . '.db-backup-' . bin2hex(random_bytes(8));
        if (!mkdir($workDirectory, 0700) && !is_dir($workDirectory)) {
            throw new RuntimeException('A temporary database backup directory could not be created.');
        }

        $optionsFile = $workDirectory . DIRECTORY_SEPARATOR . 'mysql-client.cnf';
        $dumpPath    = $workDirectory . DIRECTORY_SEPARATOR . 'database.sql';
        $errorPath   = $workDirectory . DIRECTORY_SEPARATOR . 'database-error.log';

        try {
            $this->writeMysqlOptionsFile($host, $username, $password, $optionsFile, $port);
            $command = [
                $this->mysqlDumpBinary(),
                '--defaults-extra-file=' . $optionsFile,
                '--single-transaction',
                '--quick',
                '--routines',
                '--events',
                '--triggers',
                '--hex-blob',
                '--no-tablespaces',
                $dbName,
            ];
            $process = proc_open($command, [
                0 => ['pipe', 'r'],
                1 => ['file', $dumpPath, 'w'],
                2 => ['file', $errorPath, 'w'],
            ], $pipes, BASE_PATH, null, ['bypass_shell' => true]);
            if (!is_resource($process)) {
                throw new RuntimeException('The database backup tool could not be started.');
            }

            fclose($pipes[0]);
            $exitCode = proc_close($process);
            $errorOutput = is_file($errorPath) ? file_get_contents($errorPath) : '';
            if ($errorOutput === false) {
                throw new RuntimeException('The database backup error output could not be read.');
            }

            if ($exitCode !== 0 || !is_file($dumpPath) || (filesize($dumpPath) ?: 0) === 0) {
                $details = trim($errorOutput);
                error_log('Tenant database backup failed for ' . $dbName . ': ' . $details);
                throw new RuntimeException(
                    "Database backup failed for {$dbName}: "
                    . ($details !== '' ? substr($details, 0, 2000) : "mysqldump exited with code {$exitCode}.")
                );
            }

            $this->compressFile($dumpPath);
            if (!is_file($dumpPath . '.gz') || (filesize($dumpPath . '.gz') ?: 0) === 0) {
                throw new RuntimeException('The compressed database backup was not created.');
            }
            if (!rename($dumpPath . '.gz', $filepath)) {
                throw new RuntimeException('The compressed database backup could not be moved into storage.');
            }
        } finally {
            foreach ([$optionsFile, $dumpPath, $dumpPath . '.gz', $errorPath] as $temporaryFile) {
                if (is_file($temporaryFile) && !unlink($temporaryFile)) {
                    throw new RuntimeException('Temporary database backup files could not be removed.');
                }
            }
            if (is_dir($workDirectory) && !rmdir($workDirectory)) {
                throw new RuntimeException('The temporary database backup directory could not be removed.');
            }
        }

        return $filename;
    }

    /**
     * Create one shared database backup for all tenant schools.
     */
    public function backupAllDatabases(array $tenants): array
    {
        // Single-DB: one backup covers all tenants
        $results = [];
        if (empty($tenants)) return $results;
        $firstSlug = (string)($tenants[0]['slug'] ?? 'shared');
        try {
            $file = $this->backupDatabase($firstSlug);
            foreach ($tenants as $tenant) {
                $results[$tenant['slug']] = ['success' => true, 'file' => $file];
            }
        } catch (\Throwable $e) {
            foreach ($tenants as $tenant) {
                $results[$tenant['slug']] = ['success' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    // ----------------------------------------------------------------
    // File Storage Backups
    // ----------------------------------------------------------------

    /**
     * Backup a school's file storage (uploads).
     */
    public function backupFiles(string $slug): string
    {
        $timestamp  = date('Y-m-d_His');
        $filename   = "{$slug}_files_{$timestamp}.tar.gz";
        $filepath   = "{$this->backupPath}/{$filename}";
        $sourceDir  = PUBLIC_PATH . "/uploads/{$slug}";

        if (!is_dir($sourceDir)) {
            throw new RuntimeException("Upload directory not found: {$sourceDir}");
        }

        $tarPath = substr($filepath, 0, -3);
        $archive = null;
        try {
            $archive = new \PharData($tarPath);
            $filesAdded = 0;
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && !$file->isLink()) {
                    $relativePath = substr($file->getPathname(), strlen($sourceDir) + 1);
                    $archive->addFile($file->getPathname(), str_replace('\\', '/', $relativePath));
                    $filesAdded++;
                }
            }
            if ($filesAdded === 0) {
                $archive->addEmptyDir('uploads');
            }
            $compressedArchive = $archive->compress(\Phar::GZ);
            unset($archive, $compressedArchive);
            clearstatcache(true, $filepath);
            if (!is_file($filepath) || (filesize($filepath) ?: 0) === 0) {
                throw new RuntimeException('Compressed archive was not created.');
            }
            if (!unlink($tarPath)) {
                throw new RuntimeException('The uncompressed temporary archive could not be removed.');
            }
        } catch (\Throwable $e) {
            unset($archive);
            $cleanupErrors = [];
            if (is_file($tarPath)) {
                if (!unlink($tarPath)) {
                    $cleanupErrors[] = 'temporary TAR could not be removed';
                }
            }
            if (is_file($filepath)) {
                if (!unlink($filepath)) {
                    $cleanupErrors[] = 'compressed archive could not be removed';
                }
            }
            $message = "File backup failed for {$slug}: " . $e->getMessage();
            if ($cleanupErrors !== []) {
                $message .= ' Cleanup issue: ' . implode('; ', $cleanupErrors) . '.';
            }
            throw new RuntimeException($message, 0, $e);
        }

        return $filename;
    }

    /**
     * Backup all schools' file storage.
     */
    public function backupAllFiles(array $tenants): array
    {
        $results = [];
        foreach ($tenants as $tenant) {
            if (!$tenant['is_active']) {
                continue;
            }

            try {
                $file = $this->backupFiles($tenant['slug']);
                $results[$tenant['slug']] = ['success' => true, 'file' => $file];
            } catch (\Throwable $e) {
                $results[$tenant['slug']] = ['success' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    // ----------------------------------------------------------------
    // Full Backup (DB + Files)
    // ----------------------------------------------------------------

    /**
     * Complete backup: database + files for a school.
     */
    public function backupSchool(string $slug, string $dbName = '', array $databaseConfig = []): array
    {
        $results = ['db' => null, 'files' => null];
        try {
            $results['db'] = $this->backupDatabase($slug);
        } catch (\Throwable $e) {
            $results['db_error'] = $e->getMessage();
        }
        try {
            $results['files'] = $this->backupFiles($slug);
        } catch (\Throwable $e) {
            $results['files_error'] = $e->getMessage();
        }
        return $results;
    }

    // ----------------------------------------------------------------
    // Cleanup Old Backups
    // ----------------------------------------------------------------

    /**
     * Delete backups older than retention period.
     */
    public function cleanupOldBackups(): int
    {
        $deleted   = 0;
        $threshold = time() - ($this->retentionDays * 86400);

        $files = glob("{$this->backupPath}/*.{sql.gz,tar.gz}", GLOB_BRACE) ?: [];

        foreach ($files as $file) {
            if (filemtime($file) < $threshold) {
                unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    // ----------------------------------------------------------------
    // Restore
    // ----------------------------------------------------------------

    /**
     * Restore a database from backup.
     */
    public function restoreDatabase(string $backupFile, string $dbName): void
    {
        $filepath = "{$this->backupPath}/{$backupFile}";

        if (!file_exists($filepath)) {
            throw new RuntimeException("Backup file not found: {$backupFile}");
        }

        // Decompress if needed
        if (str_ends_with($backupFile, '.gz')) {
            $sqlFile = str_replace('.gz', '', $filepath);
            exec("gunzip -c " . escapeshellarg($filepath) . " > " . escapeshellarg($sqlFile));
            $filepath = $sqlFile;
        }

        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $user = $_ENV['DB_USERNAME'] ?? 'root';
        $pass = $_ENV['DB_PASSWORD'] ?? '';

        $passArg = $pass !== '' ? "-p{$pass}" : '';

        $command = sprintf(
            'mysql -h %s -u %s %s %s < %s 2>&1',
            escapeshellarg($host),
            escapeshellarg($user),
            $passArg,
            escapeshellarg($dbName),
            escapeshellarg($filepath)
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                "Database restore failed: " . implode("\n", $output)
            );
        }

        // Clean up decompressed file
        if (file_exists($sqlFile ?? '')) {
            unlink($sqlFile);
        }
    }

    /**
     * List available backups for a school.
     */
    public function listBackups(string $slug): array
    {
        $pattern = "{$this->backupPath}/{$slug}_*.{sql.gz,tar.gz}";
        $files   = glob($pattern, GLOB_BRACE) ?: [];

        $backups = [];
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size'     => filesize($file),
                'date'     => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }

        usort($backups, fn($a, $b) => $b['date'] <=> $a['date']);

        return $backups;
    }

    // ----------------------------------------------------------------
    // Private Helpers
    // ----------------------------------------------------------------

    private function mysqlDumpBinary(): string
    {
        $configured = '';
        foreach (['MYSQLDUMP_BIN', 'MYSQLDUMP_PATH'] as $key) {
            $candidate = $_ENV[$key] ?? getenv($key);
            if (is_string($candidate) && trim($candidate) !== '') {
                $configured = trim($candidate, " \t\n\r\0\x0B\"'");
                break;
            }
        }

        if ($configured !== '') {
            if (is_file($configured)) {
                $resolved = realpath($configured);
                return $resolved !== false ? $resolved : $configured;
            }
            if (str_contains($configured, '\\') || str_contains($configured, '/')) {
                throw new RuntimeException('The configured mysqldump executable was not found.');
            }
            return $configured;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $roots = [dirname(dirname(PHP_BINARY)), 'C:\\xampp'];
            foreach (array_unique($roots) as $root) {
                $candidate = $root . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin'
                    . DIRECTORY_SEPARATOR . 'mysqldump.exe';
                if (is_file($candidate)) {
                    $resolved = realpath($candidate);
                    return $resolved !== false ? $resolved : $candidate;
                }
            }
        }

        return 'mysqldump';
    }

    private function writeMysqlOptionsFile(string $host, string $username, string $password, string $path, int $port): void
    {
        $contents = "[client]\n"
            . 'host='     . $this->quoteMysqlOption($host)     . "\n"
            . 'port='     . $port                              . "\n"
            . 'user='     . $this->quoteMysqlOption($username) . "\n"
            . 'password=' . $this->quoteMysqlOption($password) . "\n";

        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Temporary database credentials could not be written securely.');
        }
        $written = fwrite($handle, $contents);
        $closed = fclose($handle);
        if ($written !== strlen($contents) || !$closed) {
            throw new RuntimeException('Temporary database credentials could not be written completely.');
        }
        if (PHP_OS_FAMILY !== 'Windows' && !chmod($path, 0600)) {
            throw new RuntimeException('Temporary database credentials could not be protected.');
        }
    }

    private function quoteMysqlOption(string $value): string
    {
        if (str_contains($value, "\0") || str_contains($value, "\r") || str_contains($value, "\n")) {
            throw new RuntimeException('Database backup configuration contains unsupported characters.');
        }
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    private function compressFile(string $filepath): void
    {
        $input = fopen($filepath, 'rb');
        $output = gzopen($filepath . '.gz', 'wb6');
        if ($input === false || $output === false) {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                gzclose($output);
            }
            throw new RuntimeException("Unable to compress backup file: {$filepath}");
        }

        try {
            while (!feof($input)) {
                $chunk = fread($input, 8192);
                if ($chunk === false || ($chunk !== '' && gzwrite($output, $chunk) !== strlen($chunk))) {
                    throw new RuntimeException("Unable to write compressed backup file: {$filepath}.gz");
                }
            }
        } catch (\Throwable $e) {
            $inputClosed = fclose($input);
            $outputClosed = gzclose($output);
            if (!$inputClosed || !$outputClosed) {
                if (is_file($filepath . '.gz')) {
                    unlink($filepath . '.gz');
                }
                throw new RuntimeException("Unable to finalize compressed backup file: {$filepath}.gz");
            }
            if (is_file($filepath . '.gz')) {
                unlink($filepath . '.gz');
            }
            throw $e;
        }

        fclose($input);
        gzclose($output);
        if (!unlink($filepath)) {
            throw new RuntimeException("Unable to remove uncompressed backup file: {$filepath}");
        }
    }
}
