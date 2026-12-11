<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<?php require __DIR__ . '/../store/header.php'; ?>
	<main class="product-detail-page">
		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<nav class="breadcrumb" aria-label="Fil d'Ariane">
			<a href="/">Accueil</a><span aria-hidden="true">/</span>
			<a href="/catalogue">Catalogue</a><span aria-hidden="true">/</span>
			<span aria-current="page"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></span>
		</nav>

		<section class="product-detail-layout" aria-labelledby="product-name">
			<?php $imagePath = \app\Helpers\ProductImageUpload::isPublicPath($product['image_path'] ?? null) ? $product['image_path'] : null; ?>
			<div class="detail-art">
				<div class="product-art-placeholder" aria-hidden="true"><span>AKANJO</span></div>
				<?php if ($imagePath !== null): ?>
					<img class="product-image detail-image" src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars('Photo de ' . $product['name'], ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>
			</div>
			<div class="detail-copy">
				<p class="product-category"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
				<h1 id="product-name"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1>
				<p class="detail-price"><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</p>
				<?php if (!empty($product['description'])): ?>
					<p class="detail-description"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p>
				<?php endif; ?>

				<dl class="detail-specs">
					<div>
						<dt>Taille</dt>
						<dd><?= htmlspecialchars($product['size'] ?: 'Non précisée', ENT_QUOTES, 'UTF-8') ?></dd>
					</div>
					<div>
						<dt>Couleur</dt>
						<dd><?= htmlspecialchars($product['color'] ?: 'Non précisée', ENT_QUOTES, 'UTF-8') ?></dd>
					</div>
					<div>
						<dt>Disponibilité</dt>
						<dd>
							<?php if ((int) $product['stock'] > 0): ?>
								<span class="stock-status available"><?= (int) $product['stock'] ?> en stock</span>
							<?php else: ?>
								<span class="stock-status unavailable">Rupture de stock</span>
							<?php endif; ?>
						</dd>
					</div>
				</dl>

				<?php if ((int) $product['stock'] > 0): ?>
					<form class="add-to-cart-form" method="post" action="/panier/ajouter/<?= (int) $product['id'] ?>">
						<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
						<label for="product-quantity">Quantité</label>
						<input id="product-quantity" name="quantity" type="number" min="1" max="<?= (int) $product['stock'] ?>" value="1" required>
						<button class="button-link" type="submit">Ajouter au panier</button>
					</form>
				<?php else: ?>
					<p class="availability-note">Cet article est momentanément indisponible.</p>
				<?php endif; ?>
				<a class="button-link detail-back-link" href="/catalogue">Retour au catalogue</a>
			</div>
		</section>
	</main>
	<?php require __DIR__ . '/../store/footer.php'; ?>
</body>
</html>
