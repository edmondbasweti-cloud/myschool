<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Application;
use E2060\Core\Config;
use E2060\Middleware\RateLimitMiddleware;
use E2060\Services\PlatformSecurityService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

final class RateLimitMiddlewareTest extends TestCase
{
    private RateLimitMiddleware $middleware;
    private string $storePath;
    private array $originalServer;

    protected function setUp(): void
    {
        $this->originalServer = $_SERVER;
        $this->storePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myschool-rate-limit-' . bin2hex(random_bytes(8));
        mkdir($this->storePath, 0700, true);

        $reflection = new ReflectionClass(RateLimitMiddleware::class);
        $this->middleware = $reflection->newInstanceWithoutConstructor();
        $this->setPrivateProperty($reflection, 'config', new Config(['rate_limit' => ['api' => 60]]));
        $this->setPrivateProperty($reflection, 'storePath', $this->storePath);
        $_SERVER['REMOTE_ADDR'] = '192.0.2.254';
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->storePath . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->storePath);
        $_SERVER = $this->originalServer;
    }

    public function testSearchAndExportRoutesSharePerIpLimitsAcrossEndpoints(): void
    {
        $this->assertGroupLimit(
            ['/myschool/search', '/myschool/api/users/search', '/myschool/search/suggestions'],
            120
        );
        $this->assertGroupLimit(
            ['/myschool/reports/analytics.xlsx', '/myschool/finance/payments/42/receipt.pdf', '/myschool/api/grading/export/7'],
            30
        );
        $this->assertGroupLimit(
            ['/myschool/data-exchange/students/import/preview', '/myschool/api/grading/bulk-import'],
            10
        );
    }

    public function testApplicationSelectsOnlyHighVolumeRoutesForAdditionalLimits(): void
    {
        $application = (new ReflectionClass(Application::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(Application::class, 'isHighVolumeRoute');
        $method->setAccessible(true);

        self::assertTrue($method->invoke($application, 'GET', '/search'));
        self::assertTrue($method->invoke($application, 'GET', '/reports/analytics.pdf'));
        self::assertTrue($method->invoke($application, 'POST', '/data-exchange/students/import/commit'));
        self::assertFalse($method->invoke($application, 'GET', '/dashboard'));
    }

    public function testUnifiedLoginUrlsShareTheSameStrictRateLimitBucket(): void
    {
        $identifierMethod = new ReflectionMethod(RateLimitMiddleware::class, 'getIdentifier');
        $identifierMethod->setAccessible(true);
        $limitMethod = new ReflectionMethod(RateLimitMiddleware::class, 'getLimit');
        $limitMethod->setAccessible(true);
        $windowMethod = new ReflectionMethod(RateLimitMiddleware::class, 'getWindow');
        $windowMethod->setAccessible(true);

        $identifier = null;
        foreach (['/login', '/super-admin/login', '/myschool/login', '/myschool/super-admin/login'] as $path) {
            $_SERVER['REQUEST_URI'] = $path;
            $currentIdentifier = $identifierMethod->invoke($this->middleware);
            $identifier ??= $currentIdentifier;
            self::assertSame($identifier, $currentIdentifier);
            self::assertSame(10, $limitMethod->invoke($this->middleware));
            self::assertSame(900, $windowMethod->invoke($this->middleware));
        }
    }

    private function assertGroupLimit(array $paths, int $limit): void
    {
        $identifierMethod = new ReflectionMethod(RateLimitMiddleware::class, 'getIdentifier');
        $identifierMethod->setAccessible(true);
        $limitMethod = new ReflectionMethod(RateLimitMiddleware::class, 'getLimit');
        $limitMethod->setAccessible(true);
        $checkMethod = new ReflectionMethod(RateLimitMiddleware::class, 'checkRateLimit');
        $checkMethod->setAccessible(true);

        $identifier = null;
        for ($attempt = 0; $attempt < $limit; $attempt++) {
            $_SERVER['REQUEST_URI'] = $paths[$attempt % count($paths)];
            $_SERVER['HTTP_USER_AGENT'] = 'ScrapeTest/' . $attempt;
            $currentIdentifier = $identifierMethod->invoke($this->middleware);
            $identifier ??= $currentIdentifier;
            self::assertSame($identifier, $currentIdentifier, 'Grouped endpoints must share an IP bucket.');
            self::assertSame($limit, $limitMethod->invoke($this->middleware));
            self::assertTrue($checkMethod->invoke($this->middleware, $currentIdentifier, $limit));
        }

        $_SERVER['REQUEST_URI'] = $paths[0];
        $_SERVER['HTTP_USER_AGENT'] = 'Different-Agent';
        self::assertFalse($checkMethod->invoke(
            $this->middleware,
            $identifierMethod->invoke($this->middleware),
            $limit
        ));
    }

    private function setPrivateProperty(ReflectionClass $reflection, string $name, mixed $value): void
    {
        $property = $reflection->getProperty($name);
        $property->setAccessible(true);
        $property->setValue($this->middleware, $value);
    }
}
