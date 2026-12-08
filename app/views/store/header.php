<header class="site-header">
	<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
	<nav class="main-nav" aria-label="Navigation principale">
		<a href="/">Accueil</a>
		<a href="/catalogue" <?= parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/catalogue' ? 'aria-current="page"' : '' ?>>Catalogue</a>
		<?php if ($user): ?>
			<span class="nav-user">Bonjour, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></span>
			<?php if (in_array($user['role'], ['vendeur', 'administrateur'], true)): ?>
				<a href="/gestion">Gestion</a>
			<?php endif; ?>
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
