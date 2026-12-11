<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Commande confirmée | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<link rel="stylesheet" href="/assets/auth.css">
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="auth-shell">
		<section class="auth-card confirmation-card" aria-labelledby="confirmation-title">
			<p class="eyebrow">Commande enregistrée</p>
			<h1 id="confirmation-title">Merci pour votre commande</h1>
			<p class="intro">Votre commande n°<?= (int) $order['id'] ?> a bien été enregistrée.</p>

			<?php if ($cartClearFailed): ?>
				<p class="message error" role="alert">La commande est confirmée, mais le panier n’a pas pu être vidé sur cet appareil.</p>
			<?php endif; ?>

			<div class="profile-details" aria-label="Détails de la commande">
				<div>
					<span class="profile-label">Client</span>
					<p><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></p>
					<p><?= htmlspecialchars($order['customer_email'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
				<div>
					<span class="profile-label">Livraison</span>
					<p><?= htmlspecialchars($order['delivery_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
					<p><?= nl2br(htmlspecialchars($order['delivery_address'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
				</div>
				<div>
					<span class="profile-label">Paiement</span>
					<p>Paiement à la livraison</p>
					<p>Statut : <?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
				<div>
					<span class="profile-label">Date</span>
					<p><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
			</div>

			<div class="confirmation-lines">
				<?php foreach ($lines as $line): ?>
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
			<div class="cart-summary">
				<span>Total de la commande</span>
				<strong><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong>
			</div>

			<section class="order-status-history" aria-labelledby="status-history-title">
				<h2 id="status-history-title">Historique du statut</h2>
				<?php if (!$statusHistory): ?>
					<p>Le suivi des statuts n’était pas activé lors de cette commande.</p>
				<?php else: ?>
					<ol>
						<?php foreach ($statusHistory as $event): ?>
							<li>
								<time datetime="<?= htmlspecialchars($event['changed_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($event['changed_at'], ENT_QUOTES, 'UTF-8') ?></time>
								<span>
									<?= $event['old_status'] === null
										? 'Commande créée'
										: htmlspecialchars($statusLabels[$event['old_status']] ?? $event['old_status'], ENT_QUOTES, 'UTF-8') . ' → ' ?>
									<?= htmlspecialchars($statusLabels[$event['new_status']] ?? $event['new_status'], ENT_QUOTES, 'UTF-8') ?>
								</span>
								<span>Par <?= $event['changed_by_user_id'] === null ? 'le système' : 'le compte #' . (int) $event['changed_by_user_id'] ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</section>

			<div class="home-actions confirmation-actions">
				<a class="button-link" href="/">Retour à l’accueil</a>
				<a class="button-link secondary" href="/orders">Mes commandes</a>
				<a class="button-link secondary" href="/cart">Continuer mes achats</a>
			</div>
		</section>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
