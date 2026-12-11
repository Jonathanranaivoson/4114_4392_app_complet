<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ProfileControllerTest extends TestCase
{
    public function testProfilePageShowsCurrentUserAndCreatesCsrfToken(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession(['user_id' => 1]);
        $app = $this->createEngine();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'profile/edit.twig',
                $this->callback(static function (array $data): bool {
                    return $data['user']['nom'] === 'Admin'
                        && $data['user']['email'] === 'admin@example.test'
                        && $data['user']['role'] === 'administrateur'
                        && strlen($data['csrfToken']) === 64;
                })
            );

        (new ProfileController($app, $db, $session))->edit();
    }

    public function testProfileUpdatePersistsOnlyNameAndEmail(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession([
            'user_id' => 1,
            'profile_csrf_token' => 'valid-token',
        ]);
        $session->expects($this->exactly(2))
            ->method('set')
            ->withConsecutive(
                ['user_nom', 'Nouveau nom'],
                ['flash_success', 'Votre profil a été mis à jour.']
            )
            ->willReturnSelf();
        $app = $this->createEngine([
            'csrf_token' => 'valid-token',
            'nom' => ' Nouveau nom ',
            'email' => 'nouveau@example.test',
            'role' => 'utilisateur',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profile');

        (new ProfileController($app, $db, $session))->update();

        $user = $db->fetchRow('SELECT nom, email, role FROM users WHERE id = ?', [1]);
        self::assertNotNull($user);
        $this->assertSame(
            ['nom' => 'Nouveau nom', 'email' => 'nouveau@example.test', 'role' => 'administrateur'],
            $user->getData()
        );
    }

    public function testProfileUpdateRejectsEmailUsedByAnotherAccount(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession([
            'user_id' => 1,
            'profile_csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngine([
            'csrf_token' => 'valid-token',
            'nom' => 'Admin',
            'email' => 'employee@example.test',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'profile/edit.twig',
                $this->callback(static fn (array $data): bool =>
                    $data['errors']['email'] === 'Cette adresse email est déjà utilisée.'
                    && $data['old']['email'] === 'employee@example.test'
                )
            );

        (new ProfileController($app, $db, $session))->update();

        $this->assertSame(
            'admin@example.test',
            $db->fetchField('SELECT email FROM users WHERE id = ?', [1])
        );
    }

    public function testPasswordChangeVerifiesCurrentPasswordAndStoresHash(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession([
            'user_id' => 1,
            'profile_csrf_token' => 'valid-token',
        ]);
        $session->expects($this->once())->method('regenerate')->with(true)->willReturnSelf();
        $app = $this->createEngine([
            'csrf_token' => 'valid-token',
            'current_password' => 'old-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profile');

        (new ProfileController($app, $db, $session))->changePassword();

        $newHash = (string) $db->fetchField('SELECT password FROM users WHERE id = ?', [1]);
        $this->assertTrue(password_verify('new-password', $newHash));
        $this->assertFalse(password_verify('old-password', $newHash));
    }

    public function testPasswordChangeRejectsIncorrectCurrentPassword(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession([
            'user_id' => 1,
            'profile_csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngine([
            'csrf_token' => 'valid-token',
            'current_password' => 'wrong-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'profile/edit.twig',
                $this->callback(static fn (array $data): bool =>
                    isset($data['errors']['current_password'])
                )
            );

        (new ProfileController($app, $db, $session))->changePassword();

        $hash = (string) $db->fetchField('SELECT password FROM users WHERE id = ?', [1]);
        $this->assertTrue(password_verify('old-password', $hash));
    }

    public function testProfileUpdateRejectsInvalidCsrfToken(): void
    {
        $db = $this->createUsersDatabase();
        $session = $this->createSession([
            'user_id' => 1,
            'profile_csrf_token' => 'expected-token',
        ]);
        $session->expects($this->once())
            ->method('set')
            ->with('flash_error', 'Le formulaire a expiré. Veuillez réessayer.')
            ->willReturnSelf();
        $app = $this->createEngine([
            'csrf_token' => 'invalid-token',
            'nom' => 'Modified',
            'email' => 'modified@example.test',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profile');

        (new ProfileController($app, $db, $session))->update();

        $this->assertSame('Admin', $db->fetchField('SELECT nom FROM users WHERE id = ?', [1]));
    }

    private function createUsersDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL
            )'
        );
        $db->runQuery(
            'INSERT INTO users (id, nom, email, password, role) VALUES (?, ?, ?, ?, ?)',
            [1, 'Admin', 'admin@example.test', password_hash('old-password', PASSWORD_DEFAULT), 'administrateur']
        );
        $db->runQuery(
            'INSERT INTO users (id, nom, email, password, role) VALUES (?, ?, ?, ?, ?)',
            [2, 'Employee', 'employee@example.test', password_hash('employee-password', PASSWORD_DEFAULT), 'utilisateur']
        );

        return $db;
    }

    /**
     * @param array<string, int|string> $sessionData
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createSession(array $sessionData): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'regenerate'])
            ->getMock();
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $sessionData[$key] ?? null
        );
        $session->method('set')->willReturnSelf();
        $session->method('regenerate')->willReturnSelf();

        return $session;
    }

    /**
     * @param array<string, string> $data
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(array $data = []): Engine
    {
        $request = (object) [
            'data' => new Collection($data),
        ];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
