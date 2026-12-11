<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * Modèle pour la table 'clients'
 *
 * @property int $id
 * @property string $nom
 * @property string $email
 * @property string $telephone
 * @property string $created_at
 * @property ?string $deleted_at
 * @property string|null $deleted_at
 */
class Client extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'clients');
    }

    public function softDelete(): void
    {
        $this->deleted_at = date('Y-m-d H:i:s');
        $this->save();
    }

    public function restore(): void
    {
        $this->deleted_at = null;
        $this->save();
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    /**
     * @return self[]
     */
    public function findAllActifs(): array
    {
        return $this->isNull('deleted_at')->findAll();
    }

    public function findByEmail(string $email): self
    {
        $this->where('deleted_at IS NULL');
        $this->eq('email', $email)->isNull('deleted_at');

        /** @var self $client */
        $client = $this->find();
        return $client;
    }

    public function emailExists(string $email): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM clients WHERE email = ?',
            [$email]
        ) > 0;
    }

    public function countActive(): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL'
        );
    }

    /**
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function findActivePage(int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom, email, telephone, created_at
             FROM clients
             WHERE deleted_at IS NULL
             ORDER BY id ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public function findActiveById(int $id): self
    {
        $client = new self($this->db);
        $client->where('deleted_at IS NULL')->eq('id', $id);

        /** @var self $result */
        $result = $client->find();
        return $result;
    }

    public function softDelete(int $id): bool
    {
        return $this->db->runQuery(
            'UPDATE clients SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL',
            [$id]
        )->rowCount() === 1;
    }

    public function findById(int $id): ?\flight\util\Collection
    {
        return $this->db->fetchRow(
            'SELECT id, nom FROM clients WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
    }

    /**
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function findAllForOrderForm(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom FROM clients WHERE deleted_at IS NULL ORDER BY nom ASC'
        );
    }
}
