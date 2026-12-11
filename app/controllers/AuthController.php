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

        $error = null;

        $this->app->render('auth/login', [
            'error' => $error,
            'default_username' => '',
            'default_password' => '',
            'csp_nonce' => $this->app->get('csp_nonce')
        ]);
    }

    /**
     * Traiter la connexion
     */
    public function login(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $username = trim((string) ($this->app->request()->data->username ?? ''));
        $password = (string) ($this->app->request()->data->password ?? '');

        // Validation des entrées
        if (empty($username) || empty($password)) {
            $this->app->render('auth/login', [
                'error' => 'Veuillez remplir tous les champs.',
                'default_username' => $username,
                'default_password' => '',
                'csp_nonce' => $this->app->get('csp_nonce')
            ]);
            return;
        }

        // Sanitize input
        $username = filter_var($username, FILTER_SANITIZE_SPECIAL_CHARS);

        $user = $this->userModel->authenticate($username, $password);

        if ($user === null || !in_array($user['type'], ['admin', 'veterinaire', 'secretaire', 'client'], true)) {
            $this->app->render('auth/login', [
                'error' => 'Identifiants invalides ou accès non autorisé.',
                'default_username' => $username,
                'default_password' => '',
                'csp_nonce' => $this->app->get('csp_nonce')
            ]);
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

    /**
     * Dashboard admin (page protégée)
     */
    public function dashboard(): void
    {
        $this->requireAuth();

        // Récupérer le message de succès et le supprimer de la session
        $successMessage = $_SESSION['success_message'] ?? null;
        unset($_SESSION['success_message']);

        $this->app->render('admin/dashboard', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'success_message' => $successMessage,
            'csp_nonce' => $this->app->get('csp_nonce')
        ]);
    }

    /**
     * Vérifier si l'utilisateur est connecté
     */
    private function requireAuth(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['logged_in']) || $_SESSION['user_type'] !== 'admin') {
            $this->app->redirect('/login');
            exit;
        }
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

        return '/';
    }
}
