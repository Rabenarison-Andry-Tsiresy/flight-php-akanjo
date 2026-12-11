<?php

namespace app\Helpers;

use Flight;

class AuthRateLimiter
{
	public static function consume(string $action, array $identifiers, int $limit, int $windowSeconds): bool
	{
		$db = Flight::db();
		$now = time();
		$allowed = true;

		foreach ($identifiers as $type => $identifier) {
			$subjectHash = hash('sha256', $type . ':' . strtolower(trim((string) $identifier)));
			$stmt = $db->prepare(
				'INSERT INTO auth_rate_limits (action, subject_hash, window_started_at, attempts)
				 VALUES (?, ?, ?, 1)
				 ON CONFLICT(action, subject_hash) DO UPDATE SET
					attempts = CASE WHEN window_started_at <= ? THEN 1 ELSE attempts + 1 END,
					window_started_at = CASE WHEN window_started_at <= ? THEN ? ELSE window_started_at END'
			);
			$windowStart = $now - $windowSeconds;
			$stmt->execute([$action, $subjectHash, $now, $windowStart, $windowStart, $now]);

			$stmt = $db->prepare('SELECT attempts FROM auth_rate_limits WHERE action = ? AND subject_hash = ?');
			$stmt->execute([$action, $subjectHash]);
			$allowed = ((int) $stmt->fetchColumn() <= $limit) && $allowed;
		}

		$db->prepare('DELETE FROM auth_rate_limits WHERE window_started_at < ?')
			->execute([$now - 86400]);

		return $allowed;
	}

	public static function requestIdentifiers(string $email): array
	{
		$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
		return ['email' => $email, 'ip' => $ip ?: 'unknown'];
	}
}
