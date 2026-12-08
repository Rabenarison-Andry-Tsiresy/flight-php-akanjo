<?php
// [A] Modèle OrderLine : lecture des lignes (l'écriture se fait via Order::create)
namespace App\Models;

use Flight;

class OrderLine
{
    public static function byOrder(int $orderId): array
    {
        $stmt = Flight::db()->prepare(
            'SELECT ol.*, p.name AS product_name, p.size, p.color, (ol.quantity * ol.unit_price) AS subtotal
             FROM order_lines ol JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = ? ORDER BY ol.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
