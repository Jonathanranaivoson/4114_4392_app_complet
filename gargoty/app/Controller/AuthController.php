<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\User;
use App\Utils\AccountSecurityService;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    private Engine $app;
    private Session $session;
    private SimplePdo $db;
    private AccountSecurityService $accountSecurity;
    private AuditLog $auditLog;
    private CsrfToken $csrfToken;

    public function __construct(
        Engine $app,
        Session $session,
        SimplePdo $db,
        AccountSecurityService $accountSecurity,
        AuditLog $auditLog,
        CsrfToken $csrfToken
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
        $this->accountSecurity = $accountSecurity;
        $this->auditLog = $auditLog;
        $this->csrfToken = $csrfToken;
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
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $data = $this->app->request()->data;
        $email = AccountSecurityService::normalizeEmail((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $user = (new User($this->db))->findByEmail($email);

        if ($user->isHydrated() && password_verify($password, (string) $user->password)) {
            // Temporarily allow accounts to use the app without email verification.
            /*
            if ($user->email_verified_at === null) {
                $this->auditLog->record((int) $user->id, 'login_blocked_unverified', 'user', (int) $user->id);
                $this->app->render('login', [
                    'error' => 'Vérifiez votre adresse e-mail avant de vous connecter.',
                    'email' => $email,
                ]);
                return;
            }
            */

            $this->session->regenerate();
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

        $this->auditLog->record(
            $user->isHydrated() ? (int) $user->id : null,
            'login_failed',
            $user->isHydrated() ? 'user' : null,
            $user->isHydrated() ? (int) $user->id : null
        );
        $this->app->render('login', [
            'error' => 'Email ou mot de passe incorrect.',
            'email' => $email,
        ]);
    }

    public function register(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $data = $this->app->request()->data;
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = AccountSecurityService::normalizeEmail((string) ($data['email'] ?? ''));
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
        // $user->email_verified_at = null; // Restore when email verification is re-enabled.
        $user->email_verified_at = date('Y-m-d H:i:s');
        $user->save();

        // Keep the simulated verification flow here for later reactivation.
        /*
        try {
            $this->accountSecurity->sendInitialVerification((int) $user->id, $email);
        } catch (\RuntimeException $exception) {
            $this->session->set(
                'flash_error',
                'Compte créé, mais le lien local n’a pas pu être écrit : ' . $exception->getMessage()
            );
        }
        */
        $this->session->set('flash_success', 'Compte créé. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }

    public function logout(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $this->session->clear();
        $this->session->set('flash_success', 'Vous êtes déconnecté.');
        $this->app->redirect('/login');
    }

    private function hasValidCsrfToken(): bool
    {
        return $this->csrfToken->isValid($this->app->request()->data['csrf_token'] ?? null);
    }
}