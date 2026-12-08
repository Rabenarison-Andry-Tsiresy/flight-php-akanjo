<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Akanjo | Boutique</title>
	<link rel="stylesheet" href="/assets/auth.css">
</head>
<body>
	<main class="auth-shell">
		<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
		<section class="auth-card home-card">
			<?php foreach ($messages as $message): ?>
				<p class="message <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
			<?php endforeach; ?>

			<?php if ($user): ?>
				<p class="eyebrow">Espace boutique</p>
				<h1>Bonjour, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></h1>
				<p class="intro">Vous êtes connecté avec le rôle <strong><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></strong>.</p>
				<div class="home-actions">
					<a class="button-link secondary" href="/profile">Mon profil</a>
					<a class="button-link secondary" href="/cart">Mon panier</a>
					<a class="button-link secondary" href="/orders">Mes commandes</a>
				</div>
				<form method="post" action="/logout">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
					<button type="submit">Se déconnecter</button>
				</form>
			<?php else: ?>
				<p class="eyebrow">La boutique Akanjo</p>
				<h1>Bienvenue</h1>
				<p class="intro">Connectez-vous ou créez un compte pour accéder à votre espace.</p>
				<div class="home-actions">
					<a class="button-link" href="/login">Se connecter</a>
					<a class="button-link secondary" href="/register">Créer un compte</a>
					<a class="button-link secondary" href="/cart">Mon panier</a>
				</div>
			<?php endif; ?>
		</section>
		<p class="footer-note">La boutique Akanjo · Madagascar</p>
	</main>
</body>
</html>
