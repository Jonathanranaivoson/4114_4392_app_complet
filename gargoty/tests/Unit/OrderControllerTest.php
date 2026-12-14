<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Controller\DashboardController;
use App\Model\Order;
use App\Utils\OrderStatus;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
    public function testDashboardShowsEngagedOrdersTodayAndAllPendingOrders(): void
    {
        $db = $this->createOrdersDatabase();
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        foreach ([
            [$today . ' 08:00:00', OrderStatus::BROUILLON],
            [$today . ' 09:00:00', OrderStatus::VALIDEE],
            [$today . ' 10:00:00', OrderStatus::LIVREE],
            [$today . ' 11:00:00', OrderStatus::ANNULEE],
            [$yesterday . ' 12:00:00', OrderStatus::VALIDEE],
            [$yesterday . ' 13:00:00', OrderStatus::BROUILLON],
        ] as [$date, $status]) {
            $db->runQuery(
                'INSERT INTO orders (client_id, user_id, date_commande, statut, total)
                 VALUES (?, ?, ?, ?, ?)',
                [1, 1, $date, $status, 1000]
            );
        }
        $twoDaysAgo = date('Y-m-d H:i:s', strtotime('-2 days'));
        $db->runQuery(
            'INSERT INTO orders (client_id, user_id, date_commande, statut, total)
             VALUES (?, ?, ?, ?, ?)',
            [1, 1, $twoDaysAgo, OrderStatus::VALIDEE, 1000]
        );
        $validatedOrderId = (int) $db->fetchField(
            'SELECT MAX(id) FROM orders WHERE statut = ?',
            [OrderStatus::VALIDEE]
        );
        $db->runQuery(
            'INSERT INTO order_status_history
                (order_id, old_status, new_status, changed_by_user_id, changed_at)
             VALUES (?, ?, ?, ?, ?)',
            [$validatedOrderId, OrderStatus::BROUILLON, OrderStatus::VALIDEE, 1, $twoDaysAgo]
        );
        $db->runQuery(
            'INSERT INTO orders (client_id, user_id, date_commande, statut, total)
             VALUES (?, ?, ?, ?, ?)',
            [1, 1, $twoDaysAgo, OrderStatus::LIVREE, 1000]
        );
        $db->runQuery(
            'INSERT INTO products (id, nom, prix, stock, categorie_id)
             VALUES (?, ?, ?, ?, ?)',
            [2, 'Produit bientôt épuisé', 1000, 4, 1]
        );
        $db->runQuery(
            'INSERT INTO products (id, nom, prix, stock, categorie_id, deleted_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [3, 'Produit archivé', 1000, 1, 1, $twoDaysAgo]
        );

        $app = $this->createEngine([]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'dashboard.twig',
                $this->callback(
                    static fn (array $data): bool =>
                        $data['ordersInPeriod'] === 2
                        && $data['pendingOrders'] === 2
                        && $data['lowStockProducts'] === 2
                        && $data['lowStockThreshold'] === 5
                        && $data['overdueOrders'] === 1
                )
            );

        (new DashboardController($app, $this->createStaffSession(), $db))->index();
    }

    public function testOrderListCanFilterValidatedOrdersOverdueForMoreThan24Hours(): void
    {
        $db = $this->createOrdersDatabase();
        $oldDate = date('Y-m-d H:i:s', strtotime('-2 days'));
        $recentDate = date('Y-m-d H:i:s', strtotime('-12 hours'));
        $staleCreationDate = date('Y-m-d H:i:s', strtotime('-5 days'));
        foreach ([
            [$oldDate, OrderStatus::VALIDEE],
            [$recentDate, OrderStatus::VALIDEE],
            [$staleCreationDate, OrderStatus::VALIDEE],
            [$oldDate, OrderStatus::BROUILLON],
            [$oldDate, OrderStatus::LIVREE],
        ] as [$date, $status]) {
            $db->runQuery(
                'INSERT INTO orders (client_id, user_id, date_commande, statut, total)
                 VALUES (?, ?, ?, ?, ?)',
                [1, 1, $date, $status, 1000]
            );
        }
        $oldValidatedOrderId = (int) $db->fetchField(
            'SELECT id FROM orders WHERE statut = ? AND date_commande = ?',
            [OrderStatus::VALIDEE, $oldDate]
        );
        $db->runQuery(
            'INSERT INTO order_status_history
                (order_id, old_status, new_status, changed_by_user_id, changed_at)
             VALUES (?, ?, ?, ?, ?)',
            [$oldValidatedOrderId, OrderStatus::BROUILLON, OrderStatus::VALIDEE, 1, $oldDate]
        );
        $recentValidatedOrderId = (int) $db->fetchField(
            'SELECT id FROM orders WHERE statut = ? AND date_commande = ?',
            [OrderStatus::VALIDEE, $recentDate]
        );
        $db->runQuery(
            'INSERT INTO order_status_history
                (order_id, old_status, new_status, changed_by_user_id, changed_at)
             VALUES (?, ?, ?, ?, ?)',
            [$recentValidatedOrderId, OrderStatus::BROUILLON, OrderStatus::VALIDEE, 1, $recentDate]
        );
        $recentlyValidatedOrderId = (int) $db->fetchField(
            'SELECT id FROM orders WHERE statut = ? AND date_commande = ?',
            [OrderStatus::VALIDEE, $staleCreationDate]
        );
        $db->runQuery(
            'INSERT INTO order_status_history
                (order_id, old_status, new_status, changed_by_user_id, changed_at)
             VALUES (?, ?, ?, ?, ?)',
            [$recentlyValidatedOrderId, OrderStatus::BROUILLON, OrderStatus::VALIDEE, 1, $recentDate]
        );

        $app = $this->createEngine([], ['status' => Order::STATUS_OVERDUE]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'orders/index.twig',
                $this->callback(static function (array $data): bool {
                    return $data['totalPages'] === 1
                        && count($data['commandes']) === 1
                        && $data['commandes'][0]['statut'] === OrderStatus::VALIDEE;
                })
            );

        (new OrderController($app, $db, $this->createStaffSession()))->index();
    }

    public function testStoreCreatesDraftOrderLinesWithoutDecrementingStock(): void
    {
        $db = $this->createOrdersDatabase();
        $app = $this->createEngine([
            'client_id' => '1',
            'lines' => [
                ['product_id' => '1', 'quantite' => '2'],
            ],
        ]);
        $app->expects($this->once())->method('redirect')->with('/commandes/1');

        $controller = new OrderController($app, $db, $this->createStaffSession());
        $controller->store();

        $order = $db->fetchRow('SELECT id, client_id, user_id, statut, total FROM orders WHERE id = ?', [1]);
        self::assertNotNull($order);
        $orderData = $order->getData();
        $this->assertSame(1, (int) $orderData['user_id']);
        $this->assertSame(OrderStatus::BROUILLON, $orderData['statut']);
        $this->assertSame(2500.0, (float) $orderData['total']);

        $line = $db->fetchRow(
            'SELECT order_id, product_id, quantity, prix_unitaire FROM order_lines WHERE order_id = ?',
            [1]
        );
        self::assertNotNull($line);
        $lineData = $line->getData();
        $this->assertSame(2, (int) $lineData['quantity']);
        $this->assertSame(1250.0, (float) $lineData['prix_unitaire']);

        $product = $db->fetchRow('SELECT stock FROM products WHERE id = ?', [1]);
        self::assertNotNull($product);
        $this->assertSame(5, (int) $product->getData()['stock']);

        $orderModel = new Order($db);
        $details = $orderModel->findLines(1);
        $this->assertCount(1, $details);
        self::assertInstanceOf(Collection::class, $details[0]);
        $detailData = $details[0]->getData();
        $this->assertSame(2, (int) $detailData['quantite']);
        $this->assertSame(2500.0, (float) $detailData['sous_total']);
    }

    public function testValidationRejectsInsufficientStockAndKeepsDraftUnchanged(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 4, 'prix_unitaire' => 1250.0],
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
        ], 7500.0, 1);

        try {
            $orders->changeStatus($orderId, OrderStatus::VALIDEE, 1);
            self::fail('Validation should fail when stock is insufficient.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('Stock insuffisant', $e->getMessage());
        }

        $order = $db->fetchRow('SELECT statut, total FROM orders WHERE id = ?', [$orderId]);
        self::assertNotNull($order);
        $this->assertSame(OrderStatus::BROUILLON, $order->getData()['statut']);
        $this->assertSame(7500.0, (float) $order->getData()['total']);
        $this->assertSame(5, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
    }

    public function testValidationReservesStockAndUsesCurrentProductPrice(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1000.0],
        ], 2000.0, 1);
        $db->runQuery('UPDATE products SET prix = ? WHERE id = ?', [1500, 1]);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE, 1);

        $order = $db->fetchRow('SELECT statut, total FROM orders WHERE id = ?', [$orderId]);
        self::assertNotNull($order);
        $this->assertSame(OrderStatus::VALIDEE, $order->getData()['statut']);
        $this->assertSame(3000.0, (float) $order->getData()['total']);
        $this->assertSame(3, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
        $line = $db->fetchRow('SELECT prix_unitaire FROM order_lines WHERE order_id = ?', [$orderId]);
        self::assertNotNull($line);
        $this->assertSame(1500.0, (float) $line->getData()['prix_unitaire']);
    }

    public function testCancellationRestoresStockOnlyAfterValidation(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
        ], 2500.0, 1);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE, 1);
        $this->assertSame(3, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));

        $orders->changeStatus($orderId, OrderStatus::ANNULEE, 1);
        $this->assertSame(5, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
        $this->assertSame(
            OrderStatus::ANNULEE,
            $db->fetchField('SELECT statut FROM orders WHERE id = ?', [$orderId])
        );
    }

    public function testDraftCanBeUpdatedButValidatedOrderCannot(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);

        $orders->updateWithLines($orderId, 1, [
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
        ], 2500.0, 1);
        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );

        $orders->changeStatus($orderId, OrderStatus::VALIDEE, 1);
        try {
            $orders->updateWithLines($orderId, 1, [
                ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
            ], 1250.0, 1);
            self::fail('A validated order must not be editable.');
        } catch (\RuntimeException $e) {
            self::assertSame('Cette commande ne peut plus être modifiée.', $e->getMessage());
        }

        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );
    }

    public function testOnlyOwnerOrManagerCanUpdateDraftOrder(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);

        try {
            $orders->updateWithLines($orderId, 1, [
                ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
            ], 2500.0, 2);
            self::fail('A user must not update another user’s order.');
        } catch (\RuntimeException $e) {
            self::assertSame(
                'Vous ne pouvez modifier que vos propres commandes.',
                $e->getMessage()
            );
        }

        $this->assertSame(
            1,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );

        $orders->updateWithLines(
            $orderId,
            1,
            [['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0]],
            2500.0,
            2,
            true
        );
        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );
    }

    public function testEditPageIsAvailableOnlyToOwnerOrManager(): void
    {
        $db = $this->createOrdersDatabase();
        $orderId = (new Order($db))->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);

        $ownerApp = $this->createEngine([]);
        $ownerApp->expects($this->once())
            ->method('render')
            ->with('orders/edit.twig', $this->arrayHasKey('commande'));
        (new OrderController($ownerApp, $db, $this->createStaffSession()))
            ->edit((string) $orderId);

        $otherUserApp = $this->createEngine([]);
        $otherUserApp->expects($this->once())
            ->method('halt')
            ->with(403, 'Vous ne pouvez modifier que vos propres commandes.');
        $otherUserApp->expects($this->never())->method('render');
        (new OrderController($otherUserApp, $db, $this->createStaffSession(2)))
            ->edit((string) $orderId);
    }

    public function testDeliveredOrderCannotBeCancelledAndDoesNotChangeStock(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE, 1);
        $orders->changeStatus($orderId, OrderStatus::LIVREE, 1);
        try {
            $orders->changeStatus($orderId, OrderStatus::ANNULEE, 1);
            self::fail('A delivered order must not be cancellable.');
        } catch (\RuntimeException $e) {
            self::assertSame('Transition de statut non autorisée.', $e->getMessage());
        }

        $this->assertSame(
            OrderStatus::LIVREE,
            $db->fetchField('SELECT statut FROM orders WHERE id = ?', [$orderId])
        );
        $this->assertSame(4, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT COUNT(*) FROM order_status_history WHERE order_id = ?', [$orderId])
        );
    }

    public function testStatusChangesAreRecordedWithActorInChronologicalOrder(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE, 2);
        $orders->changeStatus($orderId, OrderStatus::LIVREE, 1);

        $history = $orders->findStatusHistory($orderId);
        $this->assertCount(2, $history);
        $this->assertSame(OrderStatus::BROUILLON, $history[0]['old_status']);
        $this->assertSame(OrderStatus::VALIDEE, $history[0]['new_status']);
        $this->assertSame('User 2', $history[0]['changed_by']);
        $this->assertSame(OrderStatus::VALIDEE, $history[1]['old_status']);
        $this->assertSame(OrderStatus::LIVREE, $history[1]['new_status']);
        $this->assertSame('User 1', $history[1]['changed_by']);
    }

    public function testFilteredOrderListCombinesSearchStatusDatesAndProductCategory(): void
    {
        $db = $this->createOrdersDatabase();
        $db->exec("INSERT INTO categories (id, nom) VALUES (2, 'Boisson')");
        $db->exec("INSERT INTO clients (id, nom, telephone) VALUES (2, 'Marie Randria', '0341111111')");
        $db->exec(
            "INSERT INTO products (id, nom, prix, stock, categorie_id)
             VALUES (2, 'Jus', 2000, 5, 2)"
        );

        $orders = new Order($db);
        $matchingOrderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
        ], 2500.0, 1);
        $otherOrderId = $orders->createWithLines(2, [
            ['product_id' => 2, 'quantite' => 1, 'prix_unitaire' => 2000.0],
        ], 2000.0, 2);
        $db->runQuery(
            'UPDATE orders SET date_commande = ?, statut = ? WHERE id = ?',
            ['2026-12-01 12:00:00', OrderStatus::BROUILLON, $matchingOrderId]
        );
        $db->runQuery(
            'UPDATE orders SET date_commande = ?, statut = ? WHERE id = ?',
            ['2026-12-02 12:00:00', OrderStatus::VALIDEE, $otherOrderId]
        );

        $filters = [
            'search' => 'Client',
            'status' => OrderStatus::BROUILLON,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'category_id' => 1,
            'sort' => 'date',
            'direction' => 'desc',
        ];

        $this->assertSame(1, $orders->countFiltered($filters));
        $results = $orders->findPageFiltered(10, 0, $filters);
        $this->assertCount(1, $results);
        $this->assertSame($matchingOrderId, (int) $results[0]['id']);

        $filters['search'] = '';
        $filters['status'] = '';
        $filters['date_from'] = '';
        $filters['date_to'] = '';
        $filters['category_id'] = 0;
        $filters['sort'] = 'total';
        $filters['direction'] = 'desc';
        $sortedResults = $orders->findPageFiltered(10, 0, $filters);
        $this->assertSame($matchingOrderId, (int) $sortedResults[0]['id']);
    }

    public function testOrderListKeepsFiltersInSortingAndPaginationLinks(): void
    {
        $db = $this->createOrdersDatabase();
        $orderId = (new Order($db))->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0, 1);
        $db->runQuery(
            'UPDATE orders SET date_commande = ? WHERE id = ?',
            ['2026-12-01 12:00:00', $orderId]
        );

        $query = [
            'search' => 'Client',
            'status' => OrderStatus::BROUILLON,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'category_id' => '1',
            'sort' => 'date',
            'direction' => 'desc',
            'page' => '1',
        ];
        $app = $this->createEngine([], $query);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'orders/index.twig',
                $this->callback(static function (array $data): bool {
                    if (count($data['paginationUrls']) !== 1) {
                        return false;
                    }

                    parse_str((string) parse_url($data['paginationUrls'][0]['url'], PHP_URL_QUERY), $pageQuery);
                    parse_str((string) parse_url($data['sortUrls']['total'], PHP_URL_QUERY), $sortQuery);

                    return $data['filters']['search'] === 'Client'
                        && $data['filters']['category_id'] === 1
                        && $pageQuery['search'] === 'Client'
                        && $pageQuery['status'] === OrderStatus::BROUILLON
                        && $pageQuery['date_from'] === '2026-12-01'
                        && $pageQuery['date_to'] === '2026-12-01'
                        && $pageQuery['category_id'] === '1'
                        && $sortQuery['search'] === 'Client'
                        && $sortQuery['status'] === OrderStatus::BROUILLON
                        && $sortQuery['category_id'] === '1';
                })
            );

        (new OrderController($app, $db, $this->createStaffSession()))->index();
    }

    private function createOrdersDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO users (id, nom, email, password, role)
             VALUES (1, 'User 1', 'user1@test.local', 'hash', 'utilisateur')"
        );
        $db->exec(
            "INSERT INTO users (id, nom, email, password, role)
             VALUES (2, 'User 2', 'user2@test.local', 'hash', 'utilisateur')"
        );
        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                telephone TEXT NOT NULL,
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prix DECIMAL(10, 2) NOT NULL,
                stock INTEGER NOT NULL CHECK(stock >= 0),
                categorie_id INTEGER NOT NULL REFERENCES categories(id),
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            "CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL REFERENCES clients(id),
                date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
                statut TEXT NOT NULL DEFAULT 'brouillon'
                    CHECK(statut IN ('brouillon', 'validee', 'livree', 'annulee')),
                total DECIMAL(10, 2) DEFAULT 0,
                user_id INTEGER NOT NULL REFERENCES users(id)
            )"
        );
        $db->exec(
            'CREATE TABLE order_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
                product_id INTEGER NOT NULL REFERENCES products(id),
                quantity INTEGER NOT NULL CHECK(quantity > 0),
                prix_unitaire DECIMAL(10, 2) NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE order_status_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
                old_status TEXT NOT NULL,
                new_status TEXT NOT NULL,
                changed_by_user_id INTEGER NOT NULL REFERENCES users(id),
                changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec("INSERT INTO clients (id, nom, telephone) VALUES (1, 'Client test', '0340000000')");
        $db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Plat principal')");
        $db->exec(
            "INSERT INTO products (id, nom, prix, stock, categorie_id)
             VALUES (1, 'Produit test', 1250, 5, 1)"
        );

        return $db;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $query
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(array $data, array $query = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render', 'halt'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => new Collection($data),
            'query' => new Collection($query),
        ]);

        return $app;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createStaffSession(int $userId = 1, string $role = 'utilisateur'): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($userId, $role): mixed {
            if ($key === 'user_role') {
                return $role;
            }
            if ($key === 'user_id') {
                return $userId;
            }

            return null;
        });

        return $session;
    }
}
