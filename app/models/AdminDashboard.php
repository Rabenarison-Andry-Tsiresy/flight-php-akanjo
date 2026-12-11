<?php

namespace app\models;

use Flight;

class AdminDashboard
{
	public static function overview(): array
	{
		$stats = self::summary();
		return [
			'stats' => $stats,
			'revenue_by_day' => self::revenueByDay(),
			'orders_by_status' => self::ordersByStatus(),
			'products_by_category' => self::productsByCategory(),
			'top_products' => self::topProducts(),
			'alerts' => self::alerts((int) $stats['products_out_of_stock']),
			'recent' => self::recentActivity(),
		];
	}

	private static function summary(): array
	{
		return Flight::db()->query(
			"SELECT
				(SELECT COUNT(*) FROM products WHERE deleted_at IS NULL) AS products_total,
				(SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock > 0) AS products_available,
				(SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock = 0) AS products_out_of_stock,
				(SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL) AS customers_total,
				COUNT(o.id) AS orders_total,
				COALESCE(SUM(CASE WHEN o.status = 'en_attente' THEN 1 ELSE 0 END), 0) AS orders_pending,
				COALESCE(SUM(CASE WHEN o.status = 'payee' THEN 1 ELSE 0 END), 0) AS orders_paid,
				COALESCE(SUM(CASE WHEN o.status = 'livree' THEN 1 ELSE 0 END), 0) AS orders_delivered,
				COALESCE(SUM(CASE WHEN o.status IN ('payee', 'livree') THEN o.total ELSE 0 END), 0) AS revenue_total
			FROM orders o"
		)->fetch();
	}

	private static function revenueByDay(): array
	{
		return Flight::db()->query(
			"WITH RECURSIVE calendar(day, offset) AS (
				SELECT date('now', '-29 days'), 0
				UNION ALL
				SELECT date(day, '+1 day'), offset + 1 FROM calendar WHERE offset < 29
			),
			revenue AS (
				SELECT date(created_at) AS day, SUM(total) AS amount
				FROM orders
				WHERE status IN ('payee', 'livree')
					AND created_at >= date('now', '-29 days')
				GROUP BY date(created_at)
			)
			SELECT calendar.day, COALESCE(revenue.amount, 0) AS revenue
			FROM calendar
			LEFT JOIN revenue ON revenue.day = calendar.day
			ORDER BY calendar.day"
		)->fetchAll();
	}

	private static function ordersByStatus(): array
	{
		return Flight::db()->query(
			'SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY status'
		)->fetchAll();
	}

	private static function productsByCategory(): array
	{
		return Flight::db()->query(
			'SELECT c.id, c.name, COUNT(p.id) AS total
			 FROM categories c
			 LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
			 GROUP BY c.id, c.name
			 ORDER BY total DESC, c.name'
		)->fetchAll();
	}

	private static function topProducts(): array
	{
		return Flight::db()->query(
			"SELECT p.id, p.name, SUM(ol.quantity) AS quantity_sold
			 FROM products p
			 JOIN order_lines ol ON ol.product_id = p.id
			 JOIN orders o ON o.id = ol.order_id AND o.status IN ('payee', 'livree')
			 WHERE p.deleted_at IS NULL
			 GROUP BY p.id, p.name
			 ORDER BY quantity_sold DESC, p.name
			 LIMIT 5"
		)->fetchAll();
	}

	private static function alerts(int $outOfStockCount): array
	{
		$db = Flight::db();
		$lowStock = $db->prepare(
			'SELECT id, name, stock FROM products
			 WHERE deleted_at IS NULL AND stock <= :threshold
			 ORDER BY stock, name LIMIT 5'
		);
		$lowStock->execute([':threshold' => Product::LOW_STOCK_THRESHOLD]);

		$overdueOrders = $db->query(
			"SELECT o.id, o.created_at, o.total, c.name AS customer_name
			 FROM orders o
			 JOIN customers c ON c.id = o.customer_id
			 WHERE o.status = 'en_attente'
				AND o.created_at <= datetime('now', '-48 hours')
			 ORDER BY o.created_at, o.id
			 LIMIT 5"
		);

		$lowStockCount = $db->prepare(
			'SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock <= :threshold'
		);
		$lowStockCount->execute([':threshold' => Product::LOW_STOCK_THRESHOLD]);

		$overdueCount = (int) $db->query(
			"SELECT COUNT(*) FROM orders
			 WHERE status = 'en_attente'
				AND created_at <= datetime('now', '-48 hours')"
		)->fetchColumn();

		return [
			'low_stock_count' => (int) $lowStockCount->fetchColumn(),
			'low_stock_products' => $lowStock->fetchAll(),
			'out_of_stock_count' => $outOfStockCount,
			'overdue_orders_count' => $overdueCount,
			'overdue_orders' => $overdueOrders->fetchAll(),
		];
	}

	private static function recentActivity(): array
	{
		$db = Flight::db();

		return [
			'orders' => $db->query(
				'SELECT o.id, o.status, o.total, o.created_at, c.name AS customer_name
				 FROM orders o
				 JOIN customers c ON c.id = o.customer_id
				 ORDER BY o.created_at DESC, o.id DESC LIMIT 5'
			)->fetchAll(),
			'customers' => $db->query(
				'SELECT c.id, c.name, COALESCE(c.email, u.email) AS email, c.created_at
				 FROM customers c
				 LEFT JOIN users u ON u.id = c.user_id
				 WHERE c.deleted_at IS NULL
				 ORDER BY c.created_at DESC, c.id DESC LIMIT 5'
			)->fetchAll(),
			'products' => $db->query(
				'SELECT id, name, stock, created_at FROM products
				 WHERE deleted_at IS NULL
				 ORDER BY created_at DESC, id DESC LIMIT 5'
			)->fetchAll(),
			'audit' => $db->query(
				'SELECT a.id, a.action, a.entity_type, a.entity_id, a.created_at, u.name AS actor_name
				 FROM audit_logs a
				 LEFT JOIN users u ON u.id = a.actor_id
				 ORDER BY a.id DESC LIMIT 5'
			)->fetchAll(),
		];
	}
}
