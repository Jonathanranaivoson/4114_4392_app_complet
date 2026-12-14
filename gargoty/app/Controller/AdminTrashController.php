<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDOException;

class AdminTrashController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private AuditLog $auditLog;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->auditLog = new AuditLog($db);
    }

    private function requireAdmin(): void
    {
        if ($this->session->get('user_role') !== 'administrateur') {
            $this->app->halt(403, 'Accès non autorisé.');
        }
    }

    public function index(): void
    {
        $this->requireAdmin();

        $this->app->render('admin/Trash.twig', [
            'clients'    => $this->db->fetchAll(
                'SELECT id, nom, email, deleted_at FROM clients WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
            ),
            'products'   => $this->db->fetchAll(
                'SELECT id, nom, prix, deleted_at FROM products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
            ),
            'categories' => $this->db->fetchAll(
                'SELECT id, nom, deleted_at FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
            ),
            'activeCategories' => $this->db->fetchAll(
                'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom ASC'
            ),
        ]);
    }

    public function archiveCategory(string $id): void
    {
        $this->requireAdmin();
        $recordId = (int) $id;
        if ($recordId <= 0) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        $archived = $this->db->runQuery(
            'UPDATE categories SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL',
            [$recordId]
        )->rowCount();
        if ($archived !== 1) {
            $this->session->set('flash_error', 'Catégorie introuvable ou déjà archivée.');
            $this->app->redirect('/admin/trash');
            return;
        }

        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'item_soft_deleted',
            'categories',
            $recordId
        );
        $this->session->set('flash_success', 'Catégorie placée dans la corbeille.');
        $this->app->redirect('/admin/trash');
    }

    public function restore(string $type, string $id): void
    {
        $this->requireAdmin();
        $recordId = (int) $id;
        if ($recordId <= 0) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $table = $this->resolveTable($type);
        if ($table === null) {
            $this->app->halt(404, 'Type de corbeille inconnu.');
            return;
        }

        $restored = $this->db->runQuery(
            "UPDATE {$table} SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL",
            [$recordId]
        )->rowCount();
        if ($restored !== 1) {
            $this->session->set('flash_error', 'Élément introuvable ou déjà restauré.');
            $this->app->redirect('/admin/trash');
            return;
        }

        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'item_restored',
            $type,
            $recordId
        );
        $this->session->set('flash_success', 'Élément restauré.');
        $this->app->redirect('/admin/trash');
    }

    public function hardDelete(string $type, string $id): void
    {
        $this->requireAdmin();
        $recordId = (int) $id;
        if ($recordId <= 0) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $table = $this->resolveTable($type);
        if ($table === null) {
            $this->app->halt(404, 'Type de corbeille inconnu.');
            return;
        }

        if ($type === 'categories' && (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM products WHERE categorie_id = ?',
            [$recordId]
        ) > 0) {
            $this->session->set(
                'flash_error',
                'Suppression définitive impossible : des données liées existent encore.'
            );
            $this->app->redirect('/admin/trash');
            return;
        }

        try {
            $deleted = $this->db->runQuery(
                "DELETE FROM {$table} WHERE id = ? AND deleted_at IS NOT NULL",
                [$recordId]
            )->rowCount();
        } catch (PDOException $exception) {
            $this->session->set(
                'flash_error',
                'Suppression définitive impossible : des données liées existent encore.'
            );
            $this->app->redirect('/admin/trash');
            return;
        }

        if ($deleted !== 1) {
            $this->session->set('flash_error', 'Élément introuvable ou déjà supprimé.');
            $this->app->redirect('/admin/trash');
            return;
        }

        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'item_hard_deleted',
            $type,
            $recordId
        );
        $this->session->set('flash_success', 'Élément supprimé définitivement.');
        $this->app->redirect('/admin/trash');
    }

    private function resolveTable(string $type): ?string
    {
        $tables = [
            'clients' => 'clients',
            'products' => 'products',
            'categories' => 'categories',
        ];

        return $tables[$type] ?? null;
    }
}