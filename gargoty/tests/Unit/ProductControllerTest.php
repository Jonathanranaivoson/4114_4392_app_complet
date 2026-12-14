<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProductController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ProductControllerTest extends TestCase
{
    public function testStoreReadsCollectionDataAndPersistsProduct(): void
    {
        $db = $this->createProductsDatabase();
        $app = $this->createEngine($this->createRequest([
            'nom' => 'Produit créé',
            'description' => 'Description du produit',
            'prix' => '1200.50',
            'stock' => '8',
            'categorie_id' => '1',
        ]));
        $app->expects($this->once())->method('redirect')->with('/produits');

        $controller = new ProductController($app, $db, $this->createManagerSession());
        $controller->store();

        $product = $db->fetchRow('SELECT nom, description, prix, stock, categorie_id FROM products');
        self::assertNotNull($product);
        $data = $product->getData();
        $this->assertSame('Produit créé', $data['nom']);
        $this->assertSame('Description du produit', $data['description']);
        $this->assertSame(1200.5, (float) $data['prix']);
        $this->assertSame(8, (int) $data['stock']);
        $this->assertSame(1, (int) $data['categorie_id']);
    }

    public function testUpdateReadsCollectionDataAndPersistsChanges(): void
    {
        $db = $this->createProductsDatabase();
        $db->exec(
            "INSERT INTO products (nom, description, prix, stock, categorie_id)
             VALUES ('Ancien produit', 'Ancienne description', 1000, 3, 1)"
        );
        $app = $this->createEngine($this->createRequest([
            'nom' => 'Produit modifié',
            'description' => 'Nouvelle description',
            'prix' => '2500',
            'stock' => '5',
            'categorie_id' => '1',
        ]));
        $app->expects($this->once())->method('redirect')->with('/produits/1');

        $controller = new ProductController($app, $db, $this->createManagerSession());
        $controller->update('1');

        $product = $db->fetchRow('SELECT nom, description, prix, stock, categorie_id FROM products WHERE id = ?', [1]);
        self::assertNotNull($product);
        $data = $product->getData();
        $this->assertSame('Produit modifié', $data['nom']);
        $this->assertSame('Nouvelle description', $data['description']);
        $this->assertSame(2500.0, (float) $data['prix']);
        $this->assertSame(5, (int) $data['stock']);
        $this->assertSame(1, (int) $data['categorie_id']);
    }

    public function testIndexFiltersActiveProductsAtOrBelowLowStockThreshold(): void
    {
        $db = $this->createProductsDatabase();
        $db->exec(
            "INSERT INTO products (nom, description, prix, stock, categorie_id, deleted_at)
             VALUES
                ('Stock bas', NULL, 1000, 4, 1, NULL),
                ('Stock suffisant', NULL, 1000, 6, 1, NULL),
                ('Produit archivé', NULL, 1000, 1, 1, CURRENT_TIMESTAMP)"
        );
        $app = $this->createEngine($this->createRequest([]));
        $app->method('request')->willReturn((object) [
            'data' => new Collection([]),
            'query' => new Collection(['stock' => 'bas']),
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'products/index.twig',
                $this->callback(static function (array $data): bool {
                    return $data['lowStockOnly'] === true
                        && count($data['produits']) === 2
                        && array_column(array_map(
                            static fn ($product): array => $product->getData(),
                            $data['produits']
                        ), 'nom') === ['Produit test', 'Stock bas'];
                })
            );

        (new ProductController($app, $db, $this->createManagerSession()))->index();
    }

    private function createProductsDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                description TEXT NULL,
                prix DECIMAL(10, 2) NOT NULL,
                stock INTEGER NOT NULL,
                categorie_id INTEGER NOT NULL REFERENCES categories(id),
                deleted_at DATETIME NULL
            )'
        );
        $db->exec("INSERT INTO categories (id, nom) VALUES (1, 'Boisson')");

        return $db;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createRequest(array $data): object
    {
        return (object) [
            'data' => new Collection($data),
        ];
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Engine
     */
    private function createEngine(object $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject&Session
     */
    private function createManagerSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->with('user_role')->willReturn('gestionnaire');

        return $session;
    }
}
