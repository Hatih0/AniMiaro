<?php

namespace app\controllers;

use app\models\OrderModel;
use app\models\ProductModel;
use flight\Engine;

class OrderController
{
    private Engine $app;
    private OrderModel $orderModel;
    private ProductModel $productModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->orderModel = new OrderModel($app->db());
        $this->productModel = new ProductModel();
    }

    public function addProduct(): void
    {
        $clientId = $this->requireClient();
        if ($clientId === null) {
            return;
        }

        $returnTo = $this->storefrontReturnPath($this->app->request()->data->return_to ?? '');
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['cart_error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect($returnTo);
            return;
        }
        if (!$this->consumeIdempotencyKey()) {
            $_SESSION['cart_error_message'] = 'Cette action vient déjà d’être envoyée.';
            $this->app->redirect($returnTo);
            return;
        }

        $request = $this->app->request()->data;
        $productId = $this->positiveInteger($request->product_id ?? null);
        $quantity = $this->positiveInteger($request->quantity ?? null);
        if (
            $productId === null
            || $quantity === null
            || $quantity > 1000
            || !$this->orderModel->addProductToDraft($clientId, $productId, $quantity)
        ) {
            $_SESSION['cart_error_message'] = 'Ce produit n’est plus disponible ou la quantité demandée est invalide.';
            $this->app->redirect($returnTo);
            return;
        }

        $_SESSION['cart_success_message'] = 'Le produit a été ajouté à votre panier.';
        $this->app->redirect($returnTo);
    }

    public function updateDraftLine(): void
    {
        $clientId = $this->requireClient();
        if ($clientId === null) {
            return;
        }

        $returnTo = $this->storefrontReturnPath($this->app->request()->data->return_to ?? '');
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['cart_error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect($returnTo);
            return;
        }
        if (!$this->consumeIdempotencyKey()) {
            $_SESSION['cart_error_message'] = 'Cette modification vient déjà d’être envoyée.';
            $this->app->redirect($returnTo);
            return;
        }

        $request = $this->app->request()->data;
        $lineId = $this->positiveInteger($request->line_id ?? null);
        $quantity = filter_var($request->quantity ?? null, FILTER_VALIDATE_INT);
        if ($lineId === null || $quantity === false || $quantity < 0 || $quantity > 1000) {
            $_SESSION['cart_error_message'] = 'La quantité indiquée est invalide.';
            $this->app->redirect($returnTo);
            return;
        }

        $result = $this->orderModel->updateDraftLine($clientId, $lineId, (int) $quantity);
        if ($result === 'not_found') {
            $_SESSION['cart_error_message'] = 'Cette ligne de panier est introuvable.';
        } elseif ($result === 'invalid') {
            $_SESSION['cart_error_message'] = 'La quantité indiquée est invalide.';
        } elseif ($result === 'empty') {
            $_SESSION['cart_success_message'] = 'Votre panier est maintenant vide.';
        } else {
            $_SESSION['cart_success_message'] = $quantity === 0
                ? 'Le produit a été retiré du panier.'
                : 'La quantité et le total du panier ont été mis à jour.';
        }

        $this->app->redirect($returnTo);
    }

    public function validateDraft(): void
    {
        $clientId = $this->requireClient();
        if ($clientId === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $_SESSION['error_message'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/');
            return;
        }
        if (!$this->consumeIdempotencyKey()) {
            $_SESSION['error_message'] = 'Cette commande vient déjà d’être validée.';
            $this->app->redirect('/mes-commandes');
            return;
        }

        $result = $this->orderModel->validateDraftForClient($clientId);
        if ($result['order_id'] === null) {
            $_SESSION['error_message'] = $result['error'] === 'unavailable'
                ? 'Un produit de votre panier n’est plus publié. Retirez-le avant de confirmer la commande.'
                : 'Votre panier est vide.';
            $this->app->redirect('/');
            return;
        }

        $_SESSION['success_message'] = 'Votre commande est enregistrée. La facture est disponible dans votre espace commandes.';
        $this->app->redirect('/mes-commandes/' . (int) $result['order_id']);
    }

    public function clientIndex(): void
    {
        $clientId = $this->requireClient();
        if ($clientId === null) {
            return;
        }

        $this->app->render('orders/client-index', [
            'username' => $_SESSION['username'] ?? 'Client',
            'orders' => $this->orderModel->getOrdersForClient($clientId),
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    public function clientDetail($id): void
    {
        $clientId = $this->requireClient();
        if ($clientId === null) {
            return;
        }

        $orderId = $this->positiveInteger($id);
        $order = $orderId === null
            ? null
            : $this->orderModel->getOrderForClient($orderId, $clientId);
        if ($order === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/order-not-found');
            return;
        }

        $this->app->render('orders/client-detail', [
            'username' => $_SESSION['username'] ?? 'Client',
            'order' => $order,
            'successMessage' => $this->takeFlash('success_message'),
            'errorMessage' => $this->takeFlash('error_message'),
        ]);
    }

    private function requireClient(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $clientId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (empty($_SESSION['logged_in']) || $clientId === false || $clientId < 1) {
            $this->app->redirect('/login');
            return null;
        }
        if (($_SESSION['user_type'] ?? null) !== 'client') {
            $this->app->redirect('/');
            return null;
        }

        return $clientId;
    }

    private function positiveInteger($value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        return $parsed !== false && $parsed > 0 ? (int) $parsed : null;
    }

    private function consumeIdempotencyKey(): bool
    {
        $key = (string) ($this->app->request()->data->idempotency_key ?? '');
        if ($key === '' || strlen($key) > 100) {
            return false;
        }
        if (!isset($_SESSION['used_idempotency_keys']) || !is_array($_SESSION['used_idempotency_keys'])) {
            $_SESSION['used_idempotency_keys'] = [];
        }
        if (isset($_SESSION['used_idempotency_keys'][$key])) {
            return false;
        }
        $_SESSION['used_idempotency_keys'][$key] = true;
        if (count($_SESSION['used_idempotency_keys']) > 100) {
            array_shift($_SESSION['used_idempotency_keys']);
        }
        return true;
    }

    private function hasValidCsrfToken(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($submittedToken)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $submittedToken);
    }

    private function storefrontReturnPath($value): string
    {
        if (!is_string($value) || $value === '' || $value[0] !== '/' || substr($value, 0, 2) === '//') {
            return '/';
        }
        if (strpos($value, '\\') !== false || parse_url($value, PHP_URL_HOST) !== null) {
            return '/';
        }
        if (
            $value !== '/'
            && !preg_match('/^\/\?(?:[^#]*)?(?:#shop)?$/D', $value)
            && !preg_match('/^\/produits\/[0-9]+(?:\?[^#]*)?(?:#.*)?$/D', $value)
        ) {
            return '/';
        }

        return $value;
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }
}
