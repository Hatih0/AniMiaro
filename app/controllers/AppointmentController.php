<?php

namespace app\controllers;

use app\models\AnimalModel;
use app\models\AppointmentModel;
use app\utils\ListQuery;
use flight\Engine;

class AppointmentController
{
    private Engine $app;
    private AnimalModel $animalModel;
    private AppointmentModel $appointmentModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->animalModel = new AnimalModel($app->db());
        $this->appointmentModel = new AppointmentModel($app->db());
    }

    public function clientIndex(): void
    {
        $clientId = $this->requireRole('client');
        if ($clientId === null) {
            return;
        }

        $list = ListQuery::prepare($this->appointmentModel->getForClient($clientId), $_GET);
        $this->app->render('appointments/client', [
            'appointments' => $list['rows'], 'listState' => $list['state'], 'listStatuses' => $list['statuses'], 'listCategories' => [], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
            'username' => $_SESSION['username'] ?? 'Client',
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function requestForm(): void
    {
        $clientId = $this->requireRole('client');
        if ($clientId === null) {
            return;
        }

        $this->renderRequestForm($clientId, $this->emptyValues(), null);
    }

    public function storeRequest(): void
    {
        $clientId = $this->requireRole('client');
        if ($clientId === null) {
            return;
        }

        $values = $this->getSubmittedValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderRequestForm($clientId, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $animalId = $this->positiveInteger($values['animal_id']);
        $veterinarianId = $this->positiveInteger($values['veterinarian_id']);
        $serviceId = $this->positiveInteger($values['service_id']);
        $animal = $animalId === null ? null : $this->animalModel->findForOwner($animalId, $clientId);
        $date = $this->parseFutureDate($values['appointment_date']);
        $fieldErrors = [];
        if ($animal === null) {
            $fieldErrors['animal_id'] = 'Choisissez un animal qui vous appartient.';
        }
        if ($veterinarianId === null || !$this->appointmentModel->isVeterinarian($veterinarianId)) {
            $fieldErrors['veterinarian_id'] = 'Choisissez un vétérinaire valide.';
        }
        if ($serviceId === null || !$this->appointmentModel->serviceExists($serviceId)) {
            $fieldErrors['service_id'] = 'Choisissez un service valide.';
        }
        if ($date === null) {
            $fieldErrors['appointment_date'] = 'Choisissez une date et une heure futures valides.';
        }
        if (strlen($values['motif']) > 500) {
            $fieldErrors['motif'] = 'Le motif ne peut pas dépasser 500 caractères.';
        }
        if ($fieldErrors !== []) {
            $this->renderRequestForm($clientId, $values, null, $fieldErrors);
            return;
        }

        $this->appointmentModel->createRequest(
            $clientId,
            $animalId,
            $veterinarianId,
            $serviceId,
            $date->format('Y-m-d H:i:s'),
            $values['motif'] === '' ? null : $values['motif']
        );

        $_SESSION['success_message'] = 'Votre demande de rendez-vous a été envoyée au vétérinaire.';
        $this->app->redirect('/mes-rendez-vous');
    }

    public function veterinarianIndex(): void
    {
        $veterinarianId = $this->requireRole('veterinaire');
        if ($veterinarianId === null) {
            return;
        }

        $list = ListQuery::prepare($this->appointmentModel->getForVeterinarian($veterinarianId), $_GET);
        $this->app->render('appointments/veterinarian', [
            'appointments' => $list['rows'], 'listState' => $list['state'], 'listStatuses' => $list['statuses'], 'listCategories' => [], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
            'username' => $_SESSION['username'] ?? 'Vétérinaire',
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function accept($id): void
    {
        $veterinarianId = $this->requireRole('veterinaire');
        if ($veterinarianId === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/veterinaire/rendez-vous');
            return;
        }

        $appointmentId = filter_var($id, FILTER_VALIDATE_INT);
        if ($appointmentId === false || $appointmentId < 1) {
            $_SESSION['error_message'] = 'Demande de rendez-vous invalide.';
            $this->app->redirect('/veterinaire/rendez-vous');
            return;
        }

        if (!$this->appointmentModel->acceptForVeterinarian($appointmentId, $veterinarianId)) {
            $_SESSION['error_message'] = 'Cette demande n’existe plus, ne vous est pas destinée ou a déjà été traitée.';
            $this->app->redirect('/veterinaire/rendez-vous');
            return;
        }

        $_SESSION['success_message'] = 'Le rendez-vous est maintenant planifié.';
        $this->app->redirect('/veterinaire/rendez-vous');
    }

    private function requireRole(string $role): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $userId === false || $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }

        if (($_SESSION['user_type'] ?? null) !== $role) {
            $this->app->redirect('/');
            return null;
        }

        return $userId;
    }

    private function getSubmittedValues(): array
    {
        $request = $this->app->request()->data;

        return [
            'animal_id' => $this->inputString($request->animal_id ?? ''),
            'veterinarian_id' => $this->inputString($request->veterinarian_id ?? ''),
            'service_id' => $this->inputString($request->service_id ?? ''),
            'appointment_date' => $this->inputString($request->appointment_date ?? ''),
            'motif' => $this->inputString($request->motif ?? ''),
        ];
    }

    private function inputString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function positiveInteger(string $value): ?int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0 ? $integer : null;
    }

    private function parseFutureDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $value
            || $date < new \DateTimeImmutable('+1 minute')
        ) {
            return null;
        }

        return $date;
    }

    private function emptyValues(): array
    {
        return [
            'animal_id' => '',
            'veterinarian_id' => '',
            'service_id' => '',
            'appointment_date' => '',
            'motif' => '',
        ];
    }

    private function renderRequestForm(int $clientId, array $values, ?string $error, array $fieldErrors = []): void
    {
        $this->app->render('appointments/request', [
            'animals' => $this->appointmentModel->getAnimalsForOwner($clientId),
            'veterinarians' => $this->appointmentModel->getVeterinarians(),
            'services' => $this->appointmentModel->getServices(),
            'values' => $values,
            'error' => $error,
            'fieldErrors' => $fieldErrors,
            'username' => $_SESSION['username'] ?? 'Client',
            'csrfToken' => $this->getCsrfToken(),
            'minAppointmentDateTime' => (new \DateTimeImmutable('+1 minute'))->format('Y-m-d\TH:i'),
        ]);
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
        $submittedToken = $this->app->request()->data->csrf_token ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($submittedToken)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $submittedToken);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }
}
