<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Gestion des produits | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<?php if ($isAdmin): ?><link rel="stylesheet" href="/assets/admin.css"><?php endif; ?>
	<script src="/assets/product-management.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body<?= $isAdmin ? ' class="admin-body"' : '' ?>>
	<?php if ($isAdmin): ?>
		<div class="admin-shell">
			<?php $activePage = 'products'; require __DIR__ . '/admin/navigation.php'; ?>
			<main class="admin-main">
				<header class="admin-topbar">
					<div class="admin-page-heading"><p class="admin-eyebrow">CATALOGUE</p><h1>Gestion des produits</h1></div>
					<div class="admin-profile"><span class="admin-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span><span><strong><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></strong><small>Administrateur</small></span></div>
				</header>
				<div class="admin-content">
	<?php else: ?>
		<?php require __DIR__ . '/store/header.php'; ?>
	<?php endif; ?>
	<?php if ($isAdmin): ?>
		<div class="management-page">
	<?php else: ?>
		<main class="management-page">
	<?php endif; ?>
		<section class="management-heading">
			<p class="eyebrow"><?= $isAdmin ? 'CATALOGUE' : 'ESPACE VENDEUR' ?></p>
			<h1>Produits</h1>
			<p>Ajoutez, modifiez et suivez les vêtements du catalogue.</p>
			<?php if ($isAdmin): ?><p><a href="/gestion/categories">Gérer les catégories →</a></p><?php endif; ?>
		</section>

		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<section class="management-section" aria-labelledby="dashboard-alerts-title">
			<h2 id="dashboard-alerts-title">Alertes du tableau de bord</h2>
			<div class="dashboard-alerts">
				<?php if ($lowStockCount > 0): ?>
					<article class="dashboard-alert">
						<span class="dashboard-alert-icon" aria-hidden="true">!</span>
						<div>
							<h3>Stock bas</h3>
							<p><?= (int) $lowStockCount ?> produit<?= $lowStockCount > 1 ? 's' : '' ?> avec un stock inférieur ou égal à <?= (int) $lowStockThreshold ?>.</p>
							<a href="/gestion?stock_bas=1#products-title">Voir les produits concernés</a>
						</div>
					</article>
				<?php endif; ?>
				<?php if ($overdueOrderCount > 0): ?>
					<article class="dashboard-alert">
						<span class="dashboard-alert-icon" aria-hidden="true">!</span>
						<div>
							<h3>Commandes en retard</h3>
							<p><?= (int) $overdueOrderCount ?> commande<?= $overdueOrderCount > 1 ? 's' : '' ?> en attente depuis au moins <?= (int) $overdueDays ?> jours.</p>
							<a href="/gestion/commandes-en-retard">Voir les commandes concernées</a>
						</div>
					</article>
				<?php endif; ?>
				<?php if ($lowStockCount === 0 && $overdueOrderCount === 0): ?>
					<p class="empty-note">Aucune alerte à traiter actuellement.</p>
				<?php endif; ?>
			</div>
		</section>
		<form class="admin-filter-form product-management-filter" method="get" action="/gestion/produits">
			<label for="product-stock-filter">Stock</label>
			<select id="product-stock-filter" name="stock">
				<option value="">Tous les produits</option>
				<option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Stock bas (5 ou moins)</option>
				<option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>En rupture</option>
			</select>
			<label for="product-id-filter">ID produit</label>
			<input id="product-id-filter" name="product" type="number" min="1" value="<?= htmlspecialchars($productFilter, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tous les ID">
			<button class="admin-small-button" type="submit">Filtrer</button>
			<?php if ($stockFilter !== '' || $productFilter !== ''): ?><a href="/gestion/produits">Effacer les filtres</a><?php endif; ?>
		</form>

		<section class="management-section" aria-labelledby="create-product-title">
			<h2 id="create-product-title">Ajouter un vêtement</h2>
			<form class="management-form product-image-form" data-product-image-form action="/gestion/produits" method="post" enctype="multipart/form-data">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="request_token" value="<?= htmlspecialchars($productCreateToken, ENT_QUOTES, 'UTF-8') ?>">
				<label for="new-name">Nom</label>
				<input id="new-name" name="name" type="text" maxlength="120" required>
				<label for="new-category">Catégorie</label>
				<select id="new-category" name="category_id" required>
					<option value="">Choisir une catégorie</option>
					<?php foreach ($categories as $category): ?>
						<option value="<?= (int) $category['id'] ?>"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
					<?php endforeach; ?>
				</select>
				<label for="new-description">Description</label>
				<textarea id="new-description" name="description" maxlength="2000"></textarea>
				<div class="management-fields">
					<div><label for="new-size">Taille</label><input id="new-size" name="size" type="text" maxlength="30"></div>
					<div><label for="new-color">Couleur</label><input id="new-color" name="color" type="text" maxlength="50"></div>
					<div><label for="new-price">Prix (Ar)</label><input id="new-price" name="price" type="number" min="0" step="1" required></div>
					<div><label for="new-stock">Stock</label><input id="new-stock" name="stock" type="number" min="0" step="1" required></div>
				</div>
				<label for="new-image">Photo du vêtement</label>
				<input id="new-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
				<div class="product-image-preview">
					<div class="product-art-placeholder" aria-hidden="true"><span>Akanjo</span></div>
					<img class="product-image-preview-image" data-preview-image alt="Aperçu de la photo sélectionnée" hidden>
				</div>
				<p class="product-upload-help">JPG, JPEG, PNG ou WEBP — 5 Mo maximum.</p>
				<p class="product-form-status" data-form-status role="status" aria-live="polite" hidden></p>
				<button type="submit">Ajouter au catalogue</button>
			</form>
		</section>

		<section class="management-section" aria-labelledby="products-title">
			<h2 id="products-title"><?= $stockOnly ? 'Produits en stock bas' : 'Vêtements du catalogue' ?> <small>(<?= (int) $productTotal ?>)</small></h2>
			<?php if ($stockOnly): ?>
				<p class="management-note">Stock inférieur ou égal à <?= (int) $lowStockThreshold ?> unités. <a href="/gestion">Afficher tous les produits</a></p>
			<?php endif; ?>
			<?php if (!$products): ?>
				<p class="empty-note">Aucun vêtement actif.</p>
			<?php else: ?>
				<div class="management-list">
					<?php foreach ($products as $product): ?>
					<?php $productImagePath = \app\Helpers\ProductImageUpload::isPublicPath($product['image_path'] ?? null) ? $product['image_path'] : null; ?>
						<article class="management-card">
							<div class="management-card-heading">
								<div>
									<h3><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
									<p><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($product['size'] ?: 'Taille unique'), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($product['color'] ?: 'Sans couleur'), ENT_QUOTES, 'UTF-8') ?></p>
								</div>
								<strong><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</strong>
							</div>
						<div class="management-image-preview">
							<div class="product-art-placeholder" aria-hidden="true"><span>Akanjo</span></div>
							<?php if ($productImagePath !== null): ?>
								<img class="product-image-preview-image" src="<?= htmlspecialchars($productImagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars('Photo actuelle de ' . $product['name'], ENT_QUOTES, 'UTF-8') ?>">
							<?php endif; ?>
						</div>
						<form class="management-form product-image-form" data-product-image-form action="/gestion/produits/<?= (int) $product['id'] ?>/modifier" method="post" enctype="multipart/form-data">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								<label for="product-name-<?= (int) $product['id'] ?>">Nom</label>
								<input id="product-name-<?= (int) $product['id'] ?>" name="name" type="text" maxlength="120" required value="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
								<label for="product-category-<?= (int) $product['id'] ?>">Catégorie</label>
								<select id="product-category-<?= (int) $product['id'] ?>" name="category_id" required>
									<?php foreach ($categories as $category): ?>
										<option value="<?= (int) $category['id'] ?>" <?= (int) $product['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
								<label for="product-description-<?= (int) $product['id'] ?>">Description</label>
								<textarea id="product-description-<?= (int) $product['id'] ?>" name="description" maxlength="2000"><?= htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
								<div class="management-fields">
									<div><label for="product-size-<?= (int) $product['id'] ?>">Taille</label><input id="product-size-<?= (int) $product['id'] ?>" name="size" maxlength="30" value="<?= htmlspecialchars((string) ($product['size'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
									<div><label for="product-color-<?= (int) $product['id'] ?>">Couleur</label><input id="product-color-<?= (int) $product['id'] ?>" name="color" maxlength="50" value="<?= htmlspecialchars((string) ($product['color'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
									<div><label for="product-price-<?= (int) $product['id'] ?>">Prix (Ar)</label><input id="product-price-<?= (int) $product['id'] ?>" name="price" type="number" min="0" step="1" required value="<?= (int) $product['price'] ?>"></div>
									<div><label for="product-stock-<?= (int) $product['id'] ?>">Stock</label><input id="product-stock-<?= (int) $product['id'] ?>" name="stock" type="number" min="0" step="1" required value="<?= (int) $product['stock'] ?>"></div>
								</div>
								<label for="product-image-<?= (int) $product['id'] ?>">Remplacer la photo</label>
								<input id="product-image-<?= (int) $product['id'] ?>" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
								<div class="product-image-preview">
									<div class="product-art-placeholder" aria-hidden="true"><span>Akanjo</span></div>
									<img class="product-image-preview-image" data-preview-image src="<?= $productImagePath !== null ? htmlspecialchars($productImagePath, ENT_QUOTES, 'UTF-8') : '' ?>" alt="Aperçu de la photo à enregistrer" <?= $productImagePath !== null ? '' : 'hidden' ?>>
								</div>
								<p class="product-upload-help">JPG, JPEG, PNG ou WEBP — 5 Mo maximum. Sans nouvelle photo, l’actuelle est conservée.</p>
								<p class="product-form-status" data-form-status role="status" aria-live="polite" hidden></p>
								<div class="management-actions">
									<button type="submit">Enregistrer</button>
									<?php if ($isAdmin): ?>
										<button class="management-danger" type="submit" form="delete-product-<?= (int) $product['id'] ?>">Supprimer du catalogue</button>
									<?php endif; ?>
								</div>
							</form>
							<?php if ($isAdmin): ?>
								<form id="delete-product-<?= (int) $product['id'] ?>" action="/gestion/produits/<?= (int) $product['id'] ?>/supprimer" method="post">
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								</form>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php if ($productPages > 1): ?>
			<nav class="admin-pagination" aria-label="Pagination des produits">
				<?php if ($productPage > 1): ?><a href="?<?= htmlspecialchars(http_build_query(['stock' => $stockFilter, 'product' => $productFilter, 'page' => $productPage - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php endif; ?>
				<span>Page <?= (int) $productPage ?> sur <?= (int) $productPages ?></span>
				<?php if ($productPage < $productPages): ?><a href="?<?= htmlspecialchars(http_build_query(['stock' => $stockFilter, 'product' => $productFilter, 'page' => $productPage + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php endif; ?>
			</nav>
		<?php endif; ?>

		<?php if (!$isAdmin): ?><p class="management-back"><a href="/">Retour à la boutique</a></p><?php endif; ?>
	<?php if ($isAdmin): ?>
		</div>
	<?php else: ?>
		</main>
	<?php endif; ?>
	<?php if ($isAdmin): ?>
				</div>
			</main>
		</div>
	<?php else: ?>
		<?php require __DIR__ . '/store/footer.php'; ?>
	<?php endif; ?>
</body>
</html>
