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
        $this->eq('email', $email)->isNull('deleted_at');

        /** @var self $client */
        $client = $this->find();
        return $client;
    }

    public function findById(int $id): ?\flight\util\Collection
    {
        return $this->db->fetchRow(
            'SELECT id, nom FROM clients WHERE id = ?',
            [$id]
        );
    }

    /**
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function findAllForOrderForm(): array
    {
        return $this->db->fetchAll('SELECT id, nom FROM clients ORDER BY nom ASC');
    }
}
