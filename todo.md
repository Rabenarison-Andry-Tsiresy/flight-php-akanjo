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

---

# RÉPARTITION DES TÂCHES — NIVEAU 3, PARTIE 2

## PERSONNE 1 — Corbeille et préférences utilisateur

### Module A : Corbeille et restauration
- [ ] Créer la page de consultation de la corbeille.
- [ ] Afficher les éléments supprimés à partir de deleted_at.
- [ ] Ajouter un filtre par type d'élément.
- [ ] Ajouter une fonctionnalité de restauration.
- [ ] Ajouter la suppression définitive réservée à l'administrateur.
- [ ] Enregistrer les restaurations dans le journal des actions.
- [ ] Enregistrer les suppressions définitives dans le journal.
- [ ] Définir le comportement des données liées lors d'une restauration.
- [ ] Définir si la corbeille doit être vidée automatiquement après un délai.

### Module B : Préférences utilisateur
- [ ] Créer la table UserPreference dans SQLite.
- [ ] Associer chaque préférence à un utilisateur.
- [ ] Ajouter le choix de langue (au moins deux langues).
- [ ] Traduire les principaux libellés de l'application.
- [ ] Ajouter l'activation/désactivation des notifications.
- [ ] Enregistrer les préférences côté serveur.
- [ ] Charger les préférences à la connexion.
- [ ] Vérifier leur conservation après déconnexion et reconnexion.
- [ ] Vérifier leur récupération depuis un autre navigateur.

### Tests de la personne 1
- [ ] Restaurer un élément supprimé.
- [ ] Vérifier les droits de suppression définitive.
- [ ] Vérifier la présence des actions dans le journal.
- [ ] Changer la langue et vérifier les traductions.
- [ ] Modifier les notifications et vérifier leur persistance.

---

## PERSONNE 2 — Alertes et gestion de la connexion

### Module A : Alertes du tableau de bord
- [x] Définir le seuil de stock bas.
- [x] Définir le critère d'une commande en retard.
- [x] Créer les requêtes SQL nécessaires aux alertes.
- [x] Calculer les alertes côté base de données.
- [x] Afficher une alerte de stock bas.
- [x] Afficher une alerte de commande en retard.
- [x] Ajouter un texte et une icône pour chaque alerte.
- [x] Ajouter un lien vers la liste filtrée correspondante.
- [x] Vérifier que les alertes se mettent à jour après modification des données.

### Module B : Gestion de la perte de connexion
- [x] Détecter l'état en ligne/hors ligne du navigateur.
- [x] Afficher un message clair en cas d'échec réseau.
- [x] Conserver les données saisies dans les formulaires.
- [x] Ajouter un bouton pour réessayer l'envoi.
- [x] Empêcher la création de doublons lors d'un nouvel essai.
- [x] Gérer les erreurs XHR et les délais d'attente.
- [x] Afficher un retour clair après une nouvelle tentative.

### Tests de la personne 2
- [x] Tester une alerte de stock bas.
- [x] Tester une commande en retard.
- [x] Vérifier les liens vers les listes filtrées.
- [x] Simuler une coupure réseau pendant un formulaire.
- [x] Vérifier que les données saisies sont conservées.
- [x] Vérifier qu'un nouvel essai ne crée pas de doublon.

---

## TRAVAIL COMMUN — Qualité et livraison

### Intégration
- [ ] Fusionner les branches après revue du code.
- [ ] Vérifier la compatibilité des modules.
- [ ] Vérifier les droits d'accès sur chaque nouvelle route.
- [ ] Mettre à jour schema.sql et seed.sql.
- [ ] Recréer la base SQLite à partir des scripts.
- [ ] Vérifier qu'aucun secret n'est présent dans Git.

### Contrôle qualité
- [ ] Tester les parcours principaux sur ordinateur.
- [ ] Tester les parcours principaux sur téléphone.
- [ ] Vérifier les erreurs et les cas limites.
- [ ] Documenter les fonctionnalités non terminées.
- [ ] Corriger les bugs bloquants.

### Démonstration finale
- [ ] Réinitialiser un mot de passe.
- [ ] Vérifier une adresse e-mail.
- [ ] Changer le statut d'une commande et consulter son historique.
- [ ] Supprimer un élément, le restaurer depuis la corbeille.
- [ ] Montrer une alerte de stock bas.
- [ ] Changer la langue et vérifier sa persistance.
- [ ] Consulter le journal en tant qu'administrateur.
- [ ] Simuler une perte de connexion pendant un envoi.
- [ ] Mettre à jour le README.
- [ ] Préparer les comptes de démonstration.
- [ ] Préparer la note de recherche et les sources.
- [ ] Préparer le scénario de démonstration.

### Documentation du binôme
- [ ] Compléter le journal des séances.
- [ ] Déclarer les usages de l'IA.
- [ ] Expliquer une erreur ou une réponse inadaptée de l'IA.
- [ ] Expliquer une notion apprise grâce à l'IA.
- [ ] Compléter les contributions de chaque membre.
- [ ] Rédiger le bilan final du projet.
- [ ] Ajouter l'adresse du dernier commit.

---

## RÈGLES DE COLLABORATION

- Chaque membre travaille sur sa propre branche Git.
- Chaque membre réalise le frontend, le backend et les tests de son module.
- Les modifications communes de la base de données sont discutées avant intégration.
- Chaque membre relit et teste le travail de l'autre.
- Aucun module n'est considéré terminé sans test fonctionnel.
- Le code généré avec l'IA doit être compris, testé et expliqué par les deux membres.