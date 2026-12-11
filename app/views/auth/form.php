<?php
$isRegister = $mode === 'register';
$isForgotPassword = $mode === 'forgot-password';
$isResetPassword = $mode === 'reset-password';
$isVerificationResend = $mode === 'verify-email-resend';
$showsPassword = !$isForgotPassword && !$isVerificationResend;
$isPasswordForm = $isForgotPassword || $isResetPassword || $isVerificationResend;
$title = $isRegister
	? 'Créer un compte'
	: ($isForgotPassword
		? 'Mot de passe oublié'
		: ($isResetPassword
			? 'Nouveau mot de passe'
			: ($isVerificationResend ? 'Renvoyer le lien de vérification' : 'Connexion')));
?>
<!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Akanjo</title>
	<link rel="stylesheet" href="/assets/store.css">
	<link rel="stylesheet" href="/assets/auth.css">
</head>
<body>
	<?php require __DIR__ . '/../store/header.php'; ?>
	<main class="auth-shell">
		<section class="auth-card" aria-labelledby="form-title">
			<p class="eyebrow"><?= $isRegister ? 'Bienvenue chez Akanjo' : ($isPasswordForm ? 'Sécurité du compte' : 'Ravi de vous revoir') ?></p>
			<h1 id="form-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
			<p class="intro">
				<?= $isRegister
					? 'Inscrivez-vous pour accéder à votre espace.'
					: ($isForgotPassword
						? 'Saisissez votre adresse e-mail pour recevoir un lien sécurisé.'
						: ($isResetPassword
							? 'Choisissez un nouveau mot de passe d’au moins 8 caractères.'
							: ($isVerificationResend
								? 'Saisissez l’adresse e-mail que vous souhaitez vérifier.'
								: 'Connectez-vous à votre espace boutique.'))) ?>
			</p>

			<?php foreach ($messages as $message): ?>
				<p class="message <?= htmlspecialchars($message['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></p>
			<?php endforeach; ?>

			<?php if ($error !== null): ?>
				<p class="message error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
			<?php endif; ?>

			<?php if (!empty($values['notice'])): ?>
				<p class="message success" role="status"><?= htmlspecialchars($values['notice'], ENT_QUOTES, 'UTF-8') ?></p>
			<?php endif; ?>

			<form method="post" action="<?= $isRegister
				? '/register'
				: ($isForgotPassword
					? '/forgot-password'
					: ($isResetPassword
						? '/reset-password'
						: ($isVerificationResend ? '/email/verification/resend' : '/login'))) ?>">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
				<?php if ($isResetPassword): ?>
					<input type="hidden" name="token" value="<?= htmlspecialchars($values['token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>

				<?php if ($isRegister): ?>
					<label for="name">Nom complet</label>
					<input id="name" name="name" type="text" maxlength="120" autocomplete="name" required value="<?= htmlspecialchars($values['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>

				<?php if (!$isResetPassword): ?>
					<label for="email">Adresse e-mail</label>
					<input id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars($values['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>

				<?php if ($showsPassword): ?>
					<label for="password">Mot de passe</label>
					<input id="password" name="password" type="password" autocomplete="<?= $isRegister || $isResetPassword ? 'new-password' : 'current-password' ?>" <?= $isRegister || $isResetPassword ? 'minlength="8"' : '' ?> required>
				<?php endif; ?>

				<?php if ($isRegister || $isResetPassword): ?>
					<label for="password_confirmation"><?= $isRegister ? 'Confirmer le mot de passe' : 'Confirmer le nouveau mot de passe' ?></label>
					<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
					<?php if ($isRegister): ?>
						<p class="role-note">Votre compte sera créé avec le rôle <strong>utilisateur</strong>. Les rôles vendeur et administrateur sont attribués séparément.</p>
					<?php endif; ?>
				<?php endif; ?>

				<button type="submit"><?= $isRegister
					? 'Créer mon compte'
					: ($isForgotPassword
						? 'Envoyer le lien'
						: ($isResetPassword
							? 'Modifier le mot de passe'
							: ($isVerificationResend ? 'Renvoyer le lien' : 'Se connecter'))) ?></button>
			</form>

			<?php if (!$isRegister && $showTestAccounts): ?>
				<aside class="test-accounts" aria-label="Comptes de test">
					<h2>Comptes de test (développement)</h2>
					<?php foreach ($testAccounts as $account): ?>
						<p>
							<strong><?= htmlspecialchars(ucfirst($account['role']), ENT_QUOTES, 'UTF-8') ?></strong><br>
							E-mail : <code><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></code><br>
							Mot de passe : <code><?= htmlspecialchars($account['password'], ENT_QUOTES, 'UTF-8') ?></code>
						</p>
					<?php endforeach; ?>
				</aside>
			<?php endif; ?>

			<?php if ($isPasswordForm): ?>
				<p class="switch-link"><a href="/login">Retour à la connexion</a></p>
			<?php else: ?>
				<p class="switch-link">
					<?= $isRegister ? 'Vous avez déjà un compte ?' : 'Pas encore de compte ?' ?>
					<a href="<?= $isRegister ? '/login' : '/register' ?>"><?= $isRegister ? 'Se connecter' : 'Créer un compte' ?></a>
				</p>
				<?php if (!$isRegister): ?>
					<p class="switch-link"><a href="/forgot-password">Mot de passe oublié ?</a></p>
					<p class="switch-link"><a href="/email/verification/resend">Renvoyer le lien de vérification</a></p>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</main>
	<?php require __DIR__ . '/../store/footer.php'; ?>
</body>
</html>
