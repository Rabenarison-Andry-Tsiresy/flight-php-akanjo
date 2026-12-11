<?php

namespace app\controllers;

use app\models\User;
use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\AuditLog;
use flight\Engine;
use PDOException;

class AuthController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function showLogin(): void
	{
		if (Auth::user()) {
			$this->app->redirect('/');
			return;
		}

		$this->renderForm('login');
	}

	public function login(): void
	{
		$this->verifyCsrf('login');

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
			AuditLog::record('login_failed', null, 'user', null, ['reason' => 'invalid_input']);
			$this->renderForm('login', 'Veuillez saisir une adresse e-mail et un mot de passe valides.', ['email' => $email]);
			return;
		}

		$user = User::findByEmail($email);
		if (!$user || !password_verify($password, $user['password_hash'])) {
			AuditLog::record('login_failed', null, 'user', null, ['reason' => 'invalid_credentials']);
			$this->renderForm('login', 'Adresse e-mail ou mot de passe incorrect.', ['email' => $email]);
			return;
		}

		session_regenerate_id(true);
		$_SESSION['user'] = [
			'id' => (int) $user['id'],
			'name' => $user['name'],
			'email' => $user['email'],
			'role' => $user['role'],
		];
		Flash::set('success', 'Connexion réussie.');
		$this->app->redirect('/');
	}

	public function showRegister(): void
	{
		if (Auth::user()) {
			$this->app->redirect('/');
			return;
		}

		$this->renderForm('register');
	}

	public function register(): void
	{
		$this->verifyCsrf('register');

		$name = trim((string) ($_POST['name'] ?? ''));
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
		$values = ['name' => $name, 'email' => $email];

		if ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$this->renderForm('register', 'Veuillez saisir un nom et une adresse e-mail valides.', $values);
			return;
		}
		if (strlen($password) < 8) {
			$this->renderForm('register', 'Le mot de passe doit contenir au moins 8 caractères.', $values);
			return;
		}
		if ($password !== $passwordConfirmation) {
			$this->renderForm('register', 'Les deux mots de passe ne correspondent pas.', $values);
			return;
		}

		try {
			$userId = User::create($name, $email, $password);
		} catch (PDOException $exception) {
			if (User::emailExists($email)) {
				$this->renderForm('register', 'Cette adresse e-mail est déjà utilisée.', $values);
				return;
			}
			throw $exception;
		}

		session_regenerate_id(true);
		$_SESSION['user'] = [
			'id' => $userId,
			'name' => $name,
			'email' => $email,
			'role' => 'utilisateur',
		];
		Flash::set('success', 'Votre compte a été créé. Vous êtes connecté en tant qu’utilisateur.');
		$this->app->redirect('/');
	}

	public function logout(): void
	{
		$this->verifyCsrf('login');
		unset($_SESSION['user']);
		session_regenerate_id(true);
		Flash::set('success', 'Vous êtes déconnecté.');
		$this->app->redirect('/');
	}

	private function verifyCsrf(string $mode): void
	{
		if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
			$this->app->response()->status(403);
			$this->renderForm($mode, 'Votre session a expiré. Veuillez réessayer.');
			exit;
		}
	}

	private function renderForm(string $mode, ?string $error = null, array $values = []): void
	{
		$environment = strtolower((string) (getenv('APP_ENV') ?: 'development'));
		$showTestAccounts = $mode === 'login' && in_array($environment, ['development', 'test'], true);
		$this->app->render('auth/form', [
			'mode' => $mode,
			'error' => $error,
			'values' => $values,
			'csrfToken' => Csrf::token(),
			'cspNonce' => $this->app->get('csp_nonce'),
			'messages' => Flash::all(),
			'user' => Auth::user(),
			'showTestAccounts' => $showTestAccounts,
			'testAccounts' => $showTestAccounts
				? require dirname(__DIR__, 2) . '/database/demo_accounts.php'
				: [],
		]);
	}
}
