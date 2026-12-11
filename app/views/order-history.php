<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Mes commandes | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<link rel="stylesheet" href="/assets/auth.css">
	<script src="/assets/order-history.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="auth-shell">
		<section class="auth-card order-history-card" aria-labelledby="orders-title">
			<p class="eyebrow">Votre espace</p>
			<h1 id="orders-title">Historique de mes commandes</h1>
			<p class="intro">Retrouvez les détails, le statut et les informations de livraison de vos commandes.</p>

			<p class="message" id="order-history-message" role="status" aria-live="polite" hidden></p>

			<?php if (!$orders): ?>
				<p class="message info">Vous n’avez pas encore passé de commande.</p>
			<?php else: ?>
				<div class="order-list" id="order-history">
					<?php foreach ($orders as $order): ?>
						<?php
						$status = $order['status'];
						$statusLabel = $statusLabels[$status] ?? $status;
						?>
						<article class="order-card" data-order-card>
							<div class="order-card-header">
								<div>
									<h2>Commande n°<?= (int) $order['id'] ?></h2>
									<p class="order-date"><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
								</div>
								<span class="order-status order-status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" data-order-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
									<?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
								</span>
							</div>

							<div class="order-details">
								<div>
									<span class="profile-label">Client</span>
									<p><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></p>
								</div>
								<div>
									<span class="profile-label">Livraison</span>
									<p><?= htmlspecialchars($order['delivery_phone'] ?: 'Téléphone non renseigné', ENT_QUOTES, 'UTF-8') ?></p>
									<p><?= nl2br(htmlspecialchars($order['delivery_address'] ?: 'Adresse non renseignée', ENT_QUOTES, 'UTF-8')) ?></p>
								</div>
								<div>
									<span class="profile-label">Paiement</span>
									<p><?= $order['payment_method'] === 'a_la_livraison' ? 'Paiement à la livraison' : htmlspecialchars($order['payment_method'], ENT_QUOTES, 'UTF-8') ?></p>
								</div>
							</div>

							<div class="order-lines">
								<?php foreach ($order['lines'] as $line): ?>
									<?php $variant = array_filter([$line['size'], $line['color']]); ?>
									<div class="confirmation-line">
										<div>
											<strong><?= htmlspecialchars($line['product_name'], ENT_QUOTES, 'UTF-8') ?></strong>
											<p>
												<?php if ($variant): ?>
													<?= htmlspecialchars(implode(' · ', $variant), ENT_QUOTES, 'UTF-8') ?> ·
												<?php endif; ?>
												<?= (int) $line['quantity'] ?> × <?= number_format((int) $line['unit_price'], 0, ',', ' ') ?> Ar
											</p>
										</div>
										<strong><?= number_format((int) $line['subtotal'], 0, ',', ' ') ?> Ar</strong>
									</div>
								<?php endforeach; ?>
							</div>

							<div class="cart-summary order-total">
								<span>Total de la commande</span>
								<strong><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong>
							</div>
							<p><a href="/orders/<?= (int) $order['id'] ?>/confirmation">Voir les détails et l’historique du statut</a></p>

							<?php if ($status === 'en_attente'): ?>
								<form class="order-cancel-form" action="/api/orders/<?= (int) $order['id'] ?>/cancel" method="post" data-order-cancel-form>
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
									<button class="order-cancel-button" type="submit" aria-label="Annuler la commande numéro <?= (int) $order['id'] ?>">
										Annuler la commande
									</button>
								</form>
							<?php elseif ($status === 'annulee'): ?>
								<p class="order-cancelled-note">Cette commande a été annulée.</p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="home-actions order-history-actions">
				<a class="button-link" href="/cart">Continuer mes achats</a>
				<a class="button-link secondary" href="/">Retour à l’accueil</a>
			</div>
		</section>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
