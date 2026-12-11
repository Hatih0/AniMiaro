<?php

namespace app\controllers;

use app\models\ProductModel;
use Flight;

class ProductController
{
    private $productModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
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

        Flight::render('products/detail', [
            'product' => $product,
            'currentUser' => $this->getCurrentUser(),
            'returnCategoryId' => $returnCategoryId,
            'returnPage' => $returnPage,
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
}
