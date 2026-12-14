<?php

namespace app\controllers;

use app\models\User;
use flight\Engine;

class UserController
{
    private User $userModel;
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->userModel = new User($app->db());
    }

    public function showRegistrationForm(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $this->renderRegistrationForm(null, [], [], $this->getCsrfToken());
    }

    public function register(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $request = $this->app->request()->data;
        $read = static fn ($value): string => is_scalar($value) ? trim((string) $value) : '';
        $values = [];
        foreach (['username', 'email', 'nom', 'prenom', 'telephone', 'adresse'] as $key) $values[$key] = $read($request->{$key} ?? '');
        $password = is_string($request->password ?? null) ? $request->password : '';
        $confirmPassword = is_string($request->confirm_password ?? null) ? $request->confirm_password : '';
        $fieldErrors = [];
        foreach (['username' => 'Nom d’utilisateur', 'email' => 'Adresse e-mail', 'nom' => 'Nom'] as $key => $label) {
            if ($values[$key] === '') $fieldErrors[$key] = $label . ' obligatoire.';
        }
        foreach (['username' => 50, 'email' => 254, 'nom' => 100, 'prenom' => 100, 'telephone' => 30, 'adresse' => 255] as $key => $max) {
            if (strlen($values[$key]) > $max) $fieldErrors[$key] = 'Maximum ' . $max . ' caractères.';
        }
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $fieldErrors['email'] = 'Saisissez une adresse e-mail valide.';
        if ($password === '') $fieldErrors['password'] = 'Mot de passe obligatoire.';
        elseif (strlen($password) < 8) $fieldErrors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        elseif (strlen($password) > 72) $fieldErrors['password'] = 'Le mot de passe ne peut pas dépasser 72 caractères.';
        if ($confirmPassword === '') $fieldErrors['confirm_password'] = 'Confirmez le mot de passe.';
        elseif ($password !== $confirmPassword) $fieldErrors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        if ($values['username'] !== '' && $this->userModel->usernameExists($values['username'])) $fieldErrors['username'] = 'Ce nom d’utilisateur est déjà utilisé.';
        if ($values['email'] !== '' && $this->userModel->emailExists($values['email'])) $fieldErrors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        if (!$this->hasValidCsrfToken($request->csrf_token ?? null)) {
            $this->renderRegistrationForm('Votre session a expiré. Actualisez le formulaire et réessayez.', $values, [], $this->getCsrfToken());
            return;
        }

        if ($fieldErrors !== []) {
            $this->renderRegistrationForm(null, $values, $fieldErrors, $this->getCsrfToken());
            return;
        }

        try {
            $userId = $this->userModel->register($values + ['password' => $password]);
            $user = $this->userModel->findById($userId);
            if ($user === null) {
                throw new \RuntimeException('Impossible de récupérer le compte créé.');
            }

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['type'];
            $_SESSION['logged_in'] = true;
            $_SESSION['success_message'] = 'Inscription réussie. Bienvenue ' . $user['username'] . ' !';

            $this->app->redirect('/mes-animaux');
        } catch (\Throwable $exception) {
            $this->renderRegistrationForm(
                'Impossible de créer le compte. Vérifiez les informations saisies et réessayez.',
                $values, [], $this->getCsrfToken()
            );
        }
    }

    private function renderRegistrationForm(?string $error, array $values, array $fieldErrors, string $csrfToken): void
    {
        $this->app->render('auth/register', [
            'error' => $error,
            'values' => $values,
            'fieldErrors' => $fieldErrors,
            'csrfToken' => $csrfToken,
            'csp_nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return (string) $_SESSION['csrf_token'];
    }

    private function hasValidCsrfToken($token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }

    private function redirectAuthenticatedUser(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['logged_in'])) {
            return false;
        }

        $destination = ($_SESSION['user_type'] ?? null) === 'client' ? '/mes-animaux' : '/';
        $this->app->redirect($destination);

        return true;
    }
}
