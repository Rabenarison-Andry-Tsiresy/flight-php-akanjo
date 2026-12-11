<?php
$pageTitle = 'Fiche client';
$pageEyebrow = 'ACTIVITÉ COMMERCIALE';
$activePage = 'customers';
require __DIR__ . '/page-start.php';
?>
<p class="admin-back-link"><a href="/admin/clients">← Retour aux clients</a></p>
<section class="admin-panel">
	<div class="admin-panel-heading"><div><p class="admin-eyebrow">CLIENT</p><h2><?= htmlspecialchars($customer['name'], ENT_QUOTES, 'UTF-8') ?></h2></div></div>
	<dl class="admin-detail-list">
		<div><dt>E-mail</dt><dd><?= htmlspecialchars((string) ($customer['account_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Non renseigné' ?></dd></div>
		<div><dt>Téléphone</dt><dd><?= htmlspecialchars((string) ($customer['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Non renseigné' ?></dd></div>
		<div><dt>Adresse</dt><dd><?= htmlspecialchars((string) ($customer['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Non renseignée' ?></dd></div>
		<div><dt>Client depuis</dt><dd><?= htmlspecialchars($customer['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
	</dl>
</section>
<section class="admin-panel">
	<div class="admin-panel-heading"><div><p class="admin-eyebrow">HISTORIQUE</p><h2>Commandes du client</h2></div></div>
	<div class="admin-table-wrap">
		<table>
			<thead><tr><th>Commande</th><th>Statut</th><th>Total</th><th>Créée le</th></tr></thead>
			<tbody>
			<?php foreach ($orders as $order): ?>
				<tr>
					<td><a href="/admin/commandes/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
					<td><?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status'], ENT_QUOTES, 'UTF-8') ?></td>
					<td><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</td>
					<td><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if (!$orders): ?><tr><td colspan="4" class="admin-empty">Ce client n’a pas encore de commande.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
