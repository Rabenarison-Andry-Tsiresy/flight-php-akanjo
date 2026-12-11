<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Corbeille | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<script src="/assets/trash.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="management-page">
		<section class="management-heading">
			<p class="eyebrow">Administration</p>
			<h1>Corbeille</h1>
			<p>Les éléments supprimés sont conservés jusqu’à leur restauration ou leur suppression définitive par un administrateur.</p>
			<p>La restauration ne restaure pas automatiquement les données liées; la photo d’un produit est conservée. Les éléments associés aux commandes ne peuvent pas être supprimés définitivement.</p>
		</section>

		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<section class="management-section" aria-labelledby="trash-items-title">
			<form class="management-form" action="/admin/corbeille" method="get">
				<label for="trash-type">Type d’élément</label>
				<select id="trash-type" name="type">
					<option value="">Tous les types</option>
					<option value="product" <?= $type === 'product' ? 'selected' : '' ?>>Produit</option>
					<option value="user" <?= $type === 'user' ? 'selected' : '' ?>>Compte</option>
					<option value="customer" <?= $type === 'customer' ? 'selected' : '' ?>>Client</option>
				</select>
				<button type="submit">Filtrer</button>
			</form>

			<h2 id="trash-items-title">Éléments supprimés (<?= (int) $total ?>)</h2>
			<?php if (!$items): ?>
				<p class="empty-note">Aucun élément supprimé ne correspond à ce filtre.</p>
			<?php else: ?>
				<div class="management-list">
					<?php foreach ($items as $item): ?>
						<?php
						$typeLabels = ['product' => 'Produit', 'user' => 'Compte', 'customer' => 'Client'];
						$typeLabel = $typeLabels[$item['entity_type']];
						?>
						<article class="management-card">
							<div class="management-card-heading">
								<div>
									<h3><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></h3>
									<p><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?> #<?= (int) $item['id'] ?> · Supprimé le <?= htmlspecialchars($item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></p>
								</div>
							</div>
							<div class="management-actions">
								<form action="/admin/corbeille/<?= rawurlencode($item['entity_type']) ?>/<?= (int) $item['id'] ?>/restaurer" method="post">
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
									<button type="submit">Restaurer</button>
								</form>
								<form data-confirm="Cette suppression est définitive. Continuer ?" action="/admin/corbeille/<?= rawurlencode($item['entity_type']) ?>/<?= (int) $item['id'] ?>/supprimer-definitivement" method="post">
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
									<button class="management-danger" type="submit">Supprimer définitivement</button>
								</form>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
				<nav aria-label="Pagination de la corbeille" class="management-actions">
					<?php if ($page > 1): ?>
						<?php $previousQuery = ['page' => $page - 1, 'type' => $type]; ?>
						<a href="/admin/corbeille?<?= htmlspecialchars(http_build_query($previousQuery), ENT_QUOTES, 'UTF-8') ?>">Page précédente</a>
					<?php endif; ?>
					<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
					<?php if ($page < $totalPages): ?>
						<?php $nextQuery = ['page' => $page + 1, 'type' => $type]; ?>
						<a href="/admin/corbeille?<?= htmlspecialchars(http_build_query($nextQuery), ENT_QUOTES, 'UTF-8') ?>">Page suivante</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</section>
		<p class="management-back"><a href="/gestion">Retour à la gestion</a></p>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
