<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\controllers\ProductController;
use app\controllers\StoreController;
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