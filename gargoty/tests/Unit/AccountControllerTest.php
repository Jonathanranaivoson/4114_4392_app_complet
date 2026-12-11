<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AccountController;
use App\Utils\AccountSecurityService;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AccountControllerTest extends TestCase
{
    /**
     * @dataProvider resetRequestEmails
     */
    public function testResetRequestAlwaysShowsTheSameAccountNeutralMessage(string $email): void
    {
        $service = $this->getMockBuilder(AccountSecurityService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['requestPasswordReset'])
            ->getMock();
        $service->expects($this->once())->method('requestPasswordReset')->with($email);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => new Collection([
                'csrf_token' => str_repeat('a', 64),
                'email' => $email,
            ]),
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'account/forgot_password',
                $this->callback(static fn (array $data): bool =>
                    $data['message'] === 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.'
                    && $data['submitted'] === true
                )
            );

        $controller = new AccountController(
            $app,
            $this->createSession(),
            new SimplePdo('sqlite::memory:'),
            $service,
            $this->createCsrfToken()
        );
        $controller->requestPasswordReset();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function resetRequestEmails(): array
    {
        return [
            'existing account' => ['user@example.test'],
            'unknown account' => ['unknown@example.test'],
        ];
    }

    private function createSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->with('_csrf_token')->willReturn(str_repeat('a', 64));
        $session->method('set')->willReturnSelf();

        return $session;
    }

    private function createCsrfToken(): CsrfToken
    {
        return new CsrfToken($this->createSession());
    }
}
