<?php

namespace app\controllers;

use app\Helpers\Auth;
use app\Helpers\AuthEmail;
use app\Helpers\AuthRateLimiter;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\EmailVerification;
use app\models\UserPreference;
use app\models\User;
use flight\Engine;
use RuntimeException;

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
		$preferences = UserPreference::getOrCreate((int) $user['id']);
		$_SESSION['preferences'] = $preferences;

		$this->app->render('profile', [
			'user' => $user,
			'preferences' => $preferences,
			'messages' => Flash::all(),
			'csrfToken' => $_SESSION['csrf_token'],
			'cspNonce' => $this->app->get('csp_nonce'),
		]);
	}

	public function updatePreferences(): void
	{
		Auth::requireLogin();
		$user = Auth::user();
		if ($user === null) {
			return;
		}

		if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
			$this->app->response()->status(403);
			http_response_code(403);
			echo 'Votre session a expiré. Veuillez actualiser la page.';
			return;
		}

		$language = is_string($_POST['language'] ?? null) ? $_POST['language'] : '';
		if (!in_array($language, UserPreference::LANGUAGES, true)) {
			Flash::set('error', 'La langue sélectionnée est invalide.');
			$this->app->redirect('/profile');
			return;
		}

		$notificationsEnabled = ($_POST['notifications_enabled'] ?? null) === '1';
		$_SESSION['preferences'] = UserPreference::save(
			(int) $user['id'],
			$language,
			$notificationsEnabled
		);
		Flash::set('success', 'Vos préférences ont été enregistrées.');
		$this->app->redirect('/profile');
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
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if ($name === '') {
			$this->jsonResponse([
				'success' => false,
				'message' => 'Veuillez corriger les champs indiqués.',
				'errors' => ['name' => 'Le nom complet est obligatoire.'],
			], 422);
			return;
		}
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$this->jsonResponse([
				'success' => false,
				'message' => 'Veuillez corriger les champs indiqués.',
				'errors' => ['email' => 'Saisissez une adresse e-mail valide.'],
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

		if ($email !== $user['email']) {
			if (User::emailExists($email, (int) $user['id'])) {
				$this->jsonResponse([
					'success' => false,
					'message' => 'Veuillez corriger les champs indiqués.',
					'errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
				], 422);
				return;
			}
			if (!AuthRateLimiter::consume(
				'email-change-request',
				AuthRateLimiter::requestIdentifiers($email),
				3,
				3600
			)) {
				$this->jsonResponse(['success' => false, 'message' => 'Trop de demandes. Veuillez réessayer plus tard.'], 429);
				return;
			}

			$token = bin2hex(random_bytes(32));
			EmailVerification::issue((int) $user['id'], $email, $token, time() + 86400, true);
			$url = AuthEmail::applicationUrl('/email/verify?token=' . rawurlencode($token));
			try {
				AuthEmail::send($email, 'Confirmez votre nouvelle adresse e-mail', "Pour confirmer cette nouvelle adresse e-mail, ouvrez ce lien (valable 24 heures) :\n$url");
			} catch (RuntimeException $exception) {
				error_log($exception->getMessage());
			}
		}

		User::updateProfile((int) $user['id'], $name, $user['email']);
		$_SESSION['user']['name'] = $name;

		$this->jsonResponse([
			'success' => true,
			'message' => $email !== $user['email']
				? 'Votre nom est enregistré. Confirmez la nouvelle adresse depuis le lien envoyé.'
				: 'Vos informations ont été enregistrées.',
			'user' => ['name' => $name],
		]);
	}

	private function jsonResponse(array $data, int $status = 200): void
	{
		$this->app->json($data, $status);
	}
}
