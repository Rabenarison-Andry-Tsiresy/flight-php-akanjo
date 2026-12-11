<?php $translate = static fn(string $key): string => \app\Helpers\Translator::translate($key); ?>
<!doctype html>
<html lang="<?= htmlspecialchars(\app\Helpers\Translator::currentLanguage(), ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($translate('profile_title'), ENT_QUOTES, 'UTF-8') ?> | Akanjo</title>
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

			<p class="eyebrow"><?= htmlspecialchars($translate('profile_eyebrow'), ENT_QUOTES, 'UTF-8') ?></p>
			<h1 id="profile-title"><?= htmlspecialchars($translate('profile_title'), ENT_QUOTES, 'UTF-8') ?></h1>
			<p class="intro"><?= htmlspecialchars($translate('profile_intro'), ENT_QUOTES, 'UTF-8') ?></p>

			<div class="profile-details" aria-label="<?= htmlspecialchars($translate('account_details'), ENT_QUOTES, 'UTF-8') ?>">
				<div>
					<span class="profile-label"><?= htmlspecialchars($translate('email'), ENT_QUOTES, 'UTF-8') ?></span>
					<p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
					<small><?= htmlspecialchars($translate('email_active_notice'), ENT_QUOTES, 'UTF-8') ?></small>
					<?php if (!empty($user['pending_email'])): ?>
						<small><?= htmlspecialchars($translate('pending_email'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($user['pending_email'], ENT_QUOTES, 'UTF-8') ?></small>
					<?php endif; ?>
				</div>
				<div>
					<span class="profile-label"><?= htmlspecialchars($translate('role'), ENT_QUOTES, 'UTF-8') ?></span>
					<p><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
				<div>
					<span class="profile-label"><?= htmlspecialchars($translate('member_since'), ENT_QUOTES, 'UTF-8') ?></span>
					<p><?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
				</div>
			</div>

			<form id="profile-form" action="/api/profile" method="post" novalidate>
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

				<label for="name"><?= htmlspecialchars($translate('name'), ENT_QUOTES, 'UTF-8') ?></label>
				<input id="name" name="name" type="text" maxlength="120" autocomplete="name" required aria-describedby="name-error" value="<?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>">
				<p class="field-error" id="name-error"></p>

				<label for="email"><?= htmlspecialchars($translate('email'), ENT_QUOTES, 'UTF-8') ?></label>
				<input id="email" name="email" type="email" autocomplete="email" required aria-describedby="email-error" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>">
				<p class="field-error" id="email-error"></p>

				<p class="message" id="profile-message" role="status" aria-live="polite" hidden></p>
				<button type="submit"><?= htmlspecialchars($translate('save_profile'), ENT_QUOTES, 'UTF-8') ?></button>
			</form>

			<section class="profile-preferences" aria-labelledby="preferences-title">
				<h2 id="preferences-title"><?= htmlspecialchars($translate('preferences_title'), ENT_QUOTES, 'UTF-8') ?></h2>
				<p><?= htmlspecialchars($translate('preferences_intro'), ENT_QUOTES, 'UTF-8') ?></p>
				<form action="/profile/preferences" method="post">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
					<label for="preference-language"><?= htmlspecialchars($translate('language'), ENT_QUOTES, 'UTF-8') ?></label>
					<select id="preference-language" name="language">
						<option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>><?= htmlspecialchars($translate('french'), ENT_QUOTES, 'UTF-8') ?></option>
						<option value="en" <?= $preferences['language'] === 'en' ? 'selected' : '' ?>><?= htmlspecialchars($translate('english'), ENT_QUOTES, 'UTF-8') ?></option>
					</select>
					<label class="preference-toggle">
						<input type="hidden" name="notifications_enabled" value="0">
						<input type="checkbox" name="notifications_enabled" value="1" <?= $preferences['notifications_enabled'] ? 'checked' : '' ?>>
						<?= htmlspecialchars($translate('notifications'), ENT_QUOTES, 'UTF-8') ?>
					</label>
					<button type="submit"><?= htmlspecialchars($translate('save_preferences'), ENT_QUOTES, 'UTF-8') ?></button>
				</form>
			</section>

			<p class="switch-link"><a href="/"><?= htmlspecialchars($translate('back_home'), ENT_QUOTES, 'UTF-8') ?></a></p>
		</section>
	</main>
	<?php require __DIR__ . '/store/footer.php'; ?>
</body>
</html>
