<?php
$pageTitle = 'Clients';
$pageEyebrow = 'ACTIVITÉ COMMERCIALE';
$activePage = 'customers';
require __DIR__ . '/page-start.php';
?>
<section class="admin-panel">
	<div class="admin-panel-heading">
		<div><p class="admin-eyebrow">CLIENTÈLE ACTIVE</p><h2>Clients</h2></div>
		<p class="admin-table-count"><?= (int) $total ?> client(s)</p>
	</div>
	<form class="admin-filter-form" method="get" action="/admin/clients">
		<label for="customer-search">Rechercher un client</label>
		<input id="customer-search" type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, e-mail ou téléphone">
		<button class="admin-small-button" type="submit">Rechercher</button>
		<?php if ($query !== ''): ?><a href="/admin/clients">Effacer</a><?php endif; ?>
	</form>
	<div class="admin-table-wrap">
		<table>
			<thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Inscription</th><th>Fiche</th></tr></thead>
			<tbody>
			<?php foreach ($customers as $customer): ?>
				<tr>
					<td><?= htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8') ?></td>
					<td><?= htmlspecialchars((string) ($customer['account_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?: '—' ?></td>
					<td><?= htmlspecialchars((string) ($customer['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?: '—' ?></td>
					<td><?= htmlspecialchars(substr((string) $customer['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
					<td><a href="/admin/clients/<?= (int) $customer['id'] ?>">Voir le détail</a></td>
				</tr>
			<?php endforeach; ?>
			<?php if (!$customers): ?><tr><td colspan="5" class="admin-empty">Aucun client ne correspond à cette recherche.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php if ($totalPages > 1): ?>
		<nav class="admin-pagination" aria-label="Pagination des clients">
			<?php if ($page > 1): ?><a href="?<?= htmlspecialchars(http_build_query(['q' => $query, 'page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php endif; ?>
			<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
			<?php if ($page < $totalPages): ?><a href="?<?= htmlspecialchars(http_build_query(['q' => $query, 'page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php endif; ?>
		</nav>
	<?php endif; ?>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
