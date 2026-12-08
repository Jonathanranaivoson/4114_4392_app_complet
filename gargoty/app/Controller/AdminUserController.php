<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminUserController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $users = $this->db->fetchAll(
            'SELECT id, nom, email, role, created_at FROM users ORDER BY nom ASC, id ASC'
        );

        $this->app->render('admin/users/index', [
            'users' => $users,
            'roles' => ['utilisateur', 'gestionnaire', 'administrateur'],
            'currentUserId' => (int) $this->session->get('user_id'),
            'titre_page' => 'Gestion des comptes'
        ]);
    }

    public function updateRole(string $id): void
    {
        $userId = (int) $id;
        $requestedRole = trim((string) ($this->app->request()->data['role'] ?? ''));
        $allowedRoles = ['utilisateur', 'gestionnaire', 'administrateur'];

        if (!in_array($requestedRole, $allowedRoles, true)) {
            $this->session->set('flash_error', 'Le rôle demandé n’est pas valide.');
            $this->app->redirect('/admin/users');
            return;
        }

        $users = $this->db->fetchAll(
            'SELECT id, role FROM users WHERE id = ?',
            [$userId]
        );

        if ($users === []) {
            $this->app->halt(404, 'Ce compte n’existe pas.');
            return;
        }

        $currentRole = (string) $users[0]['role'];
        $currentUserId = (int) $this->session->get('user_id');

        if ($userId === $currentUserId && $requestedRole !== $currentRole) {
            $this->session->set('flash_error', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->app->redirect('/admin/users');
            return;
        }

        if ($currentRole === 'administrateur' && $requestedRole !== 'administrateur') {
            $adminIds = $this->db->fetchColumn(
                'SELECT id FROM users WHERE role = ?',
                ['administrateur']
            );

            if (count($adminIds) <= 1) {
                $this->session->set('flash_error', 'Impossible de rétrograder le dernier administrateur.');
                $this->app->redirect('/admin/users');
                return;
            }
        }

        $statement = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
        $statement->execute([$requestedRole, $userId]);

        $this->session->set('flash_success', 'Le rôle du compte a été mis à jour.');
        $this->app->redirect('/admin/users');
    }
}
