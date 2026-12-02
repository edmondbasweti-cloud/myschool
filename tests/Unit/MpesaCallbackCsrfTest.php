<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Session;
use E2060\Middleware\CsrfMiddleware;
use PHPUnit\Framework\TestCase;

final class MpesaCallbackCsrfTest extends TestCase
{
    public function testSignedCallbackRouteDoesNotRequireBrowserCsrfToken(): void
    {
        $previousRequestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $previousRequestUri = $_SERVER['REQUEST_URI'] ?? null;
        $previousAppUrl = $_ENV['APP_URL'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/myschool/mpesa/callback?tenant_slug=greenfield-school&tenant_sig=signature';
        $_ENV['APP_URL'] = 'http://localhost/myschool';

        try {
            $session = $this->createMock(Session::class);
            $session->expects(self::never())->method('has');
            $middleware = new CsrfMiddleware($session);
            $called = false;

            $middleware->handle(static function () use (&$called): void {
                $called = true;
            });

            self::assertTrue($called);
        } finally {
            if ($previousRequestMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $previousRequestMethod;
            }
            if ($previousRequestUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $previousRequestUri;
            }
            if ($previousAppUrl === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $previousAppUrl;
            }
        }
    }
}
