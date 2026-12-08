<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Catalogue | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<script src="/assets/catalog.js" nonce="<?= htmlspecialchars($scriptNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="catalog-page">
		<section class="catalog-heading">
			<p class="eyebrow">La sélection Akanjo</p>
			<h1>Le catalogue</h1>
			<p>Trouvez la pièce qui vous correspond parmi nos articles disponibles.</p>
		</section>

		<form id="catalog-filters" class="filter-panel">
			<div class="filters-grid">
				<div class="filter-field search-field">
					<label for="filter-q">Rechercher</label>
					<input id="filter-q" name="q" type="search" maxlength="100" placeholder="Nom, couleur, catégorie…" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>">
				</div>
				<div class="filter-field">
					<label for="filter-category">Catégorie</label>
					<select id="filter-category" name="category">
						<option value="">Toutes les catégories</option>
						<?php foreach ($categories as $category): ?>
							<option value="<?= (int) $category['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
								<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="filter-field">
					<label for="filter-size">Taille</label>
					<select id="filter-size" name="size">
						<option value="">Toutes les tailles</option>
						<?php foreach ($sizes as $size): ?>
							<option value="<?= htmlspecialchars($size, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['size'] === $size ? 'selected' : '' ?>><?= htmlspecialchars($size, ENT_QUOTES, 'UTF-8') ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="filter-field">
					<label for="filter-color">Couleur</label>
					<select id="filter-color" name="color">
						<option value="">Toutes les couleurs</option>
						<?php foreach ($colors as $color): ?>
							<option value="<?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['color'] === $color ? 'selected' : '' ?>><?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="filter-field">
					<label for="filter-min-price">Prix minimum (Ar)</label>
					<input id="filter-min-price" name="min_price" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($filters['min_price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
				</div>
				<div class="filter-field">
					<label for="filter-max-price">Prix maximum (Ar)</label>
					<input id="filter-max-price" name="max_price" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($filters['max_price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
				</div>
				<div class="filter-field">
					<label for="filter-sort">Trier par</label>
					<select id="filter-sort" name="sort">
						<option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Nom</option>
						<option value="recent" <?= $filters['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
						<option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
						<option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
						<option value="stock" <?= $filters['sort'] === 'stock' ? 'selected' : '' ?>>Stock croissant</option>
					</select>
				</div>
			</div>
			<div class="filter-actions">
				<button class="button-link" type="submit">Appliquer les filtres</button>
				<a class="reset-link" href="/catalogue">Réinitialiser</a>
			</div>
			<input id="catalog-page" name="page" type="hidden" value="<?= (int) $page ?>">
		</form>

		<?php if ($error !== null): ?>
			<p class="catalog-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
		<?php endif; ?>

		<section class="catalog-results" aria-labelledby="results-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">À découvrir</p>
					<h2 id="results-title">Articles disponibles</h2>
				</div>
				<p id="catalog-summary" aria-live="polite"><?= (int) $total ?> article(s)</p>
			</div>
			<div id="product-list" class="product-grid" data-can-view-details="<?= $user ? 'true' : 'false' ?>">
				<?php foreach ($items as $product): ?>
					<?php require __DIR__ . '/store/product-card.php'; ?>
				<?php endforeach; ?>
			</div>
			<p id="catalog-empty" class="empty-note" <?= $items || $error !== null ? 'hidden' : '' ?>>Aucun produit ne correspond à ces critères.</p>
			<p id="catalog-error" class="catalog-error" role="alert" hidden></p>
			<nav id="catalog-pagination" class="pagination" aria-label="Pagination du catalogue" <?= $pages <= 1 ? 'hidden' : '' ?>>
				<button id="previous-page" class="pagination-button" type="button" aria-label="Page précédente" data-page="<?= max(1, $page - 1) ?>" <?= $page <= 1 ? 'disabled' : '' ?>>← Précédent</button>
				<span id="page-label">Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
				<button id="next-page" class="pagination-button" type="button" aria-label="Page suivante" data-page="<?= min($pages, $page + 1) ?>" <?= $page >= $pages ? 'disabled' : '' ?>>Suivant →</button>
			</nav>
		</section>
	</main>
	<footer class="site-footer"><span>AKANJO</span><span>La boutique qui vous ressemble.</span></footer>
</body>
</html>
