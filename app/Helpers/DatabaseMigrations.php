<?php

namespace App\Helpers;

use PDO;
use Throwable;

class DatabaseMigrations
{
	public static function apply(PDO $db): void
	{
		if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 1) {
			return;
		}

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

	private static function addColumn(PDO $db, string $table, string $column, string $definition): void
	{
		$columns = $db->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
		if (!in_array($column, $columns, true)) {
			$db->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
		}
	}
}
