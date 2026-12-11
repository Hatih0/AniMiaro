<?php

namespace app\controllers;

use app\models\ProductModel;
use app\models\OrderModel;
use Flight;

class ProductController
{
    private $productModel;
    private $orderModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel(Flight::app()->db());
    }

    public function detail($id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT);
        $product = $productId === false || $productId < 1
            ? null
            : $this->productModel->getPublishedProductById((int) $productId);

        if ($product === null) {
            Flight::render('errors/product-not-found');
            return;
        }

        $requestedCategoryId = Flight::request()->query->product_category ?? null;
        $parsedCategoryId = is_scalar($requestedCategoryId)
            ? filter_var($requestedCategoryId, FILTER_VALIDATE_INT)
            : false;
        $returnCategoryId = $parsedCategoryId !== false
            && (int) $parsedCategoryId === (int) $product['category_id']
            ? (int) $parsedCategoryId
            : null;

        $requestedPage = Flight::request()->query->product_page ?? 1;
        $returnPage = is_scalar($requestedPage)
            ? filter_var($requestedPage, FILTER_VALIDATE_INT)
            : false;
        $returnPage = $returnPage === false ? 1 : max(1, (int) $returnPage);
        $maxReturnPage = max(
            1,
            (int) ceil($this->productModel->countPublishedProducts($returnCategoryId) / 4)
        );
        $returnPage = min($returnPage, $maxReturnPage);

        $currentUser = $this->getCurrentUser();
        $cartOrder = $currentUser !== null && $currentUser['type'] === 'client'
            ? $this->orderModel->getDraftForClient((int) $_SESSION['user_id'])
            : null;

        Flight::render('products/detail', [
            'product' => $product,
            'currentUser' => $currentUser,
            'returnCategoryId' => $returnCategoryId,
            'returnPage' => $returnPage,
            'cartOrder' => $cartOrder,
            'csrfToken' => $this->getCsrfToken(),
            'cartSuccessMessage' => $this->takeFlash('cart_success_message'),
            'cartErrorMessage' => $this->takeFlash('cart_error_message'),
        ]);
    }

    private function getCurrentUser(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'username' => $_SESSION['username'] ?? 'Utilisateur',
            'type' => $_SESSION['user_type'] ?? '',
        ];
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }
}
