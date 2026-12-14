<?php

namespace app\controllers;

use app\models\AnimalModel;
use app\models\AppointmentModel;
use app\models\OrderModel;
use flight\Engine;

class AnimalController
{
    private Engine $app;
    private AnimalModel $animalModel;
    private AppointmentModel $appointmentModel;
    private OrderModel $orderModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->animalModel = new AnimalModel($app->db());
        $this->appointmentModel = new AppointmentModel($app->db());
        $this->orderModel = new OrderModel($app->db());
    }

    public function index(): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $successMessage = $_SESSION['success_message'] ?? null;
        $errorMessage = $_SESSION['error_message'] ?? null;
        unset($_SESSION['success_message'], $_SESSION['error_message']);

        $this->app->render('animals/index', [
            'animals' => $this->animalModel->getForOwner($ownerId),
            'appointments' => $this->appointmentModel->getForClient($ownerId),
            'orders' => $this->orderModel->getOrdersForClient($ownerId),
            'username' => $_SESSION['username'] ?? 'Client',
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    public function create(): void
    {
        if ($this->requireClient() === null) {
            return;
        }

        $this->renderForm(false, null, $this->emptyAnimalValues(), null);
    }

    public function store(): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $values = $this->getSubmittedValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderForm(false, null, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $error = $this->validateValues($values);
        if ($error !== null) {
            $this->renderForm(false, null, $values, $error);
            return;
        }

        $this->animalModel->createForOwner($ownerId, $this->toAnimalData($values));
        $_SESSION['success_message'] = 'Votre animal a bien été ajouté.';
        $this->app->redirect('/mes-animaux');
    }

    public function edit($id): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $animalId = (int) $id;
        $animal = $this->animalModel->findForOwner($animalId, $ownerId);
        if ($animal === null) {
            $_SESSION['error_message'] = 'Animal introuvable.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        $this->renderForm(true, $animalId, $this->animalToValues($animal), null);
    }

    public function update($id): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $animalId = (int) $id;
        $animal = $this->animalModel->findForOwner($animalId, $ownerId);
        if ($animal === null) {
            $_SESSION['error_message'] = 'Animal introuvable.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        $values = $this->getSubmittedValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderForm(true, $animalId, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $error = $this->validateValues($values);
        if ($error !== null) {
            $this->renderForm(true, $animalId, $values, $error);
            return;
        }

        $this->animalModel->updateForOwner($animalId, $ownerId, $this->toAnimalData($values));
        $_SESSION['success_message'] = 'Les informations de votre animal ont été mises à jour.';
        $this->app->redirect('/mes-animaux');
    }

    public function confirmDelete($id): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $animalId = (int) $id;
        $animal = $this->animalModel->findForOwner($animalId, $ownerId);
        if ($animal === null) {
            $_SESSION['error_message'] = 'Animal introuvable.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        $this->app->render('animals/confirm-delete', [
            'animal' => $animal,
            'hasAppointments' => $this->animalModel->hasAppointments($animalId),
            'username' => $_SESSION['username'] ?? 'Client',
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function delete($id): void
    {
        $ownerId = $this->requireClient();
        if ($ownerId === null) {
            return;
        }

        $animalId = (int) $id;
        $animal = $this->animalModel->findForOwner($animalId, $ownerId);
        if ($animal === null) {
            $_SESSION['error_message'] = 'Animal introuvable.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        if (!$this->animalModel->deleteForOwner($animalId, $ownerId)) {
            $_SESSION['error_message'] = $this->animalModel->hasAppointments($animalId)
                ? 'Cet animal a des rendez-vous associés et ne peut pas être supprimé afin de préserver son historique.'
                : 'La suppression a échoué. Veuillez réessayer.';
            $this->app->redirect('/mes-animaux');
            return;
        }

        $_SESSION['success_message'] = 'L’animal a bien été supprimé.';
        $this->app->redirect('/mes-animaux');
    }

    private function requireClient(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $userId === false || $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }

        if (($_SESSION['user_type'] ?? null) !== 'client') {
            $this->app->redirect('/');
            return null;
        }

        return $userId;
    }

    private function hasValidCsrfToken(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($submittedToken)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $submittedToken);
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function getSubmittedValues(): array
    {
        $request = $this->app->request()->data;

        return [
            'name' => $this->inputString($request->name ?? ''),
            'species' => $this->inputString($request->species ?? ''),
            'age' => $this->inputString($request->age ?? ''),
            'sexe' => $this->inputString($request->sexe ?? ''),
            'poids' => $this->inputString($request->poids ?? ''),
        ];
    }

    private function inputString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function validateValues(array $values): ?string
    {
        if ($values['name'] === '' || $values['species'] === '') {
            return 'Le nom et l’espèce sont obligatoires.';
        }

        if (strlen($values['name']) > 100 || strlen($values['species']) > 100 || strlen($values['sexe']) > 20) {
            return 'Un ou plusieurs champs dépassent la longueur autorisée.';
        }

        if ($values['age'] !== '') {
            $age = filter_var($values['age'], FILTER_VALIDATE_INT);
            if ($age === false || $age < 0) {
                return 'L’âge doit être un nombre entier positif ou nul.';
            }
        }

        if ($values['poids'] !== '' && (!is_numeric($values['poids']) || !is_finite((float) $values['poids']) || (float) $values['poids'] < 0)) {
            return 'Le poids doit être un nombre positif ou nul.';
        }

        return null;
    }

    private function toAnimalData(array $values): array
    {
        return [
            'name' => $values['name'],
            'species' => $values['species'],
            'age' => $values['age'] === '' ? null : (int) $values['age'],
            'sexe' => $values['sexe'] === '' ? null : $values['sexe'],
            'poids' => $values['poids'] === '' ? null : (float) $values['poids'],
        ];
    }

    private function emptyAnimalValues(): array
    {
        return [
            'name' => '',
            'species' => '',
            'age' => '',
            'sexe' => '',
            'poids' => '',
        ];
    }

    private function animalToValues(array $animal): array
    {
        return [
            'name' => (string) $animal['name'],
            'species' => (string) $animal['species'],
            'age' => $animal['age'] === null ? '' : (string) $animal['age'],
            'sexe' => (string) ($animal['sexe'] ?? ''),
            'poids' => $animal['poids'] === null ? '' : (string) $animal['poids'],
        ];
    }

    private function renderForm(bool $isEditing, ?int $animalId, array $values, ?string $error): void
    {
        $this->app->render('animals/form', [
            'isEditing' => $isEditing,
            'animalId' => $animalId,
            'values' => $values,
            'error' => $error,
            'username' => $_SESSION['username'] ?? 'Client',
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }
}
