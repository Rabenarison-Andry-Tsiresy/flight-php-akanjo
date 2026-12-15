# TODO — RÉPARTITION DU TP WEBSERVICES REST AVEC VERSIONS

## 0. Préparation commune
- [x] Vérifier que l'application FlightPHP fonctionne.
- [x] Vérifier la connexion à SQLite.
- [x] Vérifier les routes web existantes.
- [ ] Créer la branche `etape-1-webservice`.
- [ ] Créer le tag `v0`.
- [x] Définir les conventions de réponses JSON.
- [x] Se mettre d'accord sur les méthodes du modèle partagé.

---

# PERSONNE 1 — Modèle partagé et API REST v1

## Module A : Extraction du modèle (Partie 1)
- [x] Analyser les requêtes SQL présentes dans les routes web.
- [x] Créer `models/CommandeModel.php` (ou le modèle correspondant à la ressource choisie).
- [x] Déplacer les opérations SQL dans le modèle.
- [x] Implémenter la méthode `lister()`.
- [x] Implémenter la méthode `trouver($id)`.
- [x] Implémenter la méthode `creer($data)`.
- [x] Implémenter la méthode `modifier($id, $data)`.
- [x] Implémenter la méthode `supprimer($id)`.
- [x] Utiliser des requêtes préparées.
- [x] Modifier les routes web pour utiliser le modèle.
- [x] Vérifier que les pages HTML fonctionnent comme avant.

## Module B : API REST v1 (Parties 2, 3 et 4)
- [x] Créer le contrôleur `CommandeControllerV1.php`.
- [x] Implémenter `GET /api/v1/commandes`.
- [x] Implémenter `GET /api/v1/commandes/@id`.
- [x] Gérer les ressources inexistantes avec le code HTTP 404.
- [x] Créer `api/Reponse.php`.
- [x] Configurer les réponses JSON pour les routes API inexistantes.
- [x] Implémenter `POST /api/v1/commandes`.
- [x] Implémenter `PUT /api/v1/commandes/@id`.
- [x] Implémenter `DELETE /api/v1/commandes/@id`.
- [x] Retourner les codes HTTP appropriés : 200, 201, 204, 400 et 404.
- [x] Ajouter l'en-tête `Location` après une création réussie.
- [x] Vérifier l'existence d'une ressource avant modification ou suppression.

## Module C : Validation commune (Partie 5)
- [x] Ajouter la méthode `valider($data)` dans le modèle.
- [x] Vérifier les champs obligatoires.
- [x] Vérifier que le montant est valide et positif ou nul.
- [x] Vérifier que le statut appartient à la liste autorisée.
- [ ] Vérifier le format de la date.
- [ ] Utiliser la même validation dans les formulaires web.
- [x] Utiliser la même validation dans l'API v1.
- [x] Respecter le format d'erreur imposé par la v1.

## Module D : Tests v1
- [x] Créer `tests/v1.sh`.
- [x] Tester la liste des commandes.
- [x] Tester la lecture d'une commande.
- [x] Tester une ressource inexistante.
- [x] Tester la création.
- [x] Tester une modification.
- [x] Tester une suppression.
- [x] Tester une validation incorrecte.
- [x] Conserver les réponses de référence pour la non-régression.

---

# PERSONNE 2 — API REST v2, dépréciation et documentation

## Module A : Présentateurs et API v2 (Partie 7)
- [ ] Créer `api/v1/CommandePresenterV1.php`.
- [ ] Créer `api/v2/CommandePresenterV2.php`.
- [ ] Vérifier que le présentateur v1 conserve exactement le format d'origine.
- [ ] Transformer `date_cmd` en `date_commande` dans la v2.
- [ ] Transformer `montant` en objet `{valeur, devise}`.
- [ ] Ajouter l'enveloppe `{data, meta}`.
- [ ] Créer `api/v2/CommandeControllerV2.php`.
- [ ] Ajouter les routes `/api/v2/commandes`.
- [ ] Implémenter la pagination avec `page` et `limite`.
- [ ] Ajouter le filtre facultatif `statut`.
- [ ] Implémenter les métadonnées de pagination.
- [ ] Adapter les réponses d'erreur au format v2.
- [ ] Ajouter les détails des erreurs champ par champ.

## Module B : Dépréciation de la v1 (Partie 8)
- [ ] Créer `api/DeprecationMiddleware.php`.
- [ ] Ajouter l'en-tête `Deprecation: true`.
- [ ] Ajouter l'en-tête `Sunset`.
- [ ] Ajouter l'en-tête `Link` vers la version de remplacement.
- [ ] Appliquer le middleware uniquement au groupe `/api/v1`.
- [ ] Vérifier que les routes v2 ne reçoivent pas ces en-têtes.
- [ ] Vérifier qu'une version inexistante renvoie une erreur JSON 404.

## Module C : Documentation API (Partie 9)
- [ ] Créer `docs/API.md`.
- [ ] Documenter toutes les routes de la v1.
- [ ] Documenter toutes les routes de la v2.
- [ ] Indiquer les verbes HTTP et les codes de retour.
- [ ] Ajouter des exemples curl.
- [ ] Ajouter des exemples de réponses JSON.
- [ ] Présenter les différences entre v1 et v2.
- [ ] Documenter la date de dépréciation et la date de retrait.
- [ ] Rédiger un conseil de migration v1 vers v2 en 5 lignes maximum.

## Module D : Tests v2
- [ ] Créer `tests/v2.sh`.
- [ ] Tester la liste avec pagination.
- [ ] Tester le filtre par statut.
- [ ] Vérifier les métadonnées.
- [ ] Vérifier le nouveau format du montant.
- [ ] Vérifier le nouveau nom du champ date.
- [ ] Tester les erreurs de validation détaillées.
- [ ] Tester les ressources inexistantes.
- [ ] Vérifier les codes HTTP.

---

# TRAVAIL COMMUN — Intégration et validation

## Partie 6 : Pourquoi versionner ?
- [ ] Classer les six changements en compatibles ou cassants.
- [ ] Justifier chaque réponse.
- [ ] Comparer les stratégies de versionnement.
- [ ] Expliquer pourquoi le projet utilise la version dans l'URL.

## Intégration
- [ ] Vérifier que les pages web utilisent toujours le modèle partagé.
- [ ] Vérifier que la v1 et la v2 utilisent le même modèle.
- [ ] Vérifier qu'aucune requête SQL n'est présente dans les contrôleurs API.
- [ ] Vérifier que les présentateurs sont responsables du format JSON.
- [ ] Vérifier les routes et les codes HTTP.
- [ ] Relire le code de l'autre membre.
- [ ] Fusionner les modifications après validation.

## Non-régression
- [ ] Exécuter `tests/v1.sh` avant les modifications de la v2.
- [ ] Exécuter `tests/v1.sh` après les modifications de la v2.
- [ ] Comparer les réponses avec `diff`.
- [ ] Vérifier que le comportement de la v1 reste identique.
- [ ] Exécuter `tests/v2.sh`.
- [ ] Tester les pages HTML après les modifications.

## Livraison
- [ ] Vérifier l'organisation des fichiers.
- [ ] Vérifier les commits de chaque partie.
- [ ] Compléter `Suivi-TP-Webservice.md`.
- [ ] Compléter la section Usage de l'IA.
- [ ] Compléter les difficultés rencontrées.
- [ ] Compléter le bilan du binôme.
- [ ] Vérifier `docs/API.md`.
- [ ] Poser le tag `v1.0-api`.
- [ ] Vérifier les livrables finaux.

---

# RÈGLES DE COLLABORATION

- Chaque personne travaille sur sa propre branche.
- Chaque personne développe et teste son module.
- Les méthodes du modèle et leurs paramètres sont définis ensemble avant le développement de la v2.
- La personne 2 ne doit pas modifier le format de sortie de la v1.
- La personne 1 ne doit pas dupliquer le modèle pour la v2.
- Chaque personne doit comprendre et expliquer le travail de l'autre.
- Les commits doivent être clairs et correspondre aux fonctionnalités réalisées.