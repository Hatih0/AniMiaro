<?php

namespace app\controllers;

use app\models\AdminModel;
use app\models\InvoiceModel;
use app\models\ServiceModel;
use app\utils\ListQuery;
use flight\Engine;

class AdminController
{
    private Engine $app;
    private AdminModel $adminModel;
    private InvoiceModel $invoiceModel;
    private ServiceModel $serviceModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->adminModel = new AdminModel($app->db());
        $this->invoiceModel = new InvoiceModel($app->db());
        $this->serviceModel = new ServiceModel();
    }

    public function dashboard(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/dashboard', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'counts' => [
                'clients' => $this->adminModel->countUsersByRole('client'),
                'veterinarians' => $this->adminModel->countUsersByRole('veterinaire'),
                'secretaries' => $this->adminModel->countUsersByRole('secretaire'),
                'trainees' => $this->adminModel->countUsersByRole('stagiaire'),
                'appointments' => $this->adminModel->countAppointments(),
                'services' => $this->adminModel->countServices(),
            ],
            'financials' => $this->invoiceModel->getFinancialSummary(),
            'successMessage' => $this->takeFlash('success_message'),
        ]);
    }

    public function clients(): void
    {
        $this->renderPeople('client', 'Liste des clients', 'clients', '/admin/clients');
    }

    public function veterinarians(): void
    {
        $this->renderPeople('veterinaire', 'Liste des vétérinaires', 'veterinaires');
    }

    public function secretaries(): void
    {
        $this->renderPeople('secretaire', 'Liste des secrétaires', 'secretaires', '/admin/secretaires');
    }

    public function trainees(): void
    {
        $this->renderPeople('stagiaire', 'Liste des stagiaires', 'stagiaires', '/admin/stagiaires');
    }

    public function appointments(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $list = ListQuery::prepare($this->adminModel->getAllAppointments(), $_GET, ['service_name']);
        $this->app->render('admin/appointments', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'appointments' => $list['rows'], 'listState' => $list['state'], 'listStatuses' => $list['statuses'], 'listCategories' => $list['categories'], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
        ]);
    }

    public function services(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/services', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'services' => ($list = ListQuery::prepare($this->serviceModel->getAllServices(), $_GET, ['is_published']))['rows'],
            'listState' => $list['state'], 'listStatuses' => $list['statuses'], 'listCategories' => [], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function createService(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderServiceForm(false, null, $this->emptyServiceValues(), null);
    }

    public function storeService(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $values = $this->getSubmittedServiceValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderServiceForm(false, null, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $fieldErrors = $this->validateServiceValues($values);
        if ($fieldErrors !== []) {
            $this->renderServiceForm(false, null, $values, null, $fieldErrors);
            return;
        }

        $upload = $this->inspectServiceImageUpload();
        if ($upload['error'] !== null) {
            $this->renderServiceForm(false, null, $values, null, ['service_image' => $upload['error']]);
            return;
        }

        $imagePath = $upload['file'] === null ? null : $this->storeServiceImage($upload['file']);
        $serviceData = $this->toServiceData($values);
        $serviceData['image_path'] = $imagePath;
        try {
            $this->serviceModel->createService($serviceData);
        } catch (\Throwable $exception) {
            $this->removeServiceImage($imagePath);
            throw $exception;
        }

        $_SESSION['success_message'] = 'Le service a été ajouté.';
        $this->app->redirect('/admin/services');
    }

    public function editService($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $serviceId = (int) $id;
        $service = $this->serviceModel->getServiceByIdForAdmin($serviceId);
        if ($service === null) {
            $_SESSION['error_message'] = 'Service introuvable.';
            $this->app->redirect('/admin/services');
            return;
        }

        $this->renderServiceForm(true, $serviceId, $this->serviceToValues($service), null);
    }

    public function updateService($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $serviceId = (int) $id;
        $service = $this->serviceModel->getServiceByIdForAdmin($serviceId);
        if ($service === null) {
            $_SESSION['error_message'] = 'Service introuvable.';
            $this->app->redirect('/admin/services');
            return;
        }

        $values = $this->getSubmittedServiceValues();
        $values['image_path'] = $service['image_path'] ?? null;
        if (!$this->hasValidCsrfToken()) {
            $this->renderServiceForm(true, $serviceId, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $fieldErrors = $this->validateServiceValues($values);
        if ($fieldErrors !== []) {
            $this->renderServiceForm(true, $serviceId, $values, null, $fieldErrors);
            return;
        }

        $upload = $this->inspectServiceImageUpload();
        if ($upload['error'] !== null) {
            $this->renderServiceForm(true, $serviceId, $values, null, ['service_image' => $upload['error']]);
            return;
        }

        $newImagePath = $upload['file'] === null
            ? $values['image_path']
            : $this->storeServiceImage($upload['file']);
        $serviceData = $this->toServiceData($values);
        $serviceData['image_path'] = $newImagePath;

        try {
            $updated = $this->serviceModel->updateService($serviceId, $serviceData);
        } catch (\Throwable $exception) {
            if ($upload['file'] !== null) {
                $this->removeServiceImage($newImagePath);
            }
            throw $exception;
        }

        if (!$updated) {
            if ($upload['file'] !== null) {
                $this->removeServiceImage($newImagePath);
            }
            $_SESSION['error_message'] = 'Le service n’a pas pu être mis à jour. Veuillez réessayer.';
            $this->app->redirect('/admin/services');
            return;
        }

        $oldImageRemoved = $upload['file'] === null
            || empty($service['image_path'])
            || $this->removeServiceImage($service['image_path']);
        $_SESSION[$oldImageRemoved ? 'success_message' : 'error_message'] = $oldImageRemoved
            ? 'Le service a été mis à jour.'
            : 'Le service a été mis à jour, mais l’ancienne photo n’a pas pu être effacée du serveur.';
        $this->app->redirect('/admin/services');
    }

    public function confirmServiceDeletion($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $serviceId = (int) $id;
        $service = $this->serviceModel->getServiceByIdForAdmin($serviceId);
        if ($service === null) {
            $_SESSION['error_message'] = 'Service introuvable.';
            $this->app->redirect('/admin/services');
            return;
        }

        $this->app->render('admin/confirm-delete-service', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'service' => $service,
            'hasReferences' => $this->serviceModel->hasReferences($serviceId),
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function deleteService($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $serviceId = (int) $id;
        $service = $this->serviceModel->getServiceByIdForAdmin($serviceId);
        if ($service === null) {
            $_SESSION['error_message'] = 'Service introuvable.';
            $this->app->redirect('/admin/services');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin/services');
            return;
        }
        $permanent = ($_POST['mode'] ?? 'archive') === 'permanent';
        if ($permanent && $this->serviceModel->hasReferences($serviceId)) {
            $_SESSION['error_message'] = 'Ce service est encore lié à un rendez-vous ou une facture; la suppression définitive est bloquée.';
            $this->app->redirect('/admin/services');
            return;
        }
        $success = $permanent
            ? $this->serviceModel->deleteIfUnused($serviceId)
            : $this->serviceModel->archive($serviceId);
        if (!$success) {
            $_SESSION['error_message'] = 'Le service n’a pas pu être supprimé. Veuillez réessayer.';
        } elseif ($permanent) {
            $imageRemoved = $this->removeServiceImage($service['image_path'] ?? null);
            $_SESSION[$imageRemoved ? 'success_message' : 'error_message'] = $imageRemoved
                ? 'Le service a été supprimé définitivement.'
                : 'Le service a été supprimé, mais sa photo n’a pas pu être effacée du serveur.';
        } else {
            $_SESSION['success_message'] = 'Le service a été archivé. Vous pouvez le restaurer depuis les archives.';
        }
        $this->app->redirect('/admin/services');
    }

    public function archive(): void
    {
        if ($this->requireAdmin() === null) return;
        $list = ListQuery::prepare($this->adminModel->getArchivedItems(), $_GET, ['category']);
        $this->app->render('admin/archive', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'items' => $list['rows'], 'listState' => $list['state'], 'listStatuses' => [], 'listCategories' => $list['categories'], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function restoreArchived($entity, $id): void
    {
        if ($this->requireAdmin() === null) return;
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
        } elseif ($this->adminModel->restoreArchivedItem((string) $entity, (int) $id)) {
            $_SESSION['success_message'] = 'L’élément a été restauré.';
        } else {
            $_SESSION['error_message'] = 'La restauration a échoué.';
        }
        $this->app->redirect('/admin/archive');
    }

    public function permanentlyDeleteArchived($entity, $id): void
    {
        if ($this->requireAdmin() === null) return;
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
        } elseif ($this->adminModel->permanentlyDeleteArchivedItem((string) $entity, (int) $id)) {
            $_SESSION['success_message'] = 'L’élément a été supprimé définitivement.';
        } else {
            $_SESSION['error_message'] = 'Suppression définitive impossible: cet élément est encore lié à des données historiques.';
        }
        $this->app->redirect('/admin/archive');
    }

    public function confirmVeterinarianDeletion($id): void
    {
        $this->confirmStaffDeletion((int) $id, 'veterinaire', 'Vétérinaire', '/admin/veterinaires');
    }

    public function confirmClientDeletion($id): void
    {
        $this->confirmStaffDeletion((int) $id, 'client', 'Client', '/admin/clients');
    }

    public function deleteClient($id): void
    {
        $this->deleteStaff((int) $id, 'client', 'Client', '/admin/clients');
    }

    public function confirmSecretaryDeletion($id): void
    {
        $this->confirmStaffDeletion((int) $id, 'secretaire', 'Secrétaire', '/admin/secretaires');
    }

    public function deleteSecretary($id): void
    {
        $this->deleteStaff((int) $id, 'secretaire', 'Secrétaire', '/admin/secretaires');
    }

    public function confirmTraineeDeletion($id): void
    {
        $this->confirmStaffDeletion((int) $id, 'stagiaire', 'Stagiaire', '/admin/stagiaires');
    }

    public function deleteVeterinarian($id): void
    {
        $this->deleteStaff((int) $id, 'veterinaire', 'Vétérinaire', '/admin/veterinaires');
    }

    public function deleteTrainee($id): void
    {
        $this->deleteStaff((int) $id, 'stagiaire', 'Stagiaire', '/admin/stagiaires');
    }

    private function inspectServiceImageUpload(): array
    {
        if (!isset($_FILES['service_image'])) {
            return ['file' => null, 'error' => null];
        }

        $file = $_FILES['service_image'];
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
            return ['file' => null, 'error' => 'Le fichier envoyé est invalide.'];
        }
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['file' => null, 'error' => null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['file' => null, 'error' => 'Le téléversement de la photo a échoué. Vérifiez la taille du fichier.'];
        }
        if (!is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['file' => null, 'error' => 'Le fichier envoyé n’est pas une image valide.'];
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > 5 * 1024 * 1024) {
            return ['file' => null, 'error' => 'La photo doit peser moins de 5 Mo.'];
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        $mimeType = is_array($imageInfo) ? ($imageInfo['mime'] ?? null) : null;
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (
            !is_string($mimeType)
            || !isset($extensions[$mimeType])
            || $imageInfo === false
            || $imageInfo[0] > 8000
            || $imageInfo[1] > 8000
            || $imageInfo[0] * $imageInfo[1] > 40000000
        ) {
            return ['file' => null, 'error' => 'La photo doit être au format JPEG, PNG ou WebP.'];
        }

        return [
            'file' => [
                'tmp_name' => $file['tmp_name'],
                'extension' => $extensions[$mimeType],
            ],
            'error' => null,
        ];
    }

    private function storeServiceImage(array $file): string
    {
        $directory = dirname(__DIR__, 2) . '/public/images/services';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier des photos de services.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $file['extension'];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $fileName)) {
            throw new \RuntimeException('Impossible d’enregistrer la photo du service.');
        }

        return $fileName;
    }

    private function removeServiceImage(?string $fileName): bool
    {
        if ($fileName === null || $fileName === '') {
            return true;
        }
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $fileName)) {
            return false;
        }

        $path = dirname(__DIR__, 2) . '/public/images/services/' . $fileName;

        return !is_file($path) || unlink($path);
    }

    private function confirmStaffDeletion(int $userId, string $role, string $roleLabel, string $returnUrl): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $person = $this->adminModel->findStaffByRole($userId, $role);
        if ($person === null) {
            $_SESSION['error_message'] = $roleLabel . ' introuvable.';
            $this->app->redirect($returnUrl);
            return;
        }

        $this->app->render('admin/confirm-delete-person', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'person' => $person,
            'roleLabel' => $roleLabel,
            'returnUrl' => $returnUrl,
            'hasAppointments' => $role === 'veterinaire' && $this->adminModel->hasAssignedAppointments($userId),
            'hasReferences' => $this->adminModel->hasUserReferences($userId),
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    private function deleteStaff(int $userId, string $role, string $roleLabel, string $returnUrl): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $person = $this->adminModel->findStaffByRole($userId, $role);
        if ($person === null) {
            $_SESSION['error_message'] = $roleLabel . ' introuvable.';
            $this->app->redirect($returnUrl);
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect($returnUrl);
            return;
        }
        $permanent = ($_POST['mode'] ?? 'archive') === 'permanent';
        if ($permanent && $this->adminModel->hasUserReferences($userId)) {
            $_SESSION['error_message'] = 'Ce compte est associé à des données historiques; sa suppression définitive est bloquée.';
            $this->app->redirect($returnUrl);
            return;
        }
        $deleted = $permanent
            ? $this->adminModel->permanentlyDeleteUserByRole($userId, $role)
            : $this->adminModel->deleteStaffByRole($userId, $role);
        if (!$deleted) {
            $_SESSION['error_message'] = $roleLabel . ' n’a pas pu être supprimé.';
            $this->app->redirect($returnUrl);
            return;
        }

        $_SESSION['success_message'] = $roleLabel . ($permanent ? ' supprimé définitivement.' : ' archivé.');
        $this->app->redirect($returnUrl);
    }

    private function renderPeople(string $role, string $title, string $roleLabel, ?string $deletionBase = null): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $rawPeople = $this->adminModel->getUsersByRole($role);
        $list = ListQuery::prepare($rawPeople, $_GET);
        $this->app->render('admin/people', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'people' => $list['rows'], 'listState' => $list['state'], 'listStatuses' => [], 'listCategories' => [], 'listHasDate' => $list['hasDate'], 'listSortOptions' => $list['sortOptions'],
            'title' => $title,
            'roleLabel' => $roleLabel,
            'deletionBase' => $deletionBase,
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    private function requireAdmin(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $userId === false || $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }

        if (($_SESSION['user_type'] ?? null) !== 'admin') {
            $this->app->redirect('/');
            return null;
        }

        return $userId;
    }

    private function getSubmittedServiceValues(): array
    {
        $request = $this->app->request()->data;
        $published = $request->is_published ?? '';

        return [
            'name' => $this->inputString($request->name ?? ''),
            'description' => $this->inputString($request->description ?? ''),
            'price' => $this->inputString($request->price ?? ''),
            'is_published' => is_scalar($published) && (string) $published === '1' ? '1' : '0',
        ];
    }

    private function inputString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function validateServiceValues(array $values): array
    {
        $errors = [];
        if ($values['name'] === '') $errors['name'] = 'Le nom du service est obligatoire.';
        elseif (strlen($values['name']) > 100) $errors['name'] = 'Le nom ne peut pas dépasser 100 caractères.';
        if (strlen($values['description']) > 2000) $errors['description'] = 'La description ne peut pas dépasser 2 000 caractères.';
        if ($values['price'] === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $values['price']) || !is_finite((float) $values['price']) || (float) $values['price'] < 0 || (float) $values['price'] > 1000000000) $errors['price'] = 'Saisissez un prix entre 0 et 1 000 000 000 Ar, avec au plus deux décimales.';
        return $errors;
    }

    private function toServiceData(array $values): array
    {
        return [
            'name' => $values['name'],
            'description' => $values['description'] === '' ? null : $values['description'],
            'price' => (float) $values['price'],
            'is_published' => (int) $values['is_published'],
        ];
    }

    private function emptyServiceValues(): array
    {
        return [
            'name' => '',
            'description' => '',
            'price' => '',
            'is_published' => '1',
        ];
    }

    private function serviceToValues(array $service): array
    {
        return [
            'name' => (string) $service['name'],
            'description' => (string) ($service['description'] ?? ''),
            'price' => (string) $service['price'],
            'is_published' => (string) $service['is_published'],
            'image_path' => $service['image_path'] ?? null,
        ];
    }

    private function renderServiceForm(bool $isEditing, ?int $serviceId, array $values, ?string $error, array $fieldErrors = []): void
    {
        $this->app->render('admin/service-form', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'isEditing' => $isEditing,
            'serviceId' => $serviceId,
            'values' => $values,
            'error' => $error,
            'fieldErrors' => $fieldErrors,
            'csrfToken' => $this->getCsrfToken(),
            'imagePath' => $values['image_path'] ?? null,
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
