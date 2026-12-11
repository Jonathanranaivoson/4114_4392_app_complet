<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AccountSecurityService;
use App\Utils\Config;
use App\Utils\LocalMailDelivery;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class AccountSecurityServiceTest extends TestCase
{
    private SimplePdo $db;
    private AccountSecurityService $security;
    private string $outboxDirectory;
    private string $outboxPath;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:', null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL,
                email_verified_at DATETIME NULL
            )'
        );
        $this->db->exec(
            "INSERT INTO users (id, nom, email, password, role)
             VALUES (1, 'User One', 'one@example.test', 'old-hash', 'utilisateur'),
                    (2, 'User Two', 'two@example.test', 'old-hash', 'utilisateur')"
        );
        $this->db->exec(
            'CREATE TABLE account_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                purpose TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                subject_email TEXT NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE auth_request_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                purpose TEXT NOT NULL,
                email_hash TEXT NOT NULL,
                requested_at DATETIME NOT NULL
            )'
        );
        $this->db->exec(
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

        $this->outboxDirectory = sys_get_temp_dir() . '/gargoty-mail-' . bin2hex(random_bytes(8));
        $this->outboxPath = $this->outboxDirectory . '/outbox.log';
        $this->security = new AccountSecurityService(
            $this->db,
            new Config(['app' => ['base_url' => 'http://localhost:8000']]),
            new LocalMailDelivery($this->outboxPath)
        );
    }

    protected function tearDown(): void
    {
        if (is_file($this->outboxPath)) {
            unlink($this->outboxPath);
        }
        if (is_dir($this->outboxDirectory)) {
            rmdir($this->outboxDirectory);
        }
    }

    public function testResetTokenIsHashedExpiresAndCanOnlyBeUsedOnce(): void
    {
        $this->security->requestPasswordReset('one@example.test');
        $token = $this->tokenFromOutbox(0);
        $row = $this->db->fetchRow('SELECT token_hash, expires_at FROM account_tokens');

        self::assertNotNull($row);
        $this->assertNotSame($token, (string) $row['token_hash']);
        $this->assertSame(hash('sha256', $token), (string) $row['token_hash']);
        $this->assertGreaterThan(time(), strtotime((string) $row['expires_at']));

        $this->assertTrue($this->security->resetPassword($token, 'a-long-new-password'));
        $this->assertFalse($this->security->resetPassword($token, 'another-long-password'));
        $passwordHash = (string) $this->db->fetchField('SELECT password FROM users WHERE id = 1');
        $this->assertTrue(password_verify('a-long-new-password', $passwordHash));
        $this->assertSame(
            'password_reset_completed',
            $this->db->fetchField('SELECT action FROM audit_logs')
        );
        $this->assertNull($this->db->fetchField('SELECT details FROM audit_logs'));
    }

    public function testExpiredResetTokenIsRejected(): void
    {
        $this->security->requestPasswordReset('one@example.test');
        $token = $this->tokenFromOutbox(0);
        $this->db->runQuery(
            'UPDATE account_tokens SET expires_at = ?',
            ['2000-01-01 00:00:00']
        );

        $this->assertFalse($this->security->isResetTokenUsable($token));
        $this->assertFalse($this->security->resetPassword($token, 'a-long-new-password'));
    }

    public function testUnknownResetAddressDoesNotCreateOrSendToken(): void
    {
        $this->security->requestPasswordReset('missing@example.test');

        $this->assertSame(0, $this->outboxCount());
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM account_tokens'));
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM auth_request_limits'));
    }

    public function testResetRequestsAreLimitedToThreePerAddressWithinFifteenMinutes(): void
    {
        for ($request = 0; $request < 4; $request++) {
            $this->security->requestPasswordReset('one@example.test');
        }

        $this->assertSame(3, $this->outboxCount());
        $this->assertSame(4, (int) $this->db->fetchField('SELECT COUNT(*) FROM auth_request_limits'));
    }

    public function testEmailIsVerifiedAndChangedOnlyAfterNewAddressConfirmation(): void
    {
        $this->security->sendInitialVerification(1, 'one@example.test');
        $initialToken = $this->tokenFromOutbox(0);
        $this->assertSame('verified', $this->security->verifyEmail($initialToken));
        $this->assertFalse($this->security->isVerificationTokenUsable($initialToken));

        $this->assertSame('sent', $this->security->requestEmailChange(1, 'new@example.test'));
        $this->assertSame('one@example.test', $this->db->fetchField('SELECT email FROM users WHERE id = 1'));

        $changeToken = $this->tokenFromOutbox(1);
        $this->assertSame('verified', $this->security->verifyEmail($changeToken));
        $this->assertSame('new@example.test', $this->db->fetchField('SELECT email FROM users WHERE id = 1'));
        $this->assertNotNull($this->db->fetchField('SELECT email_verified_at FROM users WHERE id = 1'));
        $actions = $this->db->fetchAll('SELECT action FROM audit_logs ORDER BY id');
        $this->assertSame('email_verified', (string) $actions[0]['action']);
        $this->assertSame('email_changed', (string) $actions[1]['action']);
    }

    private function tokenFromOutbox(int $index): string
    {
        $entries = file($this->outboxPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($entries);
        $entry = json_decode($entries[$index], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($entry);
        self::assertMatchesRegularExpression(
            '#/(?:reset-password|verify-email)/([a-f0-9]{64})$#',
            (string) $entry['url']
        );
        preg_match(
            '#/(?:reset-password|verify-email)/([a-f0-9]{64})$#',
            (string) $entry['url'],
            $matches
        );

        return (string) ($matches[1] ?? '');
    }

    private function outboxCount(): int
    {
        if (!is_file($this->outboxPath)) {
            return 0;
        }

        $entries = file($this->outboxPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return is_array($entries) ? count($entries) : 0;
    }
}
