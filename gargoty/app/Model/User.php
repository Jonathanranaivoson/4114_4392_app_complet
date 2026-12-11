<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property string $nom
 * @property string $email
 * @property string $password
 * @property string $role
 * @property string|null $created_at
 * @property ?string $email_verified_at
 */
class User extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'users');
    }

    public function findByEmail(string $email): self
    {
        $this->eq('email', $email);

        /** @var self $user */
        $user = $this->find();
        return $user;
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findAllForAdmin(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom, email, role, created_at
             FROM users
             ORDER BY nom ASC, id ASC'
        );
    }

    public function findRoleById(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT id, role FROM users WHERE id = ?',
            [$id]
        );
    }

    public function updateRole(int $id, string $role): void
    {
        $this->db->runQuery('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM users');
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function countByRole(): array
    {
        return $this->db->fetchAll(
            'SELECT role, COUNT(*) AS total FROM users GROUP BY role ORDER BY role ASC'
        );
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findRecent(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT nom, email, role, created_at
            FROM users ORDER BY created_at DESC LIMIT ?',
            [$limit]
        );
    }

    public function countAdmins(): int
    {
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM users WHERE role = 'administrateur'"
        );
    }
}