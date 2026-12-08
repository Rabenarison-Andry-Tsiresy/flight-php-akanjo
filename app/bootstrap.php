<?php
// [A, gelé] Configuration de Flight, base SQLite, chargement des routes
require __DIR__ . '/../vendor/autoload.php';

session_start();

// Flight::db() renvoie toujours la même connexion PDO
Flight::register('db', PDO::class, ['sqlite:' . __DIR__ . '/../database/app.sqlite'], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON'); // sinon SQLite ignore les clés étrangères
});

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page 404 (sera remplacée par une vue quand B aura fait views/errors/404.php)
Flight::map('notFound', function () {
    Flight::response()->status(404);
    echo 'Page introuvable';
});

// Erreur serveur sans détail technique pour l'utilisateur
Flight::map('error', function (Throwable $e) {
    error_log($e->getMessage());
    Flight::response()->status(500);
    echo 'Une erreur est survenue.';
});

// Un fichier de routes par module (ajouter le nom ici quand le fichier existe)
foreach (['home', 'auth', 'dashboard', 'clients', 'products', 'orders', 'categories', 'profile'] as $module) {
    $file = __DIR__ . "/routes/$module.php";
    if (file_exists($file)) require $file;
}
