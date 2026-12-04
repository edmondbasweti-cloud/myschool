<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\TenantManager;
use PHPUnit\Framework\TestCase;

final class TenantManagerCentralHostTest extends TestCase
{
    public function testCentralHostWithoutTenantSkipsUnnecessaryDomainDatabaseLookup(): void
    {
        $originalServer = $_SERVER;
        $originalCookie = $_COOKIE;
        $hadTenantEnvironment = array_key_exists('TENANT_SLUG', $_ENV);
        $originalTenantEnvironment = $_ENV['TENANT_SLUG'] ?? null;

        try {
            $_SERVER['HTTP_HOST'] = 'platform.example.test';
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_SERVER['REQUEST_URI'] = '/login';
            $_COOKIE = [];
            $_ENV['TENANT_SLUG'] = '';

            $tenantManager = new TenantManager(['saas_base_domain' => 'platform.example.test']);
            $tenantManager->resolve();

            self::assertFalse($tenantManager->hasTenant());
        } finally {
            $_SERVER = $originalServer;
            $_COOKIE = $originalCookie;
            if ($hadTenantEnvironment) {
                $_ENV['TENANT_SLUG'] = $originalTenantEnvironment;
            } else {
                unset($_ENV['TENANT_SLUG']);
            }
        }
    }
}
