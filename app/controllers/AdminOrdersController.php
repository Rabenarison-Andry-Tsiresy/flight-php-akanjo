<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\Order;
use app\models\OrderLine;
use DomainException;
use flight\Engine;
use InvalidArgumentException;

class AdminOrdersController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		Auth::requireRole(['administrateur']);
		$status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], Order::STATUSES, true)
			? $_GET['status']
			: null;
		$overdue = ($_GET['overdue'] ?? '') === '1';
		if ($overdue) {
			$status = 'en_attente';
		}
		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$page = $requestedPage === false ? 1 : $requestedPage;
		$results = Order::paginate($page, 25, $status, null, $overdue);
		$totalPages = max(1, (int) ceil($results['total'] / 25));
		$page = min($page, $totalPages);
		if ($page !== $requestedPage) {
			$results = Order::paginate($page, 25, $status, null, $overdue);
		}

		$this->app->render('admin/orders', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'orders' => $results['items'],
			'status' => $status,
			'overdue' => $overdue,
			'statuses' => Order::STATUSES,
			'statusLabels' => Order::STATUS_LABELS,
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $results['total'],
		]);
	}

	public function show(string $id): void
	{
		Auth::requireRole(['administrateur']);
		$orderId = $this->readId($id);
		$order = $orderId === null ? null : Order::find($orderId);
		if ($order === null) {
			$this->app->response()->status(404);
			echo 'Cette commande est introuvable.';
			return;
		}

		$this->app->render('admin/order', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'order' => $order,
			'lines' => OrderLine::byOrder($orderId),
			'history' => Order::statusHistoryForOrder($orderId),
			'statusLabels' => Order::STATUS_LABELS,
			'nextStatuses' => Order::allowedNextStatuses($order['status']),
		]);
	}

	public function updateStatus(string $id): void
	{
		Auth::requireRole(['administrateur']);
		if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
			$this->app->response()->status(403);
			http_response_code(403);
			echo 'Votre session a expiré. Veuillez actualiser la page.';
			return;
		}

		$orderId = $this->readId($id);
		$status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
		if ($orderId === null || !in_array($status, Order::STATUSES, true)) {
			Flash::set('error', 'La modification du statut est invalide.');
			$this->redirect($orderId);
			return;
		}

		try {
			Order::updateStatus($orderId, $status, (int) Auth::user()['id']);
		} catch (InvalidArgumentException | DomainException $exception) {
			Flash::set('error', $exception->getMessage());
			$this->redirect($orderId);
			return;
		}

		Flash::set('success', 'Le statut de la commande a été mis à jour.');
		$this->redirect($orderId);
	}

	private function readId(string $id): ?int
	{
		$value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		return $value === false ? null : $value;
	}

	private function redirect(?int $orderId): void
	{
		$this->app->redirect($orderId === null ? '/admin/commandes' : '/admin/commandes/' . $orderId);
	}
}
