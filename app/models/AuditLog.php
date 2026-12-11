<?php

namespace app\models;

use Flight;
use InvalidArgumentException;
use RuntimeException;

class AuditLog
{
	public const ACTIONS = [
		'login_failed',
		'product_deleted',
		'user_deleted',
		'user_role_changed',
		'category_deleted',
		'entity_restored',
		'entity_permanently_deleted',
	];

	public const ENTITY_TYPES = ['user', 'product', 'customer', 'category'];

	private const DETAIL_FIELDS = ['reason', 'old_role', 'new_role', 'deletion'];

	public static function record(
		string $action,
		?int $actorId,
		string $entityType,
		?int $entityId,
		array $details = []
	): void {
		if (!in_array($action, self::ACTIONS, true) || !in_array($entityType, self::ENTITY_TYPES, true)) {
			throw new InvalidArgumentException('Unsupported audit event.');
		}

		$safeDetails = [];
		foreach ($details as $key => $value) {
			if (in_array($key, self::DETAIL_FIELDS, true) && is_string($value) && strlen($value) <= 80) {
				$safeDetails[$key] = $value;
			}
		}
		$encodedDetails = json_encode($safeDetails);
		if ($encodedDetails === false) {
			throw new RuntimeException('Audit event details could not be encoded.');
		}

		$stmt = Flight::db()->prepare(
			'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details)
			 VALUES (?, ?, ?, ?, ?)'
		);
		$stmt->execute([$actorId, $action, $entityType, $entityId, $encodedDetails]);
	}

	public static function paginate(array $filters, int $page, int $perPage = 20): array
	{
		$conditions = [];
		$params = [];
		foreach (['action', 'entity_type'] as $field) {
			if (!empty($filters[$field])) {
				$conditions[] = $field . ' = :' . $field;
				$params[':' . $field] = $filters[$field];
			}
		}
		if (!empty($filters['date_from'])) {
			$conditions[] = 'created_at >= :date_from';
			$params[':date_from'] = $filters['date_from'] . ' 00:00:00';
		}
		if (!empty($filters['date_to'])) {
			$conditions[] = "created_at < datetime(:date_to, '+1 day')";
			$params[':date_to'] = $filters['date_to'];
		}

		$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
		$count = Flight::db()->prepare('SELECT COUNT(*) FROM audit_logs' . $where);
		$count->execute($params);
		$total = (int) $count->fetchColumn();

		$page = max(1, $page);
		$perPage = min(100, max(1, $perPage));
		$stmt = Flight::db()->prepare(
			'SELECT id, actor_id, action, entity_type, entity_id, details, created_at
			 FROM audit_logs' . $where . '
			 ORDER BY id DESC LIMIT :limit OFFSET :offset'
		);
		foreach ($params as $name => $value) {
			$stmt->bindValue($name, $value);
		}
		$stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
		$stmt->bindValue(':offset', ($page - 1) * $perPage, \PDO::PARAM_INT);
		$stmt->execute();

		return [
			'entries' => $stmt->fetchAll(),
			'total' => $total,
		];
	}
}
