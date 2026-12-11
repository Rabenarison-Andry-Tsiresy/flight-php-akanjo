<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use app\Helpers\DatabaseMigrations;
use app\models\EmailVerification;
use app\models\PasswordReset;
use app\models\User;
use app\Helpers\AuthEmail;
use app\Helpers\AuthRateLimiter;

function expect(bool $condition, string $message): void
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

$app = Flight::app();
$app->path(dirname(__DIR__));
$app->register('db', PDO::class, ['sqlite::memory:'], static function (PDO $pdo): void {
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
	$pdo->exec('PRAGMA foreign_keys = ON');
});

$db = Flight::db();
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$legacyUser = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
$legacyUser->execute(['Legacy user', 'legacy@example.test', password_hash('OldPassword123', PASSWORD_DEFAULT)]);
DatabaseMigrations::apply($db);

putenv('APP_ENV=development');
putenv('APP_URL');
$_SERVER['HTTP_HOST'] = 'localhost:8080';
expect(AuthEmail::applicationUrl('/email/verify') === 'http://localhost:8080/email/verify', 'Local verification links must use the active localhost port.');
$_SERVER['HTTP_HOST'] = 'attacker.example';
expect(AuthEmail::applicationUrl('/email/verify') === 'http://localhost:8000/email/verify', 'Untrusted hosts must not be used to build verification links.');

expect(User::findByEmail('legacy@example.test')['email_verified_at'] !== null, 'Existing accounts should remain verified after migration.');

$resetUserId = User::create('Reset user', 'reset@example.test', 'OldPassword123');
$resetToken = bin2hex(random_bytes(32));
PasswordReset::issue($resetUserId, $resetToken, time() - 1);
expect(!PasswordReset::consume($resetToken, 'NewPassword123'), 'Expired password reset tokens must be rejected.');
expect(password_verify('OldPassword123', User::findByEmail('reset@example.test')['password_hash']), 'Expired tokens must not change the password.');

$resetToken = bin2hex(random_bytes(32));
PasswordReset::issue($resetUserId, $resetToken, time() + 3600);
$storedHash = $db->query('SELECT token_hash FROM password_reset_tokens WHERE user_id = ' . $resetUserId)->fetchColumn();
expect($storedHash !== $resetToken && strlen($storedHash) === 64, 'Reset tokens must be stored as SHA-256 hashes.');
expect(PasswordReset::consume($resetToken, 'NewPassword123'), 'A valid password reset token should be accepted.');
expect(password_verify('NewPassword123', User::findByEmail('reset@example.test')['password_hash']), 'A successful reset must update the password hash.');
expect(!PasswordReset::consume($resetToken, 'AnotherPassword123'), 'A password reset token must only be usable once.');

$verificationUserId = User::create('Verification user', 'verify@example.test', 'OldPassword123');
$expiredVerification = bin2hex(random_bytes(32));
EmailVerification::issue($verificationUserId, 'verify@example.test', $expiredVerification, time() - 1);
expect(!EmailVerification::consume($expiredVerification), 'Expired email verification tokens must be rejected.');

$verificationToken = bin2hex(random_bytes(32));
EmailVerification::issue($verificationUserId, 'verify@example.test', $verificationToken, time() + 3600);
expect(EmailVerification::consume($verificationToken), 'A valid email verification token should be accepted.');
expect(!EmailVerification::consume($verificationToken), 'An email verification token must only be usable once.');
expect(User::findByEmail('verify@example.test')['email_verified_at'] !== null, 'Verification must timestamp the account.');

$changeToken = bin2hex(random_bytes(32));
EmailVerification::issue($verificationUserId, 'new-address@example.test', $changeToken, time() + 3600, true);
expect(EmailVerification::consume($changeToken), 'A pending email change should be confirmed by its token.');
expect(User::findByEmail('new-address@example.test') !== null, 'A confirmed email change must replace the account address.');
expect(User::findByEmail('verify@example.test') === null, 'The previous email must no longer identify the account.');

for ($attempt = 1; $attempt <= 3; $attempt++) {
	expect(AuthRateLimiter::consume('security-test', ['email' => 'limited@example.test'], 3, 3600), 'Requests below the rate limit should be allowed.');
}
expect(!AuthRateLimiter::consume('security-test', ['email' => 'limited@example.test'], 3, 3600), 'Repeated requests must be rate limited.');

echo "Account security tests passed.\n";
