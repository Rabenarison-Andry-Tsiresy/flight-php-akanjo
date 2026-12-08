(function () {
	'use strict';

	var form = document.getElementById('checkout-form');
	if (!form) {
		return;
	}

	var submitButton = document.getElementById('checkout-submit');
	var summaryMessage = document.getElementById('checkout-summary-message');
	var summaryItems = document.getElementById('checkout-items');
	var summaryTotal = document.getElementById('checkout-total');
	var message = document.getElementById('checkout-message');
	var phoneInput = document.getElementById('delivery_phone');
	var addressInput = document.getElementById('delivery_address');
	var phoneError = document.getElementById('delivery-phone-error');
	var addressError = document.getElementById('delivery-address-error');
	var currentItems = [];
	var cartIsValid = false;

	function formatPrice(value) {
		return Number(value).toLocaleString('fr-FR') + ' Ar';
	}

	function showMessage(text, type) {
		message.textContent = text;
		message.className = 'message ' + type;
		message.hidden = false;
	}

	function clearFieldErrors() {
		phoneError.textContent = '';
		addressError.textContent = '';
		phoneInput.removeAttribute('aria-invalid');
		addressInput.removeAttribute('aria-invalid');
	}

	function showFieldErrors(errors) {
		if (errors.delivery_phone) {
			phoneError.textContent = errors.delivery_phone;
			phoneInput.setAttribute('aria-invalid', 'true');
		}
		if (errors.delivery_address) {
			addressError.textContent = errors.delivery_address;
			addressInput.setAttribute('aria-invalid', 'true');
		}
	}

	function renderSummary(items, total) {
		summaryItems.replaceChildren();
		items.forEach(function (item) {
			var line = document.createElement('div');
			line.className = 'checkout-line';
			var description = document.createElement('div');
			var name = document.createElement('strong');
			var details = document.createElement('p');
			var amount = document.createElement('strong');
			var product = item.product;

			name.textContent = product ? product.name : 'Produit indisponible';
			if (product) {
				var variant = [product.size, product.color].filter(Boolean).join(' · ');
				details.textContent = (variant ? variant + ' · ' : '')
					+ item.quantity + ' × ' + formatPrice(product.price);
				if (item.issue) {
					details.textContent += ' — ' + item.issue;
				}
			} else {
				details.textContent = item.issue;
			}
			amount.textContent = item.available ? formatPrice(item.subtotal) : 'Indisponible';

			description.appendChild(name);
			description.appendChild(details);
			line.appendChild(description);
			line.appendChild(amount);
			summaryItems.appendChild(line);
		});
		summaryTotal.textContent = formatPrice(total);
	}

	function validateCart(items) {
		cartIsValid = false;
		submitButton.disabled = true;
		summaryMessage.textContent = 'Vérification du panier…';
		var request = new XMLHttpRequest();
		request.open('POST', '/api/cart/validate', true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				summaryMessage.textContent = 'La réponse du serveur est invalide.';
				showMessage('Impossible de vérifier le panier. Actualisez la page et réessayez.', 'error');
				return;
			}

			if (request.status < 200 || request.status >= 300 || !response.success) {
				summaryMessage.textContent = response.message || 'Le panier n’a pas pu être vérifié.';
				showMessage(summaryMessage.textContent, 'error');
				return;
			}

			renderSummary(response.items, response.total);
			if (response.hasIssues) {
				var issues = response.items.filter(function (item) { return item.issue; })
					.map(function (item) { return item.issue; });
				summaryMessage.textContent = 'Corrigez les articles indisponibles avant de confirmer.';
				showMessage(issues.join(' '), 'error');
				return;
			}

			currentItems = response.items.map(function (item) {
				return {
					product_id: item.product_id,
					quantity: item.quantity,
					expected_unit_price: item.product.price,
				};
			});
			cartIsValid = true;
			submitButton.disabled = false;
			summaryMessage.textContent = 'Panier vérifié : ' + response.items.length + ' article(s).';
		};
		request.onerror = function () {
			summaryMessage.textContent = 'Vérification impossible.';
			showMessage('Impossible de joindre le serveur pour vérifier le panier.', 'error');
		};

		var data = new URLSearchParams();
		data.set('csrf_token', form.elements.csrf_token.value);
		data.set('items', JSON.stringify(items));
		request.send(data.toString());
	}

	function loadCart() {
		var saved = window.AkanjoCartStorage.read();
		if (saved.error) {
			showMessage('Le panier enregistré est inaccessible ou invalide. Retournez au panier pour le corriger.', 'error');
			summaryMessage.textContent = 'Le panier enregistré ne peut pas être utilisé.';
			return;
		}
		currentItems = saved.items;
		if (currentItems.length === 0) {
			summaryMessage.textContent = 'Votre panier est vide. Ajoutez des produits avant de continuer.';
			return;
		}
		validateCart(currentItems);
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		clearFieldErrors();
		message.hidden = true;
		if (!cartIsValid) {
			showMessage('Vérifiez votre panier avant de confirmer la commande.', 'error');
			return;
		}

		submitButton.disabled = true;
		var request = new XMLHttpRequest();
		request.open('POST', form.action, true);
		request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				submitButton.disabled = !cartIsValid;
				showMessage('La réponse du serveur est invalide. Vérifiez vos commandes avant de réessayer.', 'error');
				return;
			}

			if (request.status >= 200 && request.status < 300 && response.success) {
				var cleared = window.AkanjoCartStorage.clear();
				var confirmationUrl = '/orders/' + encodeURIComponent(response.orderId) + '/confirmation';
				if (!cleared) {
					confirmationUrl += '?cart_clear_failed=1';
				}
				window.location.assign(confirmationUrl);
				return;
			}

			submitButton.disabled = !cartIsValid;
			if (response.errors) {
				showFieldErrors(response.errors);
			}
			showMessage(response.message || 'La commande n’a pas pu être enregistrée.', 'error');
			if (response.code === 'order_conflict') {
				validateCart(currentItems);
			}
		};
		request.onerror = function () {
			submitButton.disabled = !cartIsValid;
			showMessage('Impossible de joindre le serveur. Vérifiez votre connexion avant de réessayer.', 'error');
		};

		var data = new URLSearchParams();
		data.set('csrf_token', form.elements.csrf_token.value);
		data.set('checkout_token', form.elements.checkout_token.value);
		data.set('delivery_phone', phoneInput.value);
		data.set('delivery_address', addressInput.value);
		data.set('items', JSON.stringify(currentItems));
		request.send(data.toString());
	});

	loadCart();
}());
