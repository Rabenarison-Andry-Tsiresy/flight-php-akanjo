<?php

namespace app\api\v1;

class CommandePresenterV1
{
    public static function present(array $commande): array
    {
        return $commande;
    }

    public static function presentCollection(array $commandes): array
    {
        return array_map([self::class, 'present'], $commandes);
    }
}
