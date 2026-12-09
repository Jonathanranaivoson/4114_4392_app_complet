<?php
declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;
use Throwable;
use RuntimeException;

/**
 * @property int $id
 * @property int $client_id
 * @property string $date_commande
 * @property string $statut
 * @property float $total
 */
class Order extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'orders');
    }

    public function countWithClient(string $search = ''): int
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE c.nom LIKE ?';
            $params[] = '%' . $search . '%';
        }

        return (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM orders o
             INNER JOIN clients c ON c.id = o.client_id' . $where,
            $params
        );
    }

    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findPageWithClient(int $limit, int $offset, string $search = ''): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE c.nom LIKE ?';
            $params[] = '%' . $search . '%';
        }

        return $this->db->fetchAll(
            'SELECT o.id, o.date_commande, o.statut, o.total, c.nom AS client_nom
             FROM orders o
             INNER JOIN clients c ON c.id = o.client_id' . $where . '
             ORDER BY o.date_commande DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );
    }

  
    public function findWithClient(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT o.id, o.date_commande, o.statut, o.total,
                    c.nom AS client_nom, c.telephone AS client_tel
             FROM orders o
             INNER JOIN clients c ON c.id = o.client_id
             WHERE o.id = ?',
            [$id]
        );
    }

  
    /**
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findLines(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT ol.id, ol.product_id, ol.quantity AS quantite, ol.prix_unitaire,
                    p.nom AS produit_nom,
                    (ol.quantity * ol.prix_unitaire) AS sous_total
                FROM order_lines ol
                INNER JOIN products p ON p.id = ol.product_id
                WHERE ol.order_id = ?
                ORDER BY p.nom ASC',
            [$orderId]
        );
    }

    /**
     *
     * @param array<int, array{product_id:int, quantite:int, prix_unitaire:float}> $lines
     * @return int l'ID de la commande créée
     */
    public function createWithLines(int $clientId, array $lines, float $total): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO orders (client_id, statut, total) VALUES (?, ?, ?)',
                [$clientId, 'En attente', $total]
            );
            $orderId = (int) $this->db->lastInsertId();

            foreach ($lines as $l) {
                $this->db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, prix_unitaire)
                     VALUES (?, ?, ?, ?)',
                    [$orderId, $l['product_id'], $l['quantite'], $l['prix_unitaire']]
                );
                $stockUpdate = $this->db->runQuery(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$l['quantite'], $l['product_id'], $l['quantite']]
                );
                if ($stockUpdate->rowCount() !== 1) {
                    throw new RuntimeException('Stock insuffisant pendant la création de la commande.');
                }
            }

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, array{product_id:int, quantite:int, prix_unitaire:float}> $lines
     */
    public function updateWithLines(
        int $orderId,
        int $clientId,
        string $statut,
        array $lines,
        float $total
    ): void {
        $this->db->beginTransaction();
        try {
        
            $oldLines = $this->db->fetchAll(
                'SELECT product_id, quantity AS quantite FROM order_lines WHERE order_id = ?',
                [$orderId]
            );
            foreach ($oldLines as $old) {
                $this->db->runQuery(
                    'UPDATE products SET stock = stock + ? WHERE id = ?',
                    [(int) $old['quantite'], (int) $old['product_id']]
                );
            }

      
            $this->db->runQuery('DELETE FROM order_lines WHERE order_id = ?', [$orderId]);

        
            foreach ($lines as $l) {
                $this->db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, prix_unitaire)
                     VALUES (?, ?, ?, ?)',
                    [$orderId, $l['product_id'], $l['quantite'], $l['prix_unitaire']]
                );
                $stockUpdate = $this->db->runQuery(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$l['quantite'], $l['product_id'], $l['quantite']]
                );
                if ($stockUpdate->rowCount() !== 1) {
                    throw new RuntimeException('Stock insuffisant pour le produit #' . $l['product_id']);
                }
            }

        
            $this->db->runQuery(
                'UPDATE orders SET client_id = ?, statut = ?, total = ? WHERE id = ?',
                [$clientId, $statut, $total, $orderId]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}