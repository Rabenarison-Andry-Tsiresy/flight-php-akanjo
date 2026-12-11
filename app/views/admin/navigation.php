<aside class="admin-sidebar" id="admin-sidebar">
	<a class="admin-brand" href="/admin"><span class="admin-brand-mark">A</span><span>AKANJO<small>ADMINISTRATION</small></span></a>
	<nav aria-label="Navigation administrateur">
		<a href="/admin" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▦</span> Tableau de bord</a>
		<p class="admin-nav-label">BOUTIQUE</p>
		<a href="/gestion/produits" <?= $activePage === 'products' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">◇</span> Produits</a>
		<a href="/gestion/categories" <?= $activePage === 'categories' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▤</span> Catégories</a>
		<a href="/admin/commandes" <?= $activePage === 'orders' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▣</span> Commandes</a>
		<a href="/admin/clients" <?= $activePage === 'customers' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">♙</span> Clients</a>
		<p class="admin-nav-label">ADMINISTRATION</p>
		<a href="/admin/comptes" <?= $activePage === 'accounts' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">♧</span> Comptes</a>
		<a href="/admin/journal"><span aria-hidden="true">◷</span> Journal d’audit</a>
		<a href="/admin/corbeille"><span aria-hidden="true">□</span> Corbeille</a>
		<a href="/profile"><span aria-hidden="true">⚙</span> Préférences</a>
	</nav>
	<form class="admin-logout" method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
		<button type="submit"><span aria-hidden="true">↪</span> Déconnexion</button>
	</form>
</aside>
