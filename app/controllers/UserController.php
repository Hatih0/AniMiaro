<?php

namespace app\controllers;

use app\models\User;
use app\models\AuditLog;
use flight\Engine;

class UserController
{
    private User $userModel;
    private Engine $app;
    private AuditLog $auditLog;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->userModel = new User($app->db());
        $this->auditLog = new AuditLog($app->db());
    }

    public function showRegistrationForm(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $this->renderRegistrationForm(null, []);
    }

    public function register(): void
    {
        if ($this->redirectAuthenticatedUser()) {
            return;
        }

        $request = $this->app->request()->data;
        $values = [
            'username' => trim((string) ($request->username ?? '')),
            'email' => trim((string) ($request->email ?? '')),
            'nom' => trim((string) ($request->nom ?? '')),
            'prenom' => trim((string) ($request->prenom ?? '')),
            'telephone' => trim((string) ($request->telephone ?? '')),
            'adresse' => trim((string) ($request->adresse ?? '')),
        ];
        $password = (string) ($request->password ?? '');
        $confirmPassword = (string) ($request->confirm_password ?? '');

        $error = null;
        if (in_array('', [$values['username'], $values['email'], $values['nom'], $password, $confirmPassword], true)) {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Veuillez saisir une adresse e-mail valide.';
        } elseif (strlen($values['username']) > 50 || strlen($values['nom']) > 100 || strlen($values['prenom']) > 100 || strlen($values['telephone']) > 30 || strlen($values['adresse']) > 255) {
            $error = 'Certains champs dépassent la longueur autorisée.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif ($this->userModel->usernameOrEmailExists($values['username'], $values['email'])) {
            $error = 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé.';
        }

        if ($error !== null) {
            $this->renderRegistrationForm($error, $values);
            return;
        }

        try {
            $userId = $this->userModel->register($values + ['password' => $password]);
            $token = $this->userModel->issueToken('email_verification_token', $userId, 24);
            $directory = dirname(__DIR__, 2) . '/var';
            if (!is_dir($directory)) { mkdir($directory, 0700, true); }
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            file_put_contents($directory . '/mail.log', json_encode(['type' => 'email_verification', 'email' => $values['email'], 'link' => $scheme . $host . '/verifier-email?token=' . rawurlencode($token), 'created_at' => gmdate('c')], JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
            @chmod($directory . '/mail.log', 0600);
            $_SESSION['success_message'] = 'Inscription réussie. Consultez le journal var/mail.log pour confirmer votre adresse e-mail avant de vous connecter.';
            $this->app->redirect('/login');
        } catch (\Throwable $exception) {
            $this->renderRegistrationForm(
                'Impossible de créer le compte. Vérifiez les informations saisies et réessayez.',
                $values
            );
        }
    }

    public function showProfile(): void
    {
        $userId = $this->requireLoggedInUser();
        if ($userId === null) {
            return;
        }
        $user = $this->userModel->findById($userId);
        $this->app->render('auth/profile', [
            'user' => $user,
            'preferences' => $this->userModel->getPreferences($userId),
            'csrfToken' => $this->getCsrfToken(),
            'message' => $this->takeFlash('profile_success'),
            'error' => $this->takeFlash('profile_error'),
        ]);
    }

    public function savePreferences(): void
    {
        $userId = $this->requireLoggedInUser();
        if ($userId === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['profile_error'] = 'La demande a expiré.';
            $this->app->redirect('/profil');
            return;
        }
        $language = (string) ($this->app->request()->data->language ?? 'fr');
        $notifications = (string) ($this->app->request()->data->notifications ?? '0') === '1';
        $this->userModel->savePreferences($userId, $language, $notifications);
        $_SESSION['language'] = in_array($language, ['fr', 'mg'], true) ? $language : 'fr';
        $_SESSION['profile_success'] = 'Vos préférences ont été enregistrées.';
        $this->app->redirect('/profil');
    }

    public function requestEmailChange(): void
    {
        $userId = $this->requireLoggedInUser();
        if ($userId === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['profile_error'] = 'La demande a expiré. Veuillez réessayer.';
            $this->app->redirect('/profil');
            return;
        }
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $token = $this->userModel->requestEmailChange($userId, $email);
        if ($token === null) {
            $_SESSION['profile_error'] = 'Cette adresse est invalide ou déjà utilisée.';
            $this->app->redirect('/profil');
            return;
        }
        $directory = dirname(__DIR__, 2) . '/var';
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        file_put_contents(
            $directory . '/mail.log',
            json_encode([
                'type' => 'email_change',
                'email' => $email,
                'link' => $scheme . $host . '/verifier-email?token=' . rawurlencode($token),
                'created_at' => gmdate('c'),
            ], JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        @chmod($directory . '/mail.log', 0600);
        $this->auditLog->record('email_change_requested', $userId, 'user', $userId, 'Nouvelle adresse en attente de vérification');
        $_SESSION['profile_success'] = 'Une confirmation a été envoyée à la nouvelle adresse. L’adresse actuelle reste active.';
        $this->app->redirect('/profil');
    }

    private function renderRegistrationForm(?string $error, array $values): void
    {
        $this->app->render('auth/register', [
            'error' => $error,
            'values' => $values,
            'csp_nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function requireLoggedInUser(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $userId === false || $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }
        return (int) $userId;
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function hasValidCsrfToken(): bool
    {
        $submitted = $this->app->request()->data->csrf_token ?? '';
        $session = $_SESSION['csrf_token'] ?? null;
        return is_string($submitted) && is_string($session) && hash_equals($session, $submitted);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return is_string($message) ? $message : null;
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
