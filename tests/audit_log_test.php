<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/Category.php';

use app\models\AuditLog;
use app\models\Category;
use app\Helpers\DatabaseMigrations;

function expect(bool $condition, string $message): void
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
expect((int) $db->query('PRAGMA user_version')->fetchColumn() === 7, 'The merged schema migrations should set version 7.');

$legacyDb = new PDO('sqlite::memory:');
$legacyDb->exec("CREATE TABLE users (id INTEGER PRIMARY KEY); CREATE TABLE orders (id INTEGER PRIMARY KEY); CREATE TABLE products (id INTEGER PRIMARY KEY); PRAGMA user_version = 2");
DatabaseMigrations::apply($legacyDb);
expect((int) $legacyDb->query('PRAGMA user_version')->fetchColumn() === 7, 'An existing version 2 database should migrate to version 7.');
expect((bool) $legacyDb->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'audit_logs'")->fetchColumn(), 'The migration should create the audit table for existing databases.');

$forwardDb = new PDO('sqlite::memory:');
$forwardDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$forwardDb->exec(
	"CREATE TABLE users (id INTEGER PRIMARY KEY);
	 CREATE TABLE audit_logs (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
		action TEXT NOT NULL CHECK (action IN ('login_failed', 'product_deleted', 'user_deleted', 'user_role_changed', 'category_deleted')),
		entity_type TEXT NOT NULL CHECK (entity_type IN ('user', 'product', 'category')),
		entity_id INTEGER,
		details TEXT NOT NULL DEFAULT '{}',
		created_at TEXT NOT NULL DEFAULT (datetime('now'))
	 );
	 INSERT INTO users (id) VALUES (1);
	 INSERT INTO audit_logs (actor_id, action, entity_type, entity_id) VALUES (1, 'user_deleted', 'user', 42);
	 PRAGMA user_version = 8"
);
DatabaseMigrations::apply($forwardDb);
expect((int) $forwardDb->query('PRAGMA user_version')->fetchColumn() === 8, 'The trash schema should not lower a newer database version.');
expect(
	(int) $forwardDb->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'user_deleted' AND entity_id = 42")->fetchColumn() === 1,
	'The trash migration should preserve existing audit entries.'
);

$traceBranchDb = new PDO('sqlite::memory:');
$traceBranchDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$traceBranchDb->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$traceBranchDb->exec(
	'PRAGMA foreign_keys = OFF;
	 DROP TABLE password_reset_tokens;
	 DROP TABLE auth_rate_limits;
	 DROP TABLE email_verification_tokens;
	 ALTER TABLE users DROP COLUMN email_verified_at;
	 ALTER TABLE users DROP COLUMN pending_email;
	 ALTER TABLE products DROP COLUMN image_path;
	 PRAGMA user_version = 4'
);
$traceBranchDb->exec("INSERT INTO users (name, email, password_hash) VALUES ('Legacy trace user', 'trace@test.local', 'hash')");
DatabaseMigrations::apply($traceBranchDb);
$traceColumns = $traceBranchDb->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
expect(in_array('email_verified_at', $traceColumns, true), 'A traceability version 4 database must receive the email verification column.');
expect(in_array('pending_email', $traceColumns, true), 'A traceability version 4 database must receive the pending email column.');
$traceProductColumns = $traceBranchDb->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
expect(in_array('image_path', $traceProductColumns, true), 'A traceability version 4 database must receive the product image column.');
expect(
	$traceBranchDb->query("SELECT email_verified_at FROM users WHERE email = 'trace@test.local'")->fetchColumn() !== null,
	'Existing accounts from the traceability branch should remain verified.'
);
foreach (['password_reset_tokens', 'auth_rate_limits', 'email_verification_tokens', 'audit_logs', 'order_status_history'] as $table) {
	expect(
		(bool) $traceBranchDb->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = '$table'")->fetchColumn(),
		'The converged migration should create the ' . $table . ' table.'
	);
}

$db->exec("INSERT INTO users (name, email, password_hash, role) VALUES ('Admin', 'admin@test.local', 'hash', 'administrateur')");
$actorId = (int) $db->lastInsertId();

AuditLog::record('login_failed', null, 'user', null, [
	'reason' => 'invalid_credentials',
	'password' => 'must-not-be-saved',
	'email' => 'must-not-be-saved@example.test',
]);
$entry = $db->query("SELECT * FROM audit_logs WHERE action = 'login_failed'")->fetch();
expect($entry !== false, 'Failed login should be recorded.');
expect(strpos($entry['details'], 'must-not-be-saved') === false, 'Sensitive details must not be persisted.');
expect($entry['actor_id'] === null && $entry['entity_id'] === null, 'Failed login should not identify an account.');

AuditLog::record('user_role_changed', $actorId, 'user', 42, [
	'old_role' => 'utilisateur',
	'new_role' => 'vendeur',
]);
$today = date('Y-m-d');
$filtered = AuditLog::paginate([
	'action' => 'user_role_changed',
	'entity_type' => 'user',
	'date_from' => $today,
	'date_to' => $today,
], 1);
expect($filtered['total'] === 1 && count($filtered['entries']) === 1, 'Action, entity, and date filters should be applied.');
expect($filtered['entries'][0]['actor_id'] === $actorId, 'The acting administrator should be recorded.');

$categoryId = Category::create('Test category');
$_SESSION['user'] = ['id' => $actorId];
expect(Category::delete($categoryId), 'An unused category should be deleted.');
$deletedCategory = $db->query("SELECT * FROM audit_logs WHERE action = 'category_deleted'")->fetch();
expect($deletedCategory !== false, 'Permanent deletion should be audited.');
expect(json_decode($deletedCategory['details'], true)['deletion'] === 'permanent', 'Permanent deletion type should be recorded.');

for ($index = 0; $index < 25; $index++) {
	AuditLog::record('login_failed', null, 'user', null, ['reason' => 'invalid_input']);
}
$firstPage = AuditLog::paginate([], 1);
$secondPage = AuditLog::paginate([], 2);
expect(count($firstPage['entries']) === 20 && count($secondPage['entries']) === 8, 'Audit entries should be paginated in bounded pages.');

$db->exec('DELETE FROM users WHERE id = ' . $actorId);
expect((int) $db->query('SELECT COUNT(*) FROM audit_logs WHERE actor_id IS NOT NULL')->fetchColumn() === 0, 'Removing an actor should preserve the log and clear its foreign key.');

echo "Audit log tests passed.\n";
