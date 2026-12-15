# API des commandes Akanjo

Base URL locale : `http://localhost:8000`

Les réponses de la v1 sont conservées telles quelles pour les anciens clients. La v2 utilise une enveloppe JSON et de nouveaux noms de champs. Toutes les valeurs de prix sont des entiers en ariary malgache (code ISO `MGA`).

## Authentification et accès

La v1 ne vérifie pas la session ni le rôle de l'appelant. Elle est dépréciée et ne doit pas être exposée directement à des clients non fiables; limitez son accès pendant la période de migration.

La v2 demande une session Akanjo valide et réserve la consultation aux rôles `vendeur` et `administrateur`. Pour les exemples `curl`, `$PHPSESSID` désigne le cookie de session obtenu après connexion.

## API v1 — dépréciée

Toutes les routes v1 ajoutent les en-têtes suivants :

```http
Deprecation: true
Sunset: Tue, 15 Jun 2027 00:00:00 GMT
Link: </api/v2/commandes>; rel="successor-version"
```

La date de dépréciation est le **15 décembre 2026**. Le retrait est prévu le **15 juin 2027**, après six mois de transition.

| Méthode et route | Description | Réponses |
| --- | --- | --- |
| `GET /api/v1/commandes` | Liste toutes les commandes. | `200`, `500` |
| `GET /api/v1/commandes/{id}` | Consulte une commande et ses lignes. | `200`, `404`, `500` |
| `POST /api/v1/commandes` | Crée une commande; le serveur recalcule le total et vérifie le stock. | `201` avec `Location`, `400`, `500` |
| `PUT /api/v1/commandes/{id}` | Modifie le statut et/ou les informations de livraison. | `200`, `400`, `404`, `500` |
| `DELETE /api/v1/commandes/{id}` | Annule une commande en attente; ne supprime pas l'historique. | `204`, `400`, `404`, `500` |

La liste et le détail renvoient directement les objets, sans enveloppe. Les champs actuels comprennent `id`, `customer_id`, `user_id`, `status`, `total` et `created_at`; le détail ajoute `lines`. Les erreurs utilisent `{ "error": "..." }`, et la validation ajoute un objet `errors` indexé par nom de champ.

Exemples :

```bash
curl -i http://localhost:8000/api/v1/commandes
curl -i http://localhost:8000/api/v1/commandes/42
```

Exemple de commande v1 :

```json
{
  "id": 42,
  "customer_id": 7,
  "user_id": 3,
  "status": "en_attente",
  "delivery_phone": "0340000001",
  "delivery_address": "Antananarivo",
  "payment_method": "a_la_livraison",
  "total": 50000,
  "created_at": "2026-12-10 10:00:00",
  "customer_name": "Client Akanjo",
  "user_name": "Compte client",
  "lines": [
    {
      "id": 87,
      "order_id": 42,
      "product_id": 12,
      "quantity": 2,
      "unit_price": 25000,
      "product_name": "Chemise",
      "size": "M",
      "color": "Bleu",
      "subtotal": 50000
    }
  ]
}
```

La v1 existante utilise `created_at` et `total` (et non `date_cmd` et `montant`). La v2 renomme ces champs sans modifier la réponse v1.

## API v2

| Méthode et route | Description | Réponses |
| --- | --- | --- |
| `GET /api/v2/commandes` | Liste les commandes avec pagination et filtre facultatif `statut`. | `200`, `400`, `401`, `403`, `500` |
| `GET /api/v2/commandes/{id}` | Consulte une commande et ses lignes. | `200`, `401`, `403`, `404`, `500` |

Paramètres de liste :

| Paramètre | Type | Défaut | Règle |
| --- | --- | --- | --- |
| `page` | entier | `1` | Supérieur ou égal à 1. |
| `limite` | entier | `20` | Entre 1 et 100. |
| `statut` | texte | aucun filtre | `en_attente`, `payee`, `livree` ou `annulee`. |

La liste répond avec une enveloppe `data` et `meta`. `meta.pagination` contient `page`, `limite`, `total`, `pages`, `has_previous_page` et `has_next_page`. En v2, `created_at` devient `date_commande`; `total` devient `montant`, un objet avec `valeur` et `devise`. La devise vaut `MGA`.

Exemples :

```bash
curl -i --cookie "PHPSESSID=$PHPSESSID" \
  "http://localhost:8000/api/v2/commandes?page=1&limite=10&statut=en_attente"

curl -i --cookie "PHPSESSID=$PHPSESSID" \
  "http://localhost:8000/api/v2/commandes/42"
```

Exemple de liste v2 :

```json
{
  "data": [
    {
      "id": 42,
      "customer_id": 7,
      "user_id": 3,
      "status": "en_attente",
      "delivery_phone": "0340000001",
      "delivery_address": "Antananarivo",
      "payment_method": "a_la_livraison",
      "customer_name": "Client Akanjo",
      "user_name": "Compte client",
      "date_commande": "2026-12-10 10:00:00",
      "montant": {
        "valeur": 50000,
        "devise": "MGA"
      }
    }
  ],
  "meta": {
    "pagination": {
      "page": 1,
      "limite": 10,
      "total": 1,
      "pages": 1,
      "has_previous_page": false,
      "has_next_page": false
    }
  }
}
```

Exemple d'erreur de validation :

```json
{
  "data": null,
  "meta": {},
  "error": {
    "code": "validation_error",
    "message": "Les paramètres sont invalides.",
    "details": {
      "statut": "Le statut fourni n’est pas reconnu."
    }
  }
}
```

Les codes d'erreur incluent `400` pour les paramètres invalides, `401` si la session manque, `403` pour un rôle non autorisé, `404` pour une commande absente et `500` pour une erreur serveur. Les erreurs v2 conservent la même enveloppe `data`/`meta` et précisent le code, le message et, si nécessaire, les détails par champ.

## Différences principales

| Élément | v1 | v2 |
| --- | --- | --- |
| Corps de succès | Tableau ou objet directement | `{ "data": ..., "meta": ... }` |
| Date de commande | `created_at` | `date_commande` |
| Montant | `total` (entier) | `montant: { "valeur": ..., "devise": "MGA" }` |
| Liste | Sans pagination | `page`, `limite` et filtre `statut` |
| Accès | Pas de vérification de session ou de rôle | Session requise; vendeur ou administrateur |
| Cycle de vie | Dépréciée le 15/12/2026 | Version de remplacement |

## Migrer de la v1 vers la v2

1. Connectez-vous et envoyez le cookie de session pour les appels v2.
2. Remplacez `/api/v1` par `/api/v2`.
3. Lisez les résultats dans `data` et la pagination dans `meta.pagination`.
4. Remplacez `created_at` par `date_commande`.
5. Lisez le prix dans `montant.valeur` et sa devise dans `montant.devise`.
