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
    public const LOW_STOCK_THRESHOLD = 5;

    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'products');
    }

    public function countWithCategory(?int $maxStock = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM products p
                INNER JOIN categories c ON c.id = p.categorie_id
                WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL';
        $parameters = [];
        if ($maxStock !== null) {
            $sql .= ' AND p.stock <= ?';
            $parameters[] = $maxStock;
        }

        return (int) $this->db->fetchField($sql, $parameters);
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findPageWithCategory(int $limit, int $offset, ?int $maxStock = null): array
    {
        $sql = 'SELECT p.id, p.nom, p.description, p.prix, p.stock,
                       c.nom AS categorie_nom
                FROM products p
                INNER JOIN categories c ON c.id = p.categorie_id
                WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL';
        $parameters = [];
        if ($maxStock !== null) {
            $sql .= ' AND p.stock <= ?';
            $parameters[] = $maxStock;
        }
        $sql .= ' ORDER BY c.nom ASC, p.nom ASC LIMIT ? OFFSET ?';
        $parameters[] = $limit;
        $parameters[] = $offset;

        return $this->db->fetchAll($sql, $parameters);
    }

    public function findWithCategory(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT p.id, p.nom, p.description, p.prix, p.stock,
                    p.categorie_id, c.nom AS categorie_nom
             FROM products p
             INNER JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = ? AND p.deleted_at IS NULL AND c.deleted_at IS NULL',
            [$id]
        );
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findAllCategories(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom ASC'
        );
    }

    public function categoryExists(int $id): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categories WHERE id = ? AND deleted_at IS NULL',
            [$id]
        ) > 0;
    }

            public function findById(int $id): ?\flight\util\Collection
            {
                return $this->db->fetchRow(
                    'SELECT p.id, p.nom, p.prix, p.stock
                     FROM products p
                     INNER JOIN categories c ON c.id = p.categorie_id
                     WHERE p.id = ? AND p.deleted_at IS NULL AND c.deleted_at IS NULL',
                    [$id]
                );
            }

            /**
             * @return array<int, Collection|array<string, mixed>>
             */
            public function findAllForOrderForm(): array
            {
                return $this->db->fetchAll(
                    'SELECT p.id, p.nom, p.prix, p.stock
                     FROM products p
                     INNER JOIN categories c ON c.id = p.categorie_id
                     WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                     ORDER BY p.nom ASC'
                );
            }

            public function decrementStock(int $id, int $qte): void
            {
                $this->db->runQuery(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$qte, $id, $qte]
                );
            }

        public function softDelete(int $id): bool
        {
            return $this->db->runQuery(
                'UPDATE products SET deleted_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND deleted_at IS NULL',
                [$id]
            )->rowCount() === 1;
        }

        public function restore(int $id): void
        {
            $this->db->runQuery(
                'UPDATE products SET deleted_at = NULL WHERE id = ?',
                [$id]
            );
        }

        public function hasActiveOrderLines(int $productId): bool
        {
            return (int) $this->db->fetchField(
                "SELECT COUNT(*)
                FROM order_lines ol
                INNER JOIN orders o ON o.id = ol.order_id
                WHERE ol.product_id = ?
                AND o.statut IN ('brouillon', 'validee')",
                [$productId]
            ) > 0;
        }
}