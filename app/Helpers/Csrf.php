<?php

namespace App\Helpers;

class Csrf
{
	public static function token(): string
	{
		if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	public static function verify($submittedToken): bool
	{
		$sessionToken = $_SESSION['csrf_token'] ?? null;
		return is_string($sessionToken)
			&& $sessionToken !== ''
			&& is_string($submittedToken)
			&& hash_equals($sessionToken, $submittedToken);
	}
}
