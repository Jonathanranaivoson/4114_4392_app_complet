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
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'clients');
    }
     public function findByEmail(string $email): self
    {
        $this->eq('email', $email);

        /** @var self $client */
        $client = $this->find();
        return $client;
    }
}