<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Akanjo | Boutique de vêtements</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<header class="site-header">
		<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
		<nav class="main-nav" aria-label="Navigation principale">
			<a href="/" aria-current="page">Accueil</a>
			<?php if ($user): ?>
				<span class="nav-user">Bonjour, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></span>
				<form method="post" action="/logout">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
					<button class="nav-button" type="submit">Déconnexion</button>
				</form>
			<?php else: ?>
				<a href="/login">Connexion</a>
				<a class="nav-cta" href="/register">Créer un compte</a>
			<?php endif; ?>
		</nav>
	</header>

	<main>
		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<section class="hero">
			<div class="hero-copy">
				<p class="eyebrow">La mode au quotidien</p>
				<h1>Des pièces choisies pour <em>vous</em>.</h1>
				<p class="hero-intro">Découvrez une sélection de vêtements et d'accessoires pensés pour accompagner chaque moment de votre journée.</p>
				<a class="button-link" href="/register">Rejoindre Akanjo <span aria-hidden="true">→</span></a>
			</div>
			<div class="hero-art" aria-hidden="true">
				<div class="art-sun"></div>
				<div class="art-shape art-shape-back"></div>
				<div class="art-shape art-shape-front"></div>
				<div class="art-caption">COLLECTION<br>DU MOMENT</div>
			</div>
		</section>

		<section class="intro-section">
			<p class="eyebrow">Akanjo, votre boutique</p>
			<h2>Le plaisir de trouver la bonne pièce.</h2>
			<p>Des essentiels faciles à porter, des couleurs qui vous ressemblent et une sélection qui évolue au fil des saisons.</p>
		</section>
	</main>

	<footer class="site-footer"><span>AKANJO</span><span>La boutique qui vous ressemble.</span></footer>
</body>
</html>
