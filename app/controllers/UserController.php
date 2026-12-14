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

    public function showProfile(): void
    {
        $userId = $this->requireAuthenticatedUser();
        if ($userId === null) return;
        $profile = $this->userModel->getProfile($userId);
        if ($profile === null) { $this->app->redirect('/logout'); return; }
        $this->app->render('auth/profile', [
            'profile' => $profile,
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function updateProfile(): void
    {
        $userId = $this->requireAuthenticatedUser();
        if ($userId === null) return;
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Actualisez la page puis réessayez.';
            $this->app->redirect('/profil');
            return;
        }
        $request = $this->app->request()->data;
        // Seuls ces deux champs sont lus. Tout champ role envoyé par le client est ignoré.
        $name = is_scalar($request->nom ?? null) ? trim((string) $request->nom) : '';
        $email = is_scalar($request->email ?? null) ? trim((string) $request->email) : '';
        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $_SESSION['error_message'] = 'Saisissez un nom valide et une adresse e-mail valide.';
        } elseif ($this->userModel->emailExistsForAnotherUser($email, $userId)) {
            $_SESSION['error_message'] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        } elseif ($this->userModel->updateProfile($userId, $name, $email)) {
            $_SESSION['success_message'] = 'Votre profil a été mis à jour.';
        } else {
            $_SESSION['error_message'] = 'Aucune modification effectuée ou mise à jour impossible.';
        }
        $this->app->redirect('/profil');
    }

    public function updatePassword(): void
    {
        $userId = $this->requireAuthenticatedUser();
        if ($userId === null) return;
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Actualisez la page puis réessayez.';
            $this->app->redirect('/profil');
            return;
        }
        $request = $this->app->request()->data;
        $current = is_scalar($request->current_password ?? null) ? (string) $request->current_password : '';
        $new = is_scalar($request->new_password ?? null) ? (string) $request->new_password : '';
        $confirm = is_scalar($request->confirm_password ?? null) ? (string) $request->confirm_password : '';
        if ($current === '' || strlen($new) < 8 || $new !== $confirm) {
            $_SESSION['error_message'] = 'Vérifiez l’ancien mot de passe, saisissez un nouveau mot de passe d’au moins 8 caractères et confirmez-le.';
        } elseif (!$this->userModel->changePassword($userId, $current, $new)) {
            $_SESSION['error_message'] = 'L’ancien mot de passe est incorrect ou le changement a échoué.';
        } else {
            $_SESSION['success_message'] = 'Votre mot de passe a été changé.';
        }
        $this->app->redirect('/profil');
    }

    private function requireAuthenticatedUser(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $userId === false || $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }
        return $userId;
    }

    private function hasValidCsrfToken(): bool
    {
        $submitted = $this->app->request()->data->csrf_token ?? '';
        $session = $_SESSION['csrf_token'] ?? null;
        return is_string($submitted) && is_string($session) && hash_equals($session, $submitted);
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return (string) $_SESSION['csrf_token'];
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return is_string($message) ? $message : null;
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
