<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AdminMiddleware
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

        if ($this->session->get('user_role') !== 'administrateur') {
            $this->app->halt(403, 'Cette page est réservée à l’administrateur.');
            return false;
        }

        return true;
    }
}
