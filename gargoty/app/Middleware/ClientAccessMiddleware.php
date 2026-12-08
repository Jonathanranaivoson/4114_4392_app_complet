<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class ClientAccessMiddleware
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
        $role = $this->session->get('user_role');

        if (!in_array($role, ['utilisateur', 'gestionnaire'], true)) {
            $this->app->halt(403, 'Accès interdit à la gestion des clients.');
            return false;
        }

        return true;
    }
}
