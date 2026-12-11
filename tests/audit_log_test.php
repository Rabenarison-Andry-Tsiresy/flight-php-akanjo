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
expect((int) $db->query('PRAGMA user_version')->fetchColumn() === 4, 'The status-history migration should set schema version 4.');

$legacyDb = new PDO('sqlite::memory:');
$legacyDb->exec("CREATE TABLE users (id INTEGER PRIMARY KEY); CREATE TABLE orders (id INTEGER PRIMARY KEY); PRAGMA user_version = 2");
DatabaseMigrations::apply($legacyDb);
expect((int) $legacyDb->query('PRAGMA user_version')->fetchColumn() === 4, 'An existing version 2 database should migrate to version 4.');
expect((bool) $legacyDb->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'audit_logs'")->fetchColumn(), 'The migration should create the audit table for existing databases.');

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
