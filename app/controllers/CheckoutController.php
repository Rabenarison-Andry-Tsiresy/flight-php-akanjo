<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\Customer;
use app\models\Order;
use app\models\OrderLine;
use app\models\User;
use flight\Engine;
use DomainException;

class CheckoutController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireLogin();

		$user = User::find((int) Auth::user()['id']);
		if ($user === null) {
			unset($_SESSION['user']);
			Flash::set('error', 'Votre compte est introuvable. Veuillez vous reconnecter.');
			$this->app->redirect('/login');
			return;
		}

		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}
		if (empty($_SESSION['checkout_token'])) {
			$_SESSION['checkout_token'] = bin2hex(random_bytes(32));
		}

		$this->app->render('checkout', [
			'user' => $user,
			'customer' => Customer::findByUserId((int) $user['id']),
			'csrfToken' => $_SESSION['csrf_token'],
			'checkoutToken' => $_SESSION['checkout_token'],
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function create(): void
	{
		$sessionUser = Auth::user();
		if ($sessionUser === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
			return;
		}

		$submittedCsrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
		$sessionCsrf = is_string($_SESSION['csrf_token'] ?? null) ? $_SESSION['csrf_token'] : '';
		if ($sessionCsrf === '' || !hash_equals($sessionCsrf, $submittedCsrf)) {
			$this->jsonResponse(['success' => false, 'message' => 'Votre session a expiré. Actualisez la page.'], 403);
			return;
		}

		$submittedToken = is_string($_POST['checkout_token'] ?? null) ? $_POST['checkout_token'] : '';
		$sessionToken = is_string($_SESSION['checkout_token'] ?? null) ? $_SESSION['checkout_token'] : '';
		if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
			$completedCheckout = $_SESSION['completed_checkout'] ?? null;
			if (is_array($completedCheckout)
				&& is_string($completedCheckout['token'] ?? null)
				&& hash_equals($completedCheckout['token'], $submittedToken)
			) {
				$this->jsonResponse([
					'success' => true,
					'orderId' => (int) $completedCheckout['order_id'],
				]);
				return;
			}

			$this->jsonResponse([
				'success' => false,
				'code' => 'checkout_expired',
				'message' => 'Cette commande a déjà été envoyée. Rechargez la page pour recommencer.',
			], 409);
			return;
		}

		$user = User::find((int) $sessionUser['id']);
		if ($user === null) {
			unset($_SESSION['user']);
			$this->jsonResponse(['success' => false, 'message' => 'Votre compte est introuvable. Reconnectez-vous.'], 401);
			return;
		}

		$phoneInput = $_POST['delivery_phone'] ?? '';
		$addressInput = $_POST['delivery_address'] ?? '';
		$phone = is_string($phoneInput) ? trim($phoneInput) : '';
		$address = is_string($addressInput) ? trim($addressInput) : '';
		$errors = [];
		$digits = preg_replace('/\D/', '', $phone);
		if (!preg_match('/^[0-9+().\s-]{7,30}$/', $phone)
			|| strlen($digits) < 7
			|| strlen($digits) > 15
		) {
			$errors['delivery_phone'] = 'Saisissez un numéro de téléphone valide.';
		}
		if ($address === '' || strlen($address) > 500) {
			$errors['delivery_address'] = 'Saisissez une adresse de livraison (500 caractères maximum).';
		}
		if ($errors) {
			$this->jsonResponse([
				'success' => false,
				'message' => 'Veuillez corriger les informations de livraison.',
				'errors' => $errors,
			], 422);
			return;
		}

		$itemsJson = $_POST['items'] ?? null;
		$lines = is_string($itemsJson) ? json_decode($itemsJson, true) : null;
		if (json_last_error() !== JSON_ERROR_NONE || !is_array($lines) || $lines === []) {
			$this->jsonResponse(['success' => false, 'message' => 'Votre panier est vide ou invalide. Retournez au panier et réessayez.'], 422);
			return;
		}
		if (array_keys($lines) !== range(0, count($lines) - 1)) {
			$this->jsonResponse(['success' => false, 'message' => 'Le contenu du panier est invalide.'], 422);
			return;
		}

		$seenProducts = [];
		foreach ($lines as $line) {
			if (!is_array($line)
				|| !isset($line['product_id'], $line['quantity'])
				|| !is_int($line['product_id'])
				|| !is_int($line['quantity'])
				|| $line['product_id'] < 1
				|| $line['quantity'] < 1
				|| !isset($line['expected_unit_price'])
				|| !is_int($line['expected_unit_price'])
				|| $line['expected_unit_price'] < 0
			) {
				$this->jsonResponse(['success' => false, 'message' => 'Chaque article doit avoir un produit et une quantité valides.'], 422);
				return;
			}
			if (isset($seenProducts[$line['product_id']])) {
				$this->jsonResponse(['success' => false, 'message' => 'Un même produit ne peut apparaître qu’une fois dans la commande.'], 422);
				return;
			}
			$seenProducts[$line['product_id']] = true;
		}

		$nextCheckoutToken = bin2hex(random_bytes(32));
		try {
			$orderId = Order::createForUser((int) $user['id'], $lines, [
				'name' => $user['name'],
				'phone' => $phone,
				'address' => $address,
			]);
		} catch (DomainException $exception) {
			$this->jsonResponse([
				'success' => false,
				'code' => 'order_conflict',
				'message' => $exception->getMessage(),
			], 409);
			return;
		}

		$_SESSION['completed_checkout'] = [
			'token' => $submittedToken,
			'order_id' => $orderId,
		];
		$_SESSION['checkout_token'] = $nextCheckoutToken;

		$this->jsonResponse(['success' => true, 'orderId' => $orderId]);
	}

	public function confirmation(string $id): void
	{
		Auth::requireLogin();

		$order = Order::findForUser((int) $id, (int) Auth::user()['id']);
		if ($order === null) {
			Flash::set('error', 'Cette commande est introuvable.');
			$this->app->redirect('/');
			return;
		}

		$this->app->render('order-confirmation', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'order' => $order,
			'lines' => OrderLine::byOrder((int) $id),
			'statusHistory' => Order::statusHistoryForOrder((int) $id),
			'statusLabels' => Order::STATUS_LABELS,
			'cartClearFailed' => ($_GET['cart_clear_failed'] ?? '') === '1',
		]);
	}

	private function jsonResponse(array $data, int $status = 200): void
	{
		$this->app->json($data, $status);
	}
}
