<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/models/Customer.php';
require dirname(__DIR__) . '/app/models/Category.php';
require dirname(__DIR__) . '/app/models/Order.php';
require dirname(__DIR__) . '/app/models/Product.php';
require dirname(__DIR__) . '/app/models/User.php';
require dirname(__DIR__) . '/app/models/AdminDashboard.php';

use App\Helpers\DatabaseMigrations;
use app\models\AdminDashboard;
use app\models\Customer;
use app\models\Category;
use app\models\Order;
use app\models\Product;
use app\models\User;

function expectDashboard(bool $condition, string $message): void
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
$db->exec(
	"INSERT INTO users (name, email, password_hash) VALUES
	 ('Client A', 'client-a@test.local', 'hash'),
	 ('Client B', 'client-b@test.local', 'hash')"
);
$userIds = $db->query('SELECT id FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$db->exec(
	"INSERT INTO customers (user_id, name) VALUES
	 ({$userIds[0]}, 'Active customer'),
	 ({$userIds[1]}, 'Deleted customer')"
);
$db->exec("UPDATE customers SET deleted_at = datetime('now') WHERE name = 'Deleted customer'");
$db->exec("INSERT INTO categories (name) VALUES ('Dresses')");
$categoryId = (int) $db->lastInsertId();
$db->exec(
	"INSERT INTO products (category_id, name, price, stock) VALUES
	 ($categoryId, 'Low stock dress', 100, 4),
	 ($categoryId, 'Out of stock shirt', 200, 0),
	 ($categoryId, 'Deleted jacket', 300, 10)"
);
$db->exec("UPDATE products SET deleted_at = datetime('now') WHERE name = 'Deleted jacket'");
$productIds = $db->query('SELECT id FROM products ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

$orders = [
	['payee', 1000, "datetime('now', '-1 day')"],
	['livree', 400, "datetime('now', '-2 day')"],
	['annulee', 700, "datetime('now', '-1 day')"],
	['en_attente', 200, "datetime('now', '-49 hours')"],
	['en_attente', 300, "datetime('now', '-4 hours')"],
];
$orderIds = [];
foreach ($orders as [$status, $total, $createdAt]) {
	$stmt = $db->prepare(
		"INSERT INTO orders (customer_id, user_id, status, total, created_at)
		 VALUES (?, ?, ?, ?, $createdAt)"
	);
	$stmt->execute([$userIds[0], $userIds[0], $status, $total]);
	$orderIds[] = (int) $db->lastInsertId();
}
$insertLine = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
$insertLine->execute([$orderIds[0], $productIds[0], 3, 100]);
$insertLine->execute([$orderIds[1], $productIds[0], 1, 100]);
$insertLine->execute([$orderIds[2], $productIds[1], 9, 200]);

$data = AdminDashboard::overview();
$stats = $data['stats'];
expectDashboard((int) $stats['products_total'] === 2, 'Deleted products must be excluded from product totals.');
expectDashboard((int) $stats['products_available'] === 1, 'Available products must have positive stock.');
expectDashboard((int) $stats['products_out_of_stock'] === 1, 'Out-of-stock products must be counted separately.');
expectDashboard((int) $stats['customers_total'] === 1, 'Deleted customers must be excluded from active customer totals.');
expectDashboard((int) $stats['orders_total'] === 5, 'All order statuses should be included in the total order count.');
expectDashboard((int) $stats['orders_pending'] === 2, 'Pending orders should be counted.');
expectDashboard((int) $stats['orders_paid'] === 1 && (int) $stats['orders_delivered'] === 1, 'Paid and delivered orders should have separate counts.');
expectDashboard((int) $stats['revenue_total'] === 1400, 'Canceled orders must not contribute to revenue.');
expectDashboard((int) $data['alerts']['low_stock_count'] === 2, 'Low-stock alerts should include active products at or below the threshold.');
expectDashboard((int) $data['alerts']['out_of_stock_count'] === 1, 'Out-of-stock alerts should exclude deleted products.');
expectDashboard((int) $data['alerts']['overdue_orders_count'] === 1, 'Only pending orders older than 48 hours should be overdue.');
expectDashboard(count($data['revenue_by_day']) === 30, 'The daily revenue series should contain a complete 30-day range.');
expectDashboard((int) $data['top_products'][0]['quantity_sold'] === 4, 'Product ranking should use only paid and delivered order lines.');
expectDashboard(Order::paginate(1, 25, 'en_attente', null, true)['total'] === 1, 'The overdue order filter should use the 48-hour business rule.');
expectDashboard(Product::paginateForManagement(1, 1, 'low')['total'] === 2, 'The product manager filter should expose only active low-stock products.');
expectDashboard(Customer::paginate(1, 25, 'client-a')['total'] === 1, 'Customer search should include the associated user email.');
expectDashboard(User::paginate(1, 1)['total'] === 2, 'Account management should return a paginated active account total.');
$categories = Category::allWithCount();
expectDashboard((int) $categories[0]['product_count'] === 2 && (int) $categories[0]['associated_product_count'] === 3, 'Category management should distinguish active products from all related products.');

echo "Admin dashboard tests passed.\n";
