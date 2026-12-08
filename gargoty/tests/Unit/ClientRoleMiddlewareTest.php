<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\ClientAccessMiddleware;
use App\Middleware\ManagerMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class ClientRoleMiddlewareTest extends TestCase
{
    /**
     * @dataProvider clientAccessRoles
     */
    public function testClientAccessAllowsOperationalRoles(string $role): void
    {
        $session = $this->createSession($role);
        $app = $this->createMock(Engine::class);

        $middleware = new ClientAccessMiddleware($app, $session);

        $this->assertTrue($middleware->before());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function clientAccessRoles(): array
    {
        return [
            'employee' => ['utilisateur'],
            'manager' => ['gestionnaire'],
        ];
    }

    public function testClientAccessRejectsAdministrator(): void
    {
        $session = $this->createSession('administrateur');
        $app = $this->createEngineWithHalt();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès interdit à la gestion des clients.');

        $middleware = new ClientAccessMiddleware($app, $session);

        $this->assertFalse($middleware->before());
    }

    public function testManagerAccessAllowsManager(): void
    {
        $session = $this->createSession('gestionnaire');
        $app = $this->createMock(Engine::class);

        $middleware = new ManagerMiddleware($app, $session);

        $this->assertTrue($middleware->before());
    }

    /**
     * @dataProvider nonManagerRoles
     */
    public function testManagerAccessRejectsOtherRoles(string $role): void
    {
        $session = $this->createSession($role);
        $app = $this->createEngineWithHalt();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Cette action est réservée au gestionnaire.');

        $middleware = new ManagerMiddleware($app, $session);

        $this->assertFalse($middleware->before());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonManagerRoles(): array
    {
        return [
            'employee' => ['utilisateur'],
            'administrator' => ['administrateur'],
        ];
    }

    private function createSession(string $role): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->with('user_role')->willReturn($role);

        return $session;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngineWithHalt(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
    }
}
