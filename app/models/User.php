<?php
// [A] Modèle User : comptes et rôles
namespace App\Models;

use Flight;

class User
{
    public const ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Renvoie aussi password_hash (pour vérifier la connexion avec password_verify)
    public static function findByEmail(string $email): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = Flight::db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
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
        $stmt = Flight::db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email, $id]);
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        $stmt = Flight::db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public static function updateRole(int $id, string $role): void
    {
        $stmt = Flight::db()->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
    }

    public static function all(): array
    {
        return Flight::db()->query('SELECT id, name, email, role, created_at FROM users ORDER BY name')->fetchAll();
    }
}
