<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConfigurationProfileTest extends TestCase
{
    public function testLocalhostUsesOfflineXamppSettings(): void
    {
        $config = $this->loadConfigForHost('localhost');

        self::assertSame('local', $config['APP_ENV']);
        self::assertSame('http://localhost/myschool', $config['APP_URL']);
        self::assertSame('e2060_school', $config['DB_DATABASE']);
        self::assertSame('root', $config['DB_USERNAME']);
        self::assertSame('e2060_school', $config['REGISTRY_DB_NAME']);
        self::assertSame('false', $config['SESSION_SECURE']);
    }

    public function testLiveHostRequiresProductionSecrets(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Missing required configuration: APP_KEY');
        $this->loadConfigForHost('selebmoney.site');
    }

    public function testProductionValidationAcceptsEnvironmentOverrides(): void
    {
        $script = sprintf(
            'putenv("APP_ENV=production");'
            . '$_SERVER["HTTP_HOST"] = "selebmoney.site";'
            . '$_ENV = ["APP_KEY" => "test-key", "DB_DATABASE" => "test_db",'
            . '"DB_USERNAME" => "test_user", "DB_PASSWORD" => "test-password"];'
            . 'require %s;'
            . 'echo "loaded";',
            var_export(BASE_PATH . '/config.php', true)
        );
        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            BASE_PATH
        );

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertSame(0, $exitCode, $stderr);
        self::assertSame('loaded', $stdout);
    }

    public function testBootstrapPrefersEnvironmentValuesOverPrivateConfigDefaults(): void
    {
        $script = sprintf(
            'define("BASE_PATH", %s);'
            . '$_SERVER["HTTP_HOST"] = "localhost";'
            . '$_ENV["APP_ENV"] = "local";'
            . '$_ENV["APP_NAME"] = "Environment Override";'
            . '$_ENV["APP_URL"] = "https://environment.example";'
            . 'require BASE_PATH . "/vendor/autoload.php";'
            . 'require BASE_PATH . "/bootstrap/app.php";'
            . 'echo json_encode([$_ENV["APP_NAME"], $_ENV["APP_URL"]]);',
            var_export(BASE_PATH, true)
        );
        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            BASE_PATH
        );

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertSame(0, $exitCode, $stderr);
        self::assertSame(
            ['Environment Override', 'https://environment.example'],
            json_decode($stdout, true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testBootstrapRejectsASeparateRegistryDatabase(): void
    {
        $script = sprintf(
            'define("BASE_PATH", %s);'
            . '$_SERVER["HTTP_HOST"] = "localhost";'
            . '$_ENV["APP_ENV"] = "local";'
            . '$_ENV["DB_DATABASE"] = "e2060_school";'
            . '$_ENV["REGISTRY_DB_NAME"] = "ebas_registry";'
            . 'require BASE_PATH . "/vendor/autoload.php";'
            . 'require BASE_PATH . "/bootstrap/app.php";',
            var_export(BASE_PATH, true)
        );
        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            BASE_PATH
        );

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertNotSame(0, $exitCode, $stdout);
        self::assertStringContainsString(
            'REGISTRY_DB_NAME must match DB_DATABASE',
            $stderr
        );
    }

    private function loadConfigForHost(string $host): array
    {
        $serverKeys = ['HTTP_HOST', 'SERVER_NAME'];
        $previousServerValues = [];
        foreach ($serverKeys as $key) {
            $previousServerValues[$key] = [
                'exists' => array_key_exists($key, $_SERVER),
                'value' => $_SERVER[$key] ?? null,
            ];
        }

        $environmentKeys = [
            'APP_ENV', 'APP_URL', 'APP_DEBUG',
            'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
            'REGISTRY_DB_HOST', 'REGISTRY_DB_PORT', 'REGISTRY_DB_NAME',
            'REGISTRY_DB_USERNAME', 'REGISTRY_DB_PASSWORD',
        ];
        $previousEnvironmentValues = [];
        foreach ($environmentKeys as $key) {
            $value = getenv($key);
            $previousEnvironmentValues[$key] = $value;
            putenv($key);
        }

        try {
            $_SERVER['HTTP_HOST'] = $host;
            unset($_SERVER['SERVER_NAME']);

            return require BASE_PATH . '/config.php';
        } finally {
            foreach ($previousServerValues as $key => $previous) {
                if ($previous['exists']) {
                    $_SERVER[$key] = $previous['value'];
                } else {
                    unset($_SERVER[$key]);
                }
            }
            foreach ($previousEnvironmentValues as $key => $value) {
                putenv($value === false ? $key : $key . '=' . $value);
            }
        }
    }
}
