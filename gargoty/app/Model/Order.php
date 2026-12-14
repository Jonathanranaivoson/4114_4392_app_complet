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
 * @property int|null $user_id
 * @property string $date_commande
 * @property string $statut
 * @property float $total
 */
class Order extends ActiveRecord
{
    public const STATUS_OVERDUE = 'en_retard';

    private const SORT_COLUMNS = [
        'id' => 'o.id',
        'date' => 'o.date_commande',
        'client' => 'c.nom',
        'status' => 'o.statut',
        'total' => 'o.total',
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'orders');
    }

    public function countWithClient(string $search = ''): int
    {
        $filters = self::defaultListFilters();
        $filters['search'] = $search;

        return $this->countFiltered($filters);
    }

    public function countEngagedOnDate(string $date): int
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new RuntimeException('La date fournie est invalide.');
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if (!checkdate($month, $day, $year)) {
            throw new RuntimeException('La date fournie est invalide.');
        }

        return (int) $this->db->fetchField(
            "SELECT COUNT(*)
             FROM orders
             WHERE date(date_commande, 'localtime') = ?
               AND statut IN (?, ?)",
            [$date, OrderStatus::VALIDEE, OrderStatus::LIVREE]
        );
    }

    public function countPending(): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM orders WHERE statut = ?',
            [OrderStatus::BROUILLON]
        );
    }

    public function countOverdueValidated(): int
    {
        $filters = self::defaultListFilters();
        $filters['status'] = self::STATUS_OVERDUE;

        return $this->countFiltered($filters);
    }

    /**
     * @param array{
     *     search:string,
     *     status:string,
     *     date_from:string,
     *     date_to:string,
     *     category_id:int,
     *     sort:string,
     *     direction:string
     * } $filters
     */
    public function countFiltered(array $filters): int
    {
        [$where, $params] = $this->buildListWhere($filters);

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
        $filters = self::defaultListFilters();
        $filters['search'] = $search;

        return $this->findPageFiltered($limit, $offset, $filters);
    }

    /**
     * @param array{
     *     search:string,
     *     status:string,
     *     date_from:string,
     *     date_to:string,
     *     category_id:int,
     *     sort:string,
     *     direction:string
     * } $filters
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findPageFiltered(int $limit, int $offset, array $filters): array
    {
        [$where, $params] = $this->buildListWhere($filters);
        $sortColumn = self::SORT_COLUMNS[$filters['sort']] ?? self::SORT_COLUMNS['date'];
        $direction = strtolower($filters['direction']) === 'asc' ? 'ASC' : 'DESC';

        return $this->db->fetchAll(
            'SELECT o.id, o.user_id, o.date_commande, o.statut, o.total, c.nom AS client_nom
             FROM orders o
             INNER JOIN clients c ON c.id = o.client_id' . $where . '
             ORDER BY ' . $sortColumn . ' ' . $direction . ', o.id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );
    }

    /**
     * @param array{
     *     search:string,
     *     status:string,
     *     date_from:string,
     *     date_to:string,
     *     category_id:int,
     *     sort:string,
     *     direction:string
     * } $filters
     * @return array{string, array<int, string|int>}
     */
    private function buildListWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['search'] !== '') {
            $conditions[] = 'c.nom LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
       
        if ($filters['status'] !== '') {
            if ($filters['status'] === 'engages') {
                $conditions[] = 'o.statut IN (?, ?)';
                $params[] = OrderStatus::VALIDEE;
                $params[] = OrderStatus::LIVREE;
            } elseif ($filters['status'] === self::STATUS_OVERDUE) {
                $conditions[] = "o.statut = ? AND datetime(COALESCE(
                                     (SELECT MAX(h.changed_at)
                                      FROM order_status_history h
                                      WHERE h.order_id = o.id AND h.new_status = ?),
                                     o.date_commande
                                 ), 'localtime')
                                 < datetime('now', 'localtime', ?)";
                $params[] = OrderStatus::VALIDEE;
                $params[] = OrderStatus::VALIDEE;
                $params[] = '-1 day';
            } else {
                $conditions[] = 'o.statut = ?';
                $params[] = $filters['status'];
            }
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = "date(o.date_commande, 'localtime') >= ?";
            $params[] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = "date(o.date_commande, 'localtime') <= ?";
            $params[] = $filters['date_to'];
        }

        if ($filters['category_id'] > 0) {
            $conditions[] = 'EXISTS (
                SELECT 1
                FROM order_lines ol
                INNER JOIN products p ON p.id = ol.product_id
                WHERE ol.order_id = o.id AND p.categorie_id = ?
            )';
            $params[] = $filters['category_id'];
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        return [$where, $params];
    }

    /**
     * @return array{
     *     search:string,
     *     status:string,
     *     date_from:string,
     *     date_to:string,
     *     category_id:int,
     *     sort:string,
     *     direction:string
     * }
     */
    private static function defaultListFilters(): array
    {
        return [
            'search' => '',
            'status' => '',
            'date_from' => '',
            'date_to' => '',
            'category_id' => 0,
            'sort' => 'date',
            'direction' => 'desc',
        ];
    }

  
    public function findWithClient(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT o.id, o.user_id, o.date_commande, o.statut, o.total,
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
     * @return array<int, Collection|array<string, mixed>>
     */
    public function findStatusHistory(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT h.old_status, h.new_status, h.changed_at, u.nom AS changed_by
             FROM order_status_history h
             INNER JOIN users u ON u.id = h.changed_by_user_id
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC, h.id ASC',
            [$orderId]
        );
    }

    /**
     *
     * @param array<int, array{product_id:int, quantite:int, prix_unitaire:float}> $lines
     * @return int l'ID de la commande créée
     */
    public function createWithLines(int $clientId, array $lines, float $total, int $userId): int
    {
        if ($lines === []) {
            throw new RuntimeException('Une commande doit contenir au moins une ligne.');
        }
        if ($userId < 1) {
            throw new RuntimeException('Le propriétaire de la commande est invalide.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO orders (client_id, user_id, statut, total) VALUES (?, ?, ?, ?)',
                [$clientId, $userId, OrderStatus::BROUILLON, $total]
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
    public function updateWithLines(
        int $orderId,
        int $clientId,
        array $lines,
        float $total,
        int $actorId,
        bool $isManager = false
    ): void {
        if ($lines === []) {
            throw new RuntimeException('Une commande doit contenir au moins une ligne.');
        }
        if ($actorId < 1) {
            throw new RuntimeException('L’utilisateur connecté est invalide.');
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchRow(
                'SELECT statut, user_id FROM orders WHERE id = ?',
                [$orderId]
            );
            if ($order === null) {
                throw new RuntimeException('Commande introuvable.');
            }
            if (!OrderStatus::isEditable((string) $order['statut'])) {
                throw new RuntimeException('Cette commande ne peut plus être modifiée.');
            }
            if (!$isManager && (int) $order['user_id'] !== $actorId) {
                throw new RuntimeException('Vous ne pouvez modifier que vos propres commandes.');
            }

            $where = 'id = ? AND statut = ?';
            $params = [$clientId, $total, $orderId, OrderStatus::BROUILLON];
            if (!$isManager) {
                $where .= ' AND user_id = ?';
                $params[] = $actorId;
            }
            $updated = $this->db->runQuery(
                'UPDATE orders SET client_id = ?, total = ? WHERE ' . $where,
                $params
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

    public function changeStatus(int $orderId, string $newStatus, int $changedByUserId): void
    {
        if ($changedByUserId < 1) {
            throw new RuntimeException('Utilisateur de la transition invalide.');
        }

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

            $this->db->runQuery(
                'INSERT INTO order_status_history
                    (order_id, old_status, new_status, changed_by_user_id)
                 VALUES (?, ?, ?, ?)',
                [$orderId, $current, $newStatus, $changedByUserId]
            );

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

     
    public function countEngagedBetween(string $start, string $end): int
    {
        $this->assertValidPeriod($start, $end);

        return (int) $this->db->fetchField(
            "SELECT COUNT(*)
            FROM orders
            WHERE date(date_commande, 'localtime') BETWEEN ? AND ?
            AND statut IN (?, ?)",
            [$start, $end, OrderStatus::VALIDEE, OrderStatus::LIVREE]
        );
    }

    public function sumRevenueBetween(string $start, string $end): float
    {
        $this->assertValidPeriod($start, $end);

        return (float) $this->db->fetchField(
            "SELECT COALESCE(SUM(total), 0)
            FROM orders
            WHERE date(date_commande, 'localtime') BETWEEN ? AND ?
            AND statut IN (?, ?)",
            [$start, $end, OrderStatus::VALIDEE, OrderStatus::LIVREE]
        );
    }

    private function assertValidPeriod(string $start, string $end): void
    {
        foreach ([$start, $end] as $d) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) !== 1) {
                throw new RuntimeException('Date invalide : ' . $d);
            }
            [$y, $m, $day] = array_map('intval', explode('-', $d));
            if (!checkdate($m, $day, $y)) {
                throw new RuntimeException('Date invalide : ' . $d);
            }
        }
        if ($start > $end) {
            throw new RuntimeException('La date de début doit être antérieure ou égale à la date de fin.');
        }
    }
       

            /**
         * Retourne [['jour' => '2026-12-01', 'commandes' => 3, 'ca' => 15000.0], ...]
         * avec tous les jours de la période, y compris ceux à 0.
         *
         * @return array<int, array{jour:string, commandes:int, ca:float}>
         */
        public function dailyEvolutionBetween(string $start, string $end): array
        {
            $this->assertValidPeriod($start, $end);

            $rows = $this->db->fetchAll(
                "SELECT date(date_commande, 'localtime') AS jour,
                        COUNT(*) AS commandes,
                        COALESCE(SUM(total), 0) AS ca
                FROM orders
                WHERE date(date_commande, 'localtime') BETWEEN ? AND ?
                AND statut IN (?, ?)
                GROUP BY jour
                ORDER BY jour ASC",
                [$start, $end, OrderStatus::VALIDEE, OrderStatus::LIVREE]
            );

            $byDay = [];
            foreach ($rows as $r) {
                $data = $r instanceof Collection ? $r->getData() : $r;
                $byDay[(string) $data['jour']] = [
                    'commandes' => (int) $data['commandes'],
                    'ca'        => (float) $data['ca'],
                ];
            }

            // Compléter les jours manquants avec 0
            $result = [];
            $cursor = new \DateTimeImmutable($start);
            $last   = new \DateTimeImmutable($end);
            while ($cursor <= $last) {
                $d = $cursor->format('Y-m-d');
                $result[] = [
                    'jour'      => $d,
                    'commandes' => $byDay[$d]['commandes'] ?? 0,
                    'ca'        => $byDay[$d]['ca'] ?? 0.0,
                ];
                $cursor = $cursor->modify('+1 day');
            }
            return $result;
        }

        /**
         * @param array{
         *     search:string,
         *     status:string,
         *     date_from:string,
         *     date_to:string,
         *     category_id:int,
         *     sort:string,
         *     direction:string
         * } $filters
         */
        public function sumFiltered(array $filters): float
        {
            [$where, $params] = $this->buildListWhere($filters);

            return (float) $this->db->fetchField(
                'SELECT COALESCE(SUM(o.total), 0)
                FROM orders o
                INNER JOIN clients c ON c.id = o.client_id' . $where,
                $params
            );
        }

}