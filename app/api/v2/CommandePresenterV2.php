<?php

namespace app\api\v2;

use app\api\v1\CommandePresenterV1;

class CommandePresenterV2
{
    public static function present(array $commande): array
    {
        $commande = CommandePresenterV1::present($commande);
        $dateCommande = $commande['created_at'] ?? $commande['date_cmd'] ?? null;
        $montant = $commande['total'] ?? $commande['montant'] ?? 0;

        unset($commande['created_at'], $commande['date_cmd'], $commande['total']);
        $commande['date_commande'] = $dateCommande;
        $commande['montant'] = [
            'valeur' => (int) $montant,
            'devise' => 'MGA',
        ];

        return $commande;
    }

    public static function presentCollection(array $commandes): array
    {
        return array_map([self::class, 'present'], $commandes);
    }
}
