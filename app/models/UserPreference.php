<?php

namespace app\models;

use Flight;
use InvalidArgumentException;
use RuntimeException;

class UserPreference
{
	public const LANGUAGES = ['fr', 'en'];

	public static function getOrCreate(int $userId): array
	{
		$insert = Flight::db()->prepare(
			'INSERT INTO user_preferences (user_id) VALUES (?) ON CONFLICT(user_id) DO NOTHING'
		);
		$insert->execute([$userId]);

		$stmt = Flight::db()->prepare(
			'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?'
		);
		$stmt->execute([$userId]);
		$preference = $stmt->fetch();
		if ($preference === false) {
			throw new RuntimeException('Unable to load user preferences.');
		}

		return [
			'language' => $preference['language'],
			'notifications_enabled' => (bool) $preference['notifications_enabled'],
		];
	}

	public static function save(int $userId, string $language, bool $notificationsEnabled): array
	{
		if (!in_array($language, self::LANGUAGES, true)) {
			throw new InvalidArgumentException('Unsupported preference language.');
		}

		$stmt = Flight::db()->prepare(
			"INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
			 VALUES (?, ?, ?, datetime('now'))
			 ON CONFLICT(user_id) DO UPDATE SET
				language = excluded.language,
				notifications_enabled = excluded.notifications_enabled,
				updated_at = datetime('now')"
		);
		$stmt->execute([$userId, $language, $notificationsEnabled ? 1 : 0]);

		return self::getOrCreate($userId);
	}
}
