<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Flash;
use app\models\Category;
use app\models\Product;
use flight\Engine;

class StoreController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function home(): void
	{
		$this->app->render('home', [
			'user' => Auth::user(),
			'csrfToken' => $_SESSION['csrf_token'] ?? '',
			'messages' => Flash::all(),
			'categories' => Category::allWithAvailableCount(),
			'products' => Product::available(),
		]);
	}
}
