<?php

namespace app\controllers;

use app\models\ServiceModel;
use app\models\ProductModel;
use app\models\OrderModel;
use Flight;

class ServiceController
{
    private $serviceModel;
    private $productModel;
    private $orderModel;

    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel(Flight::app()->db());
    }

    // Liste des services
    public function index()
    {
        $pageSize = 4;
        $totalServices = $this->serviceModel->countServices();
        $totalPages = max(1, (int) ceil($totalServices / $pageSize));

        $requestedPage = Flight::request()->query->page ?? 1;
        $page = is_scalar($requestedPage)
            ? filter_var($requestedPage, FILTER_VALIDATE_INT)
            : false;
        $page = $page === false ? 1 : (int) $page;
        $page = min(max(1, $page), $totalPages);

        $services = $this->serviceModel->getServicesPage(
            $pageSize,
            ($page - 1) * $pageSize
        );

        $productCategories = $this->productModel->getPublishedCategories();
        $categoryIds = array_map('intval', array_column($productCategories, 'id'));
        $requestedCategoryId = Flight::request()->query->product_category ?? null;
        $parsedCategoryId = is_scalar($requestedCategoryId)
            ? filter_var($requestedCategoryId, FILTER_VALIDATE_INT)
            : false;
        $productCategoryId = $parsedCategoryId !== false
            && in_array((int) $parsedCategoryId, $categoryIds, true)
            ? (int) $parsedCategoryId
            : null;

        $pageSizeProducts = 4;
        $totalProducts = $this->productModel->countPublishedProducts($productCategoryId);
        $totalProductPages = max(1, (int) ceil($totalProducts / $pageSizeProducts));
        $requestedProductPage = Flight::request()->query->product_page ?? 1;
        $productPage = is_scalar($requestedProductPage)
            ? filter_var($requestedProductPage, FILTER_VALIDATE_INT)
            : false;
        $productPage = $productPage === false ? 1 : (int) $productPage;
        $productPage = min(max(1, $productPage), $totalProductPages);
        $products = $this->productModel->getPublishedProductsPage(
            $pageSizeProducts,
            ($productPage - 1) * $pageSizeProducts,
            $productCategoryId
        );

        $currentUser = $this->getCurrentUser();
        $cartOrder = $currentUser !== null && $currentUser['type'] === 'client'
            ? $this->orderModel->getDraftForClient((int) $_SESSION['user_id'])
            : null;

        Flight::render('services/index', [
            'services' => $services,
            'products' => $products,
            'productCategories' => $productCategories,
            'totalProducts' => $totalProducts,
            'productCategoryId' => $productCategoryId,
            'currentProductPage' => $productPage,
            'totalProductPages' => $totalProductPages,
            'totalServices' => $totalServices,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'currentUser' => $currentUser,
            'cartOrder' => $cartOrder,
            'csrfToken' => $this->getCsrfToken(),
            'cartSuccessMessage' => $this->takeFlash('cart_success_message'),
            'cartErrorMessage' => $this->takeFlash('cart_error_message'),
            'csp_nonce' => Flight::app()->get('csp_nonce'),
        ]);
    }

    // Détails d'un service
    public function detail($id)
    {
        $service = $this->serviceModel->getServiceById($id);

        if (!$service) {
            Flight::render('errors/service-not-found');
            return;
        }

        Flight::render('services/detail', [
            'service' => $service,
            'currentUser' => $this->getCurrentUser(),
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
