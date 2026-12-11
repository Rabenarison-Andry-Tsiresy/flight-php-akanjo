<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Akanjo</title>
	<link rel="stylesheet" href="/assets/admin.css">
	<?php if (!empty($pageScript)): ?>
		<script src="<?= htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8') ?>" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
	<?php endif; ?>
</head>
<body class="admin-body">
	<div class="admin-shell">
		<?php require __DIR__ . '/navigation.php'; ?>
		<main class="admin-main">
			<header class="admin-topbar">
				<div class="admin-page-heading">
					<p class="admin-eyebrow"><?= htmlspecialchars($pageEyebrow, ENT_QUOTES, 'UTF-8') ?></p>
					<h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
				</div>
				<div class="admin-profile">
					<span class="admin-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
					<span><strong><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></strong><small>Administrateur</small></span>
				</div>
			</header>
			<div class="admin-content">
				<?php foreach (($messages ?? []) as $message): ?>
					<p class="admin-flash <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
				<?php endforeach; ?>
