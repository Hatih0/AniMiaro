<?php

namespace app\controllers;

use app\models\User;
use flight\Engine;

/**
 * AuthController - Gestion de l'authentification
 */
class AuthController
{
    private Engine $app;
    private User $userModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->userModel = new User($app->db());
    }
    /**
     * Afficher le formulaire de login
     */
    public function showLoginForm(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $this->renderLoginForm([], '');
    }

    /**
     * Traiter la connexion
     */
    public function login(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $request = $this->app->request()->data;
        $username = is_scalar($request->username ?? null) ? trim((string) $request->username) : '';
        $password = is_string($request->password ?? null) ? $request->password : '';

        // Validation des entrées
        $fieldErrors = [];
        if ($username === '') $fieldErrors['username'] = 'Saisissez votre nom d’utilisateur.';
        elseif (strlen($username) > 50) $fieldErrors['username'] = 'Le nom d’utilisateur ne peut pas dépasser 50 caractères.';
        if ($password === '') $fieldErrors['password'] = 'Saisissez votre mot de passe.';
        elseif (strlen($password) > 72) $fieldErrors['password'] = 'Le mot de passe ne peut pas dépasser 72 caractères.';
        if (!$this->hasValidCsrfToken($request->csrf_token ?? null)) {
            $this->renderLoginForm([], $username, 'Votre session a expiré. Actualisez le formulaire et réessayez.');
            return;
        }
        if ($fieldErrors !== []) {
            $this->renderLoginForm($fieldErrors, $username);
            return;
        }

        // Sanitize input
        $user = $this->userModel->authenticate($username, $password);

        if ($user === null || !in_array($user['type'], ['admin', 'veterinaire', 'secretaire', 'client'], true)) {
            $this->renderLoginForm(['password' => 'Nom d’utilisateur ou mot de passe invalide, ou compte non autorisé.'], $username);
            return;
        }

        // Démarrer la session et stocker l'utilisateur
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Régénérer l'ID de session pour éviter la fixation de session
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['type'];
        $_SESSION['logged_in'] = true;
        $_SESSION['success_message'] = 'Connexion réussie ! Bienvenue ' . $user['username'] . '.';

        $this->app->redirect($this->homeForRole($user['type']));
    }

    private function renderLoginForm(array $fieldErrors, string $username, ?string $error = null): void
    {
        $this->app->render('auth/login', [
            'fieldErrors' => $fieldErrors,
            'error' => $error,
            'default_username' => $username,
            'csrfToken' => $this->getCsrfToken(),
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

    /**
     * Déconnexion
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Détruire toutes les données de session
        $_SESSION = [];

        // Détruire le cookie de session
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Détruire la session
        session_destroy();

        $this->app->redirect('/');
    }

    private function redirectAuthenticatedUser(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['logged_in'])) {
            return false;
        }

        $this->app->redirect($this->homeForRole($_SESSION['user_type'] ?? ''));

        return true;
    }

    private function homeForRole(string $role): string
    {
        if ($role === 'client') {
            return '/mes-animaux';
        }
        if ($role === 'veterinaire') {
            return '/veterinaire/rendez-vous';
        }
        if ($role === 'admin') {
            return '/admin';
        }
        if ($role === 'secretaire') {
            return '/secretaire/factures';
        }

        return '/';
    }
}
