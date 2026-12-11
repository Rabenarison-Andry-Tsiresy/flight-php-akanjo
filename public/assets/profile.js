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

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		nameError.textContent = '';
		nameInput.removeAttribute('aria-invalid');
		emailError.textContent = '';
		emailInput.removeAttribute('aria-invalid');
		message.hidden = true;
		submitButton.disabled = true;

		var request = new XMLHttpRequest();
		request.open('POST', form.action, true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.onload = function () {
			submitButton.disabled = false;
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				showMessage('La réponse du serveur est invalide. Veuillez réessayer.', 'error');
				return;
			}

			if (request.status >= 200 && request.status < 300 && response.success) {
				showMessage(response.message, 'success');
				return;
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
		};
		request.onerror = function () {
			submitButton.disabled = false;
			showMessage('Impossible de joindre le serveur. Vérifiez votre connexion et réessayez.', 'error');
		};

		request.send(new URLSearchParams(new FormData(form)).toString());
	});
}());
