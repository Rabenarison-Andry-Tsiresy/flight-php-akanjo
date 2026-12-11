<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/Product.php';
require dirname(__DIR__) . '/app/models/Trash.php';

use app\Helpers\DatabaseMigrations;
use app\models\AuditLog;
use app\models\Product;
use app\models\Trash;

function expectTrash(bool $condition, string $message): void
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
expectTrash((int) $db->query('PRAGMA user_version')->fetchColumn() === 8, 'Trash migration should be applied.');

$db->exec("INSERT INTO users (name, email, password_hash, role) VALUES ('Admin', 'admin@trash.test', 'hash', 'administrateur')");
$adminId = (int) $db->lastInsertId();
$db->exec("INSERT INTO categories (name) VALUES ('Test')");
$categoryId = (int) $db->lastInsertId();
$db->exec("INSERT INTO products (category_id, name, price, stock, image_path) VALUES ($categoryId, 'Deleted product', 100, 1, '/uploads/products/test.webp')");
$productId = (int) $db->lastInsertId();
expectTrash(Product::softDelete($productId), 'An active product should be soft-deleted.');
expectTrash(
	$db->query("SELECT image_path FROM products WHERE id = $productId")->fetchColumn() === '/uploads/products/test.webp',
	'A deleted product should retain its image so restoration can recover it.'
);

$deletedProducts = Trash::paginate('product', 1);
expectTrash($deletedProducts['total'] === 1 && $deletedProducts['items'][0]['label'] === 'Deleted product', 'The trash filter should return deleted products.');
expectTrash(Trash::restore('product', $productId), 'A deleted product should be restorable.');
expectTrash(!Trash::restore('product', $productId), 'An active product should not be restored a second time.');
AuditLog::record('entity_restored', $adminId, 'product', $productId, ['deletion' => 'restored']);
expectTrash((int) $db->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'entity_restored'")->fetchColumn() === 1, 'A restoration should be auditable.');

$db->exec("INSERT INTO customers (name) VALUES ('Order customer')");
$customerId = (int) $db->lastInsertId();
$db->exec("INSERT INTO orders (customer_id, user_id, total) VALUES ($customerId, $adminId, 100)");
$orderId = (int) $db->lastInsertId();
$db->exec("INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES ($orderId, $productId, 1, 100)");
$db->exec("UPDATE products SET deleted_at = datetime('now') WHERE id = $productId");

$blocked = false;
try {
	Trash::permanentlyDelete('product', $productId);
} catch (PDOException $exception) {
	$blocked = true;
}
expectTrash($blocked, 'A product referenced by an order must not be deleted permanently.');

echo "Trash tests passed.\n";
