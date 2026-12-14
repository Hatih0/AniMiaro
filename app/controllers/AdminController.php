<?php

namespace app\controllers;

use app\models\AdminModel;
use app\models\AuditLog;
use app\models\InvoiceModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\models\ServiceModel;
use flight\Engine;

class AdminController
{
    private Engine $app;
    private AdminModel $adminModel;
    private InvoiceModel $invoiceModel;
    private OrderModel $orderModel;
    private ProductModel $productModel;
    private ServiceModel $serviceModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->adminModel = new AdminModel($app->db());
        $this->invoiceModel = new InvoiceModel($app->db());
        $this->orderModel = new OrderModel($app->db());
        $this->productModel = new ProductModel();
        $this->serviceModel = new ServiceModel();
    }

    public function dashboard(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $today = date('Y-m-d');
        $defaultEndDate = $today;
        $defaultStartDate = (new \DateTimeImmutable($today))->modify('-29 days')->format('Y-m-d');
        $startDate = $defaultStartDate;
        $endDate = $defaultEndDate;
        $analyticsError = null;
        $query = $this->app->request()->query;
        $submittedStartDate = $this->inputString($query->start_date ?? '');
        $submittedEndDate = $this->inputString($query->end_date ?? '');

        if ($submittedStartDate !== '' || $submittedEndDate !== '') {
            if (
                !$this->isValidDashboardDate($submittedStartDate)
                || !$this->isValidDashboardDate($submittedEndDate)
            ) {
                $analyticsError = 'Sélectionnez deux dates valides pour afficher les statistiques.';
            } else {
                $parsedStartDate = new \DateTimeImmutable($submittedStartDate);
                $parsedEndDate = new \DateTimeImmutable($submittedEndDate);
                $rangeLength = (int) $parsedStartDate->diff($parsedEndDate)->format('%a');

                if ($parsedStartDate > $parsedEndDate) {
                    $analyticsError = 'La date de début doit précéder la date de fin.';
                } elseif ($rangeLength > 365) {
                    $analyticsError = 'La période sélectionnée ne peut pas dépasser 366 jours.';
                } else {
                    $startDate = $submittedStartDate;
                    $endDate = $submittedEndDate;
                }
            }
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
                'products' => $this->productModel->countProductsForAdmin(),
                'orders' => $this->orderModel->countOrdersForAdmin(),
            ],
            'financials' => $this->invoiceModel->getFinancialSummary(),
            'analytics' => $this->adminModel->getDashboardAnalytics($today, $startDate, $endDate),
            'alerts' => $this->adminModel->getDashboardAlerts(),
            'analyticsError' => $analyticsError,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'successMessage' => $this->takeFlash('success_message'),
        ]);
    }

    public function auditJournal(): void
    {
        if ($this->requireAdmin() === null) { return; }
        $input = $this->app->request()->query;
        $filters = [
            'action' => $this->inputString($input->action ?? ''),
            'user' => $this->inputString($input->user ?? ''),
            'from' => $this->inputString($input->from ?? ''),
            'to' => $this->inputString($input->to ?? ''),
        ];
        foreach (['from', 'to'] as $key) {
            if ($filters[$key] !== '' && !$this->isValidDashboardDate($filters[$key])) { $filters[$key] = ''; }
        }
        $page = max(1, (int) ($input->page ?? 1));
        $result = (new AuditLog($this->app->db()))->latest($page, $filters);
        $this->app->render('admin/audit-journal', ['username' => $_SESSION['username'] ?? 'Admin', 'filters' => $filters, 'rows' => $result['rows'], 'page' => $page, 'pages' => $result['pages']]);
    }

    public function trash(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        $this->app->render('admin/trash', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'products' => $this->productModel->getDeletedProducts(),
            'services' => $this->serviceModel->getDeletedServices(),
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function restoreTrashItem(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré.';
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $request = $this->app->request()->data;
        $type = (string) ($request->type ?? '');
        $id = filter_var($request->id ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || !in_array($type, ['product', 'service'], true)) {
            $_SESSION['error_message'] = 'L’élément à restaurer est invalide.';
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $restored = $type === 'product'
            ? $this->productModel->restoreProduct((int) $id)
            : $this->serviceModel->restoreService((int) $id);
        if ($restored) {
            $this->auditLogRecord($type . '_restored', $type, (int) $id, 'Restauration depuis la corbeille');
            $_SESSION['success_message'] = 'L’élément a été restauré.';
        } else {
            $_SESSION['error_message'] = 'L’élément n’a pas pu être restauré.';
        }
        $this->app->redirect('/admin/corbeille');
    }

    public function purgeTrashItem(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré.';
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $request = $this->app->request()->data;
        $type = (string) ($request->type ?? '');
        $id = filter_var($request->id ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || !in_array($type, ['product', 'service'], true)) {
            $_SESSION['error_message'] = 'L’élément à supprimer est invalide.';
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $purged = $type === 'product'
            ? $this->productModel->purgeIfUnused((int) $id)
            : $this->serviceModel->purgeIfUnused((int) $id);
        if ($purged) {
            $this->auditLogRecord($type . '_purged', $type, (int) $id, 'Suppression définitive depuis la corbeille');
            $_SESSION['success_message'] = 'L’élément a été supprimé définitivement.';
        } else {
            $_SESSION['error_message'] = 'La suppression définitive est impossible : des données liées existent.';
        }
        $this->app->redirect('/admin/corbeille');
    }

    public function clients(): void
    {
        $this->renderPeople('client', 'Liste des clients', 'clients');
    }

    public function veterinarians(): void
    {
        $this->renderPeople('veterinaire', 'Liste des vétérinaires', 'veterinaires', null, true);
    }

    public function secretaries(): void
    {
        $this->renderPeople('secretaire', 'Liste des secrétaires', 'secretaires', null, true);
    }

    public function trainees(): void
    {
        $this->renderPeople('stagiaire', 'Liste des stagiaires', 'stagiaires', '/admin/stagiaires', true);
    }

    public function appointments(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/appointments', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'appointments' => $this->adminModel->getAllAppointments(),
        ]);
    }

    public function orders(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        $query = $this->app->request()->query;
        $filters = [
            'q' => $this->inputString($query->q ?? ''),
            'status' => $this->inputString($query->status ?? 'all'),
            'start_date' => $this->inputString($query->start_date ?? ''),
            'end_date' => $this->inputString($query->end_date ?? ''),
            'sort' => $this->inputString($query->sort ?? 'date'),
            'direction' => $this->inputString($query->direction ?? 'desc'),
        ];

        $this->app->render('admin/orders', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'orders' => $this->orderModel->getOrdersForAdmin($filters),
            'filters' => $filters,
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function orderDetail($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT);
        $order = $orderId === false || $orderId < 1
            ? null
            : $this->orderModel->getOrderForAdmin((int) $orderId);
        if ($order === null) {
            $_SESSION['error_message'] = 'Commande introuvable.';
            $this->app->redirect('/admin/commandes');
            return;
        }

        $this->app->render('admin/order-detail', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'order' => $order,
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function updateOrderStatus($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT);
        if ($orderId === false || $orderId < 1) {
            $_SESSION['error_message'] = 'Commande introuvable.';
            $this->app->redirect('/admin/commandes');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin/commandes/' . (int) $orderId);
            return;
        }

        $status = $this->inputString($this->app->request()->data->status ?? '');
        $changedBy = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        $result = $this->orderModel->changeStatusByAdmin(
            (int) $orderId,
            $status,
            $changedBy !== false ? (int) $changedBy : null
        );
        if ($result === 'updated') {
            $_SESSION['success_message'] = 'Le statut de la commande a été mis à jour.';
        } elseif ($result === 'has_payments') {
            $_SESSION['error_message'] = 'Cette commande ne peut pas être annulée car un paiement a déjà été enregistré sur sa facture.';
        } elseif ($result === 'not_found') {
            $_SESSION['error_message'] = 'Commande introuvable.';
        } elseif ($result === 'invalid_transition') {
            $_SESSION['error_message'] = 'Ce changement de statut n’est pas autorisé.';
        } elseif ($result === 'unchanged') {
            $_SESSION['error_message'] = 'La commande possède déjà ce statut.';
        } else {
            $_SESSION['error_message'] = 'Le statut demandé est invalide.';
        }

        $this->app->redirect('/admin/commandes/' . (int) $orderId);
    }

    public function services(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/services', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'services' => $this->serviceModel->getAllServices(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function products(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/products', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'products' => $this->productModel->getAllProductsForAdmin(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function createProduct(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderProductForm(false, null, $this->emptyProductValues(), null);
    }

    public function storeProduct(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $values = $this->getSubmittedProductValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderProductForm(false, null, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $error = $this->validateProductValues($values);
        if ($error !== null) {
            $this->renderProductForm(false, null, $values, $error['message'], $error['field']);
            return;
        }

        $upload = $this->inspectProductImageUpload();
        if ($upload['error'] !== null) {
            $this->renderProductForm(false, null, $values, $upload['error']);
            return;
        }

        $imagePath = $upload['file'] === null ? null : $this->storeProductImage($upload['file']);
        $productData = $this->toProductData($values);
        $productData['image_path'] = $imagePath;
        try {
            $this->productModel->createProduct($productData);
        } catch (\Throwable $exception) {
            $this->removeProductImage($imagePath);
            throw $exception;
        }

        $_SESSION['success_message'] = 'Le produit a été ajouté.';
        $this->app->redirect('/admin/produits');
    }

    public function editProduct($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $productId = (int) $id;
        $product = $this->productModel->getProductByIdForAdmin($productId);
        if ($product === null) {
            $_SESSION['error_message'] = 'Produit introuvable.';
            $this->app->redirect('/admin/produits');
            return;
        }

        $this->renderProductForm(true, $productId, $this->productToValues($product), null);
    }

    public function updateProduct($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $productId = (int) $id;
        $product = $this->productModel->getProductByIdForAdmin($productId);
        if ($product === null) {
            $_SESSION['error_message'] = 'Produit introuvable.';
            $this->app->redirect('/admin/produits');
            return;
        }

        $values = $this->getSubmittedProductValues();
        $values['image_path'] = $product['image_path'] ?? null;
        if (!$this->hasValidCsrfToken()) {
            $this->renderProductForm(true, $productId, $values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $error = $this->validateProductValues($values);
        if ($error !== null) {
            $this->renderProductForm(true, $productId, $values, $error['message'], $error['field']);
            return;
        }

        $upload = $this->inspectProductImageUpload();
        if ($upload['error'] !== null) {
            $this->renderProductForm(true, $productId, $values, $upload['error']);
            return;
        }

        $newImagePath = $upload['file'] === null
            ? $values['image_path']
            : $this->storeProductImage($upload['file']);
        $productData = $this->toProductData($values);
        $productData['image_path'] = $newImagePath;

        try {
            $updated = $this->productModel->updateProduct($productId, $productData);
        } catch (\Throwable $exception) {
            if ($upload['file'] !== null) {
                $this->removeProductImage($newImagePath);
            }
            throw $exception;
        }

        if (!$updated) {
            if ($upload['file'] !== null) {
                $this->removeProductImage($newImagePath);
            }
            $_SESSION['error_message'] = 'Le produit n’a pas pu être mis à jour. Veuillez réessayer.';
            $this->app->redirect('/admin/produits');
            return;
        }

        $oldImageRemoved = $upload['file'] === null
            || empty($product['image_path'])
            || $this->removeProductImage($product['image_path']);
        $_SESSION[$oldImageRemoved ? 'success_message' : 'error_message'] = $oldImageRemoved
            ? 'Le produit a été mis à jour.'
            : 'Le produit a été mis à jour, mais l’ancienne photo n’a pas pu être effacée du serveur.';
        $this->app->redirect('/admin/produits');
    }

    public function confirmProductDeletion($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $productId = (int) $id;
        $product = $this->productModel->getProductByIdForAdmin($productId);
        if ($product === null) {
            $_SESSION['error_message'] = 'Produit introuvable.';
            $this->app->redirect('/admin/produits');
            return;
        }

        $this->app->render('admin/confirm-delete-product', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'product' => $product,
            'hasReferences' => $this->productModel->hasReferences($productId),
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function deleteProduct($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $productId = (int) $id;
        $product = $this->productModel->getProductByIdForAdmin($productId);
        if ($product === null) {
            $_SESSION['error_message'] = 'Produit introuvable.';
            $this->app->redirect('/admin/produits');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin/produits');
            return;
        }
        if ($this->productModel->hasReferences($productId)) {
            $_SESSION['error_message'] = 'Ce produit est utilisé dans une commande ou une facture et ne peut pas être supprimé afin de préserver l’historique.';
            $this->app->redirect('/admin/produits');
            return;
        }
        if (!$this->productModel->deleteIfUnused($productId)) {
            $_SESSION['error_message'] = 'Le produit n’a pas pu être supprimé. Veuillez réessayer.';
            $this->app->redirect('/admin/produits');
            return;
        }

        $this->auditLogRecord('product_soft_deleted', 'product', $productId, 'Suppression logique du produit');

        $imageRemoved = $this->removeProductImage($product['image_path'] ?? null);
        $_SESSION[$imageRemoved ? 'success_message' : 'error_message'] = $imageRemoved
            ? 'Le produit a été supprimé.'
            : 'Le produit a été supprimé, mais sa photo n’a pas pu être effacée du serveur.';
        $this->app->redirect('/admin/produits');
    }

    public function purgeProduct($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin/produits');
            return;
        }
        $purged = $this->productModel->purgeIfUnused((int) $id);
        if ($purged) { $this->auditLogRecord('product_purged', 'product', (int) $id, 'Suppression définitive du produit'); }
        $_SESSION[$purged ? 'success_message' : 'error_message'] = $purged
            ? 'Le produit a été supprimé définitivement.'
            : 'La suppression définitive est impossible : l’élément est lié ou n’est pas dans la corbeille.';
        $this->app->redirect('/admin/produits');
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

        $error = $this->validateServiceValues($values);
        if ($error !== null) {
            $this->renderServiceForm(false, null, $values, $error);
            return;
        }

        $upload = $this->inspectServiceImageUpload();
        if ($upload['error'] !== null) {
            $this->renderServiceForm(false, null, $values, $upload['error']);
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

        $error = $this->validateServiceValues($values);
        if ($error !== null) {
            $this->renderServiceForm(true, $serviceId, $values, $error);
            return;
        }

        $upload = $this->inspectServiceImageUpload();
        if ($upload['error'] !== null) {
            $this->renderServiceForm(true, $serviceId, $values, $upload['error']);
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
        if ($this->serviceModel->hasReferences($serviceId)) {
            $_SESSION['error_message'] = 'Ce service est utilisé dans des rendez-vous ou des factures et ne peut pas être supprimé.';
            $this->app->redirect('/admin/services');
            return;
        }
        if (!$this->serviceModel->deleteIfUnused($serviceId)) {
            $_SESSION['error_message'] = 'Le service n’a pas pu être supprimé. Veuillez réessayer.';
            $this->app->redirect('/admin/services');
            return;
        }

        $this->auditLogRecord('service_soft_deleted', 'service', $serviceId, 'Suppression logique du service');

        $imageRemoved = $this->removeServiceImage($service['image_path'] ?? null);
        $_SESSION[$imageRemoved ? 'success_message' : 'error_message'] = $imageRemoved
            ? 'Le service a été supprimé.'
            : 'Le service a été supprimé, mais sa photo n’a pas pu être effacée du serveur.';
        $this->app->redirect('/admin/services');
    }

    public function purgeService($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La confirmation a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin/services');
            return;
        }
        $purged = $this->serviceModel->purgeIfUnused((int) $id);
        if ($purged) { $this->auditLogRecord('service_purged', 'service', (int) $id, 'Suppression définitive du service'); }
        $_SESSION[$purged ? 'success_message' : 'error_message'] = $purged
            ? 'Le service a été supprimé définitivement.'
            : 'La suppression définitive est impossible : l’élément est lié ou n’est pas dans la corbeille.';
        $this->app->redirect('/admin/services');
    }

    public function confirmVeterinarianDeletion($id): void
    {
        $this->confirmStaffDeletion((int) $id, 'veterinaire', 'Vétérinaire', '/admin/veterinaires');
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

    public function changeStaffRole($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        $userId = filter_var($id, FILTER_VALIDATE_INT);
        $newRole = $this->inputString($this->app->request()->data->role ?? '');
        if ($userId === false || $userId < 1) {
            $this->app->redirect('/admin');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'La modification a expiré. Veuillez réessayer.';
            $this->app->redirect('/admin');
            return;
        }
        $oldRole = $this->adminModel->getRoleForUser((int) $userId);
        if ($oldRole === null) {
            $_SESSION['error_message'] = 'Utilisateur introuvable.';
            $this->app->redirect('/admin');
            return;
        }
        if ($oldRole === 'veterinaire' && $newRole !== 'veterinaire' && $this->adminModel->hasAssignedAppointments((int) $userId)) {
            $_SESSION['error_message'] = 'Ce vétérinaire ne peut pas changer de rôle tant qu’il possède des rendez-vous assignés.';
            $this->app->redirect('/admin/veterinaires');
            return;
        }
        if (!$this->adminModel->changeStaffRole((int) $userId, $oldRole, $newRole)) {
            $_SESSION['error_message'] = 'Ce changement de rôle est invalide.';
            $this->app->redirect('/admin');
            return;
        }
        $this->auditLogRecord('role_changed', 'user', (int) $userId, $oldRole . ' vers ' . $newRole);
        $_SESSION['success_message'] = 'Le rôle a été modifié.';
        $this->app->redirect('/admin/' . ($newRole === 'stagiaire' ? 'stagiaires' : ($newRole === 'secretaire' ? 'secretaires' : 'veterinaires')));
    }

    private function inspectProductImageUpload(): array
    {
        if (!isset($_FILES['product_image'])) {
            return ['file' => null, 'error' => null];
        }

        $file = $_FILES['product_image'];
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

    private function storeProductImage(array $file): string
    {
        $directory = dirname(__DIR__, 2) . '/public/images/products';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier des photos de produits.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $file['extension'];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $fileName)) {
            throw new \RuntimeException('Impossible d’enregistrer la photo du produit.');
        }

        return $fileName;
    }

    private function removeProductImage(?string $fileName): bool
    {
        if ($fileName === null || $fileName === '') {
            return true;
        }
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $fileName)) {
            return false;
        }

        $path = dirname(__DIR__, 2) . '/public/images/products/' . $fileName;

        return !is_file($path) || unlink($path);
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
        if ($role === 'veterinaire' && $this->adminModel->hasAssignedAppointments($userId)) {
            $_SESSION['error_message'] = 'Ce vétérinaire a des rendez-vous associés et ne peut pas être supprimé.';
            $this->app->redirect($returnUrl);
            return;
        }
        if (!$this->adminModel->deleteStaffByRole($userId, $role)) {
            $_SESSION['error_message'] = $roleLabel . ' n’a pas pu être supprimé.';
            $this->app->redirect($returnUrl);
            return;
        }

        $this->auditLogRecord('user_deleted', 'user', $userId, 'Compte supprimé, rôle: ' . $role);

        $_SESSION['success_message'] = $roleLabel . ' supprimé.';
        $this->app->redirect($returnUrl);
    }

    private function auditLogRecord(string $action, string $targetType, int $targetId, string $details): void
    {
        (new AuditLog($this->app->db()))->record($action, (int) ($_SESSION['user_id'] ?? 0), $targetType, $targetId, $details);
    }

    private function renderPeople(string $role, string $title, string $roleLabel, ?string $deletionBase = null, bool $roleManagement = false): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->app->render('admin/people', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'people' => $this->adminModel->getUsersByRole($role),
            'title' => $title,
            'roleLabel' => $roleLabel,
            'deletionBase' => $deletionBase,
            'roleManagement' => $roleManagement,
            'csrfToken' => $this->getCsrfToken(),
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
            $this->app->halt(403, 'Accès refusé : vous devez être administrateur.');
            return null;
        }

        return $userId;
    }

    private function getSubmittedProductValues(): array
    {
        $request = $this->app->request()->data;
        $published = $request->is_published ?? '';

        return [
            'name' => $this->inputString($request->name ?? ''),
            'description' => $this->inputString($request->description ?? ''),
            'price' => $this->inputString($request->price ?? ''),
            'stock' => $this->inputString($request->stock ?? '0'),
            'category_id' => $this->inputString($request->category_id ?? ''),
            'is_published' => is_scalar($published) && (string) $published === '1' ? '1' : '0',
        ];
    }

    private function validateProductValues(array $values): ?array
    {
        if ($values['name'] === '') {
            return ['message' => 'Le nom du produit est obligatoire.', 'field' => 'name'];
        }
        if (strlen($values['name']) > 100) {
            return ['message' => 'Le nom ne doit pas dépasser 100 caractères.', 'field' => 'name'];
        }
        if (strlen($values['description']) > 2000) {
            return ['message' => 'La description ne doit pas dépasser 2000 caractères.', 'field' => 'description'];
        }
        if ($values['price'] === '' || !is_numeric($values['price']) || !is_finite((float) $values['price']) || (float) $values['price'] < 0) {
            return ['message' => 'Le prix doit être un nombre positif ou nul.', 'field' => 'price'];
        }
        $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            return ['message' => 'Le stock doit être un nombre entier positif ou nul.', 'field' => 'stock'];
        }

        $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
        $categories = $this->productModel->getCategories();
        $categoryIds = array_map(static function (array $category): int {
            return (int) $category['id'];
        }, $categories);
        if ($categoryId === false || !in_array($categoryId, $categoryIds, true)) {
            return ['message' => 'Veuillez choisir une catégorie valide.', 'field' => 'category_id'];
        }

        return null;
    }

    private function toProductData(array $values): array
    {
        return [
            'name' => $values['name'],
            'description' => $values['description'] === '' ? null : $values['description'],
            'price' => (float) $values['price'],
            'stock' => (int) $values['stock'],
            'categorie_produit_id' => (int) $values['category_id'],
            'is_published' => (int) $values['is_published'],
        ];
    }

    private function emptyProductValues(): array
    {
        $categories = $this->productModel->getCategories();

        return [
            'name' => '',
            'description' => '',
            'price' => '',
            'stock' => '0',
            'category_id' => isset($categories[0]['id']) ? (string) $categories[0]['id'] : '',
            'is_published' => '1',
        ];
    }

    private function productToValues(array $product): array
    {
        return [
            'name' => (string) $product['name'],
            'description' => (string) ($product['description'] ?? ''),
            'price' => (string) $product['price'],
            'stock' => (string) ($product['stock'] ?? 0),
            'category_id' => (string) $product['categorie_produit_id'],
            'is_published' => (string) $product['is_published'],
            'image_path' => $product['image_path'] ?? null,
        ];
    }

    private function renderProductForm(bool $isEditing, ?int $productId, array $values, ?string $error, ?string $errorField = null): void
    {
        $this->app->render('admin/product-form', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'isEditing' => $isEditing,
            'productId' => $productId,
            'values' => $values,
            'categories' => $this->productModel->getCategories(),
            'error' => $error,
            'errorField' => $errorField,
            'csrfToken' => $this->getCsrfToken(),
            'imagePath' => $values['image_path'] ?? null,
        ]);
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

    private function isValidDashboardDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function validateServiceValues(array $values): ?string
    {
        if ($values['name'] === '') {
            return 'Le nom du service est obligatoire.';
        }
        if (strlen($values['name']) > 100 || strlen($values['description']) > 2000) {
            return 'Le nom ou la description dépasse la longueur autorisée.';
        }
        if ($values['price'] === '' || !is_numeric($values['price']) || !is_finite((float) $values['price']) || (float) $values['price'] < 0) {
            return 'Le prix doit être un nombre positif ou nul.';
        }

        return null;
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

    private function renderServiceForm(bool $isEditing, ?int $serviceId, array $values, ?string $error): void
    {
        $this->app->render('admin/service-form', [
            'username' => $_SESSION['username'] ?? 'Admin',
            'isEditing' => $isEditing,
            'serviceId' => $serviceId,
            'values' => $values,
            'error' => $error,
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
