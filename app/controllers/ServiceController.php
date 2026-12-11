<?php

namespace app\controllers;

use app\models\ServiceModel;
use Flight;

class ServiceController
{
    private $serviceModel;

    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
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

        Flight::render('services/index', [
            'services' => $services,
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
