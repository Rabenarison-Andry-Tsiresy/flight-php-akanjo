<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\models\Order;
use DomainException;
use flight\Engine;

class OrderHistoryController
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
		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		$this->app->render('order-history', [
			'user' => $user,
			'orders' => Order::historyForUser((int) Auth::user()['id']),
			'statusLabels' => Order::STATUS_LABELS,
			'csrfToken' => $_SESSION['csrf_token'],
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function cancel(string $id): void
	{
		$user = Auth::user();
		if ($user === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
			return;
		}

		$submittedCsrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
		$sessionCsrf = is_string($_SESSION['csrf_token'] ?? null) ? $_SESSION['csrf_token'] : '';
		if ($sessionCsrf === '' || !hash_equals($sessionCsrf, $submittedCsrf)) {
			$this->jsonResponse(['success' => false, 'message' => 'Votre session a expiré. Actualisez la page.'], 403);
			return;
		}

		try {
			$cancelled = Order::cancelForUser((int) $id, (int) $user['id']);
		} catch (DomainException $exception) {
			$this->jsonResponse([
				'success' => false,
				'message' => $exception->getMessage(),
			], 409);
			return;
		}

		if ($cancelled === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Cette commande est introuvable.'], 404);
			return;
		}

		$this->jsonResponse([
			'success' => true,
			'status' => 'annulee',
			'statusLabel' => Order::STATUS_LABELS['annulee'],
			'message' => $cancelled
				? 'Commande annulée. Le stock a été rétabli.'
				: 'Cette commande était déjà annulée.',
		]);
	}

	private function jsonResponse(array $data, int $status = 200): void
	{
		$this->app->json($data, $status);
	}
}
