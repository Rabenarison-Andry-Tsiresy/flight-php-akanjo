<?php

use app\controllers\ApiExampleController;
use app\controllers\AuditLogController;
use app\controllers\AuthController;
use app\controllers\CartController;
use app\controllers\CheckoutController;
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
	$router->get('/gestion', [ManagementController::class, 'show']);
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

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);