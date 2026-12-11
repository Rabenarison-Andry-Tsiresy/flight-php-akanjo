<?php
// [B] Requêtes du tableau de bord (lecture seule, aucune écriture)
namespace App\Models;

use Flight;

class Stats
{
    public static function lowStockCount(int $threshold): int
    {
        $stmt = Flight::db()->prepare(
            'SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock <= ?'
        );
        $stmt->execute([$threshold]);
        return (int) $stmt->fetchColumn();
    }

    public static function overdueOrderCount(int $days): int
    {
        $stmt = Flight::db()->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE status = 'en_attente'
               AND created_at <= datetime('now', :cutoff)"
        );
        $stmt->execute([':cutoff' => '-' . $days . ' days']);
        return (int) $stmt->fetchColumn();
    }

    // Chiffre d'affaires du mois courant (commandes payées ou livrées)
    public static function monthlyRevenue(): int
    {
        return (int) Flight::db()->query(
            "SELECT COALESCE(SUM(total), 0) FROM orders
             WHERE status IN ('payee', 'livree') AND strftime('%Y-%m', created_at) = strftime('%Y-%m', 'now')"
        )->fetchColumn();
    }

    public static function pendingOrders(): int
    {
        return (int) Flight::db()->query("SELECT COUNT(*) FROM orders WHERE status = 'en_attente'")->fetchColumn();
    }

    public static function customerCount(): int
    {
        return (int) Flight::db()->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')->fetchColumn();
    }

    // Pour le graphique : ventes par catégorie [['category' => 'Hommes', 'revenue' => 115000], ...]
    public static function salesByCategory(): array
    {
        return Flight::db()->query(
            "SELECT c.name AS category, COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN ol.quantity * ol.unit_price END), 0) AS revenue
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             LEFT JOIN order_lines ol ON ol.product_id = p.id
             LEFT JOIN orders o ON o.id = ol.order_id AND o.status != 'annulee'
             GROUP BY c.id ORDER BY revenue DESC"
        )->fetchAll();
    }
}
