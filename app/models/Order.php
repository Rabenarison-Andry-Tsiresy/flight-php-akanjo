<?php
// [A] Modèle Order : création transactionnelle (lignes + total + stock)
namespace App\Models;

use app\models\Customer;
use Flight;
use PDO;

class Order
{
    public const OVERDUE_AFTER_DAYS = 7;
    public const STATUSES = ['en_attente', 'payee', 'livree', 'annulee'];
    public const STATUS_LABELS = [
        'en_attente' => 'En attente',
        'payee' => 'Payée',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];
    private const ALLOWED_STATUS_TRANSITIONS = [
        'en_attente' => ['payee', 'annulee'],
        'payee' => ['livree'],
        'livree' => [],
        'annulee' => [],
    ];

    public static function paginate(int $page, int $perPage, ?string $status = null, ?int $customerId = null, bool $overdue = false): array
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
        if ($overdue) {
            $where .= " AND o.status = 'en_attente' AND o.created_at <= datetime('now', '-48 hours')";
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

    public static function all(): array
    {
        $stmt = Flight::db()->prepare(
            'SELECT o.*, c.name AS customer_name, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function updateDeliveryInfo(int $id, ?string $phone, ?string $address): bool
    {
        $stmt = Flight::db()->prepare(
            'UPDATE orders SET delivery_phone = ?, delivery_address = ? WHERE id = ?'
        );
        $stmt->execute([$phone, $address, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function overduePending(): array
    {
        $stmt = Flight::db()->prepare(
            "SELECT o.id, o.status, o.created_at, o.total, c.name AS customer_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.status = 'en_attente'
               AND o.created_at <= datetime('now', :cutoff)
             ORDER BY o.created_at ASC, o.id ASC"
        );
        $stmt->execute([':cutoff' => '-' . self::OVERDUE_AFTER_DAYS . ' days']);
        return $stmt->fetchAll();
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

    public static function findForUser(int $id, int $userId): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT o.*, c.name AS customer_name, u.email AS customer_email
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = ? AND o.user_id = ?'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public static function historyForUser(int $userId): array
    {
        $db = Flight::db();
        $ordersStatement = $db->prepare(
            'SELECT o.*, c.name AS customer_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $ordersStatement->execute([$userId]);
        $orders = $ordersStatement->fetchAll();
        if ($orders === []) {
            return [];
        }

        $linesStatement = $db->prepare(
            'SELECT ol.order_id, ol.product_id, ol.quantity, ol.unit_price,
                    p.name AS product_name, p.size, p.color,
                    (ol.quantity * ol.unit_price) AS subtotal
             FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id
             JOIN products p ON p.id = ol.product_id
             WHERE o.user_id = ?
             ORDER BY ol.order_id DESC, ol.id'
        );
        $linesStatement->execute([$userId]);
        $linesByOrder = [];
        foreach ($linesStatement->fetchAll() as $line) {
            $linesByOrder[(int) $line['order_id']][] = $line;
        }

        foreach ($orders as &$order) {
            $order['lines'] = $linesByOrder[(int) $order['id']] ?? [];
        }
        unset($order);

        return $orders;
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
     * Lance une \DomainException si les lignes sont invalides ou si le stock est insuffisant.
     */
    public static function create(int $customerId, int $userId, array $lines, ?string $deliveryPhone = null, ?string $deliveryAddress = null): int
    {
        return self::placeOrder($customerId, $userId, $lines, null, $deliveryPhone, $deliveryAddress);
    }

    public static function createForUser(int $userId, array $lines, array $customerData): int
    {
        return self::placeOrder(null, $userId, $lines, $customerData);
    }

    private static function placeOrder(?int $customerId, int $userId, array $lines, ?array $customerData, ?string $deliveryPhone = null, ?string $deliveryAddress = null): int
    {
        if (empty($lines)) {
            throw new \DomainException('La commande doit contenir au moins une ligne.');
        }

        $normalizedLines = [];
        $seenProducts = [];
        foreach ($lines as $line) {
            if (!is_array($line)
                || !isset($line['product_id'], $line['quantity'])
                || !is_int($line['product_id'])
                || !is_int($line['quantity'])
                || $line['product_id'] < 1
                || $line['quantity'] < 1
            ) {
                throw new \DomainException('Les articles ou les quantités de la commande sont invalides.');
            }
            if (isset($seenProducts[$line['product_id']])) {
                throw new \DomainException('Un même produit ne peut apparaître qu’une fois dans la commande.');
            }

            $seenProducts[$line['product_id']] = true;
            $normalizedLine = [
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
            ];
            if (array_key_exists('expected_unit_price', $line)) {
                if (!is_int($line['expected_unit_price']) || $line['expected_unit_price'] < 0) {
                    throw new \DomainException('Le prix d’un article est invalide.');
                }
                $normalizedLine['expected_unit_price'] = $line['expected_unit_price'];
            }
            $normalizedLines[] = $normalizedLine;
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            if ($customerData !== null) {
                $customerId = Customer::saveForUser($userId, $customerData);
            }
            if ($customerId === null) {
                throw new \DomainException('Les informations du client sont introuvables.');
            }

            $phone = $customerData['phone'] ?? $deliveryPhone;
            $address = $customerData['address'] ?? $deliveryAddress;
            $db->prepare(
                'INSERT INTO orders
                 (customer_id, user_id, status, delivery_phone, delivery_address, payment_method, total)
                 VALUES (?, ?, ?, ?, ?, ?, 0)'
            )->execute([$customerId, $userId, 'en_attente', $phone, $address, 'a_la_livraison']);
            $orderId = (int) $db->lastInsertId();
            self::recordStatusHistory($db, $orderId, null, 'en_attente', $userId);

            $findProduct = $db->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND deleted_at IS NULL');
            $insertLine  = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $takeStock   = $db->prepare(
                'UPDATE products SET stock = stock - ?
                 WHERE id = ? AND stock >= ? AND deleted_at IS NULL'
            );

            $total = 0;
            foreach ($normalizedLines as $line) {
                $qty = $line['quantity'];
                $findProduct->execute([$line['product_id']]);
                $product = $findProduct->fetch();
                if (!$product) throw new \DomainException('Produit introuvable.');
                if (isset($line['expected_unit_price'])
                    && $line['expected_unit_price'] !== (int) $product['price']
                ) {
                    throw new \DomainException('Le prix d’un produit a changé. Vérifiez le récapitulatif avant de réessayer.');
                }

                $takeStock->execute([$qty, $product['id'], $qty]);
                if ($takeStock->rowCount() === 0) {
                    throw new \DomainException("Stock insuffisant pour « {$product['name']} » (disponible : {$product['stock']}).");
                }

                $insertLine->execute([$orderId, $product['id'], $qty, $product['price']]);
                $total += $qty * $product['price'];
            }

            $db->prepare('UPDATE orders SET total = ? WHERE id = ?')->execute([$total, $orderId]);
            $db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status, ?int $actorUserId = null): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }

        if ($status === 'annulee') {
            if (self::cancelOrder($id, null, false, $actorUserId) !== true) {
                throw new \DomainException('Cette commande ne peut pas être annulée.');
            }
            return;
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            self::transitionStatus($db, $id, $status, $actorUserId);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public static function statusHistoryForOrder(int $orderId): array
    {
        $stmt = Flight::db()->prepare(
            'SELECT old_status, new_status, changed_by_user_id, changed_at
             FROM order_status_history WHERE order_id = ? ORDER BY id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public static function allowedNextStatuses(string $status): array
    {
        return self::ALLOWED_STATUS_TRANSITIONS[$status] ?? [];
    }

    // Annule une commande et remet les produits en stock (transaction)
    public static function cancel(int $id): void
    {
        self::cancelOrder($id, null, false, null);
    }

    public static function cancelForUser(int $id, int $userId): ?bool
    {
        return self::cancelOrder($id, $userId, true, $userId);
    }

    private static function cancelOrder(int $id, ?int $userId, bool $pendingOnly, ?int $actorUserId): ?bool
    {
        $db = Flight::db();
        $db->beginTransaction();
        try {
            $conditions = 'id = ?';
            $params = [$id];
            if ($userId !== null) {
                $conditions .= ' AND user_id = ?';
                $params[] = $userId;
            }

            $order = $db->prepare("SELECT status FROM orders WHERE $conditions");
            $order->execute($params);
            $current = $order->fetch();
            if (!$current) {
                $db->commit();
                return null;
            }
            if ($current['status'] === 'annulee') {
                $db->commit();
                return false;
            }
            if ($pendingOnly && $current['status'] !== 'en_attente') {
                throw new \DomainException('Seules les commandes en attente peuvent être annulées.');
            }
            if (!self::canTransition($current['status'], 'annulee')) {
                throw new \DomainException('Cette commande ne peut pas être annulée.');
            }

            $update = $db->prepare(
                "UPDATE orders SET status = 'annulee' WHERE $conditions AND status = ?"
            );
            $update->execute(array_merge($params, [$current['status']]));
            if ($update->rowCount() !== 1) {
                throw new \DomainException('Le statut de cette commande a changé. Actualisez la page et réessayez.');
            }
            self::recordStatusHistory($db, $id, $current['status'], 'annulee', $actorUserId);

            $lines = $db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = ?');
            $lines->execute([$id]);
            $restock = $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($lines->fetchAll() as $line) {
                $restock->execute([$line['quantity'], $line['product_id']]);
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function transitionStatus(PDO $db, int $orderId, string $newStatus, ?int $actorUserId): void
    {
        $find = $db->prepare('SELECT status FROM orders WHERE id = ?');
        $find->execute([$orderId]);
        $order = $find->fetch();
        if (!$order) {
            throw new \DomainException('Cette commande est introuvable.');
        }
        if (!self::canTransition($order['status'], $newStatus)) {
            throw new \DomainException('Cette transition de statut n’est pas autorisée.');
        }

        $update = $db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $update->execute([$newStatus, $orderId, $order['status']]);
        if ($update->rowCount() !== 1) {
            throw new \DomainException('Le statut de cette commande a changé. Actualisez la page et réessayez.');
        }
        self::recordStatusHistory($db, $orderId, $order['status'], $newStatus, $actorUserId);
    }

    private static function canTransition(string $oldStatus, string $newStatus): bool
    {
        return in_array($newStatus, self::ALLOWED_STATUS_TRANSITIONS[$oldStatus] ?? [], true);
    }

    private static function recordStatusHistory(
        PDO $db,
        int $orderId,
        ?string $oldStatus,
        string $newStatus,
        ?int $actorUserId
    ): void {
        $stmt = $db->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_user_id)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $oldStatus, $newStatus, $actorUserId]);
    }
}
