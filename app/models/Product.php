<?php
// [A] Modèle Product : stock, tri et filtres côté SQL
namespace App\Models;

use Flight;

class Product
{
    // Colonnes autorisées pour le tri (évite l'injection SQL via ORDER BY)
    private const SORTS = [
        'name'       => 'p.name ASC',
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'stock'      => 'p.stock ASC',
        'recent'     => 'p.created_at DESC',
    ];

    public static function paginate(int $page, int $perPage, string $search = '', ?int $categoryId = null, string $sort = 'name'): array
    {
        $db = Flight::db();
        $where = 'p.deleted_at IS NULL AND (p.name LIKE :q OR p.color LIKE :q)';
        $params = [':q' => '%' . $search . '%'];
        if ($categoryId) {
            $where .= ' AND p.category_id = :cat';
            $params[':cat'] = $categoryId;
        }
        $orderBy = self::SORTS[$sort] ?? self::SORTS['name'];

        $count = $db->prepare("SELECT COUNT(*) FROM products p WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $db->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE $where ORDER BY $orderBy LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, ($page - 1) * $perPage), \PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage))];
    }

    // Produits en stock, pour le formulaire de commande
    public static function available(): array
    {
        return Flight::db()->query('SELECT id, name, size, color, price, stock FROM products WHERE deleted_at IS NULL AND stock > 0 ORDER BY name')->fetchAll();
    }

    public static function cartDetails(array $ids): array
    {
        $products = [];
        foreach (array_chunk(array_values(array_unique($ids)), 500) as $batch) {
            $placeholders = implode(',', array_fill(0, count($batch), '?'));
            $stmt = Flight::db()->prepare(
                "SELECT id, name, size, color, price, stock
                 FROM products
                 WHERE deleted_at IS NULL AND id IN ($placeholders)"
            );
            $stmt->execute($batch);
            foreach ($stmt->fetchAll() as $product) {
                $products[(int) $product['id']] = $product;
            }
        }

        return $products;
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT p.*, c.name AS category_name FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $d): int
    {
        $stmt = Flight::db()->prepare(
            'INSERT INTO products (category_id, name, description, size, color, price, stock) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$d['category_id'], $d['name'], $d['description'] ?: null, $d['size'] ?: null, $d['color'] ?: null, $d['price'], $d['stock']]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $stmt = Flight::db()->prepare(
            'UPDATE products SET category_id = ?, name = ?, description = ?, size = ?, color = ?, price = ?, stock = ?
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$d['category_id'], $d['name'], $d['description'] ?: null, $d['size'] ?: null, $d['color'] ?: null, $d['price'], $d['stock'], $id]);
    }

    public static function softDelete(int $id): void
    {
        Flight::db()->prepare("UPDATE products SET deleted_at = datetime('now') WHERE id = ?")->execute([$id]);
    }

    // Produits dont le stock est bas (tableau de bord)
    public static function lowStock(int $threshold = 5): array
    {
        $stmt = Flight::db()->prepare('SELECT id, name, size, color, stock FROM products WHERE deleted_at IS NULL AND stock <= ? ORDER BY stock');
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }
}
