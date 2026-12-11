<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Utils\AccountSecurityService;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AccountController
{
    private Engine $app;
    private Session $session;
    private SimplePdo $db;
    private AccountSecurityService $accountSecurity;
    private CsrfToken $csrfToken;

    public function __construct(
        Engine $app,
        Session $session,
        SimplePdo $db,
        AccountSecurityService $accountSecurity,
        CsrfToken $csrfToken
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->db = $db;
        $this->accountSecurity = $accountSecurity;
        $this->csrfToken = $csrfToken;
    }

    public function showForgotPassword(): void
    {
        $this->app->render('account/forgot_password');
    }

    public function requestPasswordReset(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $email = AccountSecurityService::normalizeEmail(
            (string) ($this->app->request()->data['email'] ?? '')
        );
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $this->accountSecurity->requestPasswordReset($email);
        }

        $this->app->render('account/forgot_password', [
            'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.',
            'submitted' => true,
        ]);
    }

    public function showResetPassword(string $token): void
    {
        $usable = $this->accountSecurity->isResetTokenUsable($token);
        $this->app->render('account/reset_password', [
            'token' => $token,
            'tokenUsable' => $usable,
            'error' => $usable ? null : 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.',
        ]);
    }

    public function resetPassword(string $token): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $data = $this->app->request()->data;
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['password_confirmation'] ?? '');
        if (strlen($password) < 12 || $password !== $confirmation) {
            $this->app->render('account/reset_password', [
                'token' => $token,
                'tokenUsable' => $this->accountSecurity->isResetTokenUsable($token),
                'error' => 'Le mot de passe doit contenir au moins 12 caractères et les deux saisies doivent correspondre.',
            ]);
            return;
        }

        if (!$this->accountSecurity->resetPassword($token, $password)) {
            $this->app->render('account/reset_password', [
                'token' => $token,
                'tokenUsable' => false,
                'error' => 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.',
            ]);
            return;
        }

        $this->session->set('flash_success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }

    public function showVerification(): void
    {
        $this->app->render('account/verify_email');
    }

    public function showEmailVerification(string $token): void
    {
        $usable = $this->accountSecurity->isVerificationTokenUsable($token);
        $this->app->render('account/confirm_email', [
            'token' => $token,
            'tokenUsable' => $usable,
            'error' => $usable ? null : 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.',
        ]);
    }

    public function resendVerification(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $email = AccountSecurityService::normalizeEmail(
            (string) ($this->app->request()->data['email'] ?? '')
        );
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $this->accountSecurity->resendVerification($email);
        }

        $this->app->render('account/verify_email', [
            'message' => 'Si cette adresse correspond à un compte non vérifié, un lien a été envoyé.',
            'submitted' => true,
        ]);
    }

    public function confirmEmailVerification(string $token): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $result = $this->accountSecurity->verifyEmail($token);
        if ($result === 'verified') {
            $this->session->set('flash_success', 'Votre adresse e-mail est vérifiée.');
            $this->app->redirect('/login');
            return;
        }

        $message = $result === 'unavailable'
            ? 'Cette adresse e-mail est déjà utilisée par un autre compte.'
            : 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.';
        $this->app->render('account/confirm_email', [
            'token' => $token,
            'tokenUsable' => false,
            'error' => $message,
        ]);
    }

    public function showProfile(): void
    {
        $user = new User($this->db);
        $user->find((int) $this->session->get('user_id'));
        if (!$user->isHydrated()) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $this->app->render('account/profile', [
            'user' => $user,
            'titre_page' => 'Mon profil',
        ]);
    }

    public function requestEmailChange(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page et réessayez.');
            return;
        }

        $email = AccountSecurityService::normalizeEmail(
            (string) ($this->app->request()->data['email'] ?? '')
        );
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->renderProfileMessage('Saisissez une adresse e-mail valide.', true);
            return;
        }

        $result = $this->accountSecurity->requestEmailChange(
            (int) $this->session->get('user_id'),
            $email
        );
        if ($result === 'sent') {
            $this->session->set('flash_success', 'Un lien de confirmation a été envoyé à la nouvelle adresse. Votre adresse actuelle reste inchangée jusque-là.');
            $this->app->redirect('/profile');
            return;
        }

        $messages = [
            'unchanged' => 'Cette adresse est déjà celle de votre compte.',
            'unavailable' => 'Cette adresse e-mail est déjà utilisée.',
            'limited' => 'Trop de demandes. Réessayez dans 15 minutes.',
            'account_missing' => 'Compte introuvable.',
        ];
        $this->renderProfileMessage($messages[$result] ?? 'La demande n’a pas pu être traitée.', true);
    }

    private function renderProfileMessage(string $message, bool $isError): void
    {
        $user = new User($this->db);
        $user->find((int) $this->session->get('user_id'));
        if (!$user->isHydrated()) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $this->app->render('account/profile', [
            'user' => $user,
            'titre_page' => 'Mon profil',
            ($isError ? 'error' : 'message') => $message,
        ]);
    }

    private function hasValidCsrfToken(): bool
    {
        return $this->csrfToken->isValid($this->app->request()->data['csrf_token'] ?? null);
    }
}
