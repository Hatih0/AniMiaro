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
            'client_id' => '',
            'service_ids' => [],
            'quantities' => [],
            'invalid_service_selection' => false,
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

        $clientId = $this->positiveInteger($values['client_id']);
        if ($clientId === null) {
            $this->renderCreateForm($values, 'Choisissez un client valide.');
            return;
        }
        if ($values['invalid_service_selection']) {
            $this->renderCreateForm($values, 'La sélection des services est invalide. Vérifiez le formulaire.');
            return;
        }
        if ($values['service_ids'] === []) {
            $this->renderCreateForm($values, 'Sélectionnez au moins un service à facturer.');
            return;
        }

        $quantities = [];
        foreach ($values['service_ids'] as $serviceId) {
            $quantityValue = $values['quantities'][$serviceId] ?? '';
            $quantity = $this->positiveInteger($quantityValue);
            if ($quantity === null || $quantity > 1000) {
                $this->renderCreateForm($values, 'Chaque service sélectionné doit avoir une quantité valide.');
                return;
            }
            $quantities[$serviceId] = $quantity;
        }

        $invoiceId = $this->invoiceModel->createInvoice($clientId, $quantities);
        if ($invoiceId === null) {
            $this->renderCreateForm($values, 'Le client ou un service sélectionné n’est plus disponible. Vérifiez le formulaire.');
            return;
        }

        $_SESSION['success_message'] = 'La facture a été créée.';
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
            'clients' => $this->invoiceModel->getClients(),
            'filters' => $displayFilters,
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $filterError ?? $this->takeFlash('error_message'),
        ]);
    }

    private function renderCreateForm(array $values, ?string $error): void
    {
        $this->app->render('invoices/create', [
            'username' => $_SESSION['username'] ?? 'Secrétaire',
            'clients' => $this->invoiceModel->getClients(),
            'services' => $this->invoiceModel->getServices(),
            'values' => $values,
            'error' => $error,
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    private function readFilters(): array
    {
        $query = $this->app->request()->query;
        $raw = [
            'start_date' => $this->inputString($query->start_date ?? ''),
            'end_date' => $this->inputString($query->end_date ?? ''),
            'client_id' => $this->inputString($query->client_id ?? ''),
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

        if ($raw['client_id'] !== '') {
            $clientId = $this->positiveInteger($raw['client_id']);
            if ($clientId === null) {
                $error = 'Le filtre client est invalide.';
                $displayFilters['client_id'] = '';
            } else {
                $queryFilters['client_id'] = $clientId;
            }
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
        $serviceIds = [];
        $quantities = [];
        $invalidServiceSelection = !is_array($rawServiceIds) && $rawServiceIds !== [];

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

        return [
            'client_id' => $this->inputString($request->client_id ?? ''),
            'service_ids' => array_values(array_unique($serviceIds)),
            'quantities' => $quantities,
            'invalid_service_selection' => $invalidServiceSelection,
        ];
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
