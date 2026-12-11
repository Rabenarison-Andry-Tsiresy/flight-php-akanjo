<?php
$pageTitle = 'Catégories';
$pageEyebrow = 'CATALOGUE';
$activePage = 'categories';
require __DIR__ . '/page-start.php';
?>
<section class="admin-content-grid admin-management-grid">
	<article class="admin-panel">
		<div class="admin-panel-heading"><div><p class="admin-eyebrow">NOUVEAU GROUPE</p><h2>Ajouter une catégorie</h2></div></div>
		<form class="admin-form" method="post" action="/gestion/categories">
			<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
			<label for="new-category-name">Nom de la catégorie</label>
			<input id="new-category-name" name="name" type="text" maxlength="80" required>
			<button class="admin-button" type="submit">Créer la catégorie</button>
		</form>
	</article>
	<article class="admin-panel">
		<div class="admin-panel-heading">
			<div><p class="admin-eyebrow">CATALOGUE</p><h2>Catégories existantes</h2></div>
			<a href="/gestion/produits">Gérer les produits</a>
		</div>
		<div class="admin-table-wrap">
			<table>
				<thead><tr><th>Catégorie</th><th>Produits actifs</th><th>Actions</th></tr></thead>
				<tbody>
				<?php foreach ($categories as $category): ?>
					<tr>
						<td>
							<form class="admin-inline-form" method="post" action="/gestion/categories/<?= (int) $category['id'] ?>/modifier">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								<label class="admin-visually-hidden" for="category-<?= (int) $category['id'] ?>">Nom de catégorie</label>
								<input id="category-<?= (int) $category['id'] ?>" name="name" type="text" maxlength="80" required value="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>">
								<button class="admin-small-button" type="submit">Modifier</button>
							</form>
						</td>
						<td><?= (int) $category['product_count'] ?></td>
						<td>
							<form method="post" action="/gestion/categories/<?= (int) $category['id'] ?>/supprimer">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
								<button class="admin-small-button admin-danger-button" type="submit" <?= (int) $category['associated_product_count'] > 0 ? 'disabled title="Des produits sont associés à cette catégorie"' : '' ?>>Supprimer</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if (!$categories): ?>
					<tr><td colspan="3" class="admin-empty">Aucune catégorie enregistrée.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<p class="admin-note">Une catégorie associée à des produits, y compris supprimés logiquement, ne peut pas être supprimée.</p>
	</article>
</section>
<?php require __DIR__ . '/page-end.php'; ?>
