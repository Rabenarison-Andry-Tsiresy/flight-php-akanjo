<?php
// [A] Modèle Product : stock, tri et filtres côté SQL
namespace App\Models;

use Flight;

class Product
{
    public const LOW_STOCK_THRESHOLD = 5;

    // Colonnes autorisées pour le tri (évite l'injection SQL via ORDER BY)
    private const SORTS = [
        'name'       => 'p.name ASC, p.id ASC',
        'price_asc'  => 'p.price ASC, p.id ASC',
        'price_desc' => 'p.price DESC, p.id ASC',
        'stock'      => 'p.stock ASC, p.id ASC',
        'recent'     => 'p.created_at DESC, p.id DESC',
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
        return Flight::db()->query(
            'SELECT p.id, p.name, p.description, p.size, p.color, p.price, p.stock, p.image_path, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL AND p.stock > 0
             ORDER BY p.created_at DESC, p.id DESC'
        )->fetchAll();
    }

    public static function filterOptions(): array
    {
        $rows = Flight::db()->query(
            'SELECT DISTINCT size, color
             FROM products
             WHERE deleted_at IS NULL AND stock > 0
             ORDER BY size, color'
        )->fetchAll();

        $sizes = [];
        $colors = [];
        foreach ($rows as $row) {
            if ($row['size'] !== null && $row['size'] !== '') {
                $sizes[$row['size']] = $row['size'];
            }
            if ($row['color'] !== null && $row['color'] !== '') {
                $colors[$row['color']] = $row['color'];
            }
        }

        return ['sizes' => array_values($sizes), 'colors' => array_values($colors)];
    }

    public static function sortOptions(): array
    {
        return array_keys(self::SORTS);
    }

    public static function search(array $filters, int $page = 1, int $perPage = 12, string $sort = 'name'): array
    {
        $where = ['p.deleted_at IS NULL', 'p.stock > 0'];
        $params = [];

        if (($filters['q'] ?? '') !== '') {
            $term = '%' . $filters['q'] . '%';
            $where[] = '(p.name LIKE :name OR p.description LIKE :description OR p.color LIKE :color OR c.name LIKE :category)';
            $params[':name'] = $term;
            $params[':description'] = $term;
            $params[':color'] = $term;
            $params[':category'] = $term;
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (($filters['size'] ?? '') !== '') {
            $where[] = 'p.size = :size';
            $params[':size'] = $filters['size'];
        }
        if (($filters['color'] ?? '') !== '') {
            $where[] = 'p.color = :color';
            $params[':color'] = $filters['color'];
        }
        if (isset($filters['min_price'])) {
            $where[] = 'p.price >= :min_price';
            $params[':min_price'] = (int) $filters['min_price'];
        }
        if (isset($filters['max_price'])) {
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = (int) $filters['max_price'];
        }

        $whereSql = implode(' AND ', $where);
        $db = Flight::db();
        $count = $db->prepare(
            'SELECT COUNT(*)
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql
        );
        foreach ($params as $key => $value) {
            $count->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $count->execute();
        $total = (int) $count->fetchColumn();

        $perPage = max(1, min(48, $perPage));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $orderBy = self::SORTS[$sort] ?? self::SORTS['name'];
        $stmt = Flight::db()->prepare(
            'SELECT p.id, p.name, p.description, p.size, p.color, p.price, p.stock, p.image_path, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql . '
             ORDER BY ' . $orderBy . '
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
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

    public static function paginateForManagement(
        int $page,
        int $perPage,
        string $stockFilter = '',
        ?int $productId = null
    ): array
    {
        $conditions = ['p.deleted_at IS NULL'];
        $params = [];
        if ($stockFilter === 'low') {
            $conditions[] = 'p.stock <= :stock_threshold';
            $params[':stock_threshold'] = 5;
        } elseif ($stockFilter === 'out') {
            $conditions[] = 'p.stock = 0';
        }
        if ($productId !== null) {
            $conditions[] = 'p.id = :product_id';
            $params[':product_id'] = $productId;
        }

        $where = implode(' AND ', $conditions);
        $count = Flight::db()->prepare(
            'SELECT COUNT(*) FROM products p WHERE ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $perPage = max(1, min(50, $perPage));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $stmt = Flight::db()->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $where . '
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public static function create(array $d): int
    {
        $stmt = Flight::db()->prepare(
            'INSERT INTO products (category_id, name, description, size, color, price, stock, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$d['category_id'], $d['name'], $d['description'] ?: null, $d['size'] ?: null, $d['color'] ?: null, $d['price'], $d['stock'], $d['image_path'] ?? null]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, array $d): bool
    {
        $stmt = Flight::db()->prepare(
            'UPDATE products SET category_id = ?, name = ?, description = ?, size = ?, color = ?, price = ?, stock = ?, image_path = ?
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$d['category_id'], $d['name'], $d['description'] ?: null, $d['size'] ?: null, $d['color'] ?: null, $d['price'], $d['stock'], $d['image_path'] ?? null, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function imagePathIsReferenced(string $imagePath): bool
    {
        $stmt = Flight::db()->prepare('SELECT 1 FROM products WHERE image_path = ? LIMIT 1');
        $stmt->execute([$imagePath]);
        return $stmt->fetchColumn() !== false;
    }

    public static function softDelete(int $id): bool
    {
        $stmt = Flight::db()->prepare(
            "UPDATE products SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    // Produits dont le stock est bas (tableau de bord)
    public static function lowStock(int $threshold = self::LOW_STOCK_THRESHOLD): array
    {
        $stmt = Flight::db()->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL AND p.stock <= ?
             ORDER BY p.stock, p.name'
        );
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }
}
