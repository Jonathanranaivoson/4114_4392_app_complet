<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminTrashController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminTrashControllerTest extends TestCase
{
    public function testCategoryArchiveRestoreAndPermanentDeleteAreAudited(): void
    {
        $db = $this->createTrashDatabase();
        $db->exec(
            "INSERT INTO categories (id, nom, deleted_at) VALUES
                (1, 'Boisson', NULL), (2, 'Dessert', CURRENT_TIMESTAMP)"
        );
        $db->exec(
            "INSERT INTO products (nom, categorie_id, deleted_at) VALUES
                ('Produit actif', 1, NULL),
                ('Produit déjà archivé', 1, '2026-12-10 10:00:00')"
        );
        $controller = $this->createController($db, 3);

        $controller->archiveCategory('1');
        self::assertNotNull($db->fetchField(
            'SELECT deleted_at FROM categories WHERE id = 1'
        ));
        self::assertNull($db->fetchField(
            'SELECT deleted_at FROM products WHERE nom = ?',
            ['Produit actif']
        ));
        self::assertSame(
            'item_soft_deleted',
            $db->fetchField('SELECT action FROM audit_logs WHERE entity_type = ?', ['categories'])
        );

        $controller->restore('categories', '1');
        self::assertNull($db->fetchField(
            'SELECT deleted_at FROM categories WHERE id = 1'
        ));
        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM products p
                 INNER JOIN categories c ON c.id = p.categorie_id
                 WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL'
            )
        );
        self::assertSame(
            'item_restored',
            $db->fetchField('SELECT action FROM audit_logs WHERE action = ?', ['item_restored'])
        );

        $db->exec("UPDATE categories SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1");
        $db->exec('DELETE FROM products WHERE categorie_id = 1');
        $controller->hardDelete('categories', '1');

        self::assertFalse((bool) $db->fetchField('SELECT COUNT(*) FROM categories WHERE id = 1'));
        self::assertSame(
            'item_hard_deleted',
            $db->fetchField('SELECT action FROM audit_logs WHERE action = ?', ['item_hard_deleted'])
        );
    }

    public function testCategoryCannotBePermanentlyDeletedWhileProductsReferenceIt(): void
    {
        $db = $this->createTrashDatabase();
        $db->exec("INSERT INTO categories (id, nom, deleted_at) VALUES (1, 'Boisson', CURRENT_TIMESTAMP)");
        $db->exec("INSERT INTO products (nom, categorie_id) VALUES ('Produit lié', 1)");
        $controller = $this->createController(
            $db,
            1,
            'Suppression définitive impossible : des données liées existent encore.'
        );

        $controller->hardDelete('categories', '1');

        self::assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM categories WHERE id = 1'));
        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM audit_logs'));
    }

    public function testTrashIndexSeparatesActiveAndDeletedCategories(): void
    {
        $db = $this->createTrashDatabase();
        $db->exec(
            "INSERT INTO categories (id, nom, deleted_at) VALUES
                (1, 'Boisson', NULL), (2, 'Dessert', CURRENT_TIMESTAMP)"
        );
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/Trash.twig',
                $this->callback(static function (array $data): bool {
                    return count($data['activeCategories']) === 1
                        && $data['activeCategories'][0]['nom'] === 'Boisson'
                        && count($data['categories']) === 1
                        && $data['categories'][0]['nom'] === 'Dessert';
                })
            );

        (new AdminTrashController($app, $db, $this->createAdminSession()))->index();
    }

    private function createTrashDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NULL,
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
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prix DECIMAL(10, 2) NOT NULL DEFAULT 0,
                categorie_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            'CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER NULL,
                action TEXT NOT NULL,
                entity_type TEXT NULL,
                entity_id INTEGER NULL,
                details TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $db;
    }

    private function createAdminSession(?string $expectedFlashError = null): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturnCallback(
            static fn (string $key) => $key === 'user_role' ? 'administrateur' : 10
        );
        $session->method('set')->willReturnSelf();
        if ($expectedFlashError !== null) {
            $session->expects($this->once())
                ->method('set')
                ->with('flash_error', $expectedFlashError)
                ->willReturnSelf();
        }

        return $session;
    }

    private function createController(
        SimplePdo $db,
        int $redirectCalls = 1,
        ?string $expectedFlashError = null
    ): AdminTrashController
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt'])
            ->getMock();
        $app->expects($this->exactly($redirectCalls))
            ->method('redirect')
            ->with('/admin/trash');

        $session = $this->createAdminSession($expectedFlashError);

        return new AdminTrashController($app, $db, $session);
    }
}
