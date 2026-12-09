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
 */
class Client extends ActiveRecord
{
   private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'clients');
    }
     public function findByEmail(string $email): self
    {
        $this->eq('email', $email);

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