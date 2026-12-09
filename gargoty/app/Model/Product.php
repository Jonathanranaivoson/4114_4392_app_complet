<?php
declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property string $nom
 * @property string|null $description
 * @property float $prix
 * @property int $stock
 * @property int $categorie_id
 */
class Product extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'products');
    }
}