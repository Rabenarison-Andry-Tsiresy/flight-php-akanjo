<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\models\Customer;
use app\models\Order;
use flight\Engine;

class AdminCustomersController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function index(): void
	{
		Auth::requireRole(['administrateur']);
		$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
		$query = mb_substr($query, 0, 100);
		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$page = $requestedPage === false ? 1 : $requestedPage;
		$results = Customer::paginate($page, 25, $query);
		$totalPages = max(1, (int) ceil($results['total'] / 25));
		$page = min($page, $totalPages);
		if ($page !== $requestedPage) {
			$results = Customer::paginate($page, 25, $query);
		}

		$this->app->render('admin/customers', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'customers' => $results['items'],
			'query' => $query,
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $results['total'],
		]);
	}

	public function show(string $id): void
	{
		Auth::requireRole(['administrateur']);
		$customerId = $this->readId($id);
		$customer = $customerId === null ? null : Customer::find($customerId);
		if ($customer === null) {
			$this->app->response()->status(404);
			echo 'Ce client est introuvable.';
			return;
		}

		$this->app->render('admin/customer', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'customer' => $customer,
			'orders' => Order::byCustomer($customerId),
			'statusLabels' => Order::STATUS_LABELS,
		]);
	}

	private function readId(string $id): ?int
	{
		$value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		return $value === false ? null : $value;
	}
}
