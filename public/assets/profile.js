(function () {
	'use strict';

	var form = document.getElementById('profile-form');
	if (!form) {
		return;
	}

	var nameInput = document.getElementById('name');
	var nameError = document.getElementById('name-error');
	var emailInput = document.getElementById('email');
	var emailError = document.getElementById('email-error');
	var message = document.getElementById('profile-message');
	var submitButton = form.querySelector('button[type="submit"]');

	function showMessage(text, type) {
		message.textContent = text;
		message.className = 'message ' + type;
		message.hidden = false;
	}

	function sendProfile(data) {
		window.AkanjoNetwork.clearRetry(message);
		if (!window.AkanjoNetwork.isOnline()) {
			submitButton.disabled = true;
			nameInput.disabled = true;
			emailInput.disabled = true;
			showMessage('Vous êtes hors ligne. Vos informations sont conservées; reconnectez-vous pour réessayer.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendProfile(data);
			});
			return;
		}

		submitButton.disabled = true;
		nameInput.disabled = true;
		emailInput.disabled = true;
		var request = new XMLHttpRequest();
		request.open('POST', form.action, true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.timeout = 30000;
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				showMessage('La réponse du serveur est invalide. Vos informations sont conservées; réessayez.', 'error');
				window.AkanjoNetwork.showRetry(message, function () {
					sendProfile(data);
				});
				return;
			}

			if (request.status >= 200 && request.status < 300 && response.success) {
				submitButton.disabled = false;
				nameInput.disabled = false;
				emailInput.disabled = false;
				window.AkanjoNetwork.clearRetry(message);
				showMessage(response.message, 'success');
				return;
			}

			if (request.status < 500) {
				submitButton.disabled = false;
				nameInput.disabled = false;
				emailInput.disabled = false;
			}
			if (response.errors && response.errors.name) {
				nameError.textContent = response.errors.name;
				nameInput.setAttribute('aria-invalid', 'true');
				nameInput.focus();
			}
			if (response.errors && response.errors.email) {
				emailError.textContent = response.errors.email;
				emailInput.setAttribute('aria-invalid', 'true');
				emailInput.focus();
			}
			showMessage(response.message || 'La mise à jour a échoué. Veuillez réessayer.', 'error');
			if (request.status >= 500) {
				window.AkanjoNetwork.showRetry(message, function () {
					sendProfile(data);
				});
			}
		};
		request.onerror = function () {
			showMessage('Impossible de joindre le serveur. Vos informations sont conservées; vérifiez votre connexion puis réessayez.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendProfile(data);
			});
		};
		request.ontimeout = function () {
			showMessage('Le serveur met trop de temps à répondre. Vos informations sont conservées; réessayez.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendProfile(data);
			});
		};

		request.send(data.toString());
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		nameError.textContent = '';
		nameInput.removeAttribute('aria-invalid');
		emailError.textContent = '';
		emailInput.removeAttribute('aria-invalid');
		message.hidden = true;

		var data = new URLSearchParams(new FormData(form));
		sendProfile(data);
	});
}());
