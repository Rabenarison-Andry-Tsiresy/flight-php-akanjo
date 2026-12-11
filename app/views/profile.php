<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Mon profil | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<link rel="stylesheet" href="/assets/auth.css">
	<script src="/assets/profile.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
	<?php require __DIR__ . '/store/header.php'; ?>
	<main class="auth-shell">
		<section class="auth-card profile-card" aria-labelledby="profile-title">
			<?php foreach ($messages as $message): ?>
				<p class="message <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
			<?php endforeach; ?>

			<p class="eyebrow">Mon espace</p>
			<h1 id="profile-title">Mon profil</h1>
			<p class="intro">Consultez et mettez à jour vos informations personnelles.</p>

			<div class="profile-details" aria-label="Informations du compte">
				<div>
					<span class="profile-label">Adresse e-mail</span>
					<p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
					<small>L’adresse e-mail actuelle reste active jusqu’à la confirmation de la nouvelle adresse.</small>
					<?php if (!empty($user['pending_email'])): ?>
						<small>En attente de confirmation : <?= htmlspecialchars($user['pending_email'], ENT_QUOTES, 'UTF-8') ?></small>
					<?php endif; ?>
				</div>
				<div>
					<span class="profile-label">Rôle</span>
					<p><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
				<div>
					<span class="profile-label">Membre depuis</span>
					<p><?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
			</div>

			<form id="profile-form" action="/api/profile" method="post" novalidate>
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

				<label for="name">Nom complet</label>
				<input id="name" name="name" type="text" maxlength="120" autocomplete="name" required aria-describedby="name-error" value="<?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>">
				<p class="field-error" id="name-error"></p>

				<label for="email">Adresse e-mail</label>
				<input id="email" name="email" type="email" autocomplete="email" required aria-describedby="email-error" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>">
				<p class="field-error" id="email-error"></p>

				<p class="message" id="profile-message" role="status" aria-live="polite" hidden></p>
				<button type="submit">Enregistrer les modifications</button>
			</form>

			<p class="switch-link"><a href="/">Retour à l’accueil</a></p>
		</section>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
