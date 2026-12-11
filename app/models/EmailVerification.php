<?php

namespace app\models;

use Flight;

class EmailVerification
{
	public static function issue(int $userId, string $targetEmail, string $token, int $expiresAt, bool $emailChange = false): void
	{
		$db = Flight::db();
		$db->beginTransaction();
		try {
			if ($emailChange) {
				$stmt = $db->prepare(
					'UPDATE users SET pending_email = ? WHERE id = ? AND deleted_at IS NULL AND email_verified_at IS NOT NULL'
				);
				$stmt->execute([$targetEmail, $userId]);
				if ($stmt->rowCount() !== 1) {
					$db->rollBack();
					return;
				}
			}

			$db->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([$userId]);
			$stmt = $db->prepare(
				'INSERT INTO email_verification_tokens (user_id, target_email, token_hash, expires_at, created_at)
				 VALUES (?, ?, ?, ?, ?)'
			);
			$stmt->execute([$userId, $targetEmail, hash('sha256', $token), $expiresAt, time()]);
			$db->commit();
		} catch (\Throwable $exception) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $exception;
		}
	}

	public static function consume(string $token): bool
	{
		$db = Flight::db();
		$db->beginTransaction();
		try {
			$stmt = $db->prepare(
				'SELECT user_id, target_email FROM email_verification_tokens WHERE token_hash = ? AND expires_at > ?'
			);
			$stmt->execute([hash('sha256', $token), time()]);
			$verification = $stmt->fetch();
			if (!$verification) {
				$db->commit();
				return false;
			}

			$stmt = $db->prepare(
				'SELECT email, pending_email FROM users WHERE id = ? AND deleted_at IS NULL'
			);
			$stmt->execute([(int) $verification['user_id']]);
			$user = $stmt->fetch();
			if (!$user
				|| ($user['pending_email'] !== null && $user['pending_email'] !== $verification['target_email'])
				|| ($user['pending_email'] === null && $user['email'] !== $verification['target_email'])
			) {
				$db->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')
					->execute([(int) $verification['user_id']]);
				$db->commit();
				return false;
			}

			$stmt = $db->prepare('SELECT 1 FROM users WHERE email = ? AND id != ?');
			$stmt->execute([$verification['target_email'], (int) $verification['user_id']]);
			if ($stmt->fetchColumn()) {
				$db->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')
					->execute([(int) $verification['user_id']]);
				$db->prepare('UPDATE users SET pending_email = NULL WHERE id = ?')
					->execute([(int) $verification['user_id']]);
				$db->commit();
				return false;
			}

			$stmt = $db->prepare(
				'UPDATE users SET email = ?, email_verified_at = datetime(\'now\'), pending_email = NULL
				 WHERE id = ? AND deleted_at IS NULL'
			);
			$stmt->execute([$verification['target_email'], (int) $verification['user_id']]);
			$db->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')
				->execute([(int) $verification['user_id']]);
			$db->commit();
			return true;
		} catch (\Throwable $exception) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $exception;
		}
	}
}
