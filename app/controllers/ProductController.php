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
		Auth::requireLogin();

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
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
		]);
	}

	public function addToCart(string $id): void
	{
		Auth::requireLogin();

		$productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($productId === false) {
			$this->renderNotFound();
			return;
		}

		if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
			$this->app->response()->status(403);
			Flash::set('error', 'Votre session a expiré. Veuillez réessayer.');
			$this->show((string) $productId);
			return;
		}

		$product = Product::find($productId);
		if ($product === null) {
			$this->renderNotFound();
			return;
		}

		$stock = (int) $product['stock'];
		if ($stock < 1) {
			Flash::set('error', 'Cet article est en rupture de stock.');
			$this->app->redirect('/produits/' . $productId);
			return;
		}

		$quantity = isset($_POST['quantity']) && is_scalar($_POST['quantity'])
			? filter_var($_POST['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		if ($quantity === false) {
			Flash::set('error', 'Veuillez saisir une quantité valide.');
			$this->app->redirect('/produits/' . $productId);
			return;
		}

		$cart = $_SESSION['cart'] ?? [];
		if (!is_array($cart)) {
			throw new \UnexpectedValueException('Invalid cart data in session.');
		}
		$currentQuantity = $cart[$productId] ?? 0;
		if (!is_int($currentQuantity) || $currentQuantity < 0) {
			throw new \UnexpectedValueException('Invalid product quantity in session cart.');
		}
		$cartCount = 0;
		foreach ($cart as $cartQuantity) {
			if (!is_int($cartQuantity) || $cartQuantity < 0) {
				throw new \UnexpectedValueException('Invalid product quantity in session cart.');
			}
			$cartCount += $cartQuantity;
		}
		if ($currentQuantity > $stock || $quantity > $stock - $currentQuantity) {
			Flash::set('error', 'La quantité demandée dépasse le stock disponible.');
			$this->app->redirect('/produits/' . $productId);
			return;
		}

		$cart[$productId] = $currentQuantity + $quantity;
		$cartCount += $quantity;
		$_SESSION['cart'] = $cart;
		Flash::set('success', sprintf(
			'%d article(s) ajouté(s). Votre panier contient maintenant %d article(s).',
			$quantity,
			$cartCount
		));
		$this->app->redirect('/produits/' . $productId);
	}

	private function renderNotFound(): void
	{
		$this->app->response()->status(404);
		$this->app->render('products/not-found', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}
}
