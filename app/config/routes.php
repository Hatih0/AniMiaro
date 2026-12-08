<?php

use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\ObjetController;
use app\controllers\UserObjetController;
use app\controllers\UserEchangeController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\UserController;
use app\controllers\AccueilController;
use app\controllers\EchangeController;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// Routes avec middleware de sécurité
$router->group('', function(Router $router) use ($app) {

	// Redirection vers la page de login
	$router->get('/', function () { Flight::redirect('/hello/hello'); });

	$router->get('/hello/hello', function () use ($app) {
        $app->render('hello/hello');
    });

	// Routes d'authentification
	$authController = new AuthController($app);
	$router->get('/login', [$authController, 'showLoginForm']);
	$router->post('/login', [$authController, 'login']);
	$router->get('/logout', [$authController, 'logout']);

}, [ SecurityHeadersMiddleware::class ]);