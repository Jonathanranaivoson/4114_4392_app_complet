<?php
declare(strict_types=1);

namespace App\Model;

use App\Utils\OrderStatus;
use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;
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
        if ($lines === []) {
            throw new RuntimeException('Une commande doit contenir au moins une ligne.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO orders (client_id, statut, total) VALUES (?, ?, ?)',
                [$clientId, OrderStatus::BROUILLON, $total]
            );
            $orderId = (int) $this->db->lastInsertId();

            foreach ($lines as $l) {
                $this->db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, prix_unitaire)
                    VALUES (?, ?, ?, ?)',
                    [$orderId, $l['product_id'], $l['quantite'], $l['prix_unitaire']]
                );
            }

            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, array{product_id:int, quantite:int, prix_unitaire:float}> $lines
     */
    public function updateWithLines(int $orderId, int $clientId, array $lines, float $total): void
    {
        if ($lines === []) {
            throw new RuntimeException('Une commande doit contenir au moins une ligne.');
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchRow('SELECT statut FROM orders WHERE id = ?', [$orderId]);
            if ($order === null) {
                throw new RuntimeException('Commande introuvable.');
            }
            if (!OrderStatus::isEditable((string) $order['statut'])) {
                throw new RuntimeException('Cette commande ne peut plus être modifiée.');
            }

            $updated = $this->db->runQuery(
                'UPDATE orders SET client_id = ?, total = ?
                 WHERE id = ? AND statut = ?',
                [$clientId, $total, $orderId, OrderStatus::BROUILLON]
            );
            if ($updated->rowCount() !== 1) {
                throw new RuntimeException('Cette commande ne peut plus être modifiée.');
            }

            $this->db->runQuery('DELETE FROM order_lines WHERE order_id = ?', [$orderId]);

            foreach ($lines as $l) {
                $this->db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, prix_unitaire)
                    VALUES (?, ?, ?, ?)',
                    [$orderId, $l['product_id'], $l['quantite'], $l['prix_unitaire']]
                );
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function changeStatus(int $orderId, string $newStatus): void
    {
        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchRow('SELECT statut FROM orders WHERE id = ?', [$orderId]);
            if ($order === null) {
                throw new RuntimeException('Commande introuvable.');
            }

            $current = (string) $order['statut'];
            if (!OrderStatus::canTransition($current, $newStatus)) {
                throw new RuntimeException('Transition de statut non autorisée.');
            }

            if ($current === OrderStatus::BROUILLON && $newStatus === OrderStatus::VALIDEE) {
                $lines = $this->db->fetchAll(
                    'SELECT ol.id, ol.product_id, ol.quantity AS quantite,
                            p.prix AS prix_actuel
                     FROM order_lines ol
                     LEFT JOIN products p ON p.id = ol.product_id
                     WHERE ol.order_id = ?',
                    [$orderId]
                );
                if ($lines === []) {
                    throw new RuntimeException('Une commande doit contenir au moins une ligne.');
                }

                $total = 0.0;
                foreach ($lines as $line) {
                    $lineData = $line instanceof Collection ? $line->getData() : $line;
                    if ($lineData['prix_actuel'] === null) {
                        throw new RuntimeException(
                            'Produit introuvable pour la ligne #' . $lineData['id']
                        );
                    }

                    $quantity = (int) $lineData['quantite'];
                    $productId = (int) $lineData['product_id'];
                    $price = (float) $lineData['prix_actuel'];
                    $stockUpdate = $this->db->runQuery(
                        'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                        [$quantity, $productId, $quantity]
                    );
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new RuntimeException(
                            'Stock insuffisant pour le produit #' . $productId
                        );
                    }

                    $this->db->runQuery(
                        'UPDATE order_lines SET prix_unitaire = ? WHERE id = ?',
                        [$price, (int) $lineData['id']]
                    );
                    $total += $quantity * $price;
                }

                $this->db->runQuery('UPDATE orders SET total = ? WHERE id = ?', [$total, $orderId]);
            }

            if ($current === OrderStatus::VALIDEE && $newStatus === OrderStatus::ANNULEE) {
                $lines = $this->db->fetchAll(
                    'SELECT product_id, quantity AS quantite
                     FROM order_lines WHERE order_id = ?',
                    [$orderId]
                );
                foreach ($lines as $line) {
                    $lineData = $line instanceof Collection ? $line->getData() : $line;
                    $this->db->runQuery(
                        'UPDATE products SET stock = stock + ? WHERE id = ?',
                        [(int) $lineData['quantite'], (int) $lineData['product_id']]
                    );
                }
            }

            $updated = $this->db->runQuery(
                'UPDATE orders SET statut = ? WHERE id = ? AND statut = ?',
                [$newStatus, $orderId, $current]
            );
            if ($updated->rowCount() !== 1) {
                throw new RuntimeException('La commande a été modifiée pendant cette opération.');
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}