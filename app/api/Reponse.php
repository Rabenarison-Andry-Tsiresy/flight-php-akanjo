<?php

namespace app\api;

use Flight;

class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        self::envoyer($data, $code);
    }

    public static function cree($data, string $location): void
    {
        Flight::response()
            ->status(201)
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->header('Location', $location)
            ->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function sansContenu(): void
    {
        Flight::response()->status(204);
    }

    public static function erreur(string $message, int $code, ?array $erreurs = null): void
    {
        $corps = ['error' => $message];
        if ($erreurs !== null && $erreurs !== []) {
            $corps['errors'] = $erreurs;
        }
        self::envoyer($corps, $code);
    }

    public static function introuvable(string $message = 'Commande introuvable.'): void
    {
        self::erreur($message, 404);
    }

    public static function erreurInterne(): void
    {
        self::erreur('Erreur interne du serveur.', 500);
    }

    private static function envoyer($data, int $code): void
    {
        Flight::response()
            ->status($code)
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
