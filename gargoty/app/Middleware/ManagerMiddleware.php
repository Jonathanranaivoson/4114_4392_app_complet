<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class ManagerMiddleware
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
        if ($this->session->get('user_role') !== 'gestionnaire') {
            $this->app->halt(403, 'Cette action est réservée au gestionnaire.');
            return false;
        }

        return true;
    }
}
