<?php
$phone = $customer['phone'] ?? '';
$address = $customer['address'] ?? '';
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Validation de commande | Akanjo</title>
	<link rel="stylesheet" href="/assets/auth.css">
	<script src="/assets/cart-storage.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
	<script src="/assets/checkout.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<main class="auth-shell">
		<a class="brand" href="/" aria-label="Akanjo, accueil"><span class="brand-mark">A</span> AKANJO</a>
		<section class="auth-card checkout-card" aria-labelledby="checkout-title">
			<p class="eyebrow">Dernière étape</p>
			<h1 id="checkout-title">Valider ma commande</h1>
			<p class="intro">Vérifiez votre panier et indiquez où livrer votre commande.</p>

			<section class="checkout-customer" aria-labelledby="customer-title">
				<h2 id="customer-title">Informations du client</h2>
				<p><strong><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
				<p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
			</section>

			<form id="checkout-form" action="/api/checkout" method="post">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="checkout_token" value="<?= htmlspecialchars($checkoutToken, ENT_QUOTES, 'UTF-8') ?>">

				<label for="delivery_phone">Téléphone de livraison</label>
				<input id="delivery_phone" name="delivery_phone" type="tel" maxlength="30" autocomplete="tel" required aria-describedby="delivery-phone-error" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
				<p class="field-error" id="delivery-phone-error"></p>

				<label for="delivery_address">Adresse de livraison</label>
				<textarea id="delivery_address" name="delivery_address" rows="3" maxlength="500" autocomplete="street-address" required aria-describedby="delivery-address-error"><?= htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?></textarea>
				<p class="field-error" id="delivery-address-error"></p>

				<div class="checkout-payment">
					<p class="profile-label">Mode de paiement</p>
					<strong>Paiement à la livraison</strong>
					<p>Le règlement sera effectué à la réception de votre commande.</p>
				</div>

				<section class="checkout-summary" aria-labelledby="summary-title">
					<h2 id="summary-title">Récapitulatif</h2>
					<p id="checkout-summary-message" role="status" aria-live="polite">Vérification du panier…</p>
					<div id="checkout-items"></div>
					<div class="cart-summary">
						<span>Total</span>
						<strong id="checkout-total">0 Ar</strong>
					</div>
				</section>

				<p class="message" id="checkout-message" role="alert" aria-live="assertive" hidden></p>
				<button id="checkout-submit" type="submit" disabled>Confirmer ma commande</button>
			</form>

			<p class="switch-link"><a href="/cart">Retour au panier</a></p>
		</section>
		<p class="footer-note">La boutique Akanjo · Madagascar</p>
	</main>
</body>
</html>
