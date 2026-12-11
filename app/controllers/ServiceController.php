<?php

namespace app\controllers;

use app\models\ServiceModel;
use app\utils\ListQuery;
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
        $allServices = $this->serviceModel->getPublishedServices();
        $list = ListQuery::prepare($allServices, $_GET);
        $services = $list['rows'];
        $totalServices = count($services);
        $totalPages = 1;
        $page = 1;

        Flight::render('services/index', [
            'services' => $services,
            'totalServices' => $totalServices,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'listState' => $list['state'], 'listStatuses' => [], 'listCategories' => [],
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
