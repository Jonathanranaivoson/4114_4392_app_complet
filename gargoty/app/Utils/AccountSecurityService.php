<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use App\Model\AuditLog;
use RuntimeException;

class AccountSecurityService
{
    private const TOKEN_LIFETIME_MINUTES = 60;
    private const RATE_LIMIT_MAX_REQUESTS = 3;
    private const RATE_LIMIT_WINDOW_MINUTES = 15;
    private const RESET_PURPOSE = 'password_reset';
    private const VERIFY_PURPOSE = 'email_verification';

    private SimplePdo $db;
    private Config $config;
    private LocalMailDelivery $mailDelivery;
    private AuditLog $auditLog;

    public function __construct(SimplePdo $db, Config $config, LocalMailDelivery $mailDelivery)
    {
        $this->db = $db;
        $this->config = $config;
        $this->mailDelivery = $mailDelivery;
        $this->auditLog = new AuditLog($db);
    }

    public function requestPasswordReset(string $email): void
    {
        $email = self::normalizeEmail($email);
        if ($email === '' || !$this->allowRequest(self::RESET_PURPOSE, $email)) {
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT id, email FROM users WHERE lower(email) = lower(?)',
            [$email]
        );
        if ($user === null) {
            return;
        }

        $this->issueToken(
            (int) $user['id'],
            self::RESET_PURPOSE,
            (string) $user['email'],
            '/reset-password/'
        );
    }

    public function resetPassword(string $rawToken, string $newPassword): bool
    {
        $this->db->beginTransaction();
        try {
            $token = $this->findUsableToken($rawToken, self::RESET_PURPOSE);
            if ($token === null) {
                $this->db->rollBack();
                return false;
            }

            $claimed = $this->claimToken((int) $token['id']);
            if (!$claimed) {
                $this->db->rollBack();
                return false;
            }

            $updated = $this->db->runQuery(
                'UPDATE users SET password = ? WHERE id = ?',
                [password_hash($newPassword, PASSWORD_DEFAULT), (int) $token['user_id']]
            )->rowCount();
            if ($updated !== 1) {
                throw new RuntimeException('Le compte associé au jeton est introuvable.');
            }

            $this->db->runQuery(
                'UPDATE account_tokens SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
                [self::now(), (int) $token['user_id'], self::RESET_PURPOSE]
            );
            $this->auditLog->record((int) $token['user_id'], 'password_reset_completed', 'user', (int) $token['user_id']);
            $this->db->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function sendInitialVerification(int $userId, string $email): void
    {
        $this->sendVerification($userId, $email, false);
    }

    public function resendVerification(string $email): void
    {
        $email = self::normalizeEmail($email);
        if ($email === '' || !$this->allowRequest(self::VERIFY_PURPOSE, $email)) {
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT id, email, email_verified_at FROM users WHERE lower(email) = lower(?)',
            [$email]
        );
        if ($user === null || $user['email_verified_at'] !== null) {
            return;
        }

        $this->issueToken(
            (int) $user['id'],
            self::VERIFY_PURPOSE,
            (string) $user['email'],
            '/verify-email/'
        );
    }

    public function requestEmailChange(int $userId, string $newEmail): string
    {
        $newEmail = self::normalizeEmail($newEmail);
        $current = $this->db->fetchRow('SELECT email FROM users WHERE id = ?', [$userId]);
        if ($current === null) {
            return 'account_missing';
        }

        if (strtolower((string) $current['email']) === $newEmail) {
            return 'unchanged';
        }

        if ($this->emailBelongsToAnotherUser($newEmail, $userId)) {
            return 'unavailable';
        }

        if (!$this->allowRequest(self::VERIFY_PURPOSE, $newEmail)) {
            return 'limited';
        }

        $this->issueToken($userId, self::VERIFY_PURPOSE, $newEmail, '/verify-email/');

        return 'sent';
    }

    public function isVerificationTokenUsable(string $rawToken): bool
    {
        return $this->findUsableToken($rawToken, self::VERIFY_PURPOSE) !== null;
    }

    public function isResetTokenUsable(string $rawToken): bool
    {
        return $this->findUsableToken($rawToken, self::RESET_PURPOSE) !== null;
    }

    public function verifyEmail(string $rawToken): string
    {
        $this->db->beginTransaction();
        try {
            $token = $this->findUsableToken($rawToken, self::VERIFY_PURPOSE);
            if ($token === null) {
                $this->db->rollBack();
                return 'invalid';
            }

            $targetEmail = self::normalizeEmail((string) $token['subject_email']);
            $userId = (int) $token['user_id'];
            $currentUser = $this->db->fetchRow('SELECT email FROM users WHERE id = ?', [$userId]);
            if ($currentUser === null) {
                $this->db->rollBack();
                return 'invalid';
            }
            $emailChanged = strtolower((string) $currentUser['email']) !== $targetEmail;
            if ($this->emailBelongsToAnotherUser($targetEmail, $userId)) {
                $this->db->rollBack();
                return 'unavailable';
            }

            $claimed = $this->claimToken((int) $token['id']);
            if (!$claimed) {
                $this->db->rollBack();
                return 'invalid';
            }

            $this->db->runQuery(
                'UPDATE users SET email = ?, email_verified_at = ? WHERE id = ?',
                [$targetEmail, self::now(), $userId]
            );
            $this->db->runQuery(
                'UPDATE account_tokens SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
                [self::now(), $userId, self::VERIFY_PURPOSE]
            );
            $this->auditLog->record(
                $userId,
                $emailChanged ? 'email_changed' : 'email_verified',
                'user',
                $userId
            );
            $this->db->commit();

            return 'verified';
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function sendVerification(int $userId, string $email, bool $rateLimit): void
    {
        $email = self::normalizeEmail($email);
        if ($rateLimit && !$this->allowRequest(self::VERIFY_PURPOSE, $email)) {
            return;
        }

        $this->issueToken($userId, self::VERIFY_PURPOSE, $email, '/verify-email/');
    }

    private function issueToken(int $userId, string $purpose, string $email, string $path): void
    {
        $rawToken = bin2hex(random_bytes(32));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expiresAt = $now->modify('+' . self::TOKEN_LIFETIME_MINUTES . ' minutes');

        $this->db->runQuery(
            'UPDATE account_tokens SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
            [$now->format('Y-m-d H:i:s'), $userId, $purpose]
        );
        $this->db->runQuery(
            'INSERT INTO account_tokens (user_id, purpose, token_hash, subject_email, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $purpose,
                hash('sha256', $rawToken),
                $email,
                $expiresAt->format('Y-m-d H:i:s'),
                $now->format('Y-m-d H:i:s'),
            ]
        );

        $baseUrl = rtrim($this->config->baseUrl(), '/');
        if ($baseUrl === '' || str_starts_with($baseUrl, '/')) {
            $baseUrl = 'http://localhost:8000' . $baseUrl;
        }
        $this->mailDelivery->send(
            $email,
            $purpose === self::RESET_PURPOSE ? 'Réinitialisation du mot de passe' : 'Vérification de l’adresse e-mail',
            $baseUrl . $path . $rawToken
        );
    }

    private function allowRequest(string $purpose, string $email): bool
    {
        $now = self::now();
        $cutoff = (new \DateTimeImmutable($now, new \DateTimeZone('UTC')))
            ->modify('-' . self::RATE_LIMIT_WINDOW_MINUTES . ' minutes')
            ->format('Y-m-d H:i:s');
        $emailHash = hash('sha256', self::normalizeEmail($email));

        $this->db->runQuery('DELETE FROM auth_request_limits WHERE requested_at < ?', [
            gmdate('Y-m-d H:i:s', time() - 86400),
        ]);
        $this->db->runQuery(
            'INSERT INTO auth_request_limits (purpose, email_hash, requested_at) VALUES (?, ?, ?)',
            [$purpose, $emailHash, $now]
        );

        $count = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM auth_request_limits
             WHERE purpose = ? AND email_hash = ? AND requested_at >= ?',
            [$purpose, $emailHash, $cutoff]
        );

        return $count <= self::RATE_LIMIT_MAX_REQUESTS;
    }

    /**
     * @return array{id:int,user_id:int,subject_email:string}|null
     */
    private function findUsableToken(string $rawToken, string $purpose): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $rawToken) !== 1) {
            return null;
        }

        $row = $this->db->fetchRow(
            'SELECT id, user_id, subject_email FROM account_tokens
             WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $rawToken), $purpose, self::now()]
        );

        if ($row === null) {
            return null;
        }

        $data = $row->getData();
        return [
            'id' => (int) $data['id'],
            'user_id' => (int) $data['user_id'],
            'subject_email' => (string) $data['subject_email'],
        ];
    }

    private function claimToken(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE account_tokens SET used_at = ?
             WHERE id = ? AND used_at IS NULL AND expires_at > ?',
            [self::now(), $id, self::now()]
        )->rowCount() === 1;
    }

    private function emailBelongsToAnotherUser(string $email, int $userId): bool
    {
        return $this->db->fetchRow(
            'SELECT id FROM users WHERE lower(email) = lower(?) AND id <> ?',
            [$email, $userId]
        ) !== null;
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
