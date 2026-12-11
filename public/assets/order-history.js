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

	function sendCancel(form, data) {
		var button = form.querySelector('button[type="submit"]');
		button.disabled = true;
		window.AkanjoNetwork.clearRetry(message);
		if (!window.AkanjoNetwork.isOnline()) {
			showMessage('Vous êtes hors ligne. La commande reste affichée; reconnectez-vous pour réessayer.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendCancel(form, data);
			});
			return;
		}

		var request = new XMLHttpRequest();
		request.open('POST', form.action, true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.timeout = 20000;
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				showMessage('La réponse du serveur est invalide. Vérifiez le statut de la commande puis réessayez.', 'error');
				window.AkanjoNetwork.showRetry(message, function () {
					sendCancel(form, data);
				});
				return;
			}

			if (request.status < 200 || request.status >= 300 || !response.success) {
				showMessage(response.message || 'La commande n’a pas pu être annulée.', 'error');
				if (request.status >= 500) {
					window.AkanjoNetwork.showRetry(message, function () {
						sendCancel(form, data);
					});
				} else {
					button.disabled = false;
				}
				return;
			}

			window.AkanjoNetwork.clearRetry(message);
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
			showMessage('Impossible de joindre le serveur. Vérifiez la connexion puis réessayez; une annulation déjà traitée ne sera pas répétée.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendCancel(form, data);
			});
		};
		request.ontimeout = function () {
			showMessage('Le serveur met trop de temps à répondre. Vérifiez le statut de la commande puis réessayez.', 'error');
			window.AkanjoNetwork.showRetry(message, function () {
				sendCancel(form, data);
			});
		};
		request.send(data.toString());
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

		var data = new URLSearchParams();
		data.set('csrf_token', form.elements.csrf_token.value);
		sendCancel(form, data);
	});
}());
