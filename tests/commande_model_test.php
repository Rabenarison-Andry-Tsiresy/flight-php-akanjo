<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/models/Customer.php';
require dirname(__DIR__) . '/app/models/User.php';
require dirname(__DIR__) . '/app/models/OrderLine.php';
require dirname(__DIR__) . '/app/models/Order.php';
require dirname(__DIR__) . '/app/models/CommandeModel.php';

use App\Helpers\DatabaseMigrations;
use app\models\CommandeModel;
use app\models\Order;

$assertions = 0;

function expectCommande(bool $condition, string $message): void
{
	global $assertions;
	$assertions++;
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

Flight::register('db', PDO::class, ['sqlite::memory:'], static function (PDO $pdo): void {
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
	$pdo->exec('PRAGMA foreign_keys = ON');
});

$db = Flight::db();
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
DatabaseMigrations::apply($db);

$db->exec("INSERT INTO users (name, email, password_hash) VALUES ('Test user', 'commande@test.local', 'hash')");
$userId = (int) $db->lastInsertId();
$db->exec("INSERT INTO customers (user_id, name, phone, address) VALUES ($userId, 'Test customer', '0340000001', 'Antananarivo')");
$customerId = (int) $db->lastInsertId();
$db->exec("INSERT INTO categories (name) VALUES ('Test')");
$categoryId = (int) $db->lastInsertId();
$db->prepare('INSERT INTO products (category_id, name, price, stock) VALUES (?, ?, ?, ?)')
	->execute([$categoryId, 'T-shirt', 25000, 40]);
$product1 = (int) $db->lastInsertId();
$db->prepare('INSERT INTO products (category_id, name, price, stock) VALUES (?, ?, ?, ?)')
	->execute([$categoryId, 'Jean', 65000, 15]);
$product2 = (int) $db->lastInsertId();

$stock = static function (int $productId) use ($db): int {
	$stmt = $db->prepare('SELECT stock FROM products WHERE id = ?');
	$stmt->execute([$productId]);
	return (int) $stmt->fetchColumn();
};

$donneesValides = [
	'customer_id' => $customerId,
	'user_id' => $userId,
	'delivery_phone' => '0340000001',
	'delivery_address' => 'Antananarivo',
	'lines' => [
		['product_id' => $product1, 'quantity' => 2],
		['product_id' => $product2, 'quantity' => 1],
	],
];

// --- valider() : création ---
expectCommande(CommandeModel::valider($donneesValides, true) === [], 'Valid creation data should pass validation.');

$erreurs = CommandeModel::valider([], true);
expectCommande(isset($erreurs['customer_id'], $erreurs['user_id'], $erreurs['lines']), 'Empty creation data should report the required fields.');

$inconnu = $donneesValides;
$inconnu['customer_id'] = 999999;
expectCommande(isset(CommandeModel::valider($inconnu, true)['customer_id']), 'Unknown customer should be reported.');

$inconnu = $donneesValides;
$inconnu['user_id'] = 999999;
expectCommande(isset(CommandeModel::valider($inconnu, true)['user_id']), 'Unknown user should be reported.');

$invalide = $donneesValides;
$invalide['lines'] = [];
expectCommande(isset(CommandeModel::valider($invalide, true)['lines']), 'Empty lines should be reported.');

$invalide = $donneesValides;
$invalide['lines'] = [['product_id' => $product1, 'quantity' => 1], ['product_id' => $product1, 'quantity' => 1]];
expectCommande(isset(CommandeModel::valider($invalide, true)['lines']), 'Duplicate product lines should be reported.');

$invalide = $donneesValides;
$invalide['lines'] = [['product_id' => $product1, 'quantity' => 0]];
expectCommande(isset(CommandeModel::valider($invalide, true)['lines']), 'Quantity zero should be reported.');

$invalide = $donneesValides;
$invalide['lines'] = [['product_id' => $product1, 'quantity' => 1, 'expected_unit_price' => -1]];
expectCommande(isset(CommandeModel::valider($invalide, true)['lines']), 'Negative expected price should be reported.');

$invalide = $donneesValides;
$invalide['status'] = 'payee';
expectCommande(isset(CommandeModel::valider($invalide, true)['status']), 'Non-pending initial status should be reported.');

$invalide = $donneesValides;
$invalide['delivery_phone'] = 'abc';
expectCommande(isset(CommandeModel::valider($invalide, true)['delivery_phone']), 'Invalid phone should be reported.');

$invalide = $donneesValides;
$invalide['delivery_address'] = str_repeat('a', 501);
expectCommande(isset(CommandeModel::valider($invalide, true)['delivery_address']), 'Overlong address should be reported.');

// --- valider() : modification ---
expectCommande(CommandeModel::valider(['status' => 'payee'], false) === [], 'Valid status update should pass validation.');
expectCommande(isset(CommandeModel::valider(['status' => 'bidon'], false)['status']), 'Unknown status should be reported.');
expectCommande(isset(CommandeModel::valider(['lines' => $donneesValides['lines']], false)['lines']), 'Immutable lines should be reported on update.');
expectCommande(isset(CommandeModel::valider([], false)['data']), 'Empty update should be reported.');
expectCommande(CommandeModel::valider(['delivery_phone' => '0340000001'], false) === [], 'Valid phone update should pass validation.');

// --- creer() / trouver() ---
$orderId = CommandeModel::creer($donneesValides);
expectCommande($orderId > 0, 'Creation should return the new order id.');

$commande = CommandeModel::trouver($orderId);
expectCommande($commande !== null, 'Created order should be found.');
expectCommande($commande['status'] === 'en_attente', 'Created order should start as en_attente.');
expectCommande($commande['total'] === 115000, 'Total should be recalculated server-side (2 x 25000 + 65000).');
expectCommande($commande['delivery_phone'] === '0340000001' && $commande['delivery_address'] === 'Antananarivo', 'Delivery information should be stored on the order.');
expectCommande(count($commande['lines']) === 2, 'Created order should have two lines.');
expectCommande($commande['lines'][0]['product_id'] === $product1 && $commande['lines'][0]['subtotal'] === 50000, 'First line should be normalized with its subtotal.');
expectCommande($stock($product1) === 38 && $stock($product2) === 14, 'Creation should decrement the stock.');

$historique = Order::statusHistoryForOrder($orderId);
expectCommande(count($historique) === 1 && $historique[0]['new_status'] === 'en_attente', 'Creation should record the initial status history.');

expectCommande(CommandeModel::trouver(999999) === null, 'Unknown order should return null.');

$stockInsuffisant = false;
try {
	CommandeModel::creer([
		'customer_id' => $customerId,
		'user_id' => $userId,
		'lines' => [['product_id' => $product1, 'quantity' => 999]],
	]);
} catch (DomainException $exception) {
	$stockInsuffisant = true;
}
expectCommande($stockInsuffisant, 'Insufficient stock should raise a DomainException.');
expectCommande($stock($product1) === 38, 'Failed creation should not change the stock (transaction rollback).');
expectCommande((int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 1, 'Failed creation should not insert any order.');

// --- lister() ---
$liste = CommandeModel::lister();
expectCommande(count($liste) === 1 && $liste[0]['id'] === $orderId, 'lister() should return every order.');
expectCommande($liste[0]['total'] === 115000 && is_int($liste[0]['total']), 'lister() rows should have integer totals.');

// --- modifier() ---
$maj = CommandeModel::modifier($orderId, ['delivery_address' => 'Nouvelle adresse', 'status' => 'payee']);
expectCommande($maj !== null && $maj['status'] === 'payee' && $maj['delivery_address'] === 'Nouvelle adresse', 'modifier() should update delivery and status.');
expectCommande($maj['total'] === 115000, 'modifier() should not change the total.');

$transitionInterdite = false;
try {
	CommandeModel::modifier($orderId, ['status' => 'annulee']);
} catch (DomainException $exception) {
	$transitionInterdite = true;
}
expectCommande($transitionInterdite, 'payee to annulee transition should be rejected by modifier().');

expectCommande(CommandeModel::modifier(999999, ['status' => 'payee']) === null, 'modifier() on unknown order should return null.');

// --- supprimer() : annulation métier ---
$orderB = CommandeModel::creer([
	'customer_id' => $customerId,
	'user_id' => $userId,
	'lines' => [['product_id' => $product1, 'quantity' => 1]],
]);
expectCommande($stock($product1) === 37, 'Second creation should decrement the stock again.');

expectCommande(CommandeModel::supprimer($orderB) === true, 'supprimer() on a pending order should succeed.');
$annulee = CommandeModel::trouver($orderB);
expectCommande($annulee !== null && $annulee['status'] === 'annulee', 'supprimer() should cancel the order, not delete it.');
expectCommande($stock($product1) === 38, 'Cancellation should restock the products.');

expectCommande(CommandeModel::supprimer($orderB) === true, 'supprimer() should be idempotent on an already cancelled order.');
expectCommande(CommandeModel::supprimer(999999) === false, 'supprimer() on unknown order should return false.');

$suppressionRefusee = false;
try {
	CommandeModel::supprimer($orderId);
} catch (DomainException $exception) {
	$suppressionRefusee = true;
}
expectCommande($suppressionRefusee, 'supprimer() on a paid order should raise a DomainException.');

// --- modifier() : annulation via le statut ---
$orderC = CommandeModel::creer([
	'customer_id' => $customerId,
	'user_id' => $userId,
	'lines' => [['product_id' => $product2, 'quantity' => 1]],
]);
expectCommande($stock($product2) === 13, 'Third creation should decrement the second product stock.');
$annuleeViaStatut = CommandeModel::modifier($orderC, ['status' => 'annulee']);
expectCommande($annuleeViaStatut !== null && $annuleeViaStatut['status'] === 'annulee', 'modifier() to annulee should cancel the order.');
expectCommande($stock($product2) === 14, 'Cancellation via status should restock the products.');

expectCommande(count(CommandeModel::lister()) === 3, 'lister() should return all three orders at the end.');

echo "Commande model tests passed ($assertions assertions).\n";
