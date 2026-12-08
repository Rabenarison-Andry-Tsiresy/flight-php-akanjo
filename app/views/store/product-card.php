<?php $attributes = array_filter([$product['size'] ?? null, $product['color'] ?? null], static fn ($value) => $value !== null && $value !== ''); ?>
<?php if ($user): ?>
<a class="product-card" href="/produits/<?= (int) $product['id'] ?>">
<?php else: ?>
<article class="product-card">
<?php endif; ?>
	<div class="product-art" aria-hidden="true"></div>
	<div class="product-card-body">
		<p class="product-category"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
		<h3><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
		<?php if (!empty($product['description'])): ?>
			<p class="product-description"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p>
		<?php endif; ?>
		<p class="product-meta"><?= htmlspecialchars(implode(' · ', $attributes), ENT_QUOTES, 'UTF-8') ?></p>
		<?php if (!$user): ?>
			<span class="product-login-link">Connectez-vous pour voir les détails</span>
		<?php endif; ?>
		<div class="product-card-footer">
			<strong><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</strong>
			<span><?= (int) $product['stock'] ?> en stock</span>
		</div>
	</div>
	<?php if ($user): ?>
</a>
	<?php else: ?>
</article>
	<?php endif; ?>
