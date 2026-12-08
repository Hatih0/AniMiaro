
<?php

use app\controllers\AuthController;
use app\controllers\AnimalController;
use app\controllers\CategoryController;
use app\controllers\ServiceController;
use app\controllers\UserController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function(Router $router) use ($app) {

    // Accueil
    $router->get('/', function () {
        Flight::redirect('/hello/hello');
    });

    $router->get('/hello/hello', function () use ($app) {
        $app->render('hello/hello');
    });

    // Services
    $serviceController = new ServiceController();

    $router->get('/services', [$serviceController, 'index']);

    $router->get('/services/@id:[0-9]+', [$serviceController, 'detail']);

    // Authentification
    $authController = new AuthController($app);

    $router->get('/login', [$authController, 'showLoginForm']);
    $router->post('/login', [$authController, 'login']);
    $router->get('/logout', [$authController, 'logout']);

    // Inscription des clients
    $userController = new UserController($app);
    $router->get('/inscription', [$userController, 'showRegistrationForm']);
    $router->post('/inscription', [$userController, 'register']);

    // Espace client : gestion des animaux
    $animalController = new AnimalController($app);
    $router->get('/mes-animaux', [$animalController, 'index']);
    $router->get('/mes-animaux/ajouter', [$animalController, 'create']);
    $router->post('/mes-animaux/ajouter', [$animalController, 'store']);
    $router->get('/mes-animaux/@id:[0-9]+/modifier', [$animalController, 'edit']);
    $router->post('/mes-animaux/@id:[0-9]+/modifier', [$animalController, 'update']);
    $router->get('/mes-animaux/@id:[0-9]+/supprimer', [$animalController, 'confirmDelete']);
    $router->post('/mes-animaux/@id:[0-9]+/supprimer', [$animalController, 'delete']);

}, [SecurityHeadersMiddleware::class]);
