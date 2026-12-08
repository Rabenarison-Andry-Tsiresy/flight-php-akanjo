<?php
$isRegister = $mode === 'register';
$title = $isRegister ? 'Créer un compte' : 'Connexion';
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Akanjo</title>
	<link rel="stylesheet" href="/assets/auth.css">
</head>
<body>
	<main class="auth-shell">
		<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
		<section class="auth-card" aria-labelledby="form-title">
			<p class="eyebrow"><?= $isRegister ? 'Bienvenue chez Akanjo' : 'Ravi de vous revoir' ?></p>
			<h1 id="form-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
			<p class="intro"><?= $isRegister ? 'Inscrivez-vous pour accéder à votre espace.' : 'Connectez-vous à votre espace boutique.' ?></p>

			<?php foreach ($messages as $message): ?>
				<p class="message <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
			<?php endforeach; ?>

			<?php if ($error !== null): ?>
				<p class="message error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
			<?php endif; ?>

			<form method="post" action="<?= $isRegister ? '/register' : '/login' ?>">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

				<?php if ($isRegister): ?>
					<label for="name">Nom complet</label>
					<input id="name" name="name" type="text" maxlength="120" autocomplete="name" required value="<?= htmlspecialchars($values['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>

				<label for="email">Adresse e-mail</label>
				<input id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars($values['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

				<label for="password">Mot de passe</label>
				<input id="password" name="password" type="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" <?= $isRegister ? 'minlength="8"' : '' ?> required>

				<?php if ($isRegister): ?>
					<label for="password_confirmation">Confirmer le mot de passe</label>
					<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
					<p class="role-note">Votre compte sera créé avec le rôle <strong>utilisateur</strong>. Les rôles vendeur et administrateur sont attribués séparément.</p>
				<?php endif; ?>

				<button type="submit"><?= $isRegister ? 'Créer mon compte' : 'Se connecter' ?></button>
			</form>

			<?php if (!$isRegister && $showTestAccounts): ?>
				<aside class="test-accounts" aria-label="Comptes de test">
					<h2>Comptes de test (développement)</h2>
					<?php foreach ($testAccounts as $account): ?>
						<p>
							<strong><?= htmlspecialchars(ucfirst($account['role']), ENT_QUOTES, 'UTF-8') ?></strong><br>
							E-mail : <code><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></code><br>
							Mot de passe : <code><?= htmlspecialchars($account['password'], ENT_QUOTES, 'UTF-8') ?></code>
						</p>
					<?php endforeach; ?>
				</aside>
			<?php endif; ?>

			<p class="switch-link">
				<?= $isRegister ? 'Vous avez déjà un compte ?' : 'Pas encore de compte ?' ?>
				<a href="<?= $isRegister ? '/login' : '/register' ?>"><?= $isRegister ? 'Se connecter' : 'Créer un compte' ?></a>
			</p>
		</section>
		<p class="footer-note">La boutique Akanjo · Madagascar</p>
	</main>
</body>
</html>
