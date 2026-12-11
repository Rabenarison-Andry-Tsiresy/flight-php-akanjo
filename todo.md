# TODO — FASHION STORE

**Backend :** PHP Flight
**Base de données :** SQLite
**Frontend :** HTML, CSS, JavaScript natif (XHR)

---

## PERSONNE 1 — AUTHENTIFICATION ET BOUTIQUE

### 1. Authentification

- [X]  Créer la page de connexion.
- [X]  Créer la page d'inscription.
- [X]  Valider les formulaires.
- [X]  Implémenter l'inscription avec PHP Flight.
- [X]  Implémenter la connexion avec PHP Flight.
- [X]  Gérer les sessions.
- [X]  Implémenter la déconnexion.
- [X]  Protéger les pages privées.
- [X]  Gérer les erreurs d'authentification.

### 2. Accueil et catalogue

- [x]  Créer la page d'accueil.
- [x]  Afficher les catégories.
- [x]  Afficher les produits disponibles.
- [x]  Créer la page catalogue.
- [x]  Implémenter la recherche avec XHR.
- [x]  Implémenter les filtres.
- [x]  Implémenter le tri et la pagination.
- [x]  Gérer les résultats vides.

### 3. Détails des produits

- [x]  Créer la page de détail d'un produit.
- [x]  Afficher les informations du produit.
- [x]  Afficher le prix, la taille, la couleur et le stock.
- [x]  Gérer les produits indisponibles.
- [x]  Ajouter le bouton d'ajout au panier.

### 4. Interface boutique

- [X]  Créer la navigation principale.
- [X]  Créer les composants réutilisables.
- [X]  Gérer les chargements et les erreurs.
- [X]  Tester les fonctionnalités de la boutique.

---

## PERSONNE 2 — CLIENTS, PANIER ET COMMANDES

### 1. Gestion du profil client
- [x] Créer la page de profil.
- [x] Afficher les informations du client.
- [x] Modifier les informations personnelles.
- [x] Connecter les modifications à PHP Flight avec XHR.
- [x] Gérer les erreurs de validation.

### 2. Gestion du panier
- [x] Créer la page du panier.
- [x] Ajouter et supprimer des produits.
- [x] Modifier les quantités.
- [x] Gérer les tailles et les couleurs.
- [x] Calculer les sous-totaux et le total.
- [x] Vérifier la disponibilité du stock.
- [x] Conserver le panier après fermeture du navigateur.

### 3. Gestion des commandes
- [x] Créer la page de validation de commande.
- [x] Afficher le récapitulatif.
- [x] Récupérer les informations du client.
- [x] Gérer l'adresse et le téléphone de livraison.
- [x] Implémenter le paiement à la livraison.
- [x] Enregistrer la commande avec PHP Flight.
- [x] Afficher la confirmation de commande.

### 4. Historique des commandes
- [x] Créer la page d'historique.
- [x] Afficher les commandes du client connecté.
- [x] Afficher les détails des commandes.
- [x] Afficher les statuts des commandes.
- [x] Gérer les commandes annulées.
- [x] Tester les fonctionnalités des commandes.

---

## TÂCHES COMMUNES — PERSONNE 1 + PERSONNE 2

### Intégration et sécurité

- [ ]  Vérifier les routes et les réponses JSON.
- [ ]  Vérifier les échanges XHR.
- [ ]  Vérifier les autorisations côté serveur.
- [ ]  Sécuriser les sessions.
- [ ]  Vérifier les prix et les stocks côté serveur.
- [ ]  Utiliser des transactions SQL pour les commandes.
- [ ]  Vérifier la cohérence des données.

### Tests et finalisation

- [ ]  Tester l'application complète.
- [ ]  Uniformiser le design.
- [ ]  Corriger les bugs.
- [ ]  Vérifier les différents navigateurs et tailles d'écran.
- [ ]  Rédiger le README.
- [ ]  Préparer les données de démonstration.
- [ ]  Préparer la présentation finale.

---


# RÉPARTITION DES TÂCHES — NIVEAU 3, PARTIE 1

## PERSONNE 1 — SÉCURITÉ DU COMPTE

### 1. Mot de passe oublié
- [ ] Créer la page de demande de réinitialisation.
- [ ] Générer un jeton aléatoire sécurisé.
- [ ] Stocker le jeton sous forme hachée avec une date d'expiration.
- [ ] Envoyer le lien de réinitialisation (réel ou simulé).
- [ ] Créer la page de nouveau mot de passe.
- [ ] Vérifier et invalider le jeton après utilisation.
- [ ] Afficher un message identique que le compte existe ou non.
- [ ] Limiter le nombre de demandes de réinitialisation.

### 2. Vérification de l'adresse e-mail
- [ ] Ajouter le champ email_verified_at à la base de données.
- [ ] Générer un jeton de vérification.
- [ ] Envoyer le lien de vérification à l'inscription.
- [ ] Permettre le renvoi du lien.
- [ ] Vérifier le jeton lors de la confirmation.
- [ ] Limiter les accès tant que l'adresse n'est pas vérifiée.
- [ ] Gérer le changement d'adresse e-mail avec confirmation.

### 3. Tests du module
- [ ] Tester les jetons expirés.
- [ ] Tester les jetons déjà utilisés.
- [ ] Tester les demandes répétées.
- [ ] Tester la vérification de l'adresse e-mail.
- [ ] Documenter les choix de sécurité.

---

## PERSONNE 2 — TRAÇABILITÉ ET HISTORIQUE

### 1. Journal des actions sensibles
- [x] Créer la table AuditLog.
- [X] Enregistrer les connexions échouées.
- [X] Enregistrer les suppressions logiques et définitives.
- [x] Enregistrer les changements de rôle.
- [x] Enregistrer les informations nécessaires à la traçabilité.
- [x] Créer la page /admin/journal.
- [x] Réserver l'accès au journal aux administrateurs.
- [x] Ajouter la pagination et les filtres.
- [x] Exclure les données sensibles du journal.

### 2. Historique des changements de statut des commandes
- [x] Créer la table d'historique des statuts.
- [x] Enregistrer l'ancien statut et le nouveau statut.
- [x] Enregistrer l'utilisateur responsable et la date.
- [x] Enregistrer automatiquement chaque changement.
- [x] Définir les transitions de statut autorisées.
- [x] Contrôler les transitions côté serveur.
- [x] Afficher l'historique dans le détail d'une commande.

### 3. Tests du module
- [x] Tester l'enregistrement des actions.
- [x] Tester les accès non autorisés au journal.
- [x] Tester les filtres et la pagination.
- [x] Tester les changements de statut autorisés.
- [x] Tester les changements de statut interdits.
- [x] Documenter les choix de traçabilité.

---

## TÂCHES COMMUNES — PERSONNE 1 + PERSONNE 2

### Préparation et intégration
- [ ] Vérifier la validation du niveau 2.
- [ ] Définir ensemble les modifications du schéma SQLite.
- [x] Intégrer les modifications dans schema.sql.
- [ ] Mettre à jour seed.sql.
- [ ] Intégrer les deux modules dans le projet.
- [ ] Vérifier les autorisations côté serveur.
- [ ] Effectuer une revue de code croisée.

### Tests et livraison
- [ ] Effectuer les tests de sécurité de la partie 1.
- [ ] Vérifier les résultats attendus.
- [ ] Corriger les problèmes détectés.
- [x] Mettre à jour le README.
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