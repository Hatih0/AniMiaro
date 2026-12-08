
<?php

use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\ServiceController;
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

}, [SecurityHeadersMiddleware::class]);
