<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/models/Order.php';

use App\Helpers\DatabaseMigrations;
use App\Models\Order;

function expectStatusHistory(bool $condition, string $message): void
{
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
expectStatusHistory((int) $db->query('PRAGMA user_version')->fetchColumn() === 7, 'The merged schema migrations should set version 7.');

$legacyDb = new PDO('sqlite::memory:');
$legacyDb->exec('CREATE TABLE users (id INTEGER PRIMARY KEY); CREATE TABLE orders (id INTEGER PRIMARY KEY); CREATE TABLE products (id INTEGER PRIMARY KEY); PRAGMA user_version = 3');
DatabaseMigrations::apply($legacyDb);
expectStatusHistory((int) $legacyDb->query('PRAGMA user_version')->fetchColumn() === 7, 'A version 3 database should migrate to version 7.');

$db->exec("INSERT INTO users (name, email, password_hash) VALUES ('Customer', 'customer@test.local', 'hash')");
$userId = (int) $db->lastInsertId();
$db->exec("INSERT INTO customers (user_id, name) VALUES ($userId, 'Customer')");
$customerId = (int) $db->lastInsertId();
$db->exec("INSERT INTO categories (name) VALUES ('Test')");
$categoryId = (int) $db->lastInsertId();
$db->exec("INSERT INTO products (category_id, name, price, stock) VALUES ($categoryId, 'Test product', 100, 10)");
$productId = (int) $db->lastInsertId();

$deliveredOrderId = Order::create($customerId, $userId, [
	['product_id' => $productId, 'quantity' => 2],
]);
$createdHistory = Order::statusHistoryForOrder($deliveredOrderId);
expectStatusHistory(
	count($createdHistory) === 1
		&& $createdHistory[0]['old_status'] === null
		&& $createdHistory[0]['new_status'] === 'en_attente'
		&& (int) $createdHistory[0]['changed_by_user_id'] === $userId,
	'Order creation should record its initial status and actor.'
);

$skippedStatusRejected = false;
try {
	Order::updateStatus($deliveredOrderId, 'livree', $userId);
} catch (DomainException $exception) {
	$skippedStatusRejected = true;
}
expectStatusHistory($skippedStatusRejected, 'A pending order must not skip the paid status.');
expectStatusHistory(count(Order::statusHistoryForOrder($deliveredOrderId)) === 1, 'A skipped transition must not be recorded.');

Order::updateStatus($deliveredOrderId, 'payee', $userId);
Order::updateStatus($deliveredOrderId, 'livree', $userId);
$deliveredHistory = Order::statusHistoryForOrder($deliveredOrderId);
expectStatusHistory(
	count($deliveredHistory) === 3
		&& $deliveredHistory[1]['old_status'] === 'en_attente'
		&& $deliveredHistory[1]['new_status'] === 'payee'
		&& $deliveredHistory[2]['old_status'] === 'payee'
		&& $deliveredHistory[2]['new_status'] === 'livree',
	'Allowed status transitions should persist old and new statuses in order.'
);

$transitionRejected = false;
try {
	Order::updateStatus($deliveredOrderId, 'annulee', $userId);
} catch (DomainException $exception) {
	$transitionRejected = true;
}
expectStatusHistory($transitionRejected, 'A delivered order must not be cancellable.');
expectStatusHistory(count(Order::statusHistoryForOrder($deliveredOrderId)) === 3, 'Rejected transitions must not create history entries.');

$cancelledOrderId = Order::create($customerId, $userId, [
	['product_id' => $productId, 'quantity' => 3],
]);
$wrongOwnerId = $userId + 1;
expectStatusHistory(Order::cancelForUser($cancelledOrderId, $wrongOwnerId) === null, 'A different user must not cancel an order they do not own.');
expectStatusHistory(Order::cancelForUser($cancelledOrderId, $userId) === true, 'An owner should be able to cancel a pending order.');
expectStatusHistory(Order::cancelForUser($cancelledOrderId, $userId) === false, 'Repeated cancellation should be idempotent.');
$cancelledHistory = Order::statusHistoryForOrder($cancelledOrderId);
expectStatusHistory(
	count($cancelledHistory) === 2
		&& $cancelledHistory[1]['old_status'] === 'en_attente'
		&& $cancelledHistory[1]['new_status'] === 'annulee'
		&& (int) $cancelledHistory[1]['changed_by_user_id'] === $userId,
	'Cancellation should record the prior state, new state, and acting user exactly once.'
);
expectStatusHistory((int) $db->query('SELECT stock FROM products WHERE id = ' . $productId)->fetchColumn() === 8, 'Cancelling should restore stock without duplicating it on retries.');

echo "Order status history tests passed.\n";
