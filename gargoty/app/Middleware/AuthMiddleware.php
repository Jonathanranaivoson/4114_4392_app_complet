<?php
namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(): bool
    {
        if (!$this->session->get('user_id')) {
            $this->app->redirect('/login');
            return false;
        }

        return true;
    }
}