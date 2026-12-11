<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
    public function testUnverifiedSessionIsClearedAndRedirectedToVerification(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email_verified_at DATETIME NULL)');
        $db->exec("INSERT INTO users (id, email_verified_at) VALUES (7, NULL)");

        $session = $this->createSession(7);
        $session->expects($this->once())->method('clear');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $app->expects($this->once())->method('redirect')->with('/verify-email');

        $middleware = new AuthMiddleware($app, $session, $db);

        $this->assertFalse($middleware->before());
    }

    public function testVerifiedSessionIsAllowed(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email_verified_at DATETIME NULL)');
        $db->exec("INSERT INTO users (id, email_verified_at) VALUES (7, '2026-12-11 08:00:00')");

        $middleware = new AuthMiddleware(
            $this->createMock(Engine::class),
            $this->createSession(7),
            $db
        );

        $this->assertTrue($middleware->before());
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createSession(int $userId): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'clear'])
            ->getMock();
        $session->method('get')->with('user_id')->willReturn($userId);

        return $session;
    }
}
