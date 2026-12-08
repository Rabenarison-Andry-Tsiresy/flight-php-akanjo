<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\models\Product;
use flight\Engine;

class CartController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireLogin();
		$user = Auth::user();

		$sessionCart = $_SESSION['cart'] ?? [];
		if (!is_array($sessionCart)) {
			throw new \UnexpectedValueException('Invalid cart data in session.');
		}
		$sessionItems = [];
		foreach ($sessionCart as $productId => $quantity) {
			if (!is_int($productId) || $productId < 1 || !is_int($quantity) || $quantity < 1) {
				throw new \UnexpectedValueException('Invalid product quantity in session cart.');
			}
			$sessionItems[] = ['product_id' => $productId, 'quantity' => $quantity];
		}

		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		$this->app->render('cart', [
			'user' => $user,
			'products' => Product::available(),
			'sessionItems' => $sessionItems,
			'csrfToken' => $_SESSION['csrf_token'],
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function validate(): void
	{
		if (Auth::user() === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
			return;
		}

		$submittedToken = (string) ($_POST['csrf_token'] ?? '');
		$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
		if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
			$this->jsonResponse(['success' => false, 'message' => 'Votre session a expiré. Actualisez la page pour continuer.'], 403);
			return;
		}

		$lines = json_decode((string) ($_POST['items'] ?? ''), true);
		if (json_last_error() !== JSON_ERROR_NONE || !is_array($lines)) {
			$this->jsonResponse(['success' => false, 'message' => 'Le contenu du panier est invalide.'], 422);
			return;
		}
		if ($lines !== [] && array_keys($lines) !== range(0, count($lines) - 1)) {
			$this->jsonResponse(['success' => false, 'message' => 'Le contenu du panier est invalide.'], 422);
			return;
		}

		$ids = [];
		$quantities = [];
		foreach ($lines as $line) {
			if (!is_array($line)
				|| !isset($line['product_id'], $line['quantity'])
				|| !is_int($line['product_id'])
				|| !is_int($line['quantity'])
				|| $line['product_id'] < 1
				|| $line['quantity'] < 1
			) {
				$this->jsonResponse(['success' => false, 'message' => 'Chaque article doit avoir un produit et une quantité valides.'], 422);
				return;
			}
			if (isset($quantities[$line['product_id']])) {
				$this->jsonResponse(['success' => false, 'message' => 'Un même produit ne peut apparaître qu’une fois dans le panier.'], 422);
				return;
			}

			$ids[] = $line['product_id'];
			$quantities[$line['product_id']] = $line['quantity'];
		}

		$products = Product::cartDetails($ids);
		$items = [];
		$total = 0;
		$hasIssues = false;
		foreach ($ids as $id) {
			$product = $products[$id] ?? null;
			$quantity = $quantities[$id];
			$issue = null;
			$subtotal = null;
			$available = false;

			if ($product === null) {
				$issue = 'Ce produit n’est plus disponible. Vous pouvez le retirer du panier.';
			} elseif ((int) $product['stock'] < $quantity) {
				$issue = sprintf('Stock insuffisant : %d disponible(s).', (int) $product['stock']);
			} else {
				$available = true;
				$subtotal = (int) $product['price'] * $quantity;
				$total += $subtotal;
			}

			if ($issue !== null) {
				$hasIssues = true;
			}
			$items[] = [
				'product_id' => $id,
				'quantity' => $quantity,
				'product' => $product,
				'available' => $available,
				'subtotal' => $subtotal,
				'issue' => $issue,
			];
		}

		unset($_SESSION['cart']);
		$this->jsonResponse([
			'success' => true,
			'items' => $items,
			'total' => $total,
			'hasIssues' => $hasIssues,
		]);
	}

	private function jsonResponse(array $data, int $status = 200): void
	{
		$this->app->json($data, $status);
	}
}
