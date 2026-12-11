<?php
// [A] Vérification de connexion et de rôle (à utiliser dans chaque controller)
namespace App\Helpers;

use app\Helpers\Flash;
use app\models\User;
use Flight;

class Auth
{
    private static bool $userResolved = false;
    private static ?array $cachedUser = null;

    public static function user(): ?array
    {
        if (self::$userResolved) {
            return self::$cachedUser;
        }
        self::$userResolved = true;

        $sessionUser = $_SESSION['user'] ?? null;
        if (!is_array($sessionUser)) {
            return null;
        }
        $userId = filter_var($sessionUser['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            unset($_SESSION['user']);
            return null;
        }

        $user = User::find($userId);
        if ($user === null) {
            unset($_SESSION['user']);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            return null;
        }
        if (empty($user['email_verified_at'])) {
            unset($_SESSION['user']);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            Flash::set('error', 'Veuillez vérifier votre adresse e-mail avant de vous connecter.');
            return null;
        }

        self::$cachedUser = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $_SESSION['user'] = self::$cachedUser;
        return self::$cachedUser;
    }

    public static function requireLogin(): void
    {
        if (!self::user()) {
            Flash::set('error', 'Veuillez vous connecter.');
            Flight::redirect('/login');
            exit;
        }
    }

    // Exemple : Auth::requireRole(['vendeur', 'administrateur']);
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        $user = self::user();
        if ($user === null || !in_array($user['role'], $roles, true)) {
            Flight::response()->status(403);
            http_response_code(403);
            echo 'Accès interdit';
            exit;
        }
    }
}
