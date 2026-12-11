<?php

namespace app\controllers;

use app\models\ServiceModel;
use app\models\ProductModel;
use Flight;

class ServiceController
{
    private $serviceModel;
    private $productModel;

    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
        $this->productModel = new ProductModel();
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
            'currentUser' => $this->getCurrentUser(),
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
}
