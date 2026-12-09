<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Client;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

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
}
