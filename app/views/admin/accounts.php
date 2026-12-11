<?php
$pageTitle = 'Gestion des comptes';
$pageEyebrow = 'ADMINISTRATION';
$activePage = 'accounts';
require __DIR__ . '/page-start.php';
?>
<section class="admin-panel">
	<div class="admin-panel-heading">
		<div><p class="admin-eyebrow">ACCÈS ET RÔLES</p><h2>Comptes actifs</h2></div>
		<p class="admin-table-count"><?= (int) $total ?> compte(s)</p>
	</div>
	<form class="admin-filter-form" method="get" action="/admin/comptes">
		<label for="account-search">Rechercher un compte</label>
		<input id="account-search" type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, e-mail ou rôle">
		<button class="admin-small-button" type="submit">Rechercher</button>
		<?php if ($query !== ''): ?><a href="/admin/comptes">Effacer</a><?php endif; ?>
	</form>
	<div class="admin-table-wrap">
		<table>
			<thead><tr><th>Nom</th><th>Adresse e-mail</th><th>Rôle</th><th>Membre depuis</th><th>Actions</th></tr></thead>
			<tbody>
			<?php foreach ($users as $account): ?>
				<tr>
					<td><?= htmlspecialchars($account['name'], ENT_QUOTES, 'UTF-8') ?><?= (int) $account['id'] === (int) $user['id'] ? ' (vous)' : '' ?></td>
					<td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
					<td>
						<?php if ((int) $account['id'] === (int) $user['id']): ?>
							<span class="admin-status"><?= htmlspecialchars($account['role'], ENT_QUOTES, 'UTF-8') ?></span>
						<?php else: ?>
							<form class="admin-inline-form" method="post" action="/admin/utilisateurs/<?= (int) $account['id'] ?>/role">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								<label class="admin-visually-hidden" for="role-<?= (int) $account['id'] ?>">Rôle de <?= htmlspecialchars($account['name'], ENT_QUOTES, 'UTF-8') ?></label>
								<select id="role-<?= (int) $account['id'] ?>" name="role">
									<?php foreach ($roles as $role): ?>
										<option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $account['role'] === $role ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="admin-small-button">Enregistrer</button>
							</form>
						<?php endif; ?>
					</td>
					<td><?= htmlspecialchars(substr((string) $account['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
					<td>
						<?php if ((int) $account['id'] !== (int) $user['id']): ?>
							<form method="post" action="/admin/utilisateurs/<?= (int) $account['id'] ?>/supprimer">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								<button type="submit" class="admin-small-button admin-danger-button">Désactiver</button>
							</form>
						<?php else: ?>
							<span class="admin-table-muted">Compte protégé</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php if (!$users): ?>
				<tr><td colspan="5" class="admin-empty">Aucun compte actif.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<p class="admin-note">La désactivation est logique : l’utilisateur ne peut plus se connecter et son historique est conservé. Le dernier administrateur actif ne peut pas être supprimé ou rétrogradé.</p>
	<?php if ($totalPages > 1): ?>
		<nav class="admin-pagination" aria-label="Pagination des comptes">
			<?php if ($page > 1): ?><a href="?<?= htmlspecialchars(http_build_query(['q' => $query, 'page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>">← Précédent</a><?php endif; ?>
			<span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
			<?php if ($page < $totalPages): ?><a href="?<?= htmlspecialchars(http_build_query(['q' => $query, 'page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant →</a><?php endif; ?>
		</nav>
	<?php endif; ?>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
