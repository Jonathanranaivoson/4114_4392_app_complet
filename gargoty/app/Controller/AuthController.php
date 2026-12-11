<?php
namespace App\Controller;

use App\Model\User;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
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

    public function showLogin(): void
    {
        $this->app->render('login');
    }

    public function showRegister(): void
    {
        $this->app->render('register');
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $user = (new User($this->db))->findByEmail($email);

        if ($user->isHydrated() && password_verify($password, (string) $user->password)) {
            $this->session->set('user_id', $user->id);
            $this->session->set('user_role', $user->role);
            $this->session->set('user_nom', $user->nom);
            $this->session->set('flash_success', 'Connexion réussie.');

            if ($user->role === 'administrateur') {
                $this->app->redirect('/admin/dashboard');
            } elseif (in_array($user->role, ['utilisateur', 'gestionnaire'], true)) {
                $this->app->redirect('/dashboard');
            } else {
                $this->session->clear();
                $this->app->render('login', [
                    'error' => 'Le rôle de ce compte n’est pas reconnu.',
                ]);
            }
            return;
        }

        $this->app->render('login', [
            'error' => 'Email ou mot de passe incorrect.',
        ]);
    }

    public function register(): void
    {
        $data = $this->app->request()->data;
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($nom === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 6) {
            $this->app->render('register', ['error' => 'Vérifiez les champs. Le mot de passe doit contenir au moins 6 caractères.']);
            return;
        }

        $existingUser = (new User($this->db))->findByEmail($email);

        if ($existingUser->isHydrated()) {
            $this->app->render('register', ['error' => 'Cet email est déjà utilisé.']);
            return;
        }

        $user = new User($this->db);
        $user->nom = $nom;
        $user->email = $email;
        $user->password = password_hash($password, PASSWORD_DEFAULT);
        $user->role = 'utilisateur';
        $user->save();

        $this->session->set('flash_success', 'Votre compte a été créé. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->session->set('flash_success', 'Vous êtes déconnecté.');
        $this->app->redirect('/login');
    }
}