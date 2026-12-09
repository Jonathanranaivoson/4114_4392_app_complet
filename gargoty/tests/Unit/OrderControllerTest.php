<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Model\Order;
use App\Utils\OrderStatus;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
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

        $order = $db->fetchRow('SELECT id, client_id, statut, total FROM orders WHERE id = ?', [1]);
        self::assertNotNull($order);
        $orderData = $order->getData();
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
        ], 7500.0);

        try {
            $orders->changeStatus($orderId, OrderStatus::VALIDEE);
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
        ], 2000.0);
        $db->runQuery('UPDATE products SET prix = ? WHERE id = ?', [1500, 1]);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE);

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
        ], 2500.0);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE);
        $this->assertSame(3, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));

        $orders->changeStatus($orderId, OrderStatus::ANNULEE);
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
        ], 1250.0);

        $orders->updateWithLines($orderId, 1, [
            ['product_id' => 1, 'quantite' => 2, 'prix_unitaire' => 1250.0],
        ], 2500.0);
        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );

        $orders->changeStatus($orderId, OrderStatus::VALIDEE);
        try {
            $orders->updateWithLines($orderId, 1, [
                ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
            ], 1250.0);
            self::fail('A validated order must not be editable.');
        } catch (\RuntimeException $e) {
            self::assertSame('Cette commande ne peut plus être modifiée.', $e->getMessage());
        }

        $this->assertSame(
            2,
            (int) $db->fetchField('SELECT quantity FROM order_lines WHERE order_id = ?', [$orderId])
        );
    }

    public function testDeliveredOrderCannotBeCancelledAndDoesNotChangeStock(): void
    {
        $db = $this->createOrdersDatabase();
        $orders = new Order($db);
        $orderId = $orders->createWithLines(1, [
            ['product_id' => 1, 'quantite' => 1, 'prix_unitaire' => 1250.0],
        ], 1250.0);

        $orders->changeStatus($orderId, OrderStatus::VALIDEE);
        $orders->changeStatus($orderId, OrderStatus::LIVREE);
        try {
            $orders->changeStatus($orderId, OrderStatus::ANNULEE);
            self::fail('A delivered order must not be cancellable.');
        } catch (\RuntimeException $e) {
            self::assertSame('Transition de statut non autorisée.', $e->getMessage());
        }

        $this->assertSame(
            OrderStatus::LIVREE,
            $db->fetchField('SELECT statut FROM orders WHERE id = ?', [$orderId])
        );
        $this->assertSame(4, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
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
        ], 2500.0);
        $otherOrderId = $orders->createWithLines(2, [
            ['product_id' => 2, 'quantite' => 1, 'prix_unitaire' => 2000.0],
        ], 2000.0);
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
        ], 1250.0);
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
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                telephone TEXT NOT NULL,
                deleted_at DATETIME DEFAULT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prix DECIMAL(10, 2) NOT NULL,
                stock INTEGER NOT NULL CHECK(stock >= 0),
                categorie_id INTEGER NOT NULL REFERENCES categories(id)
            )'
        );
        $db->exec(
            "CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL REFERENCES clients(id),
                date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
                statut TEXT NOT NULL DEFAULT 'brouillon'
                    CHECK(statut IN ('brouillon', 'validee', 'livree', 'annulee')),
                total DECIMAL(10, 2) DEFAULT 0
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
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(array $data, array $query = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render'])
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
    private function createStaffSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->with('user_role')->willReturn('utilisateur');

        return $session;
    }
}
