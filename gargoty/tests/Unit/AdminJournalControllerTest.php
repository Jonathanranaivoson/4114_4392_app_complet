<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminJournalController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AdminJournalControllerTest extends TestCase
{
    public function testJournalAppliesActionUserAndDateFilters(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            )'
        );
        $db->exec("INSERT INTO users (id, nom) VALUES (1, 'Administrateur')");
        $db->exec(
            'CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER NULL,
                action TEXT NOT NULL,
                entity_type TEXT NULL,
                entity_id INTEGER NULL,
                details TEXT NULL,
                created_at DATETIME NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, created_at) VALUES
                (1, 'user_role_changed', 'user', 2, '2026-12-10 09:00:00'),
                (1, 'item_soft_deleted', 'products', 4, '2026-12-11 09:00:00')"
        );
        $db->exec(
            "UPDATE audit_logs SET details = '{\"old_role\":\"utilisateur\",\"new_role\":\"gestionnaire\"}'
             WHERE action = 'user_role_changed'"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'query' => new Collection([
                'action' => 'user_role_changed',
                'user_id' => '1',
                'date_from' => '2026-12-10',
                'date_to' => '2026-12-10',
                'page' => '1',
            ]),
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/journal',
                $this->callback(static function (array $data): bool {
                    return count($data['entries']) === 1
                        && $data['entries'][0]['action'] === 'user_role_changed'
                        && $data['entries'][0]['action_label'] === 'Rôle du compte modifié'
                        && $data['entries'][0]['entity_label'] === 'Compte n°2'
                        && $data['entries'][0]['details_label']
                            === 'Ancien rôle : Utilisateur · Nouveau rôle : Gestionnaire'
                        && $data['actionLabels']['user_role_changed'] === 'Rôle du compte modifié'
                        && $data['filters']['user_id'] === 1
                        && $data['totalPages'] === 1;
                })
            );

        (new AdminJournalController($app, $db))->index();
    }
}
