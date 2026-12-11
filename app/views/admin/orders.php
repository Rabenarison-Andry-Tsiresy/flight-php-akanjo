<?php
$pageTitle = 'Commandes';
$pageEyebrow = 'ACTIVITÉ COMMERCIALE';
$activePage = 'orders';
require __DIR__ . '/page-start.php';
?>
<section class="admin-panel">
	<div class="admin-panel-heading">
		<div><p class="admin-eyebrow">SUIVI DES VENTES</p><h2><?= $overdue ? 'Commandes en attente depuis plus de 48 heures' : 'Toutes les commandes' ?></h2></div>
		<p class="admin-table-count"><?= (int) $total ?> commande(s)</p>
	</div>
	<form class="admin-filter-form" method="get" action="/admin/commandes">
		<label for="order-status-filter">Statut</label>
		<select id="order-status-filter" name="status">
			<option value="">Tous les statuts</option>
			<?php foreach ($statuses as $orderStatus): ?>
				<option value="<?= htmlspecialchars($orderStatus, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $orderStatus ? 'selected' : '' ?>><?= htmlspecialchars($statusLabels[$orderStatus], ENT_QUOTES, 'UTF-8') ?></option>
			<?php endforeach; ?>
		</select>
		<label class="admin-check-label"><input type="checkbox" name="overdue" value="1" <?= $overdue ? 'checked' : '' ?>> En attente depuis plus de 48 h</label>
		<button class="admin-small-button" type="submit">Filtrer</button>
		<a href="/admin/commandes">Effacer les filtres</a>
	</form>
	<div class="admin-table-wrap">
		<table>
			<thead><tr><th>Commande</th><th>Client</th><th>Compte</th><th>Statut</th><th>Total</th><th>Créée le</th></tr></thead>
			<tbody>
			<?php foreach ($orders as $order): ?>
				<tr>
					<td><a href="/admin/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
					<td><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
					<td><?= htmlspecialchars($order['user_name'], ENT_QUOTES, 'UTF-8') ?></td>
					<td><span class="admin-status status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
					<td><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</td>
					<td><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if (!$orders): ?>
				<tr><td colspan="6" class="admin-empty">Aucune commande ne correspond à ces filtres.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php if ($totalPages > 1): ?>
		<nav class="admin-pagination" aria-label="Pagination des commandes">
			<?php if ($page > 1): ?><a href="?<?= htmlspecialchars(http_build_query(['status' => $status, 'overdue' => $overdue ? '1' : null, 'page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php endif; ?>
			<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
			<?php if ($page < $totalPages): ?><a href="?<?= htmlspecialchars(http_build_query(['status' => $status, 'overdue' => $overdue ? '1' : null, 'page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php endif; ?>
		</nav>
	<?php endif; ?>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
