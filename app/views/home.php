<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Akanjo | Des pièces à porter et à aimer</title>
	<link rel="stylesheet" href="/assets/store.css">
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>

	<main>
		<?php foreach ($messages as $message): ?>
			<p class="notice <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endforeach; ?>

		<section class="home-hero">
			<div class="home-hero-copy">
				<p class="eyebrow">La sélection Akanjo · Madagascar</p>
				<h1>Des pièces choisies avec soin, <em>pour vous.</em></h1>
				<p class="hero-intro">Explorez des vêtements et accessoires du quotidien, sélectionnés pour leur style et proposés à des prix accessibles.</p>
				<div class="home-links">
					<a class="button-link" href="/catalogue">Explorer la boutique <span aria-hidden="true">→</span></a>
					<a class="text-link" href="#categories">Voir les catégories <span aria-hidden="true">↓</span></a>
				</div>
				<?php if ($user): ?>
					<p class="welcome-note">Ravi de vous revoir, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>.</p>
				<?php endif; ?>
			</div>
			<div class="home-hero-art" aria-hidden="true">
				<div class="hero-art-sun"></div>
				<div class="hero-art-fabric hero-art-fabric-back"></div>
				<div class="hero-art-fabric hero-art-fabric-front"></div>
				<div class="hero-art-sticker"><span>LE PLAISIR</span><strong>du beau<br>au quotidien</strong></div>
				<p class="hero-art-caption">STYLE · CHOIX · COULEUR</p>
			</div>
		</section>

		<section class="promise-strip" aria-label="Les essentiels Akanjo">
			<div><span class="promise-icon" aria-hidden="true">✳</span><p><strong>Une sélection attentive</strong><span>Des pièces pour tous les jours</span></p></div>
			<div><span class="promise-icon" aria-hidden="true">◇</span><p><strong>Des prix en Ariary</strong><span>Une offre claire, sans surprise</span></p></div>
			<div><span class="promise-icon" aria-hidden="true">✓</span><p><strong>Un stock vérifié</strong><span>Disponibilité confirmée à la commande</span></p></div>
		</section>

		<section class="store-section category-section" id="categories" aria-labelledby="categories-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">Trouvez votre prochain coup de cœur</p>
					<h2 id="categories-title">Explorer par envie</h2>
				</div>
				<a class="text-link" href="/catalogue">Toutes les pièces <span aria-hidden="true">→</span></a>
			</div>
			<div class="category-grid">
				<?php foreach ($categories as $index => $category): ?>
					<a class="category-card" href="/catalogue?category=<?= (int) $category['id'] ?>">
						<span class="category-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
						<span class="category-arrow" aria-hidden="true">↗</span>
						<h3><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></h3>
						<p><?= (int) $category['available_count'] ?> pièce(s) disponible(s)</p>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="store-section products-section" aria-labelledby="products-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">À découvrir maintenant</p>
					<h2 id="products-title">La sélection du moment</h2>
				</div>
				<a class="text-link" href="/catalogue">Voir tout le catalogue <span aria-hidden="true">→</span></a>
			</div>
			<?php if ($products): ?>
				<div class="product-grid">
					<?php foreach ($products as $product): ?>
						<?php require __DIR__ . '/store/product-card.php'; ?>
					<?php endforeach; ?>
				</div>
			<?php else: ?>
				<p class="empty-note">La sélection se prépare. Revenez bientôt découvrir nos pièces.</p>
			<?php endif; ?>
		</section>

		<section class="story-section" id="engagements" aria-labelledby="story-title">
			<div class="story-art" aria-hidden="true">
				<span class="story-art-label">AKANJO<br>ESSENTIEL</span>
				<div class="story-shape story-shape-one"></div>
				<div class="story-shape story-shape-two"></div>
				<div class="story-sun"></div>
			</div>
			<div class="story-copy">
				<p class="eyebrow">Choisir avec intention</p>
				<h2 id="story-title">Le style se trouve dans les détails.</h2>
				<p>Une belle matière, une couleur juste, une coupe qui vous ressemble : nous mettons en avant les pièces qui donnent envie de s’habiller chaque jour.</p>
				<a class="button-link button-link-light" href="/catalogue">Trouver ma pièce <span aria-hidden="true">→</span></a>
			</div>
		</section>

		<section class="how-section" aria-labelledby="how-title">
			<div class="section-heading">
				<div>
					<p class="eyebrow">Simple comme bonjour</p>
					<h2 id="how-title">Votre prochaine tenue, en trois temps.</h2>
				</div>
			</div>
			<div class="how-grid">
				<article class="how-card"><span>01</span><h3>Parcourez</h3><p>Explorez les catégories et trouvez les pièces qui vous parlent.</p></article>
				<article class="how-card"><span>02</span><h3>Choisissez</h3><p>Connectez-vous pour découvrir les détails et ajouter vos favoris au panier.</p></article>
				<article class="how-card"><span>03</span><h3>Commandez</h3><p>Vérifiez votre sélection et confirmez votre commande en quelques étapes.</p></article>
			</div>
		</section>

		<section class="faq-section" aria-labelledby="faq-title">
			<div class="faq-heading">
				<p class="eyebrow">Besoin d’un repère ?</p>
				<h2 id="faq-title">Les réponses, simplement.</h2>
				<p>Quelques informations utiles avant de choisir vos prochaines pièces.</p>
				<a class="text-link" href="/catalogue">Parcourir la boutique <span aria-hidden="true">→</span></a>
			</div>
			<div class="faq-list">
				<details><summary>Dois-je créer un compte pour parcourir le catalogue ?</summary><p>Non, le catalogue est accessible à tous. La connexion est nécessaire pour consulter les détails des articles et les ajouter à votre panier.</p></details>
				<details><summary>Comment le stock est-il vérifié ?</summary><p>La disponibilité est vérifiée au moment de la validation du panier et à nouveau lors de la commande.</p></details>
				<details><summary>Quel est le mode de paiement ?</summary><p>Le paiement s’effectue à la livraison. Les détails de votre commande s’affichent avant sa confirmation.</p></details>
			</div>
		</section>
	</main>

	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
