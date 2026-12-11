<?php

namespace app\controllers;

use app\models\User;
use app\models\PasswordReset;
use app\models\EmailVerification;
use app\models\UserPreference;
use app\Helpers\AuthEmail;
use app\Helpers\AuthRateLimiter;
use app\Helpers\Auth;
use app\Helpers\Csrf;
use app\Helpers\Flash;
use app\models\AuditLog;
use flight\Engine;
use PDOException;
use RuntimeException;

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
		if (empty($user['email_verified_at'])) {
			$this->renderForm('login', 'Veuillez vérifier votre adresse e-mail avant de vous connecter.', ['email' => $email]);
			return;
		}

		session_regenerate_id(true);
		$_SESSION['user'] = [
			'id' => (int) $user['id'],
			'name' => $user['name'],
			'email' => $user['email'],
			'role' => $user['role'],
		];
		$_SESSION['preferences'] = UserPreference::getOrCreate((int) $user['id']);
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

		$token = bin2hex(random_bytes(32));
		EmailVerification::issue($userId, $email, $token, time() + 86400);
		$url = AuthEmail::applicationUrl('/email/verify?token=' . rawurlencode($token));
		try {
			AuthEmail::send($email, 'Vérifiez votre adresse e-mail', "Pour confirmer votre adresse e-mail, ouvrez ce lien (valable 24 heures) :\n$url");
		} catch (RuntimeException $exception) {
			error_log($exception->getMessage());
		}
		Flash::set('success', 'Votre compte a été créé. Consultez votre boîte e-mail pour vérifier votre adresse avant de vous connecter.');
		$this->app->redirect('/login');
	}

	public function logout(): void
	{
		$this->verifyCsrf('login');
		unset($_SESSION['user']);
		session_regenerate_id(true);
		Flash::set('success', 'Vous êtes déconnecté.');
		$this->app->redirect('/');
	}

	public function showForgotPassword(): void
	{
		$this->renderForm('forgot-password');
	}

	public function requestPasswordReset(): void
	{
		$this->verifyCsrf('forgot-password');
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$rateAllowed = AuthRateLimiter::consume(
			'password-reset-request',
			AuthRateLimiter::requestIdentifiers($email),
			3,
			3600
		);

		if ($rateAllowed && filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$user = User::findByEmail($email);
			if ($user !== null) {
				$token = bin2hex(random_bytes(32));
				PasswordReset::issue((int) $user['id'], $token, time() + 3600);
				$url = AuthEmail::applicationUrl('/reset-password?token=' . rawurlencode($token));
				try {
					AuthEmail::send($email, 'Réinitialisation de votre mot de passe', "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n$url");
				} catch (RuntimeException $exception) {
					error_log($exception->getMessage());
				}
			}
		}

		$this->renderForm(
			'forgot-password',
			null,
			[
				'email' => $email,
				'notice' => 'Si cette adresse est associée à un compte, un lien de réinitialisation vient d’être envoyé.',
			]
		);
	}

	public function showResetPassword(): void
	{
		$token = (string) ($_GET['token'] ?? '');
		if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
			$this->renderForm('forgot-password', 'Ce lien de réinitialisation est invalide ou expiré.');
			return;
		}

		$this->renderForm('reset-password', null, ['token' => $token]);
	}

	public function resetPassword(): void
	{
		$this->verifyCsrf('reset-password');
		$token = (string) ($_POST['token'] ?? '');
		$password = (string) ($_POST['password'] ?? '');
		$confirmation = (string) ($_POST['password_confirmation'] ?? '');
		$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';

		if (!AuthRateLimiter::consume('password-reset-confirm', ['ip' => $ip], 10, 3600)) {
			$this->renderForm('reset-password', 'Trop de tentatives. Veuillez réessayer plus tard.', ['token' => $token]);
			return;
		}
		if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || strlen($password) < 8 || $password !== $confirmation) {
			$this->renderForm('reset-password', 'Vérifiez le lien et saisissez deux fois un mot de passe d’au moins 8 caractères.', ['token' => $token]);
			return;
		}
		if (!PasswordReset::consume($token, $password)) {
			$this->renderForm('forgot-password', 'Ce lien de réinitialisation est invalide ou expiré.');
			return;
		}

		Flash::set('success', 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.');
		$this->app->redirect('/login');
	}

	public function showVerificationResend(): void
	{
		$this->renderForm('verify-email-resend');
	}

	public function resendVerification(): void
	{
		$this->verifyCsrf('verify-email-resend');
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$rateAllowed = AuthRateLimiter::consume(
			'email-verification-resend',
			AuthRateLimiter::requestIdentifiers($email),
			3,
			3600
		);

		if ($rateAllowed && filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$user = User::findForVerification($email);
			if ($user !== null) {
				$token = bin2hex(random_bytes(32));
				$isEmailChange = $user['pending_email'] === $email;
				EmailVerification::issue((int) $user['id'], $email, $token, time() + 86400, $isEmailChange);
				$url = AuthEmail::applicationUrl('/email/verify?token=' . rawurlencode($token));
				try {
					AuthEmail::send($email, 'Vérifiez votre adresse e-mail', "Pour confirmer cette adresse e-mail, ouvrez ce lien (valable 24 heures) :\n$url");
				} catch (RuntimeException $exception) {
					error_log($exception->getMessage());
				}
			}
		}

		$this->renderForm(
			'verify-email-resend',
			null,
			[
				'email' => $email,
				'notice' => 'Si cette adresse attend une vérification, un nouveau lien vient d’être envoyé.',
			]
		);
	}

	public function verifyEmail(): void
	{
		$token = (string) ($_GET['token'] ?? '');
		$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';
		if (!preg_match('/\A[a-f0-9]{64}\z/', $token)
			|| !AuthRateLimiter::consume('email-verification-confirm', ['ip' => $ip], 10, 3600)
			|| !EmailVerification::consume($token)
		) {
			Flash::set('error', 'Ce lien de vérification est invalide, expiré ou déjà utilisé.');
			$this->app->redirect('/login');
			return;
		}

		Flash::set('success', 'Votre adresse e-mail est vérifiée. Vous pouvez vous connecter.');
		$this->app->redirect('/login');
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
