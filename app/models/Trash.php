<?php

namespace app\models;

use Flight;
use InvalidArgumentException;
use PDO;

class Trash
{
	public const TYPES = ['product', 'user', 'customer'];

	private const TABLES = [
		'product' => 'products',
		'user' => 'users',
		'customer' => 'customers',
	];

	public static function paginate(?string $type, int $page, int $perPage = 20): array
	{
		if ($type !== null && !in_array($type, self::TYPES, true)) {
			throw new InvalidArgumentException('Unsupported trash entity type.');
		}

		$queries = [
			"SELECT id, 'product' AS entity_type, name AS label, deleted_at
			 FROM products WHERE deleted_at IS NOT NULL",
			"SELECT id, 'user' AS entity_type, name || ' (' || email || ')' AS label, deleted_at
			 FROM users WHERE deleted_at IS NOT NULL",
			"SELECT id, 'customer' AS entity_type, name AS label, deleted_at
			 FROM customers WHERE deleted_at IS NOT NULL",
		];
		$union = implode(' UNION ALL ', $queries);
		$filter = $type === null ? '' : ' WHERE entity_type = :type';
		$count = Flight::db()->prepare('SELECT COUNT(*) FROM (' . $union . ') deleted_items' . $filter);
		if ($type !== null) {
			$count->bindValue(':type', $type);
		}
		$count->execute();
		$total = (int) $count->fetchColumn();

		$page = max(1, $page);
		$perPage = min(100, max(1, $perPage));
		$stmt = Flight::db()->prepare(
			'SELECT id, entity_type, label, deleted_at FROM (' . $union . ') deleted_items' . $filter . '
			 ORDER BY deleted_at DESC, entity_type, id DESC
			 LIMIT :limit OFFSET :offset'
		);
		if ($type !== null) {
			$stmt->bindValue(':type', $type);
		}
		$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
		$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
		$stmt->execute();

		return [
			'items' => $stmt->fetchAll(),
			'total' => $total,
			'pages' => max(1, (int) ceil($total / $perPage)),
		];
	}

	public static function restore(string $type, int $id): bool
	{
		$table = self::tableFor($type);
		$stmt = Flight::db()->prepare(
			"UPDATE $table SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL"
		);
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1;
	}

	public static function permanentlyDelete(string $type, int $id): bool
	{
		$table = self::tableFor($type);
		$stmt = Flight::db()->prepare(
			"DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL"
		);
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1;
	}

	public static function deletedProductImagePath(int $id): ?string
	{
		$stmt = Flight::db()->prepare(
			'SELECT image_path FROM products WHERE id = ? AND deleted_at IS NOT NULL'
		);
		$stmt->execute([$id]);
		$imagePath = $stmt->fetchColumn();
		return is_string($imagePath) && $imagePath !== '' ? $imagePath : null;
	}

	private static function tableFor(string $type): string
	{
		if (!isset(self::TABLES[$type])) {
			throw new InvalidArgumentException('Unsupported trash entity type.');
		}

		return self::TABLES[$type];
	}
}
