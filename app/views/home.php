<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Akanjo | Boutique de vêtements</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>

	<main>
		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<section class="hero">
			<div class="hero-copy">
				<?php if ($user): ?>
					<p class="eyebrow">Espace boutique</p>
					<h1>Bonjour, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>.</h1>
					<p class="hero-intro">Vous êtes connecté avec le rôle <strong><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></strong>. Retrouvez vos articles et gérez votre espace client.</p>
				<?php else: ?>
					<p class="eyebrow">La mode au quotidien</p>
					<h1>Des pièces choisies pour <em>vous</em>.</h1>
					<p class="hero-intro">Découvrez une sélection de vêtements et d'accessoires pensés pour accompagner chaque moment de votre journée.</p>
				<?php endif; ?>
				<div class="home-links">
					<a class="button-link" href="/catalogue">Découvrir le catalogue <span aria-hidden="true">→</span></a>
					<?php if ($user): ?>
						<a class="text-link" href="/profile">Mon profil</a>
						<a class="text-link" href="/cart">Mon panier</a>
						<a class="text-link" href="/orders">Mes commandes</a>
					<?php endif; ?>
				</div>
			</div>
			<div class="hero-art" aria-hidden="true">
				<div class="art-sun"></div>
				<div class="art-shape art-shape-back"></div>
				<div class="art-shape art-shape-front"></div>
				<div class="art-caption">COLLECTION<br>DU MOMENT</div>
			</div>
		</section>

		<section class="intro-section">
			<p class="eyebrow">Akanjo, votre boutique</p>
			<h2>Le plaisir de trouver la bonne pièce.</h2>
			<p>Des essentiels faciles à porter, des couleurs qui vous ressemblent et une sélection qui évolue au fil des saisons.</p>
		</section>

		<section class="store-section" aria-labelledby="categories-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">Pour chaque envie</p>
					<h2 id="categories-title">Nos catégories</h2>
				</div>
			</div>
			<div class="category-grid">
				<?php foreach ($categories as $index => $category): ?>
					<a class="category-card" href="/catalogue?category=<?= (int) $category['id'] ?>">
						<span class="category-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
						<h3><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></h3>
						<p><?= (int) $category['available_count'] ?> article(s) disponible(s)</p>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="store-section products-section" aria-labelledby="products-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">En stock maintenant</p>
					<h2 id="products-title">Nos pièces disponibles</h2>
				</div>
				<a class="text-link" href="/catalogue">Voir le catalogue <span aria-hidden="true">→</span></a>
			</div>
			<?php if ($products): ?>
				<div class="product-grid">
					<?php foreach ($products as $product): ?>
						<?php require __DIR__ . '/store/product-card.php'; ?>
					<?php endforeach; ?>
				</div>
			<?php else: ?>
				<p class="empty-note">Aucun article n'est disponible pour le moment.</p>
			<?php endif; ?>
		</section>
	</main>

	<footer class="site-footer"><span>AKANJO</span><span>La boutique qui vous ressemble.</span></footer>
</body>
</html>
