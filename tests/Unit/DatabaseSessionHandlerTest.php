<?php
declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\DatabaseSessionHandler;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseSessionHandlerTest extends TestCase
{
    private PDO $pdo;
    private DatabaseSessionHandler $handler;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->handler = new DatabaseSessionHandler($this->pdo, '_platform');
        self::assertTrue($this->handler->open('', 'EBAS_SESS'));
    }

    public function testPersistsAndDeletesSessionData(): void
    {
        self::assertSame('', $this->handler->read('session-id'));
        self::assertTrue($this->handler->write('session-id', 'csrf-token'));
        self::assertTrue($this->handler->validateId('session-id'));
        self::assertSame('csrf-token', $this->handler->read('session-id'));
        self::assertTrue($this->handler->destroy('session-id'));
        self::assertFalse($this->handler->validateId('session-id'));
        self::assertSame('', $this->handler->read('session-id'));
    }

    public function testSessionDataIsIsolatedByScope(): void
    {
        self::assertTrue($this->handler->write('session-id', 'platform-data'));
        $schoolHandler = new DatabaseSessionHandler($this->pdo, 'school-a');
        self::assertTrue($schoolHandler->open('', 'EBAS_SESS'));

        self::assertSame('', $schoolHandler->read('session-id'));
    }

    public function testGarbageCollectionRemovesExpiredSessions(): void
    {
        self::assertTrue($this->handler->write('expired-session', 'old-data'));
        $this->pdo->exec('UPDATE app_sessions SET last_activity = 1');

        self::assertSame(1, $this->handler->gc(60));
        self::assertSame('', $this->handler->read('expired-session'));
    }

    public function testSessionAndCsrfTokenSurviveASecondRequest(): void
    {
        $session = new \E2060\Core\Session([
            'driver' => 'database',
            'handler' => $this->handler,
            'lifetime' => 120,
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $session->start();
        $session->set('csrf_token', 'persistent-token');
        $sessionId = session_id();
        session_write_close();
        $_SESSION = [];

        session_id($sessionId);
        $nextRequest = new \E2060\Core\Session([
            'driver' => 'database',
            'handler' => new DatabaseSessionHandler($this->pdo, '_platform'),
            'lifetime' => 120,
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $nextRequest->start();
        self::assertSame('persistent-token', $nextRequest->get('csrf_token'));
        self::assertSame($sessionId, session_id());
        session_write_close();
        $_SESSION = [];
        session_id('');
    }
}
