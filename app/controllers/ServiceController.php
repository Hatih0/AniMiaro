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
        $services = $this->serviceModel->getAllServices();

        Flight::render('services/index', [
            'services' => $services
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
            'service' => $service
        ]);
    }
}
