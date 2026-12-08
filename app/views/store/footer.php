<footer class="site-footer">
	<div class="footer-main">
		<div class="footer-brand">
			<a class="site-brand" href="/" aria-label="Akanjo, accueil">
				<span class="site-brand-mark" aria-hidden="true">A</span>
				<span class="site-brand-copy"><strong>AKANJO</strong><small>La mode à votre façon</small></span>
			</a>
			<p>Des pièces choisies pour accompagner votre quotidien.</p>
		</div>
		<div class="footer-links">
			<strong>Explorer</strong>
			<a href="/catalogue">La boutique</a>
			<a href="/#categories">Catégories</a>
			<a href="/#engagements">Nos engagements</a>
		</div>
		<div class="footer-links">
			<strong>Votre espace</strong>
			<?php if ($user): ?>
				<a href="/profile">Mon compte</a>
				<a href="/orders">Mes commandes</a>
				<a href="/cart">Mon panier</a>
			<?php else: ?>
				<a href="/login">Se connecter</a>
				<a href="/register">Créer un compte</a>
			<?php endif; ?>
		</div>
	</div>
	<div class="footer-bottom">
		<span>AKANJO · MADAGASCAR</span>
		<span>Choisir avec soin. Porter avec plaisir.</span>
	</div>
</footer>
