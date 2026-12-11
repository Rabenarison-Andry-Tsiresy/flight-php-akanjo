<?php
$pageTitle = 'Commande #' . (int) $order['id'];
$pageEyebrow = 'DÉTAIL DE COMMANDE';
$activePage = 'orders';
require __DIR__ . '/page-start.php';
?>
<p class="admin-back-link"><a href="/admin/commandes">← Retour aux commandes</a></p>
<section class="admin-content-grid admin-management-grid">
	<article class="admin-panel">
		<div class="admin-panel-heading"><div><p class="admin-eyebrow">RÉCAPITULATIF</p><h2><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></h2></div><span class="admin-status status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status'], ENT_QUOTES, 'UTF-8') ?></span></div>
		<dl class="admin-detail-list">
			<div><dt>Compte client</dt><dd><?= htmlspecialchars($order['user_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
			<div><dt>Créée le</dt><dd><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
			<div><dt>Adresse de livraison</dt><dd><?= htmlspecialchars((string) ($order['delivery_address'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Non renseignée' ?></dd></div>
			<div><dt>Téléphone de livraison</dt><dd><?= htmlspecialchars((string) ($order['delivery_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Non renseigné' ?></dd></div>
			<div><dt>Paiement</dt><dd>À la livraison</dd></div>
			<div><dt>Total</dt><dd><strong><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong></dd></div>
		</dl>
	</article>
	<article class="admin-panel">
		<div class="admin-panel-heading"><div><p class="admin-eyebrow">GESTION</p><h2>Mettre à jour le statut</h2></div></div>
		<?php if (!$nextStatuses): ?>
			<p class="admin-note">Cette commande est dans un état final; aucun changement de statut n’est autorisé.</p>
		<?php else: ?>
			<form class="admin-form" method="post" action="/admin/commandes/<?= (int) $order['id'] ?>/statut">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
				<label for="next-order-status">Nouveau statut</label>
				<select id="next-order-status" name="status" required>
					<?php foreach ($nextStatuses as $nextStatus): ?>
						<option value="<?= htmlspecialchars($nextStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$nextStatus], ENT_QUOTES, 'UTF-8') ?></option>
					<?php endforeach; ?>
				</select>
				<button class="admin-button" type="submit">Enregistrer le statut</button>
			</form>
			<p class="admin-note">Les transitions autorisées par le modèle sont respectées. L’annulation d’une commande rétablit les quantités en stock.</p>
		<?php endif; ?>
	</article>
</section>
<section class="admin-panel">
	<div class="admin-panel-heading"><div><p class="admin-eyebrow">ARTICLES</p><h2>Contenu de la commande</h2></div></div>
	<div class="admin-table-wrap">
		<table>
			<thead><tr><th>Produit</th><th>Taille</th><th>Couleur</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
			<tbody>
			<?php foreach ($lines as $line): ?>
				<tr>
					<td><?= htmlspecialchars($line['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
					<td><?= htmlspecialchars((string) ($line['size'] ?? ''), ENT_QUOTES, 'UTF-8') ?: '—' ?></td>
					<td><?= htmlspecialchars((string) ($line['color'] ?? ''), ENT_QUOTES, 'UTF-8') ?: '—' ?></td>
					<td><?= (int) $line['quantity'] ?></td>
					<td><?= number_format((int) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
					<td><?= number_format((int) $line['subtotal'], 0, ',', ' ') ?> Ar</td>
				</tr>
			<?php endforeach; ?>
			<?php if (!$lines): ?><tr><td colspan="6" class="admin-empty">Aucun article dans cette commande.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<section class="admin-panel">
	<div class="admin-panel-heading"><div><p class="admin-eyebrow">TRAÇABILITÉ</p><h2>Historique des statuts</h2></div></div>
	<ol class="admin-history-list">
		<?php foreach ($history as $event): ?>
			<li><span><?= htmlspecialchars($event['old_status'] === null ? 'Commande créée' : ($statusLabels[$event['old_status']] ?? $event['old_status']), ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($statusLabels[$event['new_status']] ?? $event['new_status'], ENT_QUOTES, 'UTF-8') ?></span><time><?= htmlspecialchars($event['changed_at'], ENT_QUOTES, 'UTF-8') ?></time></li>
		<?php endforeach; ?>
	</ol>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
