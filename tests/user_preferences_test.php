<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/Helpers/Translator.php';
require dirname(__DIR__) . '/app/models/UserPreference.php';

use app\Helpers\DatabaseMigrations;
use app\Helpers\Translator;
use app\models\UserPreference;

function expectPreferences(bool $condition, string $message): void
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
expectPreferences((int) $db->query('PRAGMA user_version')->fetchColumn() === 8, 'The preferences migration should be applied.');

$db->exec("INSERT INTO users (name, email, password_hash) VALUES ('Preference user', 'preferences@test.local', 'hash')");
$userId = (int) $db->lastInsertId();
$defaults = UserPreference::getOrCreate($userId);
expectPreferences($defaults['language'] === 'fr' && $defaults['notifications_enabled'], 'New preference records should use the defaults.');
$_SESSION['preferences'] = $defaults;
expectPreferences(Translator::translate('home') === 'Accueil', 'The default language should use French navigation labels.');

UserPreference::save($userId, 'en', false);
$persisted = UserPreference::getOrCreate($userId);
expectPreferences($persisted['language'] === 'en' && !$persisted['notifications_enabled'], 'Updated preferences should persist when loaded again.');
$_SESSION['preferences'] = $persisted;
expectPreferences(Translator::translate('home') === 'Home', 'The selected language should update translated navigation labels.');

$db->exec('DELETE FROM users WHERE id = ' . $userId);
expectPreferences((int) $db->query('SELECT COUNT(*) FROM user_preferences')->fetchColumn() === 0, 'Removing a user should remove the associated preferences.');

echo "User preference tests passed.\n";
