(function () {
	'use strict';

	var banner = document.getElementById('connection-status');
	var recoveryTimeout = null;
	var wasOffline = navigator.onLine === false;

	function isOnline() {
		return navigator.onLine !== false;
	}

	function updateRetryButtons() {
		var buttons = document.querySelectorAll('[data-network-retry]');
		Array.prototype.forEach.call(buttons, function (button) {
			button.disabled = !isOnline();
		});
	}

	function getRetryButton(message) {
		if (!message._networkRetryButton) {
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'network-retry-button';
			button.textContent = 'Réessayer l’envoi';
			button.dataset.networkRetry = 'true';
			button.hidden = true;
			button.addEventListener('click', function () {
				if (!isOnline() || !button._networkRetry) {
					return;
				}
				var retry = button._networkRetry;
				clearRetry(message);
				retry();
			});
			message.insertAdjacentElement('afterend', button);
			message._networkRetryButton = button;
		}
		return message._networkRetryButton;
	}

	function showRetry(message, retry) {
		var button = getRetryButton(message);
		button._networkRetry = retry;
		button.disabled = !isOnline();
		button.hidden = false;
	}

	function clearRetry(message) {
		var button = message._networkRetryButton;
		if (!button) {
			return;
		}
		button.hidden = true;
		button.disabled = false;
		button._networkRetry = null;
	}

	function showOfflineStatus() {
		if (!banner) {
			return;
		}
		window.clearTimeout(recoveryTimeout);
		banner.textContent = 'Vous êtes hors ligne. Vos saisies restent affichées; reconnectez-vous pour réessayer.';
		banner.dataset.state = 'offline';
		banner.hidden = false;
	}

	window.AkanjoNetwork = {
		isOnline: isOnline,
		showRetry: showRetry,
		clearRetry: clearRetry,
	};

	window.addEventListener('offline', function () {
		wasOffline = true;
		showOfflineStatus();
		updateRetryButtons();
	});

	window.addEventListener('online', function () {
		updateRetryButtons();
		if (!banner || !wasOffline) {
			return;
		}
		wasOffline = false;
		window.clearTimeout(recoveryTimeout);
		banner.textContent = 'Connexion rétablie. Vous pouvez réessayer vos envois.';
		banner.dataset.state = 'online';
		banner.hidden = false;
		recoveryTimeout = window.setTimeout(function () {
			banner.hidden = true;
		}, 5000);
	});

	if (wasOffline) {
		showOfflineStatus();
	}
}());
