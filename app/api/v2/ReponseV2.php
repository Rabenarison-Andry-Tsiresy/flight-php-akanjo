<?php

namespace app\api\v2;

use Flight;
use stdClass;

class ReponseV2
{
    public static function succes($data, array $meta = [], int $status = 200): void
    {
        self::envoyer([
            'data' => $data,
            'meta' => $meta === [] ? new stdClass() : $meta,
        ], $status);
    }

    public static function erreur(string $code, string $message, int $status, array $details = []): void
    {
        $erreur = [
            'code' => $code,
            'message' => $message,
        ];
        if ($details !== []) {
            $erreur['details'] = $details;
        }

        self::envoyer([
            'data' => null,
            'meta' => new stdClass(),
            'error' => $erreur,
        ], $status);
    }

    private static function envoyer(array $corps, int $status): void
    {
        Flight::response()
            ->status($status)
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->write(json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
