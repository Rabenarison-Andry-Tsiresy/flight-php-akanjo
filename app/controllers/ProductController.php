<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\Product;
use flight\Engine;

class ProductController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(string $id): void
	{
		$productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$product = $productId === false ? null : Product::find($productId);
		if ($product === null) {
			$this->renderNotFound();
			return;
		}

		$this->app->render('products/show', [
			'product' => $product,
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'messages' => Flash::all(),
		]);
	}

	private function renderNotFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('products/not-found', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
		]);
	}
}
