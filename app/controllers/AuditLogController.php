<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\models\AuditLog;
use DateTimeImmutable;
use flight\Engine;

class AuditLogController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireRole(['administrateur']);

		$filters = [
			'action' => $this->readFilter('action', AuditLog::ACTIONS),
			'entity_type' => $this->readFilter('entity_type', AuditLog::ENTITY_TYPES),
			'date_from' => $this->readDateFilter('date_from'),
			'date_to' => $this->readDateFilter('date_to'),
		];
		if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
			$filters['date_from'] = '';
			$filters['date_to'] = '';
		}

		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$page = $requestedPage === false ? 1 : $requestedPage;
		$results = AuditLog::paginate($filters, $page);
		$totalPages = max(1, (int) ceil($results['total'] / 20));
		$page = min($page, $totalPages);
		if ($page !== $requestedPage) {
			$results = AuditLog::paginate($filters, $page);
		}

		$this->app->render('audit-log', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'filters' => $filters,
			'entries' => $results['entries'],
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $results['total'],
		]);
	}

	private function readFilter(string $key, array $allowed): string
	{
		$value = $_GET[$key] ?? '';
		return is_string($value) && in_array($value, $allowed, true) ? $value : '';
	}

	private function readDateFilter(string $key): string
	{
		$value = $_GET[$key] ?? '';
		if (!is_string($value) || $value === '') {
			return '';
		}
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
	}
}
