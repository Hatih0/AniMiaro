<?php

namespace app\controllers;

use app\models\User;
use app\models\AuditLog;
use flight\Engine;

/**
 * AuthController - Gestion de l'authentification
 */
class AuthController
{
    private Engine $app;
    private User $userModel;
    private AuditLog $auditLog;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->userModel = new User($app->db());
        $this->auditLog = new AuditLog($app->db());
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
            $candidate = $this->userModel->findByUsername($username);
            $this->auditLog->record('login_failed', null, $candidate ? 'user' : null, $candidate ? (int) $candidate['id'] : null, $candidate ? 'Échec de connexion' : 'Échec de connexion pour un identifiant inconnu');
            $this->app->render('auth/login', [
                'error' => 'Identifiants invalides ou accès non autorisé.',
                'default_username' => $username,
                'default_password' => '',
                'csp_nonce' => $this->app->get('csp_nonce')
            ]);
            return;
        }

        if (!$this->userModel->isEmailVerified((int) $user['id'])) {
            $this->app->render('auth/login', ['error' => 'Veuillez vérifier votre adresse e-mail avant de vous connecter.', 'default_username' => $username, 'default_password' => '', 'csp_nonce' => $this->app->get('csp_nonce')]);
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
        $preferences = $this->userModel->getPreferences((int) $user['id']);
        $_SESSION['language'] = $preferences['language'];
        $_SESSION['success_message'] = 'Connexion réussie ! Bienvenue ' . $user['username'] . '.';

        $this->app->redirect($this->homeForRole($user['type']));
    }

    public function forgotForm(): void
    {
        $this->app->render('auth/forgot-password', ['message' => null, 'error' => null]);
    }

    public function requestReset(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $token = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->userModel->requestPasswordReset($email) : null;
        if ($token !== null) {
            $user = $this->userModel->findByEmail($email);
            $this->writeMailLog('password_reset', $email, '/reinitialiser-mot-de-passe?token=' . rawurlencode($token));
            $this->auditLog->record('password_reset_requested', null, 'user', (int) $user['id'], 'Demande de réinitialisation');
        }
        $this->app->render('auth/forgot-password', ['message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation va être envoyé.', 'error' => null]);
    }

    public function resetForm(): void
    {
        $this->app->render('auth/reset-password', ['token' => (string) ($this->app->request()->query->token ?? ''), 'error' => null, 'done' => false]);
    }

    public function resetPassword(): void
    {
        $token = (string) ($this->app->request()->data->token ?? '');
        $password = (string) ($this->app->request()->data->password ?? '');
        if (strlen($password) < 8) {
            $this->app->render('auth/reset-password', ['token' => $token, 'error' => 'Le mot de passe doit contenir au moins 8 caractères.', 'done' => false]);
            return;
        }
        $ok = $this->userModel->resetPassword($token, $password);
        if ($ok) { $this->auditLog->record('password_reset_completed', null, 'account', null, 'Mot de passe réinitialisé'); }
        $this->app->render('auth/reset-password', ['token' => '', 'error' => $ok ? null : 'Ce lien est invalide, expiré ou déjà utilisé.', 'done' => $ok]);
    }

    public function verifyEmail(): void
    {
        $ok = $this->userModel->verifyEmailToken((string) ($this->app->request()->query->token ?? ''));
        $this->app->render('auth/verify-email', ['verified' => $ok]);
    }

    public function resendVerification(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->userModel->findByEmail($email) : null;
        if ($user && empty($user['email_verified_at'])) {
            $token = $this->userModel->resendVerificationToken((int) $user['id']);
            if ($token !== null) { $this->writeMailLog('email_verification', $email, '/verifier-email?token=' . rawurlencode($token)); }
        }
        $this->app->render('auth/resend-verification', ['message' => 'Si cette adresse correspond à un compte non vérifié, un lien sera envoyé.']);
    }

    private function writeMailLog(string $kind, string $email, string $path): void
    {
        $directory = dirname(__DIR__, 2) . '/var';
        if (!is_dir($directory)) { mkdir($directory, 0700, true); }
        $url = rtrim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'), '/');
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $line = json_encode(['type' => $kind, 'email' => $email, 'link' => $scheme . $url . $path, 'created_at' => gmdate('c')], JSON_UNESCAPED_SLASHES) . PHP_EOL;
        file_put_contents($directory . '/mail.log', $line, FILE_APPEND | LOCK_EX);
        @chmod($directory . '/mail.log', 0600);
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
