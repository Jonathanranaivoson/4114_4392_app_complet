<?php
declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property string $nom
 * @property string|null $description
 * @property float $prix
 * @property int $stock
 * @property int $categorie_id
 * @property string $categorie_nom
 */
class Product extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'products');
    }

    public function countWithCategory(): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id'
        );
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findPageWithCategory(int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            'SELECT p.id, p.nom, p.description, p.prix, p.stock,
                    c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id
             ORDER BY c.nom ASC, p.nom ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public function findWithCategory(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT p.id, p.nom, p.description, p.prix, p.stock,
                    p.categorie_id, c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = ?',
            [$id]
        );
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findAllCategories(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom FROM categories ORDER BY nom ASC'
        );
    }

    public function categoryExists(int $id): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categories WHERE id = ?',
            [$id]
        ) > 0;
    }

            public function findById(int $id): ?\flight\util\Collection
            {
                return $this->db->fetchRow(
                    'SELECT id, nom, prix, stock FROM products WHERE id = ?',
                    [$id]
                );
            }

            /**
             * @return array<int, Collection|array<string, mixed>>
             */
            public function findAllForOrderForm(): array
            {
                return $this->db->fetchAll(
                    'SELECT id, nom, prix, stock FROM products ORDER BY nom ASC'
                );
            }

            public function decrementStock(int $id, int $qte): void
            {
                $this->db->runQuery(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$qte, $id, $qte]
                );
            }
}