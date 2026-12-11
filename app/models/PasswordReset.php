<?php

namespace app\models;

use Flight;

class PasswordReset
{
	public static function issue(int $userId, string $token, int $expiresAt): void
	{
		$db = Flight::db();
		$stmt = $db->prepare(
			'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
			 VALUES (?, ?, ?, ?)
			 ON CONFLICT(user_id) DO UPDATE SET token_hash = excluded.token_hash,
				expires_at = excluded.expires_at, created_at = excluded.created_at'
		);
		$stmt->execute([$userId, hash('sha256', $token), $expiresAt, time()]);
	}

	public static function consume(string $token, string $newPassword): bool
	{
		$db = Flight::db();
		$db->beginTransaction();
		try {
			$stmt = $db->prepare(
				'SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > ?'
			);
			$stmt->execute([hash('sha256', $token), time()]);
			$userId = $stmt->fetchColumn();
			if ($userId === false) {
				$db->commit();
				return false;
			}

			$stmt = $db->prepare(
				'UPDATE users SET password_hash = ? WHERE id = ? AND deleted_at IS NULL'
			);
			$stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $userId]);
			if ($stmt->rowCount() !== 1) {
				$db->rollBack();
				return false;
			}

			$db->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([(int) $userId]);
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
