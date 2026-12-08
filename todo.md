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

## RÈGLES DE COLLABORATION

- Chaque personne développe ses fonctionnalités de bout en bout.
- Chaque personne travaille sur sa propre branche Git.
- Les contrats API sont définis ensemble.
- Les échanges frontend/backend utilisent XMLHttpRequest.
- Chaque module est testé avant intégration.
- Les Pull Requests sont relues par l'autre personne.
- Les deux personnes doivent comprendre l'ensemble du projet.
