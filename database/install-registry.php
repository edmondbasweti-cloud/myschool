<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Services\RegistryInstallerService;

Dotenv::createImmutable(BASE_PATH)->safeLoad();

$arguments = array_slice($argv, 1);
if (in_array('--help', $arguments, true)) {
    echo "Usage: php database/install-registry.php [--dry-run]\n";
    exit(0);
}
$unknownArguments = array_diff($arguments, ['--dry-run']);
if ($unknownArguments !== []) {
    fwrite(STDERR, 'Unknown option: ' . reset($unknownArguments) . "\n");
    fwrite(STDERR, "Run with --help for usage.\n");
    exit(2);
}

$installer = new RegistryInstallerService();
try {
    if (in_array('--dry-run', $arguments, true)) {
        $preview = $installer->preview();
        echo "Dry run for registry '{$preview['database']}' on {$preview['host']}:{$preview['port']}:\n";
        foreach ($preview['files'] as $path => $count) {
            echo "  {$path}: {$count} SQL statements\n";
        }
        exit(0);
    }

    $result = $installer->install();
    foreach ($result['files'] as $path => $count) {
        echo "Applied {$count} SQL statements from {$path}.\n";
    }
    echo "Registry tables installed successfully in '{$result['database']}'.\n";
    echo "Change the seeded super-admin password before using the platform.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Registry installation failed: {$e->getMessage()}\n");
    exit(1);
}
