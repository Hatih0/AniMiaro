
<?php

use app\controllers\AuthController;
use app\controllers\AdminController;
use app\controllers\AnimalController;
use app\controllers\AppointmentController;
use app\controllers\InvoiceController;
use app\controllers\OrderController;
use app\controllers\ProductController;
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

    // Services
    $serviceController = new ServiceController();

    $router->get('/', [$serviceController, 'index']);
    $router->get('/services', [$serviceController, 'index']);

    $router->get('/services/@id:[0-9]+', [$serviceController, 'detail']);

    $productController = new ProductController();
    $router->get('/produits/@id:[0-9]+', [$productController, 'detail']);

    $orderController = new OrderController($app);
    $router->post('/panier/ajouter', [$orderController, 'addProduct']);
    $router->post('/panier/ligne/modifier', [$orderController, 'updateDraftLine']);
    $router->post('/commande/valider', [$orderController, 'validateDraft']);
    $router->get('/mes-commandes', [$orderController, 'clientIndex']);
    $router->get('/mes-commandes/@id:[0-9]+', [$orderController, 'clientDetail']);

    // Authentification
    $authController = new AuthController($app);

    $router->get('/login', [$authController, 'showLoginForm']);
    $router->post('/login', [$authController, 'login']);
    $router->get('/logout', [$authController, 'logout']);
    $router->get('/mot-de-passe-oublie', [$authController, 'forgotForm']);
    $router->post('/mot-de-passe-oublie', [$authController, 'requestReset']);
    $router->get('/reinitialiser-mot-de-passe', [$authController, 'resetForm']);
    $router->post('/reinitialiser-mot-de-passe', [$authController, 'resetPassword']);
    $router->get('/verifier-email', [$authController, 'verifyEmail']);
    $router->post('/renvoyer-verification', [$authController, 'resendVerification']);

    // Inscription des clients
    $userController = new UserController($app);
    $router->get('/inscription', [$userController, 'showRegistrationForm']);
    $router->post('/inscription', [$userController, 'register']);
    $router->get('/profil', [$userController, 'showProfile']);
    $router->post('/profil/e-mail', [$userController, 'requestEmailChange']);
    $router->post('/profil/preferences', [$userController, 'savePreferences']);

    // Espace d'administration
    $adminController = new AdminController($app);
    $router->get('/admin', [$adminController, 'dashboard']);
    $router->get('/admin/journal', [$adminController, 'auditJournal']);
    $router->get('/admin/corbeille', [$adminController, 'trash']);
    $router->post('/admin/corbeille/restaurer', [$adminController, 'restoreTrashItem']);
    $router->post('/admin/corbeille/purger', [$adminController, 'purgeTrashItem']);
    $router->get('/admin/clients', [$adminController, 'clients']);
    $router->get('/admin/veterinaires', [$adminController, 'veterinarians']);
    $router->get('/admin/secretaires', [$adminController, 'secretaries']);
    $router->get('/admin/stagiaires', [$adminController, 'trainees']);
    $router->get('/admin/rendez-vous', [$adminController, 'appointments']);
    $router->get('/admin/commandes', [$adminController, 'orders']);
    $router->get('/admin/commandes/@id:[0-9]+', [$adminController, 'orderDetail']);
    $router->post('/admin/commandes/@id:[0-9]+/statut', [$adminController, 'updateOrderStatus']);
    $router->get('/admin/services', [$adminController, 'services']);
    $router->get('/admin/services/ajouter', [$adminController, 'createService']);
    $router->post('/admin/services/ajouter', [$adminController, 'storeService']);
    $router->get('/admin/services/@id:[0-9]+/modifier', [$adminController, 'editService']);
    $router->post('/admin/services/@id:[0-9]+/modifier', [$adminController, 'updateService']);
    $router->get('/admin/services/@id:[0-9]+/supprimer', [$adminController, 'confirmServiceDeletion']);
    $router->post('/admin/services/@id:[0-9]+/supprimer', [$adminController, 'deleteService']);
    $router->post('/admin/services/@id:[0-9]+/purger', [$adminController, 'purgeService']);
    $router->get('/admin/produits', [$adminController, 'products']);
    $router->get('/admin/produits/ajouter', [$adminController, 'createProduct']);
    $router->post('/admin/produits/ajouter', [$adminController, 'storeProduct']);
    $router->get('/admin/produits/@id:[0-9]+/modifier', [$adminController, 'editProduct']);
    $router->post('/admin/produits/@id:[0-9]+/modifier', [$adminController, 'updateProduct']);
    $router->get('/admin/produits/@id:[0-9]+/supprimer', [$adminController, 'confirmProductDeletion']);
    $router->post('/admin/produits/@id:[0-9]+/supprimer', [$adminController, 'deleteProduct']);
    $router->post('/admin/produits/@id:[0-9]+/purger', [$adminController, 'purgeProduct']);
    $router->get('/admin/veterinaires/@id:[0-9]+/supprimer', [$adminController, 'confirmVeterinarianDeletion']);
    $router->post('/admin/veterinaires/@id:[0-9]+/supprimer', [$adminController, 'deleteVeterinarian']);
    $router->get('/admin/stagiaires/@id:[0-9]+/supprimer', [$adminController, 'confirmTraineeDeletion']);
    $router->post('/admin/stagiaires/@id:[0-9]+/supprimer', [$adminController, 'deleteTrainee']);
    $router->post('/admin/personnes/@id:[0-9]+/role', [$adminController, 'changeStaffRole']);

    // Facturation : gestion par le secrétariat et consultation par l'administration
    $invoiceController = new InvoiceController($app);
    $router->get('/admin/factures', [$invoiceController, 'adminIndex']);
    $router->get('/admin/clients/recherche', [$invoiceController, 'adminClientSearch']);
    $router->get('/secretaire/factures', [$invoiceController, 'secretaryIndex']);
    $router->get('/secretaire/factures/ajouter', [$invoiceController, 'create']);
    $router->post('/secretaire/factures/ajouter', [$invoiceController, 'store']);
    $router->get('/secretaire/clients/recherche', [$invoiceController, 'secretaryClientSearch']);
    $router->post('/secretaire/clients/partiels', [$invoiceController, 'createPartialClient']);
    $router->get('/secretaire/rendez-vous-a-facturer', [$invoiceController, 'appointmentsToInvoice']);
    $router->post('/secretaire/rendez-vous/@id:[0-9]+/facturer', [$invoiceController, 'billAppointment']);
    $router->get('/secretaire/factures/@id:[0-9]+/paiement', [$invoiceController, 'paymentForm']);
    $router->post('/secretaire/factures/@id:[0-9]+/paiement', [$invoiceController, 'recordPayment']);

    // Espace client : gestion des animaux
    $animalController = new AnimalController($app);
    $router->get('/mes-animaux', [$animalController, 'index']);
    $router->get('/mes-animaux/ajouter', [$animalController, 'create']);
    $router->post('/mes-animaux/ajouter', [$animalController, 'store']);
    $router->get('/mes-animaux/@id:[0-9]+/modifier', [$animalController, 'edit']);
    $router->post('/mes-animaux/@id:[0-9]+/modifier', [$animalController, 'update']);
    $router->get('/mes-animaux/@id:[0-9]+/supprimer', [$animalController, 'confirmDelete']);
    $router->post('/mes-animaux/@id:[0-9]+/supprimer', [$animalController, 'delete']);

    // Rendez-vous : espace client et demandes assignées au vétérinaire
    $appointmentController = new AppointmentController($app);
    $router->get('/mes-rendez-vous', [$appointmentController, 'clientIndex']);
    $router->get('/rendez-vous/demander', [$appointmentController, 'requestForm']);
    $router->post('/rendez-vous/demander', [$appointmentController, 'storeRequest']);
    $router->get('/veterinaire/rendez-vous', [$appointmentController, 'veterinarianIndex']);
    $router->post('/veterinaire/rendez-vous/@id:[0-9]+/accepter', [$appointmentController, 'accept']);

}, [SecurityHeadersMiddleware::class]);
