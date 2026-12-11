<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Client;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class ClientModelTest extends TestCase
{
    public function testRestoreClearsDeletedAt(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT,
                telephone TEXT NOT NULL,
                deleted_at DATETIME DEFAULT NULL
            )'
        );
        $db->runQuery(
            'INSERT INTO clients (nom, telephone, deleted_at) VALUES (?, ?, ?)',
            ['Client supprimé', '0123456789', '2026-12-09 12:00:00']
        );

        $client = new Client($db);
        $client->find(1);
        $this->assertTrue($client->isDeleted());
        $client->restore();

        $this->assertFalse($client->isDeleted());
        $this->assertNull($db->fetchField('SELECT deleted_at FROM clients WHERE id = ?', [1]));
    }

    public function testActiveClientRowsRenderWithoutDeletedClientActions(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $db->exec(
            'CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT,
                telephone TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL
            )'
        );
        $db->exec(
            "INSERT INTO clients (id, nom, email, telephone, deleted_at) VALUES
                (1, 'Client actif', NULL, '0123456789', NULL),
                (2, 'Client archivé', NULL, '0123456789', '2026-12-09 12:00:00')"
        );

        $clients = (new Client($db))->findActivePage(5, 0);
        $session = new class {
            public function get(string $key): mixed
            {
                return ['user_id' => 1, 'user_role' => 'gestionnaire'][$key] ?? null;
            }
        };
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/../../app/views'));
        $twig->addGlobal('session', $session);
        $twig->addGlobal('csrf_token', str_repeat('a', 64));
        $html = $twig->render('clients/index.twig', [
            'clients' => $clients,
            'titre_page' => 'Liste des clients',
            'page' => 1,
            'totalPages' => 1,
        ]);

        $this->assertCount(1, $clients);
        $this->assertStringContainsString('Client actif', $html);
        $this->assertStringNotContainsString('Client archivé', $html);
        $this->assertStringContainsString('Archiver', $html);
        $this->assertStringNotContainsString('Restaurer', $html);
    }
}
