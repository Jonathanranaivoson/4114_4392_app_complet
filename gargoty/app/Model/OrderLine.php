<?php
declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property int $quantite
 * @property float $prix_unitaire
 */
class OrderLine extends ActiveRecord
{
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'order_lines');
    }
}