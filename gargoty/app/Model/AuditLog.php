<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property ?int $actor_user_id
 * @property string $action
 * @property ?string $entity_type
 * @property ?int $entity_id
 * @property ?string $details
 * @property string $created_at
 */
class AuditLog extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'audit_logs');
    }

    /**
     * @param array<string, string|int|bool> $details
     */
    public function record(
        ?int $actorUserId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = []
    ): void {
        $encodedDetails = $details === []
            ? null
            : json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->db->runQuery(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [$actorUserId, $action, $entityType, $entityId, $encodedDetails]
        );
    }

    /**
     * @param array{action:string,user_id:int,date_from:string,date_to:string} $filters
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function findPage(int $limit, int $offset, array $filters): array
    {
        [$where, $parameters] = $this->buildWhere($filters);

        return $this->db->fetchAll(
            'SELECT a.id, a.actor_user_id, u.nom AS actor_name, a.action,
                    a.entity_type, a.entity_id, a.details, a.created_at
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id' . $where . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ? OFFSET ?',
            array_merge($parameters, [$limit, $offset])
        );
    }

    /**
     * @param array{action:string,user_id:int,date_from:string,date_to:string} $filters
     */
    public function countFiltered(array $filters): int
    {
        [$where, $parameters] = $this->buildWhere($filters);

        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM audit_logs a' . $where,
            $parameters
        );
    }

    /**
     * @return array<int, string>
     */
    public function findActions(): array
    {
        return array_map(
            static fn ($row): string => (string) $row['action'],
            $this->db->fetchAll('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC')
        );
    }

    /**
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function findUsers(): array
    {
        return $this->db->fetchAll(
            'SELECT id, nom FROM users ORDER BY nom ASC, id ASC'
        );
    }

    /**
     * @param array{action:string,user_id:int,date_from:string,date_to:string} $filters
     * @return array{string, array<int, string|int>}
     */
    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $parameters = [];

        if ($filters['action'] !== '') {
            $conditions[] = 'a.action = ?';
            $parameters[] = $filters['action'];
        }
        if ($filters['user_id'] > 0) {
            $conditions[] = 'a.actor_user_id = ?';
            $parameters[] = $filters['user_id'];
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'date(a.created_at) >= ?';
            $parameters[] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'date(a.created_at) <= ?';
            $parameters[] = $filters['date_to'];
        }

        return [
            $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions),
            $parameters,
        ];
    }
}
