<?php
// [A] Modèle User : comptes et rôles
namespace App\Models;

use Flight;

class User
{
    public const ROLES = ['utilisateur', 'vendeur', 'administrateur'];

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT id, name, email, role, created_at, email_verified_at, pending_email FROM users WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Renvoie aussi password_hash (pour vérifier la connexion avec password_verify)
    public static function findByEmail(string $email): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = Flight::db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public static function findForVerification(string $email): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT id, email, email_verified_at, pending_email
             FROM users
             WHERE deleted_at IS NULL
               AND ((email = ? AND email_verified_at IS NULL) OR pending_email = ?)'
        );
        $stmt->execute([$email, $email]);
        return $stmt->fetch() ?: null;
    }

    // Le mot de passe est haché ici : le controller envoie le mot de passe en clair
    public static function create(string $name, string $email, string $password, string $role = 'utilisateur'): int
    {
        $stmt = Flight::db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = Flight::db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$name, $email, $id]);
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        $stmt = Flight::db()->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public static function updateRole(int $id, string $role): bool
    {
        $stmt = Flight::db()->prepare(
            "UPDATE users SET role = ?
             WHERE id = ? AND deleted_at IS NULL
               AND (? = 'administrateur' OR role != 'administrateur'
                    OR (SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND deleted_at IS NULL) > 1)"
        );
        $stmt->execute([$role, $id]);
        return $stmt->rowCount() === 1;
    }

    public static function activeAdminCount(): int
    {
        return (int) Flight::db()->query(
            "SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND deleted_at IS NULL"
        )->fetchColumn();
    }

    public static function softDelete(int $id): bool
    {
        $stmt = Flight::db()->prepare(
            "UPDATE users SET deleted_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL
               AND (role != 'administrateur'
                    OR (SELECT COUNT(*) FROM users WHERE role = 'administrateur' AND deleted_at IS NULL) > 1)"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public static function all(): array
    {
        return Flight::db()->query(
            'SELECT id, name, email, role, created_at FROM users WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll();
    }

    public static function paginate(int $page, int $perPage, string $search = ''): array
    {
        $db = Flight::db();
        $like = '%' . $search . '%';
        $count = $db->prepare(
            'SELECT COUNT(*) FROM users
             WHERE deleted_at IS NULL AND (name LIKE ? OR email LIKE ? OR role LIKE ?)'
        );
        $count->execute([$like, $like, $like]);
        $total = (int) $count->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $stmt = $db->prepare(
            'SELECT id, name, email, role, created_at FROM users
             WHERE deleted_at IS NULL AND (name LIKE ? OR email LIKE ? OR role LIKE ?)
             ORDER BY name, id LIMIT ? OFFSET ?'
        );
        $stmt->execute([$like, $like, $like, $perPage, ($page - 1) * $perPage]);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }
}
