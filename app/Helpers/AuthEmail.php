<?php

namespace app\Helpers;

use RuntimeException;

class AuthEmail
{
	public static function send(string $recipient, string $subject, string $body): void
	{
		$environment = strtolower((string) (getenv('APP_ENV') ?: 'development'));
		$mode = strtolower((string) (getenv('AUTH_MAIL_MODE') ?: ($environment === 'production' ? 'mail' : 'simulated')));
		$record = sprintf("[%s] To: %s\nSubject: %s\n\n%s\n\n", gmdate('c'), $recipient, $subject, $body);

		if ($mode === 'simulated') {
			$logPath = dirname(__DIR__, 2) . '/app/log/auth-mail.log';
			if (file_put_contents($logPath, $record, FILE_APPEND | LOCK_EX) === false) {
				throw new RuntimeException('Unable to write the simulated authentication email.');
			}
			return;
		}

		if ($mode !== 'mail') {
			throw new RuntimeException('AUTH_MAIL_MODE must be "simulated" or "mail".');
		}

		$sender = trim((string) (getenv('AUTH_MAIL_FROM') ?: ''));
		if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
			throw new RuntimeException('AUTH_MAIL_FROM must be a valid email address when mail delivery is enabled.');
		}

		$headers = "From: {$sender}\r\nContent-Type: text/plain; charset=UTF-8";
		if (!mail($recipient, $subject, $body, $headers)) {
			throw new RuntimeException('The authentication email could not be sent.');
		}
	}

	public static function applicationUrl(string $path): string
	{
		$environment = strtolower((string) (getenv('APP_ENV') ?: 'development'));
		$configuredUrl = getenv('APP_URL');
		if ($environment === 'production' && ($configuredUrl === false || trim($configuredUrl) === '')) {
			throw new RuntimeException('APP_URL must be configured in production.');
		}
		if ($configuredUrl === false || trim($configuredUrl) === '') {
			$requestHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
			if (preg_match('/\A(?:localhost|127\.0\.0\.1)(?::([1-9][0-9]{0,4}))?\z/i', $requestHost, $matches)
				&& (!isset($matches[1]) || (int) $matches[1] <= 65535)
			) {
				$scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
				$configuredUrl = $scheme . '://' . $requestHost;
			} else {
				$configuredUrl = 'http://localhost:8000';
			}
		}
		$baseUrl = rtrim($configuredUrl, '/');
		if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array(parse_url($baseUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
			throw new RuntimeException('APP_URL must be an absolute HTTP or HTTPS URL.');
		}

		return $baseUrl . $path;
	}
}
