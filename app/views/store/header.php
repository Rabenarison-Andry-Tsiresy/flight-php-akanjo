<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
?>
<div class="announcement-bar">
	<span>Une sélection pensée pour mieux choisir, et mieux porter.</span>
	<a href="/catalogue">Découvrir la boutique <span aria-hidden="true">→</span></a>
</div>
<div class="connection-status" id="connection-status" role="status" aria-live="polite" hidden></div>
<script src="/assets/network-status.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<header class="site-header">
	<div class="site-header-inner">
		<nav class="main-nav" id="main-navigation" aria-label="Navigation principale">
			<a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Accueil</a>
			<a href="/catalogue" <?= $currentPath === '/catalogue' ? 'aria-current="page"' : '' ?>>La boutique</a>
			<a href="/#categories">Catégories</a>
			<a href="/#engagements">Nos engagements</a>
		</nav>

		<a class="site-brand" href="/" aria-label="Akanjo, accueil">
			<span class="site-brand-mark" aria-hidden="true">A</span>
			<span class="site-brand-copy"><strong>AKANJO</strong><small>La mode à votre façon</small></span>
		</a>

		<div class="header-actions">
			<?php if ($user): ?>
				<a class="header-account" href="/profile">Mon compte</a>
				<a class="header-cart" href="/cart" aria-label="Ouvrir mon panier">Panier <span aria-hidden="true">↗</span></a>
				<?php if (in_array($user['role'], ['vendeur', 'administrateur'], true)): ?>
					<a class="header-manage" href="/gestion">Gestion</a>
				<?php endif; ?>
				<?php if ($user['role'] === 'administrateur'): ?>
					<a class="header-manage" href="/admin/journal">Journal</a>
				<?php endif; ?>
				<form method="post" action="/logout">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
					<button class="nav-button" type="submit">Quitter</button>
				</form>
			<?php else: ?>
				<a class="header-account" href="/login">Se connecter</a>
				<a class="header-cart header-cart-cta" href="/register">Créer un compte <span aria-hidden="true">→</span></a>
			<?php endif; ?>
		</div>

		<button class="mobile-menu-toggle" type="button" aria-controls="main-navigation" aria-expanded="false" aria-label="Ouvrir le menu">
			<span></span><span></span>
		</button>
	</div>
</header>
<script src="/assets/store-nav.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="/assets/product-images.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
