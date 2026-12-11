<?php
// [A] Modèle Customer : suppression logique via deleted_at
namespace App\Models;

use Flight;

class Customer
{
    public static function paginate(int $page, int $perPage, string $search = ''): array
    {
        $db = Flight::db();
        $like = '%' . $search . '%';

        $count = $db->prepare(
            'SELECT COUNT(*)
             FROM customers c
             LEFT JOIN users u ON u.id = c.user_id
             WHERE c.deleted_at IS NULL
               AND (c.name LIKE ? OR c.phone LIKE ? OR COALESCE(c.email, u.email) LIKE ?)'
        );
        $count->execute([$like, $like, $like]);
        $total = (int) $count->fetchColumn();

        $stmt = $db->prepare(
            'SELECT c.*, COALESCE(c.email, u.email) AS account_email
             FROM customers c
             LEFT JOIN users u ON u.id = c.user_id
             WHERE c.deleted_at IS NULL
               AND (c.name LIKE ? OR c.phone LIKE ? OR COALESCE(c.email, u.email) LIKE ?)
             ORDER BY c.name LIMIT ? OFFSET ?'
        );
        $stmt->execute([$like, $like, $like, $perPage, max(0, ($page - 1) * $perPage)]);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage))];
    }

    // Pour les listes déroulantes (formulaire de commande)
    public static function all(): array
    {
        return Flight::db()->query('SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT c.*, COALESCE(c.email, u.email) AS account_email
             FROM customers c
             LEFT JOIN users u ON u.id = c.user_id
             WHERE c.id = ? AND c.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByUserId(int $userId): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT * FROM customers WHERE user_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public static function saveForUser(int $userId, array $data): int
    {
        $customer = self::findByUserId($userId);
        if ($customer) {
            $stmt = Flight::db()->prepare(
                'UPDATE customers
                 SET name = ?, phone = ?, email = NULL, address = ?
                 WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$data['name'], $data['phone'], $data['address'], $customer['id'], $userId]);
            return (int) $customer['id'];
        }

        $stmt = Flight::db()->prepare(
            'INSERT INTO customers (user_id, name, phone, email, address) VALUES (?, ?, ?, NULL, ?)'
        );
        $stmt->execute([$userId, $data['name'], $data['phone'], $data['address']]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = Flight::db()->prepare('SELECT COUNT(*) FROM customers WHERE email = ? AND id != ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $stmt = Flight::db()->prepare('INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)');
        $stmt->execute([$data['name'], $data['phone'] ?: null, $data['email'] ?: null, $data['address'] ?: null]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Flight::db()->prepare('UPDATE customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$data['name'], $data['phone'] ?: null, $data['email'] ?: null, $data['address'] ?: null, $id]);
    }

    public static function softDelete(int $id): void
    {
        $stmt = Flight::db()->prepare("UPDATE customers SET deleted_at = datetime('now') WHERE id = ?");
        $stmt->execute([$id]);
    }
}
