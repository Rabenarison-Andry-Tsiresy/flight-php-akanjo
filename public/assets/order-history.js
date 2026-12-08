(function () {
	'use strict';

	var history = document.getElementById('order-history');
	var message = document.getElementById('order-history-message');
	if (!history || !message) {
		return;
	}

	function showMessage(text, type) {
		message.textContent = text;
		message.className = 'message ' + type;
		message.hidden = false;
	}

	history.addEventListener('submit', function (event) {
		var form = event.target.closest('form[data-order-cancel-form]');
		if (!form) {
			return;
		}
		event.preventDefault();

		if (!window.confirm('Voulez-vous vraiment annuler cette commande ?')) {
			return;
		}

		var button = form.querySelector('button[type="submit"]');
		button.disabled = true;
		var request = new XMLHttpRequest();
		request.open('POST', form.action, true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				button.disabled = false;
				showMessage('La réponse du serveur est invalide. Actualisez la page et réessayez.', 'error');
				return;
			}

			if (request.status < 200 || request.status >= 300 || !response.success) {
				button.disabled = false;
				showMessage(response.message || 'La commande n’a pas pu être annulée.', 'error');
				return;
			}

			var card = form.closest('[data-order-card]');
			var status = card.querySelector('[data-order-status]');
			status.textContent = response.statusLabel;
			status.dataset.orderStatus = response.status;
			status.className = 'order-status order-status-annulee';
			form.remove();

			var note = document.createElement('p');
			note.className = 'order-cancelled-note';
			note.textContent = 'Cette commande a été annulée.';
			card.appendChild(note);
			showMessage(response.message, 'success');
		};
		request.onerror = function () {
			button.disabled = false;
			showMessage('Impossible de joindre le serveur. Vérifiez votre connexion avant de réessayer.', 'error');
		};

		var data = new URLSearchParams();
		data.set('csrf_token', form.elements.csrf_token.value);
		request.send(data.toString());
	});
}());
