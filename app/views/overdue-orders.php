<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Commandes en retard | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="management-page">
		<section class="management-heading">
			<p class="eyebrow">Gestion</p>
			<h1>Commandes en retard</h1>
			<p>Commandes restées en attente pendant au moins <?= (int) $overdueDays ?> jours.</p>
		</section>

		<section class="management-section" aria-labelledby="overdue-orders-title">
			<h2 id="overdue-orders-title">Commandes concernées (<?= count($orders) ?>)</h2>
			<?php if (!$orders): ?>
				<p class="empty-note">Aucune commande en retard actuellement.</p>
			<?php else: ?>
				<div class="management-list">
					<?php foreach ($orders as $order): ?>
						<article class="management-card">
							<div class="management-card-heading">
								<div>
									<h3>Commande n°<?= (int) $order['id'] ?></h3>
									<p>Client : <?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></p>
								</div>
								<strong><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong>
							</div>
							<p>Statut : En attente · Créée le
								<time datetime="<?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></time>
							</p>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<p class="management-back"><a href="/gestion">Retour au tableau de bord</a></p>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
