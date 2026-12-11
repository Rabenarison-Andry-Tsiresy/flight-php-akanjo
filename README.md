# Flight PHP Skeleton App

## Authentification et rôles

Initialisez la base SQLite avec `php database/init.php`, puis démarrez l'application avec `composer start`. Cette initialisation recrée `database/app.sqlite` et réinsère les comptes de démonstration définis dans `database/init.php`.

Les pages sont disponibles sur `/login` et `/register`. Les comptes créés par inscription reçoivent le rôle `utilisateur`; les rôles `vendeur` et `administrateur` ne sont pas attribuables depuis le formulaire public. Toute inscription doit confirmer son adresse e-mail avant de pouvoir se connecter. Les comptes de test sont affichés sur la page de connexion en développement/test et peuvent être recréés avec `php database/init.php`.

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@boutique.test` | `Admin123!` |
| Vendeur | `gestion@boutique.test` | `Gest123!` |
| Utilisateur | `employe@boutique.test` | `Emp123!` |

Le compte vendeur peut ajouter et modifier les vêtements depuis `/gestion`. L’administrateur peut aussi supprimer des vêtements, attribuer les rôles et supprimer des comptes. La suppression des comptes est logique afin de conserver les commandes existantes; le dernier administrateur et le compte actuellement connecté sont protégés. En production, définir `APP_ENV=production` masque les identifiants de test.

L'accueil (`/`) présente les catégories et les articles en stock. Le catalogue (`/catalogue`) propose une recherche XHR, des filtres par catégorie, taille, couleur et prix, ainsi que le tri et la pagination.

Le catalogue reste public. Les fiches produit (`/produits/{id}`) et l'ajout au panier depuis une fiche sont réservés aux utilisateurs connectés; les visiteurs sont redirigés vers la connexion. Les articles en rupture restent consultables une fois connecté, tandis que les articles supprimés ou inexistants affichent une page 404.

## Profil client

La page `/profile`, réservée aux utilisateurs connectés, affiche les informations du compte et permet de modifier le nom. La mise à jour utilise une requête XHR vers `POST /api/profile`, avec validation serveur et protection CSRF. Une nouvelle adresse e-mail reste en attente jusqu’à sa confirmation; l’adresse actuelle reste active entre-temps. Le lien de vérification peut être renvoyé depuis `/email/verification/resend`.

Les préférences de langue (français ou anglais) et de notifications sont enregistrées dans `user_preferences`, chargées à chaque connexion et disponibles après reconnexion depuis un autre navigateur. Le choix de langue traduit la navigation et les principaux libellés de la page profil.

Le test simple des préférences se lance avec `php tests/user_preferences_test.php`.

## Photos des articles

Les vendeurs et administrateurs peuvent ajouter ou remplacer la photo d’un article depuis `/gestion`. Les fichiers JPG, JPEG, PNG et WEBP sont vérifiés côté serveur (type MIME réel et extension) et limités à 5 Mo. Les formulaires utilisent XHR/FormData avec aperçu avant enregistrement; une modification sans nouveau fichier conserve la photo existante.

Les images générées sont stockées dans `public/uploads/products/` avec des noms aléatoires, et leur chemin est enregistré dans `products.image_path`. Le dossier `public/uploads/.htaccess` désactive l’indexation et bloque l’accès aux extensions de script. Les suppressions et remplacements ne retirent un fichier que lorsque l’écriture en base a réussi et qu’aucun autre article ne le référence. Les vues utilisent un visuel de remplacement si la photo manque ou ne peut pas être chargée.

La migration SQLite ajoute automatiquement `image_path` aux bases existantes. Les commandes `composer start` et Docker configurent PHP pour accepter jusqu’à 5 Mo par fichier (6 Mo par requête). Le montage local `.:/var/www` de Docker conserve `public/uploads/products/` après un redémarrage du conteneur; en production, monter ce dossier sur un stockage persistant et l’inclure dans les sauvegardes.

Les tests ciblés se lancent avec `php tests/product_images.php`.

## Sécurité du compte

`/forgot-password` lance la réinitialisation du mot de passe. Les jetons aléatoires sont stockés sous forme de SHA-256, expirent après une heure et sont invalidés après utilisation. Les réponses aux demandes de réinitialisation ne révèlent pas si l’adresse existe. Les demandes de réinitialisation et de vérification sont limitées à trois par adresse/IP par heure; les confirmations sont limitées à dix par IP par heure.

Les liens sont simulés par défaut hors production et écrits dans `app/log/auth-mail.log`. Pour envoyer de vrais e-mails, définir `APP_ENV=production`, `APP_URL` (URL absolue du site) et `AUTH_MAIL_FROM` (adresse d’expédition valide); le transport PHP `mail()` sera utilisé. `AUTH_MAIL_MODE=simulated` force le mode simulé, et `AUTH_MAIL_MODE=mail` force l’envoi réel.
En développement, si le site est ouvert sur `localhost` ou `127.0.0.1`, les liens reprennent le port local utilisé; pour tout autre hôte, définir `APP_URL`.

Les migrations mettent les comptes déjà présents à l’état vérifié afin de préserver leur accès; les nouveaux comptes doivent suivre le lien envoyé après inscription. Les changements de schéma SQLite sont appliqués automatiquement au démarrage.

Les tests ciblés du module se lancent avec `php tests/account_security.php` et couvrent les jetons expirés, leur usage unique, le hachage, le changement d’adresse, le maintien des anciens comptes et la limitation des demandes.

## Panier

La page `/cart` permet d’ajouter, retirer et modifier les quantités de produits (chaque variante de taille/couleur est identifiée par son produit). À l’ouverture du panier, les ajouts faits depuis une fiche sont fusionnés avec le `localStorage` et retirés de la session après validation serveur réussie. Flight recalcule les prix et vérifie le stock via `POST /api/cart/validate`. Le panier n’est pas une réservation de stock : celui-ci doit être contrôlé à nouveau lors de la commande. L’accès au panier et à sa validation est réservé aux utilisateurs connectés.

## Commandes

La page `/checkout`, réservée aux utilisateurs connectés, affiche le récapitulatif du panier et les informations du client. Elle permet de saisir ou de réutiliser le téléphone et l’adresse de livraison; le paiement est fixé à la livraison. `POST /api/checkout` valide les données avec CSRF, revérifie les prix et le stock côté serveur, puis enregistre la commande et décrémente le stock dans une transaction. La confirmation est accessible uniquement au compte propriétaire et le panier local est vidé après réussite. La page `/orders` affiche l’historique, les détails et les statuts du compte connecté. Une commande peut être annulée tant qu’elle est en attente; le stock est alors rétabli dans la même transaction. Les changements de schéma SQLite sont appliqués automatiquement au démarrage de l’application.

## Traçabilité

La page `/admin/journal`, réservée aux administrateurs, permet de consulter et filtrer les connexions échouées, suppressions de produits et de comptes, suppressions définitives de catégories et changements de rôle. Les événements sensibles sont enregistrés avec leur date, l’identifiant de l’auteur lorsqu’il est connu, l’entité concernée et des métadonnées limitées. Les mots de passe, adresses e-mail et autres données de formulaire ne sont pas conservés. La migration de la table `audit_logs` est appliquée automatiquement au démarrage.

Les tests ciblés du journal et de sa migration se lancent avec `php tests/audit_log_test.php`.

La page `/admin/corbeille`, réservée aux administrateurs, liste les produits, comptes et clients supprimés logiquement avec leur date, et permet de les restaurer ou de les supprimer définitivement. La corbeille n’est pas purgée automatiquement : les éléments y restent tant qu’un administrateur ne les restaure ou ne les supprime. Une restauration ne modifie pas les données liées; la photo d’un produit est conservée. Une suppression définitive est refusée si l’élément est encore référencé par une commande. Les restaurations et suppressions définitives sont inscrites dans le journal d’audit. Le test simple du module se lance avec `php tests/trash_test.php`.

L’historique de statut des commandes est conservé dans `order_status_history`, avec les statuts précédent et nouveau, la date et l’identifiant de l’acteur lorsqu’il est connu. Une commande suit les transitions `en_attente` → `payee` → `livree`; une commande en attente peut également être annulée. Les commandes annulées ou livrées ne peuvent pas changer à nouveau de statut. Le journal est créé automatiquement dans la transaction de la commande et son historique est visible depuis ses détails. Le suivi commence avec cette version; les changements antérieurs ne sont pas reconstruits. La migration de la table est appliquée automatiquement au démarrage.

Les tests ciblés des transitions et de l’historique des commandes se lancent avec `php tests/order_status_history_test.php`.

Use this skeleton application to quickly setup and start working on a new Flight PHP application. This application uses the latest version of Flight PHP v3.

This skeleton is designed to be AI-friendly out of the box, with predefined instructions files for popular AI coding assistants such as GitHub Copilot, Cursor, and Windsurf. This helps streamline development and ensures your project is ready for modern, AI-assisted workflows.

This skeleton application was built for Composer. You also could download a zip of this repo, downloading a zip of the [flightphp/core](https://github.com/flightphp/core) repo, and manually autoload the files by running `require('flight/autoload.php')` in your `app/config/# FlightPHP Skeleton Project Instructions

This document provides guidelines and best practices for structuring and developing a project using the FlightPHP framework.

## Installation

Run this command from the directory in which you want to install your new Flight PHP application. (this will require PHP 7.4 or newer)

```bash
composer create-project flightphp/skeleton cool-project-name
```

Replace `cool-project-name` with the desired directory name for your new application.

After you create the project, make sure you go to the `app/config/config.php` and `app/config/services.php` and uncomment the lines related to the database you want to use before you get started.

> _Tip: This skeleton includes configuration files for AI coding assistants (Copilot, Cursor, Windsurf) to help you get the most out of AI-driven development tools from the start._

### Robust Setup of the Application

This skeleton will come with 2 versions of a starter application. The robust version is a fully structured application meant for projects that you anticipate will be a bigger size. This is setup with object oriented programming in mind so that it is easier to unit test and scale your project with multiple developers (or make it easier on yourself).

The robust version adds an `app/` directory where everything has a basic structure. This is how this skeleton is configured by default.meant

### Simple Setup of the Application

This is basically a single file application. The only exception to this is the config file which is still in the `app/config/` directory. This is a good starting point for smaller projects or projects that you don't anticipate will grow much.

To use the simple version, you'll need to move the `index-simple.php` file to the `public/` directory and rename it to `index.php`. You can delete any other controllers, views, or config files (except the `config.php` file of course).

With the simple setup, there is two very import security steps to be aware of. 
- **DO NOT SAVE SENSITIVE CREDENTIALS TO THE `index.php` FILE**. 
- **DO NOT COMMIT ANY TYPE OF SENSITIVE CREDENTIALS TO YOUR REPOSITORY**.

This is what the config file is for. If you need to save sensitive credentials, save them to the config file and then reference them in the `index.php` file.

## Running the Application

### No Dependency Setup

To run the application in development, you can run these commands 

```bash
cd cool-project-name
composer start
```

After that, open `http://localhost:8000` in your browser.

__Note: If you run into an error similar to this `Failed to listen on localhost:8000 (reason: Address already in use)` then you'll need to change the port that the application is running on. You can do this by editing the `composer.json` file and changing the port in the `scripts.start` key.__

### Docker Setup

You can [install Docker](https://docs.docker.com/engine/install/) and use `docker-compose` to run the app with `docker`, so you can run these commands:
```bash
cd cool-project-name
docker-compose up -d
# or if a newer version of docker
docker compose up -d
```
After that, open `http://localhost:8000` in your browser.

### Vagrant Setup
You can [install Vagrant](https://vagrantup.com/download) and a provider like [VirtualBox](https://www.virtualbox.org/wiki/Downloads) and use simple run the following command to bring up an environment with PHP/MariaDB already setup based on [n0nag0n/firefly](https://github.com/n0nag0n/firefly)

```bash
cd cool-project-name
vagrant up
```

After that, open `http://localhost:8000` in your browser.

## Project Structure

This skeleton is organized for clarity and maintainability, and is also structured to be easily navigable by AI coding assistants. The following layout is recommended:

```
project-root/
│
├── app/                # Application-specific code
│   ├── controllers/    # Route controllers (e.g., HomeController.php)
│   ├── middlewares/    # Custom middleware classes/functions
│   ├── models/         # Data models (if needed)
│   ├── utils/          # Utility/helper functions
│   ├── views/          # View templates (if using)
│   └── commands/       # Custom CLI commands for Runway
│
├── public/             # Web root (index.php, assets, etc.)
│
├── config/             # Configuration files (database, app settings, routes)
│
├── vendor/             # Composer dependencies
│
├── tests/              # Unit and integration tests
│
├── composer.json       # Composer config
│
└── README.md           # Project overview
```

> _Predefined instructions for AI tools are included in this skeleton, making it easier for AI assistants to understand and help you with this structure._

## Do it!
That's it! Go build something flipping sweet!
