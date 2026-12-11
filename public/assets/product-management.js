(function () {
	'use strict';

	var maxBytes = 5 * 1024 * 1024;
	var forms = document.querySelectorAll('[data-product-image-form]');

	function setStatus(status, message, state) {
		status.textContent = message;
		status.dataset.state = state;
		status.hidden = false;
	}

	Array.prototype.forEach.call(forms, function (form) {
		var input = form.querySelector('input[type="file"][name="image"]');
		var preview = form.querySelector('[data-preview-image]');
		var status = form.querySelector('[data-form-status]');
		var submitButton = form.querySelector('button[type="submit"]');
		var originalPreview = preview.getAttribute('src');
		var originalPreviewHidden = preview.hidden;
		var objectUrl = null;

		function restorePreview() {
			if (objectUrl) {
				URL.revokeObjectURL(objectUrl);
				objectUrl = null;
			}
			preview.src = originalPreview || '';
			preview.hidden = originalPreviewHidden;
		}

		input.addEventListener('change', function () {
			status.hidden = true;
			var file = input.files && input.files[0];
			if (!file) {
				restorePreview();
				return;
			}
			if (file.size > maxBytes) {
				input.value = '';
				restorePreview();
				setStatus(status, 'La photo ne peut pas dépasser 5 Mo.', 'error');
				return;
			}

			if (objectUrl) {
				URL.revokeObjectURL(objectUrl);
			}
			objectUrl = URL.createObjectURL(file);
			preview.src = objectUrl;
			preview.hidden = false;
		});

		function sendProduct() {
			status.hidden = true;
			window.AkanjoNetwork.clearRetry(status);
			if (!window.AkanjoNetwork.isOnline()) {
				submitButton.disabled = false;
				setStatus(status, 'Vous êtes hors ligne. Vos données sont conservées; reconnectez-vous pour réessayer.', 'error');
				window.AkanjoNetwork.showRetry(status, sendProduct);
				return;
			}

			submitButton.disabled = true;

			var request = new XMLHttpRequest();
			request.open('POST', form.action, true);
			request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			request.timeout = 30000;
			request.onload = function () {
				submitButton.disabled = false;
				var response;
				try {
					response = JSON.parse(request.responseText);
				} catch (error) {
					setStatus(status, 'La réponse du serveur est illisible. Vérifiez le téléversement puis réessayez.', 'error');
					window.AkanjoNetwork.showRetry(status, sendProduct);
					return;
				}

				if (request.status >= 200 && request.status < 300 && response.success) {
					window.AkanjoNetwork.clearRetry(status);
					setStatus(status, response.message, 'success');
					window.setTimeout(function () {
						window.location.reload();
					}, 700);
					return;
				}
				setStatus(status, response.message || 'Le vêtement n’a pas pu être enregistré.', 'error');
				if (request.status >= 500) {
					window.AkanjoNetwork.showRetry(status, sendProduct);
				}
			};
			request.onerror = function () {
				submitButton.disabled = false;
				setStatus(status, 'Impossible de joindre le serveur. Vos données sont conservées; vérifiez votre connexion puis réessayez.', 'error');
				window.AkanjoNetwork.showRetry(status, sendProduct);
			};
			request.ontimeout = function () {
				submitButton.disabled = false;
				setStatus(status, 'Le serveur met trop de temps à répondre. Vos données sont conservées; vérifiez le résultat puis réessayez.', 'error');
				window.AkanjoNetwork.showRetry(status, sendProduct);
			};
			request.send(new FormData(form));
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			sendProduct();
		});
	});
}());
