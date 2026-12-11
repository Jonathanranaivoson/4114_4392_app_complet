<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\CsrfMiddleware;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    public function testValidPostTokenIsAccepted(): void
    {
        $middleware = new CsrfMiddleware(
            $this->createEngine('POST', ['csrf_token' => str_repeat('a', 64)]),
            $this->createCsrfToken(str_repeat('a', 64))
        );

        $this->assertTrue($middleware->before());
    }

    public function testMissingPostTokenIsRejected(): void
    {
        $app = $this->createEngine('POST', []);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'La vérification de sécurité a échoué. Rechargez la page et réessayez.');

        $middleware = new CsrfMiddleware($app, $this->createCsrfToken(str_repeat('a', 64)));

        $this->assertFalse($middleware->before());
    }

    public function testGetRequestDoesNotRequireCsrfToken(): void
    {
        $middleware = new CsrfMiddleware(
            $this->createEngine('GET', []),
            $this->createCsrfToken(str_repeat('a', 64))
        );

        $this->assertTrue($middleware->before());
    }

    private function createCsrfToken(string $token): CsrfToken
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->with('_csrf_token')->willReturn($token);
        $session->method('set')->willReturnSelf();

        return new CsrfToken($session);
    }

    /**
     * @param array<string, string> $data
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(string $method, array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'method' => $method,
            'data' => new Collection($data),
        ]);

        return $app;
    }
}
