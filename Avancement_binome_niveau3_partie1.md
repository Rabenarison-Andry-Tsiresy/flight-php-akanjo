# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme


| Champ                                       | Valeur                                                         |
| ------------------------------------------- | -------------------------------------------------------------- |
| Membre 1 (user git)                         | Ztiti2006N                                                     |
| ETU 1 (numéro étudiant du membre 1)         | ETU4203                                                        |
| Membre 2 (user git)                         | Rabenarison-Andry-Tsiresy                                      |
| ETU 2 (numéro étudiant du membre 2)         | ETU4119                                                        |
| Contexte choisi (gargote, papeterie, autre) | Vente vetement (Akanjo)                                        |
| Nom du projet                               | Akanjo                                                         |
| Adresse du dépôt Git                        | https://github.com/Rabenarison-Andry-Tsiresy/flight-php-akanjo |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [X]  Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [X]  Tri, recherche et filtres fonctionnent côté serveur
- [X]  La suppression logique (`deleted_at`) fonctionne
- [ ]  Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [X]  Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble


| #   | Étape                                              | Statut   | Date de fin   |
| --- | -------------------------------------------------- | -------- | ------------- |
| 1   | Mot de passe oublié                                | Termine  | 11/12/26 8:50 |
| 2   | Vérification de l'adresse e-mail                   | Termine  | 11/12/26 9:44 |
| 3   | Journal des actions sensible                       | En cours | …             |
| 4   | Historique des changements de statut des commandes | Terminé  | 11/12/26      |
| 5   | Tests de sécurité de la partie 1                   | Terminé  | …             |
| 6   | Jalon de la partie 1                               | À faire  | …             |

---

## Étape 1 : Mot de passe oublié


| Fonction                                                | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Page de demande de réinitialisation                     | [X]  | 11/12/26 | ETU4119                                |
| Jeton aléatoire stocké avec une date d'expiration       | [X]  | 11/12/26 | ETU4119                                |
| Lien de réinitialisation envoyé (envoi réel ou simulé)  | [X]  | 11/12/26 | ETU4119                                |
| Page de saisie du nouveau mot de passe                  | [X]  | 11/12/26 | ETU4119                                |
| Jeton à usage unique, invalidé après emploi             | [X]  | 11/12/26 | ETU4119                                |
| Message identique que le compte existe ou non           | [X]  | 11/12/26 | ETU4119                                |
| Limite du nombre de demandes par adresse ou par période | [X]  | 11/12/26 | ETU4119                                |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure, pour limiter la période pendant laquelle un lien intercepté reste utilisable.
- Jeton stocké en clair ou haché, avec la raison : le jeton est stocké sous forme de SHA-256 en base; seule sa version originale est placée dans le lien envoyé.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé par défaut hors production, consigné dans `app/log/auth-mail.log`; le mode réel utilise `mail()` avec la configuration d'expédition.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton contient 32 octets aléatoires et son empreinte SHA-256 est stockée en base, ce qui rend sa devinette difficile.
Son expiration après une heure réduit la durée d'exposition si le lien est intercepté.
Après une réinitialisation réussie, il est supprimé : une copie du lien ne peut donc pas servir une seconde fois.

---

## Étape 2 : Vérification de l'adresse e-mail


| Fonction                                                            | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Champ de suivi de la vérification (par exemple`email_verified_at`)  | [X]  | 11/12/26 | ETU4119                                |
| Lien de vérification envoyé à l'inscription                         | [X]  | 11/12/26 | ETU4119                                |
| Renvoi possible du lien                                             | [X]  | 11/12/26 | ETU4119                                |
| Accès limité tant que l'adresse n'est pas vérifiée                  | [X]  | 11/12/26 | ETU4119                                |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [X]  | 11/12/26 | ETU4119                                |
| Ancienne adresse conservée jusqu'à la confirmation                  | [X]  | 11/12/26 | ETU4119                                |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Le jeton de vérification est aléatoire, stocké haché et expire après 24 heures. La connexion est refusée tant que l'adresse n'est pas vérifiée; une session déjà ouverte est aussi invalidée si le compte n'est pas vérifié. Le catalogue public reste consultable, mais les fonctions réservées aux comptes connectés ne le sont pas.

---

## Étape 3 : Journal des actions sensibles


| Fonction                                                              | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Table`AuditLog` ajoutée au schéma                                     | [X]  | 11/12/26 | ETU4203                                |
| Connexions échouées enregistrées                                      | [X]  | 11/12/26 | ETU4203                                |
| Suppressions (logiques et définitives) enregistrées                   | [X]  | 11/12/26 | ETU4203                                |
| Changements de rôle enregistrés                                       | [X]  | 11/12/26 | ETU4203                                |
| Écran`/admin/journal` réservé à l'administrateur                      | [X]  | 11/12/26 | ETU4203                                |
| Liste paginée avec filtre par action, utilisateur et date             | [ ]  | 11/12/26 | ETU4203                                |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [X]  | 11/12/26 | ETU4203                                |

**Liste des actions journalisées et justification de chacune :**


| Action              | Raison de la journaliser                                                                           |
| ------------------- | -------------------------------------------------------------------------------------------------- |
| `login_failed`      | Repérer les tentatives de connexion échouées sans enregistrer l'adresse e-mail ni le mot de passe. |
| `product_deleted`   | Tracer la suppression logique d'un produit.                                                        |
| `user_deleted`      | Tracer la suppression logique d'un compte.                                                         |
| `user_role_changed` | Garder les anciens et nouveaux rôles lors d'un changement de privilèges.                           |
| `category_deleted`  | Tracer la suppression définitive d'une catégorie.                                                  |

---

## Étape 4 : Historique des changements de statut des commandes


| Fonction                                                                        | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [X]  | 11/12/26 | ETU4203                                |
| Enregistrement automatique à chaque changement de statut                        | [X]  | 11/12/26 | ETU4203                                |
| Affichage chronologique dans le détail d'une commande                           | [X]  | 11/12/26 | ETU4203                                |
| Transitions de statut autorisées définies et contrôlées côté serveur            | [X]  | 11/12/26 | ETU4203                                |

**Transitions autorisées (à compléter) :**


| Statut de départ      | Statuts possibles ensuite | Rôle autorisé                                                                                   |
| --------------------- | ------------------------- | ----------------------------------------------------------------------------------------------- |
| `en_attente`          | `payee`                   | Mise à jour interne via `Order::updateStatus`; cette méthode ne vérifie pas le rôle.            |
| `en_attente`          | `annulee`                 | Propriétaire connecté via l'endpoint d'annulation; vérification de propriété côté serveur.      |
| `payee`               | `livree`                  | Mise à jour interne via `Order::updateStatus`; aucune route de gestion de statut n'est exposée. |
| `livree` ou `annulee` | Aucun                     | Statut terminal; aucune transition sortante autorisée.                                          |

---

## Étape 5 : Tests de sécurité de la partie 1


| Test                                                  | Résultat attendu                         | Résultat constaté                                                                             |
| ----------------------------------------------------- | ---------------------------------------- | --------------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                      | Refusé avec un message clair             | Test automatisé passé : jeton refusé et mot de passe inchangé.                                |
| Jeton de réinitialisation déjà utilisé                | Refusé                                   | Test automatisé passé : la seconde utilisation est refusée.                                   |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réponse générique vérifiée dans le code; pas de test automatisé pour ce cas.                  |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | Test du limiteur passé : 3 demandes autorisées, la 4e refusée.                                |
| Accès au journal avec un compte non administrateur    | Refus (403)                              | Vérification HTTP sur copie temporaire : réponse 403.                                         |
| Changement de statut non autorisé par un utilisateur  | Refus                                    | Tests : transition interdite refusée et un autre utilisateur ne peut pas annuler la commande. |

**Autres tests réalisés :** `php tests/audit_log_test.php` et `php tests/order_status_history_test.php` passent. Ils vérifient notamment les migrations, la journalisation, les filtres et la pagination, les transitions autorisées/refusées, l'annulation et le stock. Des vérifications HTTP sur une copie temporaire ont confirmé le refus d'accès au journal (403) et l'affichage de l'historique. Le filtre du journal par utilisateur/acteur n'est pas implémenté : les filtres disponibles sont l'action, le type d'entité et les dates.

---

## Étape 6 : Jalon de la partie 1

- [x]  Dépôt Git propre, avec un historique de commits lisible
- [X]  `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [X]  `schema.sql` et `seed.sql` à jour
- [x]  Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : https://github.com/Rabenarison-Andry-Tsiresy/flight-php-akanjo/commit/290afa669c1a3be95030fee9193e5e67a172d285**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).


| Étape            | Outil utilisé                           | Demande faite (résumée)                                                                                                                 | Vérification effectuée                                                                                                     | Modifications apportées au résultat                                                                                 |
| ---------------- | --------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| Étapes 1, 2 et 5 | Assistant IA (Copilot SDK dans VS Code) | Génération et correction assistées des flux de réinitialisation et de vérification d'e-mail, puis aide aux tests et à la documentation. | Relecture des flux et exécution de `php tests/account_security.php` (réussi).                                              | Code intégré après revue et corrections; le membre doit pouvoir expliquer les choix et le fonctionnement au binôme. |
| Étapes 3 et 4    | Assistant IA (Copilot SDK dans VS Code) | Implémentation du journal d'audit et de l'historique des statuts, avec tests et documentation.                                          | `php tests/audit_log_test.php`, `php tests/order_status_history_test.php`, vérifications HTTP isolées et lint PHP réussis. | Migrations et transitions vérifiées; le journal ne conserve pas les mots de passe ni les e-mails.                   |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'absence de nouvelle ligne dans le journal après un essai avec `employe@boutique.test` a d'abord semblé indiquer un problème d'envoi. La vérification a montré que ce compte était déjà vérifié : aucun nouveau lien n'était donc envoyé, tandis que le formulaire conservait volontairement le même message générique.

---

## Journal de séance

Une ligne par séance de travail.


| Date     | Durée     | Réalisé                                                                                                      | Reste à faire                                                                                          | Blocages                                                              |
| -------- | --------- | ------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------- |
| 11/12/26 | Non notée | Réinitialisation du mot de passe, vérification d'e-mail, limites de demandes, tests ciblés et documentation. | Journal des actions sensibles et tests de sécurité associés.                                           | Aucun blocage identifié pour les fonctionnalités réalisées.           |
| 11/12/26 | Non notée | Journal d'audit, historique des statuts de commande, tests ciblés, migration et documentation.               | Filtre du journal par utilisateur/acteur et contrôle de rôle pour les mises à jour internes de statut. | Aucun blocage technique identifié pour les fonctionnalités réalisées. |

---

## Répartition du travail pour la partie 1


| Membre           | Principales contributions                                                                                                                                  |
| ---------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (ETU 1) | Journal d'audit, historique des statuts de commande, migrations SQLite, tests ciblés et documentation.                                                     |
| Membre 2 (ETU 2) | Réinitialisation du mot de passe, vérification et changement d'adresse e-mail, limitation des demandes, tests de sécurité correspondants et documentation. |

---

## Bilan de la partie 1

**Points réussis :** Les flux de réinitialisation et de vérification d'e-mail sont implémentés, les jetons sont à usage unique et les demandes sont limitées. Les tests ciblés de ces fonctions passent.

**Difficultés principales :** Le mode d'envoi simulé et la réponse générique rendent le diagnostic moins direct : il faut vérifier l'état du compte et les journaux sans révéler à l'utilisateur si une adresse existe.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un jeton de vérification doit être difficile à deviner, ne pas être stocké en clair, expirer et ne servir qu'une fois. Le serveur doit confirmer le jeton avant de valider l'adresse; de même, une route privée doit vérifier la session et le rôle côté serveur, pas seulement cacher un lien dans la page. Pour les formulaires envoyés en POST, on vérifie aussi le jeton CSRF.

**Points à reprendre avec l'enseignant :** Faire valider les durées d'expiration retenues et les limites de demandes, puis vérifier que les tests couvrent les jetons expirés ou déjà utilisés et les accès refusés selon le rôle. Nous voulons aussi confirmer que les choix de messages génériques ne révèlent pas si une adresse e-mail est associée à un compte.
