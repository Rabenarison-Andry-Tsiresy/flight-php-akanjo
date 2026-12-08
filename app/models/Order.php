<?php
// [A] Modèle Order : création transactionnelle (lignes + total + stock)
namespace App\Models;

use Flight;

class Order
{
    public const STATUSES = ['en_attente', 'payee', 'livree', 'annulee'];

    public static function paginate(int $page, int $perPage, ?string $status = null, ?int $customerId = null): array
    {
        $db = Flight::db();
        $where = '1 = 1';
        $params = [];
        if ($status && in_array($status, self::STATUSES, true)) {
            $where .= ' AND o.status = :status';
            $params[':status'] = $status;
        }
        if ($customerId) {
            $where .= ' AND o.customer_id = :cid';
            $params[':cid'] = $customerId;
        }

        $count = $db->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $db->prepare(
            "SELECT o.*, c.name AS customer_name, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE $where ORDER BY o.created_at DESC, o.id DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, ($page - 1) * $perPage), \PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage))];
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT o.*, c.name AS customer_name, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Commandes d'un client (fiche détaillée du client)
    public static function byCustomer(int $customerId): array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC');
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    /**
     * Crée une commande avec ses lignes dans UNE transaction.
     * $lines = [['product_id' => 1, 'quantity' => 2], ...]
     * Lance une \RuntimeException (message lisible) si le stock est insuffisant ou si un produit n'existe pas :
     * le controller attrape l'exception et affiche le message avec Flash::set('error', ...).
     */
    public static function create(int $customerId, int $userId, array $lines): int
    {
        if (empty($lines)) {
            throw new \RuntimeException('La commande doit contenir au moins une ligne.');
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO orders (customer_id, user_id, status, total) VALUES (?, ?, ?, 0)')
               ->execute([$customerId, $userId, 'en_attente']);
            $orderId = (int) $db->lastInsertId();

            $findProduct = $db->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND deleted_at IS NULL');
            $insertLine  = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $takeStock   = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

            $total = 0;
            foreach ($lines as $line) {
                $qty = (int) $line['quantity'];
                if ($qty <= 0) throw new \RuntimeException('Quantité invalide.');

                $findProduct->execute([(int) $line['product_id']]);
                $product = $findProduct->fetch();
                if (!$product) throw new \RuntimeException('Produit introuvable.');

                $takeStock->execute([$qty, $product['id'], $qty]);
                if ($takeStock->rowCount() === 0) {
                    throw new \RuntimeException("Stock insuffisant pour « {$product['name']} » (disponible : {$product['stock']}).");
                }

                $insertLine->execute([$orderId, $product['id'], $qty, $product['price']]);
                $total += $qty * $product['price'];
            }

            $db->prepare('UPDATE orders SET total = ? WHERE id = ?')->execute([$total, $orderId]);
            $db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }
        Flight::db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    // Annule une commande et remet les produits en stock (transaction)
    public static function cancel(int $id): void
    {
        $db = Flight::db();
        $db->beginTransaction();
        try {
            $order = self::find($id);
            if ($order && $order['status'] !== 'annulee') {
                $lines = OrderLine::byOrder($id);
                $restock = $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($lines as $l) $restock->execute([$l['quantity'], $l['product_id']]);
                $db->prepare("UPDATE orders SET status = 'annulee' WHERE id = ?")->execute([$id]);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
