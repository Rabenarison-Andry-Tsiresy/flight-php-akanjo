<?php

namespace app\controllers;

use App\Helpers\Auth;
use App\Helpers\Flash;
use App\Models\User;
use flight\Engine;

class ProfileController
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

		$this->app->render('profile', [
			'user' => $user,
			'messages' => Flash::all(),
			'csrfToken' => $_SESSION['csrf_token'],
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function update(): void
	{
		$sessionUser = Auth::user();
		if ($sessionUser === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
			return;
		}

		$submittedToken = (string) ($_POST['csrf_token'] ?? '');
		$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
		if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
			$this->jsonResponse(['success' => false, 'message' => 'Votre session a expiré. Veuillez actualiser la page.'], 403);
			return;
		}

		$name = trim((string) ($_POST['name'] ?? ''));
		if ($name === '') {
			$this->jsonResponse([
				'success' => false,
				'message' => 'Veuillez corriger les champs indiqués.',
				'errors' => ['name' => 'Le nom complet est obligatoire.'],
			], 422);
			return;
		}
		if (strlen($name) > 120) {
			$this->jsonResponse([
				'success' => false,
				'message' => 'Veuillez corriger les champs indiqués.',
				'errors' => ['name' => 'Le nom complet ne peut pas dépasser 120 caractères.'],
			], 422);
			return;
		}

		$user = User::find((int) $sessionUser['id']);
		if ($user === null) {
			$this->jsonResponse(['success' => false, 'message' => 'Ce compte est introuvable.'], 404);
			return;
		}

		User::updateProfile((int) $user['id'], $name, $user['email']);
		$_SESSION['user']['name'] = $name;

		$this->jsonResponse([
			'success' => true,
			'message' => 'Vos informations ont été enregistrées.',
			'user' => ['name' => $name],
		]);
	}

	private function jsonResponse(array $data, int $status = 200): void
	{
		$this->app->json($data, $status);
	}
}
