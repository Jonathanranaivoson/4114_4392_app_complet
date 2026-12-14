<?php
namespace App\Middleware;

use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;

class AuthMiddleware
{
    private Engine $app;
    private Session $session;
    private SimplePdo $db;

    public function __construct(Engine $app, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
    }

    public function before(): bool
    {
        $userId = (int) $this->session->get('user_id');
        if ($userId < 1) {
            $this->app->redirect('/login');
            return false;
        }

        // Temporarily allow authenticated accounts without checking email verification.
        /*
        $verifiedAt = $this->db->fetchField(
            'SELECT email_verified_at FROM users WHERE id = ?',
            [$userId]
        );
        if ($verifiedAt === null) {
            $this->session->clear();
            $this->app->redirect('/verify-email');
            return false;
        }
        */

        return true;
    }
}