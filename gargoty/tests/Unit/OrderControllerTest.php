<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Model\Order;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
    public function testStoreCreatesOrderLinesAndDecrementsStock(): void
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

        $order = $db->fetchRow('SELECT id, client_id, total FROM orders WHERE id = ?', [1]);
        self::assertNotNull($order);
        $this->assertSame(2500.0, (float) $order->getData()['total']);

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
        $this->assertSame(3, (int) $product->getData()['stock']);

        $orderModel = new Order($db);
        $details = $orderModel->findLines(1);
        $this->assertCount(1, $details);
        self::assertInstanceOf(Collection::class, $details[0]);
        $detailData = $details[0]->getData();
        $this->assertSame(2, (int) $detailData['quantite']);
        $this->assertSame(2500.0, (float) $detailData['sous_total']);
    }

    public function testStoreRejectsDuplicateLinesThatExceedAvailableStock(): void
    {
        $db = $this->createOrdersDatabase();
        $app = $this->createEngine([
            'client_id' => '1',
            'lines' => [
                ['product_id' => '1', 'quantite' => '2'],
                ['product_id' => '1', 'quantite' => '4'],
            ],
        ]);
        $app->expects($this->once())->method('render')->with(
            'orders/create.twig',
            $this->callback(static function (array $data): bool {
                return isset($data['errors']['lines.0.quantite'], $data['errors']['lines.1.quantite']);
            })
        );

        $controller = new OrderController($app, $db, $this->createStaffSession());
        $controller->store();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        $this->assertSame(5, (int) $db->fetchField('SELECT stock FROM products WHERE id = ?', [1]));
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
                telephone TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prix DECIMAL(10, 2) NOT NULL,
                stock INTEGER NOT NULL CHECK(stock >= 0)
            )'
        );
        $db->exec(
            "CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL REFERENCES clients(id),
                date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
                statut TEXT DEFAULT 'En attente',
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
        $db->exec("INSERT INTO products (id, nom, prix, stock) VALUES (1, 'Produit test', 1250, 5)");

        return $db;
    }

    /**
     * @param array<string, mixed> $data
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => new Collection($data),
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
