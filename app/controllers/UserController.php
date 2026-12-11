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
                $values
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

    private function renderRegistrationForm(?string $error, array $values): void
    {
        $this->app->render('auth/register', [
            'error' => $error,
            'values' => $values,
            'csp_nonce' => $this->app->get('csp_nonce'),
        ]);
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
