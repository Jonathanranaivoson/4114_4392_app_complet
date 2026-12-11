<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\AuditLog;
use App\Utils\AccountSecurityService;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testFailedLoginIsAuditedWithoutStoringTheEmailOrPassword(): void
    {
        $db = $this->createUsersDatabase(null);
        $session = $this->createSession();
        $session->expects($this->never())->method('set');
        $app = $this->createEngine([
            'csrf_token' => str_repeat('b', 64),
            'email' => 'user@example.test',
            'password' => 'wrong-password',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'login',
                $this->callback(static fn (array $data): bool =>
                    $data['error'] === 'Email ou mot de passe incorrect.'
                )
            );

        $this->controller($app, $session, $db)->login();

        $this->assertSame('login_failed', $db->fetchField('SELECT action FROM audit_logs'));
        $this->assertSame(1, (int) $db->fetchField('SELECT actor_user_id FROM audit_logs'));
        $this->assertNull($db->fetchField('SELECT details FROM audit_logs'));
    }

    public function testUnverifiedUserCannotLogInWithCorrectPassword(): void
    {
        $db = $this->createUsersDatabase(null);
        $session = $this->createSession();
        $session->expects($this->never())->method('set');
        $app = $this->createEngine([
            'csrf_token' => str_repeat('b', 64),
            'email' => 'user@example.test',
            'password' => 'correct-password',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'login',
                $this->callback(static fn (array $data): bool =>
                    $data['error'] === 'Vérifiez votre adresse e-mail avant de vous connecter.'
                )
            );

        $this->controller($app, $session, $db)->login();

        $this->assertSame('login_blocked_unverified', $db->fetchField('SELECT action FROM audit_logs'));
    }

    private function controller(Engine $app, Session $session, SimplePdo $db): AuthController
    {
        $security = $this->getMockBuilder(AccountSecurityService::class)
            ->disableOriginalConstructor()
            ->getMock();

        return new AuthController(
            $app,
            $session,
            $db,
            $security,
            new AuditLog($db),
            new CsrfToken($session)
        );
    }

    private function createUsersDatabase(?string $verifiedAt): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL,
                email_verified_at DATETIME NULL
            )'
        );
        $db->runQuery(
            'INSERT INTO users (id, nom, email, password, role, email_verified_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, 'User', 'user@example.test', password_hash('correct-password', PASSWORD_DEFAULT), 'utilisateur', $verifiedAt]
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
     * @param array<string, string> $data
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => new Collection($data),
        ]);

        return $app;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'clear', 'regenerate'])
            ->getMock();
        $session->method('get')->with('_csrf_token')->willReturn(str_repeat('b', 64));
        $session->method('set')->willReturnSelf();

        return $session;
    }
}
