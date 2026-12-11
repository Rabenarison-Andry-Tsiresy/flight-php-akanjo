# RÉPARTITION DES TÂCHES — NIVEAU 3, PARTIE 1

## PERSONNE 1 — SÉCURITÉ DU COMPTE

### 1. Mot de passe oublié
- [x] Créer la page de demande de réinitialisation.
- [x] Générer un jeton aléatoire sécurisé.
- [x] Stocker le jeton sous forme hachée avec une date d'expiration.
- [x] Envoyer le lien de réinitialisation (réel ou simulé).
- [x] Créer la page de nouveau mot de passe.
- [x] Vérifier et invalider le jeton après utilisation.
- [x] Afficher un message identique que le compte existe ou non.
- [x] Limiter le nombre de demandes de réinitialisation.

### 2. Vérification de l'adresse e-mail
- [x] Ajouter le champ `email_verified_at` à la base de données.
- [x] Générer un jeton de vérification.
- [x] Envoyer le lien de vérification à l'inscription.
- [x] Permettre le renvoi du lien.
- [x] Vérifier le jeton lors de la confirmation.
- [x] Limiter les accès tant que l'adresse n'est pas vérifiée.
- [x] Gérer le changement d'adresse e-mail avec confirmation.

### 3. Tests du module
- [x] Tester les jetons expirés.
- [x] Tester les jetons déjà utilisés.
- [x] Tester les demandes répétées.
- [x] Tester la vérification de l'adresse e-mail.
- [x] Documenter les choix de sécurité.

---

## PERSONNE 2 — TRAÇABILITÉ ET HISTORIQUE

### 1. Journal des actions sensibles
- [ ] Créer la table `AuditLog`.
- [ ] Enregistrer les connexions échouées.
- [ ] Enregistrer les suppressions logiques et définitives.
- [ ] Enregistrer les changements de rôle.
- [ ] Enregistrer les informations nécessaires à la traçabilité.
- [ ] Créer la page `/admin/journal`.
- [ ] Réserver l'accès au journal aux administrateurs.
- [ ] Ajouter la pagination et les filtres.
- [ ] Exclure les données sensibles du journal.

### 2. Historique des changements de statut des commandes
- [ ] Créer la table d'historique des statuts.
- [ ] Enregistrer l'ancien statut et le nouveau statut.
- [ ] Enregistrer l'utilisateur responsable et la date.
- [ ] Enregistrer automatiquement chaque changement.
- [ ] Définir les transitions de statut autorisées.
- [ ] Contrôler les transitions côté serveur.
- [ ] Afficher l'historique dans le détail d'une commande.

### 3. Tests du module
- [ ] Tester l'enregistrement des actions.
- [ ] Tester les accès non autorisés au journal.
- [ ] Tester les filtres et la pagination.
- [ ] Tester les changements de statut autorisés.
- [ ] Tester les changements de statut interdits.
- [ ] Documenter les choix de traçabilité.

---

## TÂCHES COMMUNES — PERSONNE 1 + PERSONNE 2

### Préparation et intégration
- [ ] Vérifier la validation du niveau 2.
- [ ] Définir ensemble les modifications du schéma SQLite.
- [ ] Intégrer les modifications dans `schema.sql`.
- [ ] Mettre à jour `seed.sql`.
- [ ] Intégrer les deux modules dans le projet.
- [ ] Vérifier les autorisations côté serveur.
- [ ] Effectuer une revue de code croisée.

### Tests et livraison
- [ ] Effectuer les tests de sécurité de la partie 1.
- [ ] Vérifier les résultats attendus.
- [ ] Corriger les problèmes détectés.
- [ ] Mettre à jour le README.
- [ ] Préparer les comptes de démonstration.
- [ ] Préparer la démonstration finale.
- [ ] Vérifier le dernier commit Git.

---

## RÈGLES DE COLLABORATION

- Chaque personne développe son module de bout en bout.
- Chaque personne travaille sur sa propre branche Git.
- Les modifications communes de la base de données sont discutées ensemble.
- Chaque fonctionnalité est testée avant intégration.
- Les Pull Requests sont relues par l'autre personne.
- Les deux membres doivent comprendre et savoir expliquer les deux modules.