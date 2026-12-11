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
