<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/Helpers/Translator.php';
require dirname(__DIR__) . '/app/models/Stats.php';
require dirname(__DIR__) . '/app/models/Product.php';
require dirname(__DIR__) . '/app/models/Order.php';

use App\Helpers\DatabaseMigrations;
use app\models\Order;
use app\models\Product;
use App\Models\Stats;

function expectDashboardAlert(bool $condition, string $message): void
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

$db->exec("INSERT INTO categories (name) VALUES ('Test')");
$categoryId = (int) $db->lastInsertId();
$db->prepare('INSERT INTO products (category_id, name, price, stock) VALUES (?, ?, ?, ?)')
	->execute([$categoryId, 'Low stock', 100, Product::LOW_STOCK_THRESHOLD]);
$lowStockProductId = (int) $db->lastInsertId();
$db->prepare('INSERT INTO products (category_id, name, price, stock) VALUES (?, ?, ?, ?)')
	->execute([$categoryId, 'Healthy stock', 100, Product::LOW_STOCK_THRESHOLD + 1]);
$db->exec("INSERT INTO products (category_id, name, price, stock, deleted_at) VALUES ($categoryId, 'Deleted', 100, 0, datetime('now'))");

expectDashboardAlert(Stats::lowStockCount(Product::LOW_STOCK_THRESHOLD) === 1, 'Only active products at or below the threshold should be counted.');
$lowStockProducts = Product::lowStock();
expectDashboardAlert(count($lowStockProducts) === 1 && (int) $lowStockProducts[0]['id'] === $lowStockProductId, 'The low-stock list should return the matching active products.');

$db->exec("INSERT INTO users (name, email, password_hash) VALUES ('Test user', 'alerts@test.local', 'hash')");
$userId = (int) $db->lastInsertId();
$db->exec("INSERT INTO customers (user_id, name) VALUES ($userId, 'Test customer')");
$customerId = (int) $db->lastInsertId();
$insertOrder = $db->prepare(
	'INSERT INTO orders (customer_id, user_id, status, total, created_at) VALUES (?, ?, ?, ?, ?)'
);
$insertOrder->execute([$customerId, $userId, 'en_attente', 100, $db->query("SELECT datetime('now', '-8 days')")->fetchColumn()]);
$overdueOrderId = (int) $db->lastInsertId();
$insertOrder->execute([$customerId, $userId, 'en_attente', 100, $db->query("SELECT datetime('now', '-6 days')")->fetchColumn()]);
$insertOrder->execute([$customerId, $userId, 'payee', 100, $db->query("SELECT datetime('now', '-9 days')")->fetchColumn()]);

expectDashboardAlert(Stats::overdueOrderCount(Order::OVERDUE_AFTER_DAYS) === 1, 'Only old pending orders should count as overdue.');
$overdueOrders = Order::overduePending();
expectDashboardAlert(count($overdueOrders) === 1 && (int) $overdueOrders[0]['id'] === $overdueOrderId, 'The overdue list should return the matching order.');

$db->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([Product::LOW_STOCK_THRESHOLD + 1, $lowStockProductId]);
$db->prepare("UPDATE orders SET status = 'payee' WHERE id = ?")->execute([$overdueOrderId]);
expectDashboardAlert(Stats::lowStockCount(Product::LOW_STOCK_THRESHOLD) === 0, 'The stock alert should clear after stock is replenished.');
expectDashboardAlert(Stats::overdueOrderCount(Order::OVERDUE_AFTER_DAYS) === 0, 'The overdue alert should clear after the order leaves pending status.');

$user = ['id' => $userId, 'name' => 'Test user', 'email' => 'alerts@test.local', 'role' => 'vendeur'];
$csrfToken = 'test-token';
$cspNonce = 'test-nonce';
$productCreateToken = bin2hex(random_bytes(16));
$messages = [];
$isAdmin = false;
$lowStockThreshold = Product::LOW_STOCK_THRESHOLD;
$lowStockCount = 1;
$overdueDays = Order::OVERDUE_AFTER_DAYS;
$overdueOrderCount = 1;
$categories = [];
$products = [];
$stockOnly = false;
$users = [];
ob_start();
require dirname(__DIR__) . '/app/views/management.php';
$managementHtml = ob_get_clean();
expectDashboardAlert(str_contains($managementHtml, 'href="/gestion?stock_bas=1#products-title"'), 'The stock alert should link to its filtered product list.');
expectDashboardAlert(str_contains($managementHtml, 'href="/gestion/commandes-en-retard"'), 'The overdue alert should link to its order list.');

$orders = $overdueOrders;
ob_start();
require dirname(__DIR__) . '/app/views/overdue-orders.php';
$overdueHtml = ob_get_clean();
expectDashboardAlert(str_contains($overdueHtml, 'Commande n°' . $overdueOrderId), 'The overdue page should display the matching order.');
expectDashboardAlert(str_contains($overdueHtml, 'Test customer'), 'The overdue page should display the customer name.');

echo "Dashboard alert tests passed.\n";
