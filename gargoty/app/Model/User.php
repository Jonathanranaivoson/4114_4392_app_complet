<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property string $nom
 * @property string $email
 * @property string $password
 * @property string $role
 * @property string|null $created_at
 */
class User extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'users');
    }

    public function findByEmail(string $email): self
    {
        $this->eq('email', $email);

        /** @var self $user */
        $user = $this->find();
        return $user;
    }
}