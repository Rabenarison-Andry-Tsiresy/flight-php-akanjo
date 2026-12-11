<?php
// [A] Recrée la base : php database/init.php
$file = __DIR__ . '/app.sqlite';
if (file_exists($file)) unlink($file);

$pdo = new PDO('sqlite:' . $file);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

// Comptes de démo (hachés ici : jamais de mot de passe en clair dans un .sql)
$stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, email_verified_at) VALUES (?, ?, ?, ?, datetime(\'now\'))');
foreach (require __DIR__ . '/demo_accounts.php' as $account) {
    $stmt->execute([
        $account['name'],
        $account['email'],
        password_hash($account['password'], PASSWORD_DEFAULT),
        $account['role'],
    ]);
}

$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
echo "Base créée : database/app.sqlite\n";
