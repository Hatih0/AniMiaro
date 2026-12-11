<?php

namespace app\controllers;

use app\models\InvoiceModel;
use flight\Engine;

class InvoiceController
{
    private Engine $app;
    private InvoiceModel $invoiceModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->invoiceModel = new InvoiceModel($app->db());
    }

    public function secretaryIndex(): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $this->renderIndex(false);
    }

    public function adminIndex(): void
    {
        if ($this->requireRole('admin') === null) {
            return;
        }

        $this->renderIndex(true);
    }

    public function create(): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $this->renderCreateForm([
            'client_key' => '',
            'client_label' => '',
            'service_ids' => [],
            'quantities' => [],
            'product_ids' => [],
            'product_quantities' => [],
            'invalid_service_selection' => false,
            'invalid_product_selection' => false,
        ], null);
    }

    public function store(): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $values = $this->getSubmittedInvoiceValues();
        if (!$this->hasValidCsrfToken()) {
            $this->renderCreateForm($values, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $client = $this->parseClientKey($values['client_key']);
        if ($client === null) {
            $this->renderCreateForm($values, 'Recherchez puis sélectionnez un client, ou créez un nouveau client non connecté.');
            return;
        }
        if ($values['invalid_service_selection']) {
            $this->renderCreateForm($values, 'La sélection des services est invalide. Vérifiez le formulaire.');
            return;
        }
        if ($values['invalid_product_selection']) {
            $this->renderCreateForm($values, 'La sélection des produits est invalide. Vérifiez le formulaire.');
            return;
        }
        if ($values['service_ids'] === [] && $values['product_ids'] === []) {
            $this->renderCreateForm($values, 'Sélectionnez au moins un service ou un produit à facturer.');
            return;
        }

        $quantities = $this->getSelectedQuantities(
            $values['service_ids'],
            $values['quantities']
        );
        if ($quantities === null) {
            $this->renderCreateForm($values, 'Chaque service sélectionné doit avoir une quantité valide.');
            return;
        }
        $productQuantities = $this->getSelectedQuantities(
            $values['product_ids'],
            $values['product_quantities']
        );
        if ($productQuantities === null) {
            $this->renderCreateForm($values, 'Chaque produit sélectionné doit avoir une quantité valide.');
            return;
        }

        $invoiceId = $this->invoiceModel->createInvoice(
            $client['type'],
            $client['id'],
            $quantities,
            $productQuantities
        );
        if ($invoiceId === null) {
            $this->renderCreateForm($values, 'Le client ou un article sélectionné n’est plus disponible. Vérifiez le formulaire.');
            return;
        }

        $_SESSION['success_message'] = 'La facture a été créée.';
        $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
    }

    public function secretaryClientSearch(): void
    {
        $this->searchClientsForRole('secretaire');
    }

    public function adminClientSearch(): void
    {
        $this->searchClientsForRole('admin');
    }

    public function createPartialClient(): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->json(['error' => 'Votre session a expiré. Actualisez la page et réessayez.'], 403);
            return;
        }

        $request = $this->app->request()->data;
        $fullName = $this->inputString($request->full_name ?? '');
        $client = $this->invoiceModel->createPartialClient($fullName);
        if ($client === null) {
            $this->app->json(['error' => 'Saisissez un nom complet de 1 à 150 caractères.'], 422);
            return;
        }

        $this->app->json($client, 201);
    }

    public function appointmentsToInvoice(): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $this->app->render('invoices/appointments', [
            'username' => $_SESSION['username'] ?? 'Secrétaire',
            'appointments' => $this->invoiceModel->getUnbilledAppointments(),
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function billAppointment($id): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $appointmentId = $this->positiveInteger($id);
        if ($appointmentId === null || !$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre demande est invalide ou a expiré. Réessayez.';
            $this->app->redirect('/secretaire/rendez-vous-a-facturer');
            return;
        }

        $invoiceId = $this->invoiceModel->createInvoiceFromAppointment($appointmentId);
        if ($invoiceId === null) {
            $_SESSION['error_message'] = 'Ce rendez-vous n’est pas terminé, est déjà facturé ou n’existe plus.';
            $this->app->redirect('/secretaire/rendez-vous-a-facturer');
            return;
        }

        $_SESSION['success_message'] = 'La facture du rendez-vous a été créée.';
        $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
    }

    public function paymentForm($id): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $invoiceId = $this->positiveInteger($id);
        $invoice = $invoiceId === null ? null : $this->invoiceModel->getInvoice($invoiceId);
        if ($invoice === null) {
            $_SESSION['error_message'] = 'Facture introuvable.';
            $this->app->redirect('/secretaire/factures');
            return;
        }

        $this->app->render('invoices/payment', [
            'username' => $_SESSION['username'] ?? 'Secrétaire',
            'invoice' => $invoice,
            'csrfToken' => $this->getCsrfToken(),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function recordPayment($id): void
    {
        if ($this->requireRole('secretaire') === null) {
            return;
        }

        $invoiceId = $this->positiveInteger($id);
        $invoice = $invoiceId === null ? null : $this->invoiceModel->getInvoice($invoiceId);
        if ($invoice === null) {
            $_SESSION['error_message'] = 'Facture introuvable.';
            $this->app->redirect('/secretaire/factures');
            return;
        }
        if ($invoice['payment_status'] === 'annulee') {
            $_SESSION['error_message'] = 'Cette facture est annulée et ne peut pas recevoir de paiement.';
            $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
            return;
        }

        $request = $this->app->request()->data;
        $amount = $this->parseAmount($request->amount ?? '');
        $methodValue = $this->inputString($request->payment_method ?? '');
        $methods = ['especes', 'mobile_money', 'carte', 'virement'];
        $paymentMethod = $methodValue === '' ? null : $methodValue;

        if ($amount === null || ($paymentMethod !== null && !in_array($paymentMethod, $methods, true))) {
            $_SESSION['error_message'] = 'Saisissez un montant valide et un mode de paiement autorisé.';
            $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
            return;
        }
        if (!$this->invoiceModel->recordPayment($invoiceId, $amount, $paymentMethod)) {
            $_SESSION['error_message'] = 'Le montant doit être positif et ne peut pas dépasser le solde restant.';
            $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
            return;
        }

        $_SESSION['success_message'] = 'Le paiement a été enregistré.';
        $this->app->redirect('/secretaire/factures/' . $invoiceId . '/paiement');
    }

    private function renderIndex(bool $isAdmin): void
    {
        [$displayFilters, $queryFilters, $filterError] = $this->readFilters();

        $this->app->render('invoices/index', [
            'username' => $_SESSION['username'] ?? ($isAdmin ? 'Admin' : 'Secrétaire'),
            'isAdmin' => $isAdmin,
            'invoices' => $this->invoiceModel->getInvoices($queryFilters),
            'filters' => $displayFilters,
            'csp_nonce' => $this->app->get('csp_nonce'),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $filterError ?? $this->takeFlash('error_message'),
        ]);
    }

    private function renderCreateForm(array $values, ?string $error): void
    {
        $this->app->render('invoices/create', [
            'username' => $_SESSION['username'] ?? 'Secrétaire',
            'services' => $this->invoiceModel->getServices(),
            'products' => $this->invoiceModel->getProducts(),
            'values' => $values,
            'error' => $error,
            'csrfToken' => $this->getCsrfToken(),
            'csp_nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function readFilters(): array
    {
        $query = $this->app->request()->query;
        $raw = [
            'start_date' => $this->inputString($query->start_date ?? ''),
            'end_date' => $this->inputString($query->end_date ?? ''),
            'client_key' => $this->inputString($query->client_key ?? ''),
            'client_label' => $this->inputString($query->client_label ?? ''),
            'payment_status' => $this->inputString($query->payment_status ?? 'all'),
        ];
        $displayFilters = $raw;
        $queryFilters = ['payment_status' => 'all'];
        $error = null;

        foreach (['start_date', 'end_date'] as $dateField) {
            if ($raw[$dateField] === '') {
                continue;
            }
            if (!$this->isValidDate($raw[$dateField])) {
                $error = 'Le filtre de date est invalide.';
                $displayFilters[$dateField] = '';
                continue;
            }
            $queryFilters[$dateField] = $raw[$dateField];
        }

        if (
            !empty($queryFilters['start_date'])
            && !empty($queryFilters['end_date'])
            && $queryFilters['start_date'] > $queryFilters['end_date']
        ) {
            $error = 'La date de début doit précéder la date de fin.';
            unset($queryFilters['start_date'], $queryFilters['end_date']);
        }

        if ($raw['client_key'] !== '') {
            $client = $this->parseClientKey($raw['client_key']);
            if ($client === null || $this->invoiceModel->getClientByKey($client['type'], $client['id']) === null) {
                $error = 'Le filtre client est invalide.';
                $displayFilters['client_key'] = '';
                $displayFilters['client_label'] = '';
            } else {
                $queryFilters['client_id'] = $client['id'];
                $queryFilters['client_type'] = $client['type'];
                $displayFilters['client_label'] = $this->invoiceModel->getClientByKey($client['type'], $client['id'])['full_name'];
            }
        } elseif ($raw['client_label'] !== '') {
            $error = 'Choisissez un client dans les suggestions de recherche.';
            $displayFilters['client_key'] = '';
            $displayFilters['client_label'] = '';
        }

        if (!in_array($raw['payment_status'], ['all', 'paid', 'unpaid'], true)) {
            $error = 'Le filtre de paiement est invalide.';
            $displayFilters['payment_status'] = 'all';
        } else {
            $queryFilters['payment_status'] = $raw['payment_status'];
        }

        return [$displayFilters, $queryFilters, $error];
    }

    private function getSubmittedInvoiceValues(): array
    {
        $request = $this->app->request()->data;
        $rawServiceIds = $request->service_ids ?? [];
        $rawQuantities = $request->quantities ?? [];
        $rawProductIds = $request->product_ids ?? [];
        $rawProductQuantities = $request->product_quantities ?? [];
        $serviceIds = [];
        $quantities = [];
        $productIds = [];
        $productQuantities = [];
        $invalidServiceSelection = !is_array($rawServiceIds) && $rawServiceIds !== [];
        $invalidProductSelection = !is_array($rawProductIds) && $rawProductIds !== [];

        if (is_array($rawServiceIds)) {
            foreach ($rawServiceIds as $value) {
                $serviceId = $this->positiveInteger($value);
                if ($serviceId !== null) {
                    $serviceIds[] = (string) $serviceId;
                } else {
                    $invalidServiceSelection = true;
                }
            }
        }
        if (is_array($rawQuantities)) {
            foreach ($rawQuantities as $serviceId => $quantity) {
                if (is_scalar($quantity)) {
                    $quantities[(string) $serviceId] = trim((string) $quantity);
                }
            }
        }
        if (is_array($rawProductIds)) {
            foreach ($rawProductIds as $value) {
                $productId = $this->positiveInteger($value);
                if ($productId !== null) {
                    $productIds[] = (string) $productId;
                } else {
                    $invalidProductSelection = true;
                }
            }
        }
        if (is_array($rawProductQuantities)) {
            foreach ($rawProductQuantities as $productId => $quantity) {
                if (is_scalar($quantity)) {
                    $productQuantities[(string) $productId] = trim((string) $quantity);
                }
            }
        }

        return [
            'client_key' => $this->inputString($request->client_key ?? ''),
            'client_label' => $this->inputString($request->client_label ?? ''),
            'service_ids' => array_values(array_unique($serviceIds)),
            'quantities' => $quantities,
            'product_ids' => array_values(array_unique($productIds)),
            'product_quantities' => $productQuantities,
            'invalid_service_selection' => $invalidServiceSelection,
            'invalid_product_selection' => $invalidProductSelection,
        ];
    }

    private function getSelectedQuantities(array $itemIds, array $rawQuantities): ?array
    {
        $quantities = [];
        foreach ($itemIds as $itemId) {
            $quantity = $this->positiveInteger($rawQuantities[$itemId] ?? '');
            if ($quantity === null || $quantity > 1000) {
                return null;
            }
            $quantities[$itemId] = $quantity;
        }

        return $quantities;
    }

    private function searchClientsForRole(string $role): void
    {
        if ($this->requireRole($role) === null) {
            return;
        }

        $query = $this->inputString($this->app->request()->query->q ?? '');
        if (strlen($query) < 2) {
            $this->app->json([]);
            return;
        }

        $this->app->json($this->invoiceModel->searchClients($query));
    }

    private function parseClientKey(string $clientKey): ?array
    {
        if (!preg_match('/^(account|partial):([1-9][0-9]*)$/', $clientKey, $matches)) {
            return null;
        }

        $clientId = filter_var($matches[2], FILTER_VALIDATE_INT);
        if ($clientId === false || $clientId < 1) {
            return null;
        }

        return ['type' => $matches[1], 'id' => $clientId];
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

    private function positiveInteger($value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }
        $integer = filter_var((string) $value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0 ? $integer : null;
    }

    private function parseAmount($value): ?float
    {
        if (!is_scalar($value)) {
            return null;
        }
        $amount = trim((string) $value);
        if (!preg_match('/^\d+(?:[.,]\d{1,2})?$/', $amount)) {
            return null;
        }

        $parsed = (float) str_replace(',', '.', $amount);

        return is_finite($parsed) && $parsed > 0 ? round($parsed, 2) : null;
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function inputString($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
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
