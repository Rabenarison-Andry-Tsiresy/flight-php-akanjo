<?php
// [A] Vérification de connexion et de rôle (à utiliser dans chaque controller)
namespace App\Helpers;

use app\Helpers\Flash;
use Flight;

class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function requireLogin(): void
    {
        if (!self::user()) {
            Flash::set('error', 'Veuillez vous connecter.');
            Flight::redirect('/login');
            exit;
        }
    }

    // Exemple : Auth::requireRole(['gestionnaire', 'administrateur']);
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::user()['role'], $roles, true)) {
            Flight::response()->status(403);
            echo 'Accès interdit';
            exit;
        }
    }
}
