<?php
namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    private Engine $app;
    private Session $session;
    private ?string $requiredRole;

    
    public function __construct(Engine $app, Session $session, ?string $requiredRole = null)
    {
        $this->app = $app;
        $this->session = $session;
        $this->requiredRole = $requiredRole;
    }

    public function before(): bool
    {
    
        if (!$this->session->get('user_id')) {
            $this->app->redirect('/login');
            return false; 
        }

       
        if ($this->requiredRole && $this->session->get('user_role') !== $this->requiredRole) {          
            $this->app->halt(403, 'Accès non autorisé.');
            return false;
        }

        return true; 
    }
}