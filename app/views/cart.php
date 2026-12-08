<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Mon panier | Akanjo</title>
	<link rel="stylesheet" href="/assets/auth.css">
	<script src="/assets/cart-storage.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
	<script src="/assets/cart.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<main class="auth-shell">
		<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
		<section class="auth-card cart-card" aria-labelledby="cart-title">
			<p class="eyebrow">Votre sélection</p>
			<h1 id="cart-title">Mon panier <span class="cart-count" id="cart-count">0</span></h1>
			<p class="intro">Les produits, tailles et couleurs sont vérifiés avec le stock actuel.</p>

			<form id="add-product-form" action="/api/cart/validate" method="post" data-session-items="<?= htmlspecialchars(json_encode($sessionItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

				<label for="cart-product">Produit, taille et couleur</label>
				<select id="cart-product" required <?= $products ? '' : 'disabled' ?>>
					<option value="">Choisir un produit</option>
					<?php foreach ($products as $product): ?>
						<?php
						$variant = array_filter([$product['size'], $product['color']], function ($value) {
							return $value !== null && $value !== '';
						});
						$details = $variant ? ' · ' . implode(' · ', $variant) : '';
						$label = $product['name'] . $details . ' — ' . number_format((int) $product['price'], 0, ',', ' ') . ' Ar';
						?>
						<option value="<?= (int) $product['id'] ?>" data-stock="<?= (int) $product['stock'] ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
					<?php endforeach; ?>
				</select>
				<p class="cart-product-info" id="cart-product-info" aria-live="polite"></p>

				<label for="cart-quantity">Quantité</label>
				<input id="cart-quantity" type="number" min="1" value="1" required <?= $products ? '' : 'disabled' ?>>
				<button type="submit" <?= $products ? '' : 'disabled' ?>>Ajouter au panier</button>
			</form>

			<p class="message" id="cart-message" role="status" aria-live="polite" hidden></p>
			<p class="cart-empty" id="cart-empty" hidden>Votre panier est vide. Choisissez un produit pour commencer.</p>
			<div class="cart-items" id="cart-items" aria-live="polite"></div>
			<div class="cart-summary">
				<span>Total des articles disponibles</span>
				<strong id="cart-total">0 Ar</strong>
			</div>
			<p class="cart-note">Le stock peut changer; il sera vérifié à nouveau lors de la validation de la commande.</p>

			<div class="home-actions cart-actions">
				<a class="button-link" href="/checkout">Passer à la commande</a>
				<a class="button-link secondary" href="/">Retour à l’accueil</a>
			</div>
			<?php if (!$products): ?>
				<p class="message info" role="status">Aucun produit n’est actuellement disponible.</p>
			<?php endif; ?>
		</section>
		<p class="footer-note">La boutique Akanjo · Madagascar</p>
	</main>
</body>
</html>
