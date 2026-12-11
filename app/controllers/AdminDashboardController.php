<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\models\AdminDashboard;
use flight\Engine;

class AdminDashboardController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function show(): void
	{
		Auth::requireRole(['administrateur']);
		$this->app->render('admin/dashboard', [
			'user' => Auth::user(),
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function data(): void
	{
		Auth::requireRole(['administrateur']);
		$this->app->json([
			'success' => true,
			'data' => AdminDashboard::overview(),
		]);
	}
}
