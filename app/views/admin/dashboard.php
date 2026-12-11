<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Tableau de bord | Akanjo</title>
	<link rel="stylesheet" href="/assets/admin.css">
	<script src="/assets/admin-dashboard.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="admin-body">
	<div class="admin-shell">
		<?php $activePage = 'dashboard'; require __DIR__ . '/navigation.php'; ?>
		<main class="admin-main">
			<header class="admin-topbar">
				<div class="admin-page-heading">
					<p class="admin-eyebrow">VOTRE BOUTIQUE EN UN COUP D’ŒIL</p>
					<h1>Tableau de bord</h1>
				</div>
				<div class="admin-profile">
					<a class="admin-notification" href="#dashboard-alerts" aria-label="Accéder aux alertes de la boutique">
						<span aria-hidden="true">♢</span><strong data-notification-count>—</strong>
					</a>
					<span class="admin-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
					<span><strong><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></strong><small>Administrateur</small></span>
				</div>
			</header>

			<div class="admin-content">
				<section class="admin-loading" data-dashboard-loading role="status">Chargement des données réelles de la boutique…</section>
				<section class="admin-error" data-dashboard-error role="alert" hidden>
					<p>Impossible de charger le tableau de bord. Vérifiez votre connexion puis réessayez.</p>
					<button type="button" class="admin-button" data-dashboard-retry>Réessayer</button>
				</section>

				<div data-dashboard-content hidden>
					<section class="admin-stat-grid" aria-label="Statistiques principales">
						<article class="admin-stat-card"><span>Produits actifs</span><strong data-stat="products_total">—</strong><small data-stat-note="products_total">Catalogue</small></article>
						<article class="admin-stat-card"><span>Disponibles</span><strong data-stat="products_available">—</strong><small>En stock</small></article>
						<article class="admin-stat-card admin-stat-warning"><span>Ruptures</span><strong data-stat="products_out_of_stock">—</strong><small>Stock épuisé</small></article>
						<article class="admin-stat-card"><span>Clients actifs</span><strong data-stat="customers_total">—</strong><small>Comptes clients</small></article>
						<article class="admin-stat-card"><span>Commandes</span><strong data-stat="orders_total">—</strong><small>Tous statuts</small></article>
						<article class="admin-stat-card admin-stat-warning"><span>En attente</span><strong data-stat="orders_pending">—</strong><small>À traiter</small></article>
						<article class="admin-stat-card"><span>Payées</span><strong data-stat="orders_paid">—</strong><small>État payée</small></article>
						<article class="admin-stat-card"><span>Livrées</span><strong data-stat="orders_delivered">—</strong><small>État livrée</small></article>
						<article class="admin-stat-card admin-stat-revenue"><span>Chiffre d’affaires réalisé</span><strong data-stat="revenue_total">—</strong><small>Commandes payées et livrées · Ar</small></article>
					</section>

					<section id="dashboard-alerts" class="admin-alert-grid" aria-label="Alertes opérationnelles">
						<article class="admin-alert-card" data-alert-stock>
							<div><span class="admin-alert-icon" aria-hidden="true">!</span><div><h2>Stock bas</h2><p data-alert-stock-text></p></div></div>
							<ul data-alert-stock-list></ul>
							<a href="/gestion/produits?stock=low">Voir les produits concernés <span aria-hidden="true">→</span></a>
						</article>
						<article class="admin-alert-card" data-alert-out>
							<div><span class="admin-alert-icon" aria-hidden="true">×</span><div><h2>Ruptures de stock</h2><p data-alert-out-text></p></div></div>
							<a href="/gestion/produits?stock=out">Voir les produits épuisés <span aria-hidden="true">→</span></a>
						</article>
						<article class="admin-alert-card" data-alert-orders>
							<div><span class="admin-alert-icon" aria-hidden="true">◷</span><div><h2>Commandes à traiter</h2><p data-alert-orders-text></p></div></div>
							<ul data-alert-orders-list></ul>
							<a href="/admin/commandes?status=en_attente&overdue=1">Voir les commandes en retard <span aria-hidden="true">→</span></a>
						</article>
					</section>

					<section class="admin-panel admin-revenue-panel">
						<div class="admin-panel-heading">
							<div><p class="admin-eyebrow">VENTES CONFIRMÉES</p><h2>Évolution du chiffre d’affaires</h2></div>
							<div class="admin-period" role="group" aria-label="Période du graphique">
								<button type="button" data-period="7" aria-pressed="false">7 jours</button>
								<button type="button" data-period="30" aria-pressed="true">30 jours</button>
							</div>
						</div>
						<p class="admin-chart-summary" data-revenue-total></p>
						<div class="admin-chart" data-revenue-chart aria-label="Graphique du chiffre d’affaires quotidien"></div>
					</section>

					<div class="admin-chart-grid">
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">SUIVI</p><h2>Commandes par statut</h2></div></div>
							<div class="admin-chart admin-bar-chart" data-orders-chart></div>
						</section>
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">CATALOGUE</p><h2>Produits par catégorie</h2></div></div>
							<div class="admin-chart admin-category-chart" data-category-chart></div>
						</section>
					</div>

					<div class="admin-content-grid">
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">MEILLEURES VENTES</p><h2>Top 5 des produits</h2></div><a href="/gestion/produits">Gérer les produits</a></div>
							<div class="admin-table-wrap"><table><thead><tr><th>Produit</th><th>Vendus</th></tr></thead><tbody data-top-products></tbody></table></div>
						</section>
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">ACTIVITÉ</p><h2>Commandes récentes</h2></div><a href="/admin/commandes">Tout voir</a></div>
							<div class="admin-table-wrap"><table><thead><tr><th>Commande</th><th>Client</th><th>État</th></tr></thead><tbody data-recent-orders></tbody></table></div>
						</section>
					</div>

					<div class="admin-content-grid">
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">NOUVEAUX CLIENTS</p><h2>Inscriptions récentes</h2></div><a href="/admin/clients">Tout voir</a></div>
							<ul class="admin-activity-list" data-recent-customers></ul>
						</section>
						<section class="admin-panel">
							<div class="admin-panel-heading"><div><p class="admin-eyebrow">CATALOGUE</p><h2>Derniers produits ajoutés</h2></div><a href="/gestion/produits">Tout voir</a></div>
							<ul class="admin-activity-list" data-recent-products></ul>
						</section>
					</div>

					<section class="admin-panel">
						<div class="admin-panel-heading"><div><p class="admin-eyebrow">SÉCURITÉ</p><h2>Dernières actions sensibles</h2></div><a href="/admin/journal">Ouvrir le journal</a></div>
						<ul class="admin-activity-list" data-recent-audit></ul>
					</section>
				</div>
			</div>
		</main>
	</div>
</body>
</html>
