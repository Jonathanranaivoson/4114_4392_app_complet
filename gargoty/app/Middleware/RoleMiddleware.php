<?php
namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    private Engine $app;
    private Session $session;
    /** @var array<string> */
    private array $allowedRoles;

    /**
     * @param array<string> $allowedRoles 
     */
    public function __construct(Engine $app, Session $session, array $allowedRoles = [])
    {
        $this->app = $app;
        $this->session = $session;
        $this->allowedRoles = $allowedRoles;
    }

    public function before(): bool
    {
     
        $userRole = $this->session->get('user_role');

        if (!$userRole) {
            $this->app->redirect('/login');
            return false;
        }

        if (!empty($this->allowedRoles) && !in_array($userRole, $this->allowedRoles, true)) {
            $this->app->halt(403, 'Accès refusé. Vous n\'avez pas les droits nécessaires pour accéder à cette page.');
            return false;
        }

        return true;
    }
}