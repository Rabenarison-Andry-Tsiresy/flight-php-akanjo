<?php

namespace App\Helpers;

use PDO;
use Throwable;

class DatabaseMigrations
{
	public static function apply(PDO $db): void
	{
		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();

		if ($version < 1) {
			$db->beginTransaction();
			try {
				self::addColumn($db, 'customers', 'user_id', 'INTEGER REFERENCES users(id) ON DELETE SET NULL');
				self::addColumn($db, 'orders', 'delivery_phone', 'TEXT');
				self::addColumn($db, 'orders', 'delivery_address', 'TEXT');
				self::addColumn($db, 'orders', 'payment_method', "TEXT NOT NULL DEFAULT 'a_la_livraison' CHECK (payment_method = 'a_la_livraison')");
				$db->exec(
					'CREATE UNIQUE INDEX IF NOT EXISTS idx_customers_user_id_active
					 ON customers(user_id) WHERE user_id IS NOT NULL AND deleted_at IS NULL'
				);
				$db->exec('PRAGMA user_version = 1');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 2) {
			$foreignKeysEnabled = (int) $db->query('PRAGMA foreign_keys')->fetchColumn() === 1;
			$db->exec('PRAGMA foreign_keys = OFF');
			try {
				$db->beginTransaction();
				try {
					self::migrateUserRoles($db);
					$db->exec('PRAGMA user_version = 2');
					$db->commit();
				} catch (Throwable $exception) {
					if ($db->inTransaction()) {
						$db->rollBack();
					}
					throw $exception;
				}
			} finally {
				$db->exec('PRAGMA foreign_keys = ' . ($foreignKeysEnabled ? 'ON' : 'OFF'));
			}

			if ($db->query('PRAGMA foreign_key_check')->fetch()) {
				throw new \RuntimeException('User role migration left invalid foreign-key references.');
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 3) {
			$db->beginTransaction();
			try {
				$db->exec(
					'CREATE TABLE IF NOT EXISTS password_reset_tokens (
						user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
						token_hash TEXT NOT NULL UNIQUE,
						expires_at INTEGER NOT NULL,
						created_at INTEGER NOT NULL
					)'
				);
				$db->exec(
					'CREATE TABLE IF NOT EXISTS auth_rate_limits (
						action TEXT NOT NULL,
						subject_hash TEXT NOT NULL,
						window_started_at INTEGER NOT NULL,
						attempts INTEGER NOT NULL,
						PRIMARY KEY (action, subject_hash)
					)'
				);
				$db->exec('PRAGMA user_version = 3');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 4) {
			$db->beginTransaction();
			try {
				self::addColumn($db, 'users', 'email_verified_at', 'TEXT');
				self::addColumn($db, 'users', 'pending_email', 'TEXT');
				$db->exec("UPDATE users SET email_verified_at = datetime('now') WHERE email_verified_at IS NULL");
				$db->exec(
					'CREATE TABLE IF NOT EXISTS email_verification_tokens (
						user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
						target_email TEXT NOT NULL,
						token_hash TEXT NOT NULL UNIQUE,
						expires_at INTEGER NOT NULL,
						created_at INTEGER NOT NULL
					)'
				);
				$db->exec('PRAGMA user_version = 4');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 5) {
			$db->beginTransaction();
			try {
				self::addColumn($db, 'products', 'image_path', 'TEXT');
				$db->exec('PRAGMA user_version = 5');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}
	}

	private static function migrateUserRoles(PDO $db): void
	{
		$columns = $db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$deletedAt = in_array('deleted_at', $columns, true) ? 'deleted_at' : 'NULL';

		$db->exec(
			"CREATE TABLE users_v2 (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				name TEXT NOT NULL,
				email TEXT NOT NULL UNIQUE,
				password_hash TEXT NOT NULL,
				role TEXT NOT NULL DEFAULT 'utilisateur'
					CHECK (role IN ('utilisateur', 'vendeur', 'administrateur')),
				created_at TEXT NOT NULL DEFAULT (datetime('now')),
				deleted_at TEXT
			)"
		);
		$db->exec(
			"INSERT INTO users_v2 (id, name, email, password_hash, role, created_at, deleted_at)
			 SELECT id, name, email, password_hash,
				CASE role WHEN 'gestionnaire' THEN 'vendeur' ELSE role END,
				created_at, $deletedAt
			 FROM users"
		);
		$db->exec('DROP TABLE users');
		$db->exec('ALTER TABLE users_v2 RENAME TO users');
	}

	private static function addColumn(PDO $db, string $table, string $column, string $definition): void
	{
		$columns = $db->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
		if (!in_array($column, $columns, true)) {
			$db->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
		}
	}
}
