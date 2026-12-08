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
- [ ]  Ajouter le bouton d'ajout au panier.

### 4. Interface boutique

- [ ]  Créer la navigation principale.
- [ ]  Créer les composants réutilisables.
- [ ]  Gérer les chargements et les erreurs.
- [ ]  Tester les fonctionnalités de la boutique.

---

## PERSONNE 2 — CLIENTS, PANIER ET COMMANDES

### 1. Gestion du profil client

- [ ]  Créer la page de profil.
- [ ]  Afficher les informations du client.
- [ ]  Modifier les informations personnelles.
- [ ]  Connecter les modifications à PHP Flight avec XHR.
- [ ]  Gérer les erreurs de validation.

### 2. Gestion du panier

- [ ]  Créer la page du panier.
- [ ]  Ajouter et supprimer des produits.
- [ ]  Modifier les quantités.
- [ ]  Gérer les tailles et les couleurs.
- [ ]  Calculer les sous-totaux et le total.
- [ ]  Vérifier la disponibilité du stock.
- [ ]  Conserver le panier après fermeture du navigateur.

### 3. Gestion des commandes

- [ ]  Créer la page de validation de commande.
- [ ]  Afficher le récapitulatif.
- [ ]  Récupérer les informations du client.
- [ ]  Gérer l'adresse et le téléphone de livraison.
- [ ]  Implémenter le paiement à la livraison.
- [ ]  Enregistrer la commande avec PHP Flight.
- [ ]  Afficher la confirmation de commande.

### 4. Historique des commandes

- [ ]  Créer la page d'historique.
- [ ]  Afficher les commandes du client connecté.
- [ ]  Afficher les détails des commandes.
- [ ]  Afficher les statuts des commandes.
- [ ]  Gérer les commandes annulées.
- [ ]  Tester les fonctionnalités des commandes.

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

## RÈGLES DE COLLABORATION

- Chaque personne développe ses fonctionnalités de bout en bout.
- Chaque personne travaille sur sa propre branche Git.
- Les contrats API sont définis ensemble.
- Les échanges frontend/backend utilisent XMLHttpRequest.
- Chaque module est testé avant intégration.
- Les Pull Requests sont relues par l'autre personne.
- Les deux personnes doivent comprendre l'ensemble du projet.
