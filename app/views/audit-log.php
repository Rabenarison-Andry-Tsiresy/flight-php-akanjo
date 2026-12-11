<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Journal d’audit | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="management-page">
		<section class="management-heading">
			<p class="eyebrow">Administration</p>
			<h1>Journal d’audit</h1>
			<p>Historique des connexions échouées et des actions sensibles. Les mots de passe et coordonnées ne sont pas enregistrés.</p>
		</section>

		<section class="management-section" aria-labelledby="filters-title">
			<h2 id="filters-title">Filtrer les événements</h2>
			<form class="management-form" action="/admin/journal" method="get">
				<label for="filter-action">Action</label>
				<select id="filter-action" name="action">
					<option value="">Toutes les actions</option>
					<option value="login_failed" <?= $filters['action'] === 'login_failed' ? 'selected' : '' ?>>Connexion échouée</option>
					<option value="product_deleted" <?= $filters['action'] === 'product_deleted' ? 'selected' : '' ?>>Suppression logique d’un produit</option>
					<option value="user_deleted" <?= $filters['action'] === 'user_deleted' ? 'selected' : '' ?>>Suppression logique d’un compte</option>
					<option value="user_role_changed" <?= $filters['action'] === 'user_role_changed' ? 'selected' : '' ?>>Changement de rôle</option>
					<option value="category_deleted" <?= $filters['action'] === 'category_deleted' ? 'selected' : '' ?>>Suppression définitive d’une catégorie</option>
					<option value="entity_restored" <?= $filters['action'] === 'entity_restored' ? 'selected' : '' ?>>Restauration d’un élément</option>
					<option value="entity_permanently_deleted" <?= $filters['action'] === 'entity_permanently_deleted' ? 'selected' : '' ?>>Suppression définitive d’un élément</option>
				</select>
				<label for="filter-entity">Type d’entité</label>
				<select id="filter-entity" name="entity_type">
					<option value="">Toutes les entités</option>
					<option value="user" <?= $filters['entity_type'] === 'user' ? 'selected' : '' ?>>Compte</option>
					<option value="product" <?= $filters['entity_type'] === 'product' ? 'selected' : '' ?>>Produit</option>
					<option value="customer" <?= $filters['entity_type'] === 'customer' ? 'selected' : '' ?>>Client</option>
					<option value="category" <?= $filters['entity_type'] === 'category' ? 'selected' : '' ?>>Catégorie</option>
				</select>
				<div class="management-fields">
					<div><label for="filter-from">Du</label><input id="filter-from" name="date_from" type="date" value="<?= htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8') ?>"></div>
					<div><label for="filter-to">Au</label><input id="filter-to" name="date_to" type="date" value="<?= htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8') ?>"></div>
				</div>
				<div class="management-actions">
					<button type="submit">Appliquer</button>
					<a href="/admin/journal">Effacer les filtres</a>
				</div>
			</form>
		</section>

		<section class="management-section" aria-labelledby="events-title">
			<h2 id="events-title">Événements (<?= (int) $total ?>)</h2>
			<?php if (!$entries): ?>
				<p class="empty-note">Aucun événement ne correspond à ces filtres.</p>
			<?php else: ?>
				<div class="management-list">
					<?php foreach ($entries as $entry): ?>
						<?php
						$actionLabels = [
							'login_failed' => 'Connexion échouée',
							'product_deleted' => 'Suppression logique d’un produit',
							'user_deleted' => 'Suppression logique d’un compte',
							'user_role_changed' => 'Changement de rôle',
							'category_deleted' => 'Suppression définitive d’une catégorie',
							'entity_restored' => 'Restauration d’un élément',
							'entity_permanently_deleted' => 'Suppression définitive d’un élément',
						];
						$entityLabels = ['user' => 'Compte', 'product' => 'Produit', 'customer' => 'Client', 'category' => 'Catégorie'];
						$details = json_decode($entry['details'], true);
						?>
						<article class="management-card">
							<div class="management-card-heading">
								<div>
									<h3><?= htmlspecialchars($actionLabels[$entry['action']] ?? $entry['action'], ENT_QUOTES, 'UTF-8') ?></h3>
									<p><?= htmlspecialchars($entityLabels[$entry['entity_type']] ?? $entry['entity_type'], ENT_QUOTES, 'UTF-8') ?>
										<?= $entry['entity_id'] === null ? '' : '#' . (int) $entry['entity_id'] ?>
										· Auteur : <?= $entry['actor_id'] === null ? 'Visiteur' : 'Compte #' . (int) $entry['actor_id'] ?></p>
								</div>
								<time datetime="<?= htmlspecialchars($entry['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($entry['created_at'], ENT_QUOTES, 'UTF-8') ?></time>
							</div>
							<?php if (is_array($details) && $details): ?>
								<p>
									<?php if (isset($details['reason'])): ?>
										Motif : <?= $details['reason'] === 'invalid_input' ? 'informations invalides' : 'identifiants incorrects' ?>
									<?php elseif (isset($details['old_role'], $details['new_role'])): ?>
										Rôle : <?= htmlspecialchars($details['old_role'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($details['new_role'], ENT_QUOTES, 'UTF-8') ?>
									<?php elseif (isset($details['deletion'])): ?>
										Type : <?= $details['deletion'] === 'permanent' ? 'définitive' : ($details['deletion'] === 'restored' ? 'restaurée' : 'logique') ?>
									<?php endif; ?>
								</p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
				<nav aria-label="Pagination du journal" class="management-actions">
					<?php if ($page > 1): ?>
						<?php $previousQuery = $filters; $previousQuery['page'] = $page - 1; ?>
						<a href="/admin/journal?<?= htmlspecialchars(http_build_query($previousQuery), ENT_QUOTES, 'UTF-8') ?>">Page précédente</a>
					<?php endif; ?>
					<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
					<?php if ($page < $totalPages): ?>
						<?php $nextQuery = $filters; $nextQuery['page'] = $page + 1; ?>
						<a href="/admin/journal?<?= htmlspecialchars(http_build_query($nextQuery), ENT_QUOTES, 'UTF-8') ?>">Page suivante</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</section>

		<p class="management-back"><a href="/gestion">Retour à la gestion</a></p>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
