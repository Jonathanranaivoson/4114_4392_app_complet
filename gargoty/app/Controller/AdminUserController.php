<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Model\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminUserController
{
    private Engine $app;
    private Session $session;
    private User $users;
    private AuditLog $auditLog;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
        $this->users = new User($db);
        $this->auditLog = new AuditLog($db);
    }

    public function index(): void
    {
        $this->app->render('admin/users/index', [
            'users' => $this->users->findAllForAdmin(),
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

        $user = $this->users->findRoleById($userId);
        if ($user === null) {
            $this->app->halt(404, 'Ce compte n’existe pas.');
            return;
        }

        $currentRole = (string) $user['role'];
        $currentUserId = (int) $this->session->get('user_id');

        if ($userId === $currentUserId && $requestedRole !== $currentRole) {
            $this->session->set('flash_error', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->app->redirect('/admin/users');
            return;
        }

        if ($currentRole === 'administrateur' && $requestedRole !== 'administrateur') {
            if ($this->users->countAdmins() <= 1) {
                $this->session->set('flash_error', 'Impossible de rétrograder le dernier administrateur.');
                $this->app->redirect('/admin/users');
                return;
            }
        }

        $this->users->updateRole($userId, $requestedRole);
        $this->auditLog->record(
            (int) $this->session->get('user_id'),
            'user_role_changed',
            'user',
            $userId,
            ['old_role' => $currentRole, 'new_role' => $requestedRole]
        );

        $this->session->set('flash_success', 'Le rôle du compte a été mis à jour.');
        $this->app->redirect('/admin/users');
    }

    public function dashboard(): void
    {
        $this->app->render('admin/dashboard/dashboard.twig', [
            'totalUsers' => $this->users->countAll(),
            'byRole'     => $this->users->countByRole(),
            'recent'     => $this->users->findRecent(),
            'adminCount' => $this->users->countAdmins(),
        ]);
    }
}
