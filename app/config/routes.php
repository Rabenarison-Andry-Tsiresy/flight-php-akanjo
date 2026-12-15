<?php

use app\api\Reponse;
use app\api\DeprecationMiddleware;
use app\controllers\ApiExampleController;
use app\controllers\AdminDashboardController;
use app\controllers\AdminCustomersController;
use app\controllers\AdminOrdersController;
use app\controllers\AuditLogController;
use app\controllers\AuthController;
use app\controllers\CategoryManagementController;
use app\controllers\CartController;
use app\controllers\CheckoutController;
use app\controllers\CommandeControllerV1;
use app\controllers\CommandeControllerV2;
use app\controllers\ManagementController;
use app\controllers\OrderHistoryController;
use app\controllers\ProfileController;
use app\controllers\ProductController;
use app\controllers\StoreController;
use app\controllers\TrashController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		(new StoreController($app))->home();
	});

	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->post('/logout', [AuthController::class, 'logout']);
	$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
	$router->post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
	$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
	$router->post('/reset-password', [AuthController::class, 'resetPassword']);
	$router->get('/email/verification/resend', [AuthController::class, 'showVerificationResend']);
	$router->post('/email/verification/resend', [AuthController::class, 'resendVerification']);
	$router->get('/email/verify', [AuthController::class, 'verifyEmail']);
	$router->get('/profile', [ProfileController::class, 'show']);
	$router->post('/api/profile', [ProfileController::class, 'update']);
	$router->post('/profile/preferences', [ProfileController::class, 'updatePreferences']);
	$router->get('/cart', [CartController::class, 'show']);
	$router->post('/api/cart/validate', [CartController::class, 'validate']);
	$router->get('/checkout', [CheckoutController::class, 'show']);
	$router->post('/api/checkout', [CheckoutController::class, 'create']);
	$router->get('/orders/@id:[0-9]+/confirmation', [CheckoutController::class, 'confirmation']);
	$router->get('/orders', [OrderHistoryController::class, 'show']);
	$router->post('/api/orders/@id:[0-9]+/cancel', [OrderHistoryController::class, 'cancel']);
	$router->get('/admin', [AdminDashboardController::class, 'show']);
	$router->get('/api/admin/dashboard', [AdminDashboardController::class, 'data']);
	$router->get('/admin/comptes', [ManagementController::class, 'accounts']);
	$router->get('/admin/commandes', [AdminOrdersController::class, 'index']);
	$router->get('/admin/commandes/@id:[0-9]+', [AdminOrdersController::class, 'show']);
	$router->post('/admin/commandes/@id:[0-9]+/statut', [AdminOrdersController::class, 'updateStatus']);
	$router->get('/admin/clients', [AdminCustomersController::class, 'index']);
	$router->get('/admin/clients/@id:[0-9]+', [AdminCustomersController::class, 'show']);
	$router->get('/gestion', [ManagementController::class, 'show']);
	$router->get('/gestion/commandes-en-retard', [ManagementController::class, 'overdueOrders']);
	$router->get('/gestion/produits', [ManagementController::class, 'showProducts']);
	$router->get('/gestion/categories', [CategoryManagementController::class, 'show']);
	$router->post('/gestion/categories', [CategoryManagementController::class, 'create']);
	$router->post('/gestion/categories/@id:[0-9]+/modifier', [CategoryManagementController::class, 'update']);
	$router->post('/gestion/categories/@id:[0-9]+/supprimer', [CategoryManagementController::class, 'delete']);
	$router->get('/admin/journal', [AuditLogController::class, 'show']);
	$router->get('/admin/corbeille', [TrashController::class, 'show']);
	$router->post('/admin/corbeille/@type/@id:[0-9]+/restaurer', [TrashController::class, 'restore']);
	$router->post('/admin/corbeille/@type/@id:[0-9]+/supprimer-definitivement', [TrashController::class, 'permanentlyDelete']);
	$router->post('/gestion/produits', [ManagementController::class, 'createProduct']);
	$router->post('/gestion/produits/@id:[0-9]+/modifier', [ManagementController::class, 'updateProduct']);
	$router->post('/gestion/produits/@id:[0-9]+/supprimer', [ManagementController::class, 'deleteProduct']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/role', [ManagementController::class, 'updateUserRole']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/supprimer', [ManagementController::class, 'deleteUser']);
	$router->get('/catalogue', [StoreController::class, 'catalog']);
	$router->get('/api/catalogue', [StoreController::class, 'catalogData']);
	$router->get('/produits/@id:[0-9]+', [ProductController::class, 'show']);
	$router->post('/panier/ajouter/@id:[0-9]+', [ProductController::class, 'addToCart']);

	$router->group('/api/v1', function(Router $router) {
		$router->get('/commandes', [CommandeControllerV1::class, 'index']);
		$router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'show']);
		$router->post('/commandes', [CommandeControllerV1::class, 'create']);
		$router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'update']);
		$router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'destroy']);
	}, [DeprecationMiddleware::class]);
	$router->get('/api/v2/commandes', [CommandeControllerV2::class, 'index']);
	$router->get('/api/v2/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'show']);

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);

$cheminEstApi = static function (): bool {
	$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
	return is_string($chemin) && (strpos($chemin, '/api/') === 0 || $chemin === '/api');
};

$app->map('notFound', static function () use ($app, $cheminEstApi): void {
	if ($cheminEstApi()) {
		Reponse::erreur('Ressource introuvable.', 404);
		return;
	}
	$output = '<h1>404 Not Found</h1><h3>The page you have requested could not be found.</h3>';
	$app->response()->clearBody()->status(404)->write($output)->send();
});

$app->map('methodNotFound', static function ($route) use ($app, $cheminEstApi): void {
	if ($cheminEstApi()) {
		$methodes = is_object($route) && isset($route->methods) ? implode(', ', (array) $route->methods) : '';
		if ($methodes !== '') {
			$app->response()->header('Allow', $methodes);
		}
		Reponse::erreur('Méthode non autorisée.', 405);
		return;
	}
	$methodes = is_object($route) && isset($route->methods) ? implode(', ', (array) $route->methods) : '';
	$app->response()->header('Allow', $methodes);
	$app->halt(405, 'Method Not Allowed. Allowed Methods are: ' . $methodes, empty(getenv('PHPUNIT_TEST')));
});