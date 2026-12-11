<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminUserController;
use App\Middleware\AdminMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminAccessTest extends TestCase
{
    public function testAdminUserIndexLoadsAccountsFromUserModel(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession(['user_id' => 1]);
        $app = $this->createEngine();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/users/index',
                $this->callback(static function (array $data): bool {
                    if (count($data['users']) !== 2) {
                        return false;
                    }

                    return $data['users'][0]['nom'] === 'Admin'
                        && $data['currentUserId'] === 1;
                })
            );

        (new AdminUserController($app, $db, $session))->index();
    }

    public function testAdminMiddlewareAllowsAdministrator(): void
    {
        $session = $this->createSession(['user_id' => 1, 'user_role' => 'administrateur']);
        $app = $this->createEngine();

        $middleware = new AdminMiddleware($app, $session);

        $this->assertTrue($middleware->before());
    }

    public function testAdminMiddlewareRedirectsVisitor(): void
    {
        $session = $this->createSession([]);
        $app = $this->createEngine();
        $app->expects($this->once())->method('redirect')->with('/login');

        $middleware = new AdminMiddleware($app, $session);

        $this->assertFalse($middleware->before());
    }

    public function testAdminMiddlewareRejectsNonAdministrator(): void
    {
        $session = $this->createSession(['user_id' => 2, 'user_role' => 'utilisateur']);
        $app = $this->createEngine();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Cette page est réservée à l’administrateur.');

        $middleware = new AdminMiddleware($app, $session);

        $this->assertFalse($middleware->before());
    }

    public function testAdministratorCanChangeAnotherAccountRole(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession(['user_id' => 1]);
        $app = $this->createEngine((object) ['data' => ['role' => 'gestionnaire']]);
        $app->expects($this->once())->method('redirect')->with('/admin/users');

        $controller = new AdminUserController($app, $db, $session);
        $controller->updateRole('2');

        $user = $db->fetchRow('SELECT role FROM users WHERE id = ?', [2]);
        self::assertNotNull($user);
        $this->assertSame('gestionnaire', $user->getData()['role']);
        $this->assertSame(
            'user_role_changed',
            $db->fetchField('SELECT action FROM audit_logs WHERE entity_id = 2')
        );
        $details = json_decode(
            (string) $db->fetchField('SELECT details FROM audit_logs WHERE entity_id = 2'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertSame('utilisateur', $details['old_role']);
        $this->assertSame('gestionnaire', $details['new_role']);
    }

    public function testAdministratorCannotChangeOwnRole(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession(['user_id' => 1]);
        $session->expects($this->once())
            ->method('set')
            ->with('flash_error', 'Vous ne pouvez pas modifier votre propre rôle.')
            ->willReturnSelf();
        $app = $this->createEngine((object) ['data' => ['role' => 'utilisateur']]);
        $app->expects($this->once())->method('redirect')->with('/admin/users');

        $controller = new AdminUserController($app, $db, $session);
        $controller->updateRole('1');

        $user = $db->fetchRow('SELECT role FROM users WHERE id = ?', [1]);
        self::assertNotNull($user);
        $this->assertSame('administrateur', $user->getData()['role']);
    }

    /**
     * @param array<string, int|string> $sessionData
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createSession(array $sessionData): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $sessionData[$key] ?? null
        );
        $session->method('set')->willReturnSelf();

        return $session;
    }

    private function createUsersDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                role TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO users (id, nom, email, role, created_at) VALUES
            (1, 'Admin', 'admin@example.test', 'administrateur', '2026-12-08 10:00:00'),
            (2, 'Employee', 'employee@example.test', 'utilisateur', '2026-12-08 10:00:00')"
        );
        $db->exec(
            'CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER NULL,
                action TEXT NOT NULL,
                entity_type TEXT NULL,
                entity_id INTEGER NULL,
                details TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $db;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(?object $request = null): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt', 'request', 'render'])
            ->getMock();

        if ($request !== null) {
            $app->method('request')->willReturn($request);
        }

        return $app;
    }
}
