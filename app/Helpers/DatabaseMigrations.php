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
				self::createAuditLogSchema($db);
				self::createPasswordResetSchema($db);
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
				self::createOrderStatusHistorySchema($db);
				self::createEmailVerificationSchema($db);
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
				self::addProductImageColumn($db);
				$db->exec('PRAGMA user_version = 5');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 6) {
			$db->beginTransaction();
			try {
				self::createAuditLogSchema($db);
				self::createPasswordResetSchema($db);
				self::createOrderStatusHistorySchema($db);
				self::createEmailVerificationSchema($db);
				self::addProductImageColumn($db);
				$db->exec('PRAGMA user_version = 6');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 7 || !self::auditLogSchemaSupportsTrash($db)) {
			$foreignKeysEnabled = (int) $db->query('PRAGMA foreign_keys')->fetchColumn() === 1;
			$db->exec('PRAGMA foreign_keys = OFF');
			try {
				$db->beginTransaction();
				try {
					self::migrateAuditLogSchemaForTrash($db);
					if ($version < 7) {
						$db->exec('PRAGMA user_version = 7');
					}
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
				throw new \RuntimeException('Trash migration left invalid foreign-key references.');
			}
		}

		$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
		if ($version < 8) {
			$db->beginTransaction();
			try {
				self::createUserPreferenceSchema($db);
				$db->exec('PRAGMA user_version = 8');
				$db->commit();
			} catch (Throwable $exception) {
				if ($db->inTransaction()) {
					$db->rollBack();
				}
				throw $exception;
			}
		} else {
			self::createUserPreferenceSchema($db);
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

	private static function createAuditLogSchema(PDO $db): void
	{
		$db->exec(
			"CREATE TABLE IF NOT EXISTS audit_logs (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
				action TEXT NOT NULL CHECK (action IN (
					'login_failed',
					'product_deleted',
					'user_deleted',
					'user_role_changed',
					'category_deleted'
				)),
				entity_type TEXT NOT NULL CHECK (entity_type IN ('user', 'product', 'category')),
				entity_id INTEGER,
				details TEXT NOT NULL DEFAULT '{}',
				created_at TEXT NOT NULL DEFAULT (datetime('now'))
			)"
		);
		$db->exec('CREATE INDEX IF NOT EXISTS idx_audit_logs_created_at ON audit_logs(created_at DESC)');
		$db->exec('CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action)');
		$db->exec('CREATE INDEX IF NOT EXISTS idx_audit_logs_entity ON audit_logs(entity_type, entity_id)');
	}

	private static function migrateAuditLogSchemaForTrash(PDO $db): void
	{
		$db->exec(
			"CREATE TABLE audit_logs_v7 (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
				action TEXT NOT NULL CHECK (action IN (
					'login_failed',
					'product_deleted',
					'user_deleted',
					'user_role_changed',
					'category_deleted',
					'entity_restored',
					'entity_permanently_deleted'
				)),
				entity_type TEXT NOT NULL CHECK (entity_type IN ('user', 'product', 'customer', 'category')),
				entity_id INTEGER,
				details TEXT NOT NULL DEFAULT '{}',
				created_at TEXT NOT NULL DEFAULT (datetime('now'))
			)"
		);
		$db->exec(
			'INSERT INTO audit_logs_v7 (id, actor_id, action, entity_type, entity_id, details, created_at)
			 SELECT id, actor_id, action, entity_type, entity_id, details, created_at FROM audit_logs'
		);
		$db->exec('DROP TABLE audit_logs');
		$db->exec('ALTER TABLE audit_logs_v7 RENAME TO audit_logs');
		$db->exec('CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at DESC)');
		$db->exec('CREATE INDEX idx_audit_logs_action ON audit_logs(action)');
		$db->exec('CREATE INDEX idx_audit_logs_entity ON audit_logs(entity_type, entity_id)');
	}

	private static function auditLogSchemaSupportsTrash(PDO $db): bool
	{
		$schema = $db->query(
			"SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'audit_logs'"
		)->fetchColumn();

		return is_string($schema)
			&& strpos($schema, 'entity_restored') !== false
			&& strpos($schema, "'customer'") !== false;
	}

	private static function createPasswordResetSchema(PDO $db): void
	{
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
	}

	private static function createOrderStatusHistorySchema(PDO $db): void
	{
		$db->exec(
			"CREATE TABLE IF NOT EXISTS order_status_history (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
				old_status TEXT CHECK (old_status IS NULL OR old_status IN (
					'en_attente',
					'payee',
					'livree',
					'annulee'
				)),
				new_status TEXT NOT NULL CHECK (new_status IN (
					'en_attente',
					'payee',
					'livree',
					'annulee'
				)),
				changed_by_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
				changed_at TEXT NOT NULL DEFAULT (datetime('now'))
			)"
		);
		$db->exec('CREATE INDEX IF NOT EXISTS idx_order_status_history_order ON order_status_history(order_id, id)');
		$db->exec('CREATE INDEX IF NOT EXISTS idx_order_status_history_actor ON order_status_history(changed_by_user_id)');
	}

	private static function createEmailVerificationSchema(PDO $db): void
	{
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
	}

	private static function addProductImageColumn(PDO $db): void
	{
		self::addColumn($db, 'products', 'image_path', 'TEXT');
	}

	private static function createUserPreferenceSchema(PDO $db): void
	{
		$db->exec(
			"CREATE TABLE IF NOT EXISTS user_preferences (
				user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
				language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
				notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
				updated_at TEXT NOT NULL DEFAULT (datetime('now'))
			)"
		);
	}
}
