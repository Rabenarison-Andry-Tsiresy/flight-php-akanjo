<?php

namespace app\models;

use DomainException;

class CommandeModel
{
    public static function lister(): array
    {
        return array_map(
            static fn (array $commande): array => self::normaliserCommande($commande),
            Order::all()
        );
    }

    public static function trouver(int $id): ?array
    {
        $commande = Order::find($id);
        if ($commande === null) {
            return null;
        }

        $commande = self::normaliserCommande($commande);
        $commande['lines'] = array_map(
            static fn (array $ligne): array => self::normaliserLigne($ligne),
            OrderLine::byOrder($id)
        );

        return $commande;
    }

    public static function creer(array $data): int
    {
        $lines = [];
        foreach ($data['lines'] as $ligne) {
            $normalisee = [
                'product_id' => (int) $ligne['product_id'],
                'quantity' => (int) $ligne['quantity'],
            ];
            if (array_key_exists('expected_unit_price', $ligne)) {
                $normalisee['expected_unit_price'] = (int) $ligne['expected_unit_price'];
            }
            $lines[] = $normalisee;
        }

        return Order::create(
            (int) $data['customer_id'],
            (int) $data['user_id'],
            $lines,
            self::texteOuNull($data['delivery_phone'] ?? null),
            self::texteOuNull($data['delivery_address'] ?? null)
        );
    }

    public static function modifier(int $id, array $data): ?array
    {
        $actuelle = Order::find($id);
        if ($actuelle === null) {
            return null;
        }

        $nouveauStatut = $data['status'] ?? null;
        if (is_string($nouveauStatut)
            && $nouveauStatut !== ''
            && $nouveauStatut !== $actuelle['status']
            && !in_array($nouveauStatut, Order::allowedNextStatuses($actuelle['status']), true)
        ) {
            throw new DomainException('Cette transition de statut n’est pas autorisée.');
        }

        if (array_key_exists('delivery_phone', $data) || array_key_exists('delivery_address', $data)) {
            $telephone = array_key_exists('delivery_phone', $data)
                ? self::texteOuNull($data['delivery_phone'])
                : $actuelle['delivery_phone'];
            $adresse = array_key_exists('delivery_address', $data)
                ? self::texteOuNull($data['delivery_address'])
                : $actuelle['delivery_address'];
            Order::updateDeliveryInfo($id, $telephone, $adresse);
        }

        if (is_string($nouveauStatut) && $nouveauStatut !== '' && $nouveauStatut !== $actuelle['status']) {
            Order::updateStatus($id, $nouveauStatut, null);
        }

        return self::trouver($id);
    }

    public static function supprimer(int $id): bool
    {
        if (Order::find($id) === null) {
            return false;
        }

        Order::cancel($id);
        return true;
    }

    public static function valider(array $data, bool $creation = true): array
    {
        $erreurs = [];

        if ($creation) {
            if (!array_key_exists('customer_id', $data) || $data['customer_id'] === null || $data['customer_id'] === '') {
                $erreurs['customer_id'] = 'Le client est obligatoire.';
            } elseif (!self::entierValide($data['customer_id'], 1)) {
                $erreurs['customer_id'] = 'customer_id doit être un entier positif.';
            } elseif (Customer::find((int) $data['customer_id']) === null) {
                $erreurs['customer_id'] = 'Ce client est introuvable.';
            }

            if (!array_key_exists('user_id', $data) || $data['user_id'] === null || $data['user_id'] === '') {
                $erreurs['user_id'] = 'L’utilisateur est obligatoire.';
            } elseif (!self::entierValide($data['user_id'], 1)) {
                $erreurs['user_id'] = 'user_id doit être un entier positif.';
            } elseif (\app\models\User::find((int) $data['user_id']) === null) {
                $erreurs['user_id'] = 'Cet utilisateur est introuvable.';
            }

            $erreursLignes = self::validerLignes($data['lines'] ?? null);
            if ($erreursLignes !== null) {
                $erreurs['lines'] = $erreursLignes;
            }

            if (array_key_exists('status', $data)
                && $data['status'] !== null
                && $data['status'] !== ''
                && $data['status'] !== 'en_attente'
            ) {
                $erreurs['status'] = 'Une commande est toujours créée avec le statut en_attente.';
            }
        } else {
            foreach (['customer_id', 'user_id', 'lines'] as $champImmuable) {
                if (array_key_exists($champImmuable, $data)) {
                    $erreurs[$champImmuable] = 'Ce champ ne peut pas être modifié via l’API v1.';
                }
            }

            if (array_key_exists('status', $data)
                && $data['status'] !== null
                && $data['status'] !== ''
                && (!is_string($data['status']) || !in_array($data['status'], Order::STATUSES, true))
            ) {
                $erreurs['status'] = 'Statut invalide. Valeurs autorisées : ' . implode(', ', Order::STATUSES) . '.';
            }

            if ($erreurs === []
                && !array_key_exists('delivery_phone', $data)
                && !array_key_exists('delivery_address', $data)
                && !array_key_exists('status', $data)
            ) {
                $erreurs['data'] = 'Aucun champ modifiable fourni (delivery_phone, delivery_address, status).';
            }
        }

        if (array_key_exists('delivery_phone', $data)
            && $data['delivery_phone'] !== null
            && $data['delivery_phone'] !== ''
            && !self::telephoneValide($data['delivery_phone'])
        ) {
            $erreurs['delivery_phone'] = 'Saisissez un numéro de téléphone valide.';
        }

        if (array_key_exists('delivery_address', $data)
            && $data['delivery_address'] !== null
            && $data['delivery_address'] !== ''
            && (!is_string($data['delivery_address'])
                || trim($data['delivery_address']) === ''
                || strlen($data['delivery_address']) > 500)
        ) {
            $erreurs['delivery_address'] = 'Saisissez une adresse de livraison (500 caractères maximum).';
        }

        return $erreurs;
    }

    private static function validerLignes($lines): ?string
    {
        if (!is_array($lines) || $lines === []) {
            return 'La commande doit contenir au moins une ligne.';
        }
        if (array_keys($lines) !== range(0, count($lines) - 1)) {
            return 'Le contenu des lignes est invalide.';
        }

        $produitsVus = [];
        foreach ($lines as $ligne) {
            if (!is_array($ligne)
                || !self::entierValide($ligne['product_id'] ?? null, 1)
                || !self::entierValide($ligne['quantity'] ?? null, 1)
            ) {
                return 'Chaque ligne doit avoir un produit et une quantité valides (entiers supérieurs ou égaux à 1).';
            }
            if (array_key_exists('expected_unit_price', $ligne)
                && !self::entierValide($ligne['expected_unit_price'], 0)
            ) {
                return 'Le prix attendu d’un article est invalide.';
            }
            $productId = (int) $ligne['product_id'];
            if (isset($produitsVus[$productId])) {
                return 'Un même produit ne peut apparaître qu’une fois dans la commande.';
            }
            $produitsVus[$productId] = true;
        }

        return null;
    }

    private static function telephoneValide($telephone): bool
    {
        if (!is_string($telephone)) {
            return false;
        }
        $chiffres = preg_replace('/\D/', '', $telephone);
        return (bool) preg_match('/^[0-9+().\s-]{7,30}$/', $telephone)
            && strlen($chiffres) >= 7
            && strlen($chiffres) <= 15;
    }

    private static function entierValide($valeur, int $minimum): bool
    {
        if (is_int($valeur)) {
            return $valeur >= $minimum;
        }
        if (is_string($valeur) && preg_match('/^-?\d+$/', trim($valeur)) === 1) {
            return (int) $valeur >= $minimum;
        }
        return false;
    }

    private static function texteOuNull($valeur): ?string
    {
        if (!is_string($valeur)) {
            return null;
        }
        $texte = trim($valeur);
        return $texte === '' ? null : $texte;
    }

    private static function normaliserCommande(array $commande): array
    {
        foreach (['id', 'customer_id', 'user_id', 'total'] as $champ) {
            if (isset($commande[$champ])) {
                $commande[$champ] = (int) $commande[$champ];
            }
        }
        return $commande;
    }

    private static function normaliserLigne(array $ligne): array
    {
        foreach (['id', 'order_id', 'product_id', 'quantity', 'unit_price', 'subtotal'] as $champ) {
            if (isset($ligne[$champ])) {
                $ligne[$champ] = (int) $ligne[$champ];
            }
        }
        return $ligne;
    }
}
