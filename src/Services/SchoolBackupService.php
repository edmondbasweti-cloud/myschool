<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Config;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

final class SchoolBackupService
{
    private const FORMAT_VERSION = 1;
    private const DATA_DIRECTORIES = [
        'storage/uploads',
        'storage/elearning',
        'public/uploads',
        'public/storage/uploads',
    ];

    private array $database;

    public function __construct(Config $config)
    {
        $database = $config->get('database');
        if (!is_array($database)) {
            throw new RuntimeException('Database backup configuration is unavailable.');
        }
        $this->database = $database;
    }

    public function listBackups(): array
    {
        $directory = $this->backupDirectory(false);
        if ($directory === null) {
            return [];
        }
        $entries = scandir($directory);
        if ($entries === false) {
            throw new RuntimeException('Backup files could not be listed.');
        }

        $backups = [];
        foreach ($entries as $entry) {
            if (!preg_match('/^school-backup-\d{8}-\d{6}-[a-f0-9]{16}\.zip$/D', $entry)) {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_link($path) || !is_file($path)) {
                continue;
            }
            $size = filesize($path);
            $modified = filemtime($path);
            if ($size === false || $modified === false) {
                throw new RuntimeException('Backup file metadata could not be read.');
            }
            $backups[] = [
                'filename' => $entry,
                'size' => $size,
                'created_at' => date('Y-m-d H:i:s', $modified),
            ];
        }
        usort($backups, static fn(array $a, array $b): int => strcmp($b['filename'], $a['filename']));
        return $backups;
    }

    public function create(int $actorId, string $reason = 'manual'): array
    {
        $directory = $this->backupDirectory(true);
        $token = bin2hex(random_bytes(8));
        $workDirectory = $directory . DIRECTORY_SEPARATOR . '.work-' . $token;
        if (!mkdir($workDirectory, 0700) && !is_dir($workDirectory)) {
            throw new RuntimeException('A secure temporary backup directory could not be created.');
        }

        $partialPath = $directory . DIRECTORY_SEPARATOR . '.partial-' . $token . '.zip';
        $filename = 'school-backup-' . gmdate('Ymd-His') . '-' . $token . '.zip';
        $finalPath = $directory . DIRECTORY_SEPARATOR . $filename;

        try {
            $databaseDump = $workDirectory . DIRECTORY_SEPARATOR . 'database.sql';
            $optionsFile = $this->writeClientOptions($workDirectory);
            try {
                $this->dumpDatabase($databaseDump, $optionsFile);
            } finally {
                if (is_file($optionsFile) && !unlink($optionsFile)) {
                    throw new RuntimeException('The temporary database credentials file could not be removed.');
                }
            }

            $zip = new ZipArchive();
            if ($zip->open($partialPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The backup archive could not be created.');
            }

            $manifest = [
                'format_version' => self::FORMAT_VERSION,
                'created_at' => gmdate(DATE_ATOM),
                'created_by' => $actorId,
                'reason' => $reason,
                'database_name' => (string)($this->database['database'] ?? ''),
                'database_sha256' => hash_file('sha256', $databaseDump),
                'directories' => self::DATA_DIRECTORIES,
                'files' => [],
            ];

            $zipReady = false;
            try {
                if (!$zip->addFile($databaseDump, 'database.sql')) {
                    throw new RuntimeException('The database dump could not be added to the archive.');
                }
                foreach (self::DATA_DIRECTORIES as $relativeDirectory) {
                    $this->addDirectoryToArchive($zip, $relativeDirectory, $manifest['files']);
                }
                $manifestJson = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                if (!$zip->addFromString('manifest.json', $manifestJson)) {
                    throw new RuntimeException('Backup metadata could not be added to the archive.');
                }
                $zipReady = true;
            } finally {
                if (!$zip->close() && $zipReady) {
                    throw new RuntimeException('The backup archive could not be finalized.');
                }
            }

            if (!is_file($partialPath) || !rename($partialPath, $finalPath)) {
                throw new RuntimeException('The completed backup could not be saved.');
            }
            @chmod($finalPath, 0600);

            return [
                'filename' => $filename,
                'size' => filesize($finalPath) ?: 0,
                'created_at' => $manifest['created_at'],
            ];
        } catch (Throwable $error) {
            if (is_file($partialPath)) {
                unlink($partialPath);
            }
            throw $error;
        } finally {
            $this->removeTree($workDirectory);
        }
    }

    public function pathForDownload(string $filename): string
    {
        if (!preg_match('/^school-backup-\d{8}-\d{6}-[a-f0-9]{16}\.zip$/D', $filename)) {
            throw new RuntimeException('The requested backup does not exist.');
        }
        $directory = $this->backupDirectory(false);
        $path = $directory === null ? false : realpath($directory . DIRECTORY_SEPARATOR . $filename);
        $prefix = $directory === null ? '' : $directory . DIRECTORY_SEPARATOR;
        if ($path === false || strncasecmp($path, $prefix, strlen($prefix)) !== 0 || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('The requested backup does not exist.');
        }
        return $path;
    }

    public function restore(string $filename, int $actorId): array
    {
        $backupPath = $this->pathForDownload($filename);
        $directory = $this->backupDirectory(true);
        $workDirectory = $directory . DIRECTORY_SEPARATOR . '.restore-' . bin2hex(random_bytes(8));
        if (!mkdir($workDirectory, 0700) && !is_dir($workDirectory)) {
            throw new RuntimeException('A secure restore workspace could not be created.');
        }

        $databaseAttempted = false;
        $safetyBackup = null;
        try {
            $target = $this->extractAndValidate($backupPath, $workDirectory . DIRECTORY_SEPARATOR . 'target');
            $safetyBackup = $this->create($actorId, 'pre-restore');
            $safetySql = $this->extractDatabaseFromBackup(
                $this->pathForDownload($safetyBackup['filename']),
                $workDirectory . DIRECTORY_SEPARATOR . 'safety-database.sql'
            );
            $optionsFile = $this->writeClientOptions($workDirectory);

            try {
                $databaseAttempted = true;
                $this->importDatabase($target['database_dump'], $optionsFile);
                $this->replaceDataDirectories($target['data_root'], $workDirectory . DIRECTORY_SEPARATOR . 'previous');
            } catch (Throwable $restoreError) {
                if ($databaseAttempted) {
                    try {
                        $this->importDatabase($safetySql, $optionsFile);
                    } catch (Throwable $rollbackError) {
                        error_log('School backup database rollback failed: ' . $rollbackError->getMessage());
                        throw new RuntimeException(
                            'Restore failed and automatic database rollback also failed. Recover using safety backup '
                                . $safetyBackup['filename'] . '.',
                            0,
                            $restoreError
                        );
                    }
                }
                throw new RuntimeException(
                    'Restore failed. The pre-restore safety backup is ' . $safetyBackup['filename'] . '.',
                    0,
                    $restoreError
                );
            } finally {
                if (is_file($optionsFile) && !unlink($optionsFile)) {
                    throw new RuntimeException('The temporary database credentials file could not be removed.');
                }
            }

            return [
                'filename' => $filename,
                'safety_backup' => $safetyBackup['filename'],
            ];
        } finally {
            $this->removeTree($workDirectory);
        }
    }

    private function backupDirectory(bool $create): ?string
    {
        $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($directory)) {
            if (!$create) {
                return null;
            }
            if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('The private backup directory could not be created.');
            }
        }
        if (is_link($directory) || !is_writable($directory)) {
            throw new RuntimeException('The private backup directory is not available or writable.');
        }
        $realDirectory = realpath($directory);
        $storageRoot = realpath(BASE_PATH . DIRECTORY_SEPARATOR . 'storage');
        if ($realDirectory === false || $storageRoot === false
            || strncasecmp($realDirectory, $storageRoot . DIRECTORY_SEPARATOR, strlen($storageRoot . DIRECTORY_SEPARATOR)) !== 0) {
            throw new RuntimeException('The backup directory must remain inside private application storage.');
        }
        return $realDirectory;
    }

    private function writeClientOptions(string $directory): string
    {
        if (($this->database['connection'] ?? '') !== 'mysql') {
            throw new RuntimeException('Full-school backups currently require MySQL or MariaDB.');
        }
        $required = ['host', 'port', 'username', 'password', 'database'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $this->database) || !is_scalar($this->database[$key])) {
                throw new RuntimeException('Database backup configuration is incomplete.');
            }
        }
        $databaseName = (string)$this->database['database'];
        if (!preg_match('/^[A-Za-z0-9_$-]+$/D', $databaseName)) {
            throw new RuntimeException('The configured database name is unsupported by the backup tool.');
        }

        $contents = "[client]\n"
            . 'host=' . $this->quoteOption((string)$this->database['host']) . "\n"
            . 'port=' . (int)$this->database['port'] . "\n"
            . 'user=' . $this->quoteOption((string)$this->database['username']) . "\n"
            . 'password=' . $this->quoteOption((string)$this->database['password']) . "\n"
            . 'default-character-set=' . $this->quoteOption((string)($this->database['charset'] ?? 'utf8mb4')) . "\n";

        $path = $directory . DIRECTORY_SEPARATOR . 'mysql-client.cnf';
        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Temporary database credentials could not be written securely.');
        }
        $written = fwrite($handle, $contents);
        fclose($handle);
        @chmod($path, 0600);
        if ($written !== strlen($contents)) {
            unlink($path);
            throw new RuntimeException('Temporary database credentials could not be written completely.');
        }
        return $path;
    }

    private function quoteOption(string $value): string
    {
        if (str_contains($value, "\0") || str_contains($value, "\r") || str_contains($value, "\n")) {
            throw new RuntimeException('Database backup configuration contains unsupported characters.');
        }
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    private function dumpDatabase(string $destination, string $optionsFile): void
    {
        $databaseName = (string)$this->database['database'];
        $command = [
            $this->clientBinary('mysqldump'),
            '--defaults-extra-file=' . $optionsFile,
            '--single-transaction',
            '--routines',
            '--events',
            '--triggers',
            '--hex-blob',
            '--no-tablespaces',
            $databaseName,
        ];
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['file', $destination, 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, BASE_PATH, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('The database backup tool could not be started.');
        }
        fclose($pipes[0]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !is_file($destination) || (filesize($destination) ?: 0) === 0) {
            error_log('School database backup failed: ' . trim((string)$errorOutput));
            throw new RuntimeException('The database backup failed. Check the application error log.');
        }
    }

    private function importDatabase(string $source, string $optionsFile): void
    {
        $command = [
            $this->clientBinary('mysql'),
            '--defaults-extra-file=' . $optionsFile,
            '--binary-mode=1',
            (string)$this->database['database'],
        ];
        $process = proc_open($command, [
            0 => ['file', $source, 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, BASE_PATH, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('The database restore tool could not be started.');
        }
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            error_log('School database restore failed: ' . trim((string)$errorOutput . ' ' . (string)$output));
            throw new RuntimeException('The database restore failed. Check the application error log.');
        }
    }

    private function clientBinary(string $name): string
    {
        $environmentKey = strtoupper($name) . '_PATH';
        $configured = trim((string)($_ENV[$environmentKey] ?? getenv($environmentKey) ?: ''));
        if ($configured !== '') {
            if (!is_file($configured)) {
                throw new RuntimeException('The configured database backup tool was not found.');
            }
            return $configured;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $xamppRoot = dirname(dirname(PHP_BINARY));
            $candidate = $xamppRoot . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin'
                . DIRECTORY_SEPARATOR . $name . '.exe';
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return $name;
    }

    private function addDirectoryToArchive(ZipArchive $zip, string $relativeDirectory, array &$files): void
    {
        $source = $this->dataDirectoryPath($relativeDirectory);
        if (is_link($source)) {
            throw new RuntimeException('A configured school data directory is a symbolic link.');
        }
        if (!$zip->addEmptyDir('files/' . $relativeDirectory)) {
            throw new RuntimeException('A school data directory could not be added to the backup.');
        }
        if (!is_dir($source)) {
            return;
        }

        $realRoot = realpath($source);
        $baseRoot = realpath(str_starts_with($relativeDirectory, 'public/') ? PUBLIC_PATH : BASE_PATH);
        if ($realRoot === false || $baseRoot === false
            || strncasecmp($realRoot, $baseRoot . DIRECTORY_SEPARATOR, strlen($baseRoot . DIRECTORY_SEPARATOR)) !== 0) {
            throw new RuntimeException('A school data directory is outside the application storage area.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($realRoot, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $entry) {
            if ($entry->isLink() || !$entry->isFile()) {
                continue;
            }
            $realFile = $entry->getRealPath();
            if ($realFile === false
                || strncasecmp($realFile, $realRoot . DIRECTORY_SEPARATOR, strlen($realRoot . DIRECTORY_SEPARATOR)) !== 0) {
                throw new RuntimeException('A school upload could not be safely resolved for backup.');
            }
            $relativeFile = str_replace('\\', '/', substr($realFile, strlen($realRoot) + 1));
            $archiveName = 'files/' . $relativeDirectory . '/' . $relativeFile;
            if (!$zip->addFile($realFile, $archiveName)) {
                throw new RuntimeException('A school upload could not be added to the backup.');
            }
            $size = filesize($realFile);
            $hash = hash_file('sha256', $realFile);
            if ($size === false || $hash === false) {
                throw new RuntimeException('A school upload could not be verified for backup.');
            }
            $files[$archiveName] = ['size' => $size, 'sha256' => $hash];
        }
    }

    private function extractAndValidate(string $archivePath, string $workDirectory): array
    {
        if (!mkdir($workDirectory, 0700, true) && !is_dir($workDirectory)) {
            throw new RuntimeException('A private restore staging directory could not be created.');
        }
        $zip = new ZipArchive();
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('The selected backup archive could not be opened.');
        }
        try {
            $manifestRaw = $zip->getFromName('manifest.json');
            if (!is_string($manifestRaw) || strlen($manifestRaw) > 2 * 1024 * 1024) {
                throw new RuntimeException('The selected backup metadata is missing or invalid.');
            }
            try {
                $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $error) {
                throw new RuntimeException('The selected backup metadata is invalid.', 0, $error);
            }
            $this->validateManifest($manifest);
            $this->validateArchiveEntries($zip, $manifest);

            $databasePath = $workDirectory . DIRECTORY_SEPARATOR . 'database.sql';
            $this->extractEntry(
                $zip,
                'database.sql',
                $databasePath,
                (string)$manifest['database_sha256'],
                (int)$zip->statName('database.sql')['size']
            );

            $dataRoot = $workDirectory . DIRECTORY_SEPARATOR . 'files';
            foreach (self::DATA_DIRECTORIES as $root) {
                $path = $dataRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $root);
                if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
                    throw new RuntimeException('A school upload directory could not be staged for restore.');
                }
            }
            foreach ($manifest['files'] as $entryName => $metadata) {
                $relative = substr($entryName, strlen('files/'));
                $destination = $dataRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $parent = dirname($destination);
                if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
                    throw new RuntimeException('A school upload could not be staged for restore.');
                }
                $this->extractEntry($zip, $entryName, $destination, $metadata['sha256'], $metadata['size']);
            }
            return ['database_dump' => $databasePath, 'data_root' => $dataRoot];
        } finally {
            $zip->close();
        }
    }

    private function validateManifest(mixed $manifest): void
    {
        if (!is_array($manifest)
            || ($manifest['format_version'] ?? null) !== self::FORMAT_VERSION
            || ($manifest['database_name'] ?? null) !== ($this->database['database'] ?? null)
            || ($manifest['directories'] ?? null) !== self::DATA_DIRECTORIES
            || !is_string($manifest['database_sha256'] ?? null)
            || !preg_match('/^[a-f0-9]{64}$/D', $manifest['database_sha256'])
            || !is_array($manifest['files'] ?? null)) {
            throw new RuntimeException('The selected backup is incompatible with this installation.');
        }
        foreach ($manifest['files'] as $path => $metadata) {
            if (!is_string($path) || !$this->isSafeDataEntry($path)
                || !is_array($metadata)
                || !is_int($metadata['size'] ?? null) || $metadata['size'] < 0
                || !is_string($metadata['sha256'] ?? null)
                || !preg_match('/^[a-f0-9]{64}$/D', $metadata['sha256'])) {
                throw new RuntimeException('The selected backup contains invalid file metadata.');
            }
        }
    }

    private function validateArchiveEntries(ZipArchive $zip, array $manifest): void
    {
        $expectedFiles = array_fill_keys(array_merge(['manifest.json', 'database.sql'], array_keys($manifest['files']), []), true);
        $expectedDirectories = [];
        foreach (self::DATA_DIRECTORIES as $root) {
            $expectedDirectories['files/' . $root . '/'] = true;
        }
        foreach (array_keys($manifest['files']) as $path) {
            $parent = dirname($path);
            while ($parent !== '.' && $parent !== 'files') {
                $expectedDirectories[$parent . '/'] = true;
                $parent = dirname($parent);
            }
        }

        $seen = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (!is_string($name) || isset($seen[$name])) {
                throw new RuntimeException('The selected backup contains duplicate or invalid archive entries.');
            }
            $seen[$name] = true;
            if (str_ends_with($name, '/')) {
                if (!isset($expectedDirectories[$name])) {
                    throw new RuntimeException('The selected backup contains an unexpected directory.');
                }
            } elseif (!isset($expectedFiles[$name]) && !array_key_exists($name, $manifest['files'])) {
                throw new RuntimeException('The selected backup contains an unexpected file.');
            }
        }
        foreach (array_keys($expectedFiles) as $name) {
            if (!$zip->locateName($name)) {
                throw new RuntimeException('A required backup file is missing.');
            }
        }
    }

    private function isSafeDataEntry(string $path): bool
    {
        if (!str_starts_with($path, 'files/') || str_contains($path, '\\') || str_contains($path, "\0")
            || str_contains($path, ':') || str_starts_with($path, '/')) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }
        $relative = substr($path, strlen('files/'));
        foreach (self::DATA_DIRECTORIES as $root) {
            if (str_starts_with($relative, $root . '/')) {
                return true;
            }
        }
        return false;
    }

    private function extractEntry(ZipArchive $zip, string $entryName, string $destination, string $expectedHash, int $expectedSize): void
    {
        $input = $zip->getStream($entryName);
        if ($input === false) {
            throw new RuntimeException('A required backup file could not be read.');
        }
        $output = fopen($destination, 'xb');
        if ($output === false) {
            fclose($input);
            throw new RuntimeException('A backup file could not be written to restore staging.');
        }
        $hash = hash_init('sha256');
        $size = 0;
        try {
            while (!feof($input)) {
                $chunk = fread($input, 1024 * 1024);
                if ($chunk === false) {
                    throw new RuntimeException('A backup file could not be read completely.');
                }
                if ($chunk === '') {
                    continue;
                }
                $written = fwrite($output, $chunk);
                if ($written !== strlen($chunk)) {
                    throw new RuntimeException('A backup file could not be staged completely.');
                }
                hash_update($hash, $chunk);
                $size += $written;
            }
        } finally {
            fclose($input);
            fclose($output);
        }
        if ($size !== $expectedSize || !hash_equals($expectedHash, hash_final($hash))) {
            unlink($destination);
            throw new RuntimeException('A backup file failed integrity verification.');
        }
    }

    private function extractDatabaseFromBackup(string $archivePath, string $destination): string
    {
        $zip = new ZipArchive();
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('The pre-restore safety backup could not be opened.');
        }
        try {
            $manifestRaw = $zip->getFromName('manifest.json');
            if (!is_string($manifestRaw)) {
                throw new RuntimeException('The pre-restore safety backup metadata is missing.');
            }
            try {
                $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $error) {
                throw new RuntimeException('The pre-restore safety backup metadata is invalid.', 0, $error);
            }
            $this->validateManifest($manifest);
            $entry = $zip->statName('database.sql');
            if (!is_array($entry)) {
                throw new RuntimeException('The pre-restore safety database dump is missing.');
            }
            $this->extractEntry($zip, 'database.sql', $destination, $manifest['database_sha256'], (int)$entry['size']);
            return $destination;
        } finally {
            $zip->close();
        }
    }

    private function dataDirectoryPath(string $relativeDirectory): string
    {
        if (!in_array($relativeDirectory, self::DATA_DIRECTORIES, true)) {
            throw new RuntimeException('A configured school data directory is invalid.');
        }

        if (str_starts_with($relativeDirectory, 'public/')) {
            $relativeDirectory = substr($relativeDirectory, strlen('public/'));
            $root = PUBLIC_PATH;
        } else {
            $root = BASE_PATH;
        }

        return $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    }

    private function replaceDataDirectories(string $stagedRoot, string $previousRoot): void
    {
        if (!mkdir($previousRoot, 0700, true) && !is_dir($previousRoot)) {
            throw new RuntimeException('The current uploads could not be safely staged before restore.');
        }
        $changes = [];
        try {
            foreach (self::DATA_DIRECTORIES as $relative) {
                $target = $this->dataDirectoryPath($relative);
                $staged = $stagedRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $previous = $previousRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (is_link($target) || !is_dir($staged)) {
                    throw new RuntimeException('A school data directory could not be safely restored.');
                }
                $previousParent = dirname($previous);
                if (!is_dir($previousParent) && !mkdir($previousParent, 0700, true) && !is_dir($previousParent)) {
                    throw new RuntimeException('The current uploads could not be safely staged before restore.');
                }
                $change = ['target' => $target, 'staged' => $staged, 'previous' => $previous, 'old_moved' => false, 'new_installed' => false];
                $changes[] = $change;
                $index = count($changes) - 1;
                if (file_exists($target) && !rename($target, $previous)) {
                    throw new RuntimeException('The current uploads could not be safely staged before restore.');
                }
                $changes[$index]['old_moved'] = file_exists($previous);
                if (!rename($staged, $target)) {
                    throw new RuntimeException('A school upload directory could not be installed during restore.');
                }
                $changes[$index]['new_installed'] = true;
            }
        } catch (Throwable $error) {
            $rollbackErrors = $this->rollbackDirectorySwaps($changes);
            if ($rollbackErrors !== []) {
                error_log('School backup upload rollback failed: ' . implode('; ', $rollbackErrors));
                throw new RuntimeException('Upload restore failed and automatic upload rollback was incomplete.', 0, $error);
            }
            throw $error;
        }

        foreach ($changes as $change) {
            if ($change['old_moved']) {
                try {
                    $this->removeTree($change['previous']);
                } catch (Throwable $error) {
                    error_log('Unable to remove staged pre-restore uploads: ' . $error->getMessage());
                }
            }
        }
    }

    private function rollbackDirectorySwaps(array $changes): array
    {
        $errors = [];
        foreach (array_reverse($changes) as $change) {
            if ($change['new_installed'] && file_exists($change['target'])) {
                if (!rename($change['target'], $change['staged'])) {
                    $errors[] = 'Could not move restored uploads out of ' . $change['target'];
                    continue;
                }
            }
            if ($change['old_moved'] && file_exists($change['previous']) && !rename($change['previous'], $change['target'])) {
                $errors[] = 'Could not restore previous uploads to ' . $change['target'];
            }
        }
        return $errors;
    }

    private function removeTree(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            if (file_exists($path) && !unlink($path)) {
                throw new RuntimeException('A private temporary file could not be removed.');
            }
            return;
        }
        if (!is_dir($path)) {
            return;
        }
        $iterator = new \DirectoryIterator($path);
        foreach ($iterator as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            $this->removeTree($entry->getPathname());
        }
        if (!rmdir($path)) {
            throw new RuntimeException('A private temporary directory could not be removed.');
        }
    }
}
