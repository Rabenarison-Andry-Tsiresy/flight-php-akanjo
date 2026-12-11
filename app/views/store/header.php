<?php
$translate = static fn(string $key): string => \app\Helpers\Translator::translate($key);
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
?>
<div class="announcement-bar">
	<span><?= htmlspecialchars($translate('announcement'), ENT_QUOTES, 'UTF-8') ?></span>
	<a href="/catalogue"><?= htmlspecialchars($translate('discover_shop'), ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">→</span></a>
</div>
<div class="connection-status" id="connection-status" role="status" aria-live="polite" hidden></div>
<script src="/assets/network-status.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<header class="site-header">
	<div class="site-header-inner">
		<nav class="main-nav" id="main-navigation" aria-label="<?= htmlspecialchars($translate('nav_label'), ENT_QUOTES, 'UTF-8') ?>">
			<a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($translate('home'), ENT_QUOTES, 'UTF-8') ?></a>
			<a href="/catalogue" <?= $currentPath === '/catalogue' ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($translate('shop'), ENT_QUOTES, 'UTF-8') ?></a>
			<a href="/#categories"><?= htmlspecialchars($translate('categories'), ENT_QUOTES, 'UTF-8') ?></a>
			<a href="/#engagements"><?= htmlspecialchars($translate('commitments'), ENT_QUOTES, 'UTF-8') ?></a>
		</nav>

		<a class="site-brand" href="/" aria-label="Akanjo, accueil">
			<span class="site-brand-mark" aria-hidden="true">A</span>
			<span class="site-brand-copy"><strong>AKANJO</strong><small><?= htmlspecialchars($translate('brand_tagline'), ENT_QUOTES, 'UTF-8') ?></small></span>
		</a>

		<div class="header-actions">
			<?php if ($user): ?>
				<a class="header-account" href="/profile"><?= htmlspecialchars($translate('my_account'), ENT_QUOTES, 'UTF-8') ?></a>
				<a class="header-cart" href="/cart" aria-label="<?= htmlspecialchars($translate('open_cart'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($translate('cart'), ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">↗</span></a>
				<?php if (in_array($user['role'], ['vendeur', 'administrateur'], true)): ?>
					<a class="header-manage" href="/gestion"><?= htmlspecialchars($translate('management'), ENT_QUOTES, 'UTF-8') ?></a>
				<?php endif; ?>
				<?php if ($user['role'] === 'administrateur'): ?>
					<a class="header-manage" href="/admin">Tableau de bord</a>
					<a class="header-manage" href="/admin/journal"><?= htmlspecialchars($translate('audit'), ENT_QUOTES, 'UTF-8') ?></a>
					<a class="header-manage" href="/admin/corbeille"><?= htmlspecialchars($translate('trash'), ENT_QUOTES, 'UTF-8') ?></a>
				<?php endif; ?>
				<form method="post" action="/logout">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
					<button class="nav-button" type="submit"><?= htmlspecialchars($translate('logout'), ENT_QUOTES, 'UTF-8') ?></button>
				</form>
			<?php else: ?>
				<a class="header-account" href="/login"><?= htmlspecialchars($translate('login'), ENT_QUOTES, 'UTF-8') ?></a>
				<a class="header-cart header-cart-cta" href="/register"><?= htmlspecialchars($translate('register'), ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">→</span></a>
			<?php endif; ?>
		</div>

		<button class="mobile-menu-toggle" type="button" aria-controls="main-navigation" aria-expanded="false" aria-label="Ouvrir le menu">
			<span></span><span></span>
		</button>
	</div>
</header>
<script src="/assets/store-nav.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="/assets/product-images.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
