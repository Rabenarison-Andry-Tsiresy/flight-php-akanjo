<?php
// [B] Modèle Category (module complet de B)
namespace App\Models;

use Flight;

class Category
{
    public static function all(): array
    {
        return Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
    }

    // Avec le nombre de produits actifs (pour l'écran de gestion)
    public static function allWithCount(): array
    {
        return Flight::db()->query(
            'SELECT c.*,
                    COUNT(CASE WHEN p.deleted_at IS NULL THEN p.id END) AS product_count,
                    COUNT(p.id) AS associated_product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id ORDER BY c.name'
        )->fetchAll();
    }

    public static function allWithAvailableCount(): array
    {
        return Flight::db()->query(
            'SELECT c.id, c.name, COUNT(p.id) AS available_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL AND p.stock > 0
             GROUP BY c.id ORDER BY c.name'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = Flight::db()->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id != ?');
        $stmt->execute([$name, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(string $name): int
    {
        $stmt = Flight::db()->prepare('INSERT INTO categories (name) VALUES (?)');
        $stmt->execute([$name]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function update(int $id, string $name): void
    {
        $stmt = Flight::db()->prepare('UPDATE categories SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
    }

    // Refuse si des produits (même supprimés logiquement) y sont rattachés : renvoie false
    public static function delete(int $id): bool
    {
        $db = Flight::db();
        $stmt = Flight::db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) return false;

        $actorId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db->beginTransaction();
        try {
            $delete = $db->prepare('DELETE FROM categories WHERE id = ?');
            $delete->execute([$id]);
            if ($delete->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }
            \app\models\AuditLog::record('category_deleted', $actorId === false ? null : $actorId, 'category', $id, ['deletion' => 'permanent']);
            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }
}
