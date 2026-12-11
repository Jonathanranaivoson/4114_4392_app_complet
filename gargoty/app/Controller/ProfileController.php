<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class ProfileController
{
    private Engine $app;
    private Session $session;
    private User $users;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
        $this->users = new User($db);
    }

    public function edit(): void
    {
        $this->renderProfile();
    }

    public function update(): void
    {
        $data = $this->app->request()->data->getData();
        if (!$this->hasValidCsrfToken($data)) {
            $this->session->set('flash_error', 'Le formulaire a expiré. Veuillez réessayer.');
            $this->app->redirect('/profile');
            return;
        }

        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->halt(401, 'Session utilisateur invalide.');
            return;
        }

        $nomInput = $data['nom'] ?? '';
        $emailInput = $data['email'] ?? '';
        $nom = is_string($nomInput) ? trim($nomInput) : '';
        $email = is_string($emailInput) ? trim($emailInput) : '';
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse email valide.';
        } elseif (strlen($email) > 150) {
            $errors['email'] = 'L’adresse email ne peut pas dépasser 150 caractères.';
        } elseif ($this->users->emailExistsForAnotherUser($email, $userId)) {
            $errors['email'] = 'Cette adresse email est déjà utilisée.';
        }

        if ($errors !== []) {
            $this->renderProfile($errors, ['nom' => $nom, 'email' => $email]);
            return;
        }

        try {
            $this->users->updateProfile($userId, $nom, $email);
        } catch (PDOException $exception) {
            if (!$this->users->emailExistsForAnotherUser($email, $userId)) {
                throw $exception;
            }

            $this->renderProfile(
                ['email' => 'Cette adresse email est déjà utilisée.'],
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        $this->session->set('user_nom', $nom);
        $this->session->set('flash_success', 'Votre profil a été mis à jour.');
        $this->app->redirect('/profile');
    }

    public function changePassword(): void
    {
        $data = $this->app->request()->data->getData();
        if (!$this->hasValidCsrfToken($data)) {
            $this->session->set('flash_error', 'Le formulaire a expiré. Veuillez réessayer.');
            $this->app->redirect('/profile');
            return;
        }

        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->halt(401, 'Session utilisateur invalide.');
            return;
        }

        $currentPasswordInput = $data['current_password'] ?? '';
        $newPasswordInput = $data['new_password'] ?? '';
        $confirmationInput = $data['new_password_confirmation'] ?? '';
        $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : '';
        $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
        $confirmation = is_string($confirmationInput) ? $confirmationInput : '';
        $errors = [];

        $passwordHash = $this->users->findPasswordHashById($userId);
        if ($passwordHash === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }
        if (!password_verify($currentPassword, $passwordHash)) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($newPassword) < 6) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        }
        if ($newPassword !== $confirmation) {
            $errors['new_password_confirmation'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($errors !== []) {
            $this->renderProfile($errors);
            return;
        }

        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword($userId, $newPasswordHash);
        $this->session->regenerate(true);
        $this->session->set('flash_success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profile');
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old
     */
    private function renderProfile(array $errors = [], array $old = []): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->halt(401, 'Session utilisateur invalide.');
            return;
        }

        $profile = $this->users->findProfileById($userId);
        if ($profile === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $this->app->render('profile/edit.twig', [
            'user' => $profile->getData(),
            'errors' => $errors,
            'old' => $old,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    private function currentUserId(): ?int
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) && !is_string($userId)) {
            return null;
        }

        $parsedId = filter_var($userId, FILTER_VALIDATE_INT);
        return $parsedId !== false && $parsedId > 0 ? $parsedId : null;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('profile_csrf_token');
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        $this->session->set('profile_csrf_token', $token);

        return $token;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hasValidCsrfToken(array $data): bool
    {
        $expected = $this->session->get('profile_csrf_token');
        $provided = $data['csrf_token'] ?? null;

        return is_string($expected)
            && is_string($provided)
            && hash_equals($expected, $provided);
    }
}