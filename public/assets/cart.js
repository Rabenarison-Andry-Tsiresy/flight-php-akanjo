(function () {
	'use strict';

	var form = document.getElementById('add-product-form');
	if (!form) {
		return;
	}

	var productSelect = document.getElementById('cart-product');
	var quantityInput = document.getElementById('cart-quantity');
	var productInfo = document.getElementById('cart-product-info');
	var message = document.getElementById('cart-message');
	var cartItems = document.getElementById('cart-items');
	var emptyMessage = document.getElementById('cart-empty');
	var cartTotal = document.getElementById('cart-total');
	var cartCount = document.getElementById('cart-count');
	var submitButton = form.querySelector('button[type="submit"]');
	var currentItems = [];

	function showMessage(text, type) {
		message.textContent = text;
		message.className = 'message ' + type;
		message.hidden = false;
	}

	function hideMessage() {
		message.textContent = '';
		message.hidden = true;
	}

	function formatPrice(value) {
		return Number(value).toLocaleString('fr-FR') + ' Ar';
	}

	function loadCart() {
		var saved = window.AkanjoCartStorage.read();
		var sessionItems;
		try {
			sessionItems = JSON.parse(form.dataset.sessionItems || '[]');
		} catch (error) {
			showMessage('Les articles en attente dans votre session sont illisibles.', 'error');
			return saved.items;
		}
		if (!Array.isArray(sessionItems) || sessionItems.some(function (item) {
			return !item || !Number.isSafeInteger(item.product_id) || item.product_id < 1
				|| !Number.isSafeInteger(item.quantity) || item.quantity < 1;
		})) {
			showMessage('Les articles en attente dans votre session sont invalides.', 'error');
			return saved.items;
		}

		if (saved.error === 'storage') {
			showMessage('Le stockage local est inaccessible; votre panier ne pourra pas être conservé après fermeture.', 'error');
		} else if (saved.error === 'corrupt') {
			showMessage('Le panier enregistré est illisible. Ajoutez un article pour le remplacer.', 'error');
		} else if (saved.error === 'invalid') {
			showMessage('Le panier enregistré est invalide. Ajoutez un article pour le remplacer.', 'error');
		}

		var merged = Object.create(null);
		var hasOverflow = false;
		saved.items.concat(sessionItems).forEach(function (item) {
			var quantity = (merged[item.product_id] || 0) + item.quantity;
			if (!Number.isSafeInteger(quantity)) {
				hasOverflow = true;
				return;
			}
			merged[item.product_id] = quantity;
		});
		if (hasOverflow) {
			showMessage('La quantité cumulée de certains articles est trop élevée.', 'error');
			return saved.items;
		}
		return Object.keys(merged).map(function (productId) {
			return { product_id: Number(productId), quantity: merged[productId] };
		});
	}

	function saveCart(items) {
		if (!window.AkanjoCartStorage.save(items)) {
			showMessage('Le panier est affiché, mais le navigateur n’a pas pu le conserver après fermeture.', 'error');
			return false;
		}
		return true;
	}

	function setBusy(busy) {
		submitButton.disabled = busy || productSelect.disabled;
		var controls = cartItems.querySelectorAll('button, input');
		for (var i = 0; i < controls.length; i += 1) {
			controls[i].disabled = busy;
		}
	}

	function renderCart(items, total) {
		cartItems.replaceChildren();
		emptyMessage.hidden = items.length > 0;
		cartCount.textContent = String(items.length);
		cartTotal.textContent = formatPrice(total);

		items.forEach(function (item) {
			var article = document.createElement('article');
			article.className = 'cart-item';

			var heading = document.createElement('h2');
			var details = document.createElement('p');
			var product = item.product;
			if (product) {
				heading.textContent = product.name;
				var variant = [product.size, product.color].filter(Boolean).join(' · ');
				details.textContent = (variant ? 'Taille / couleur : ' + variant : 'Taille et couleur non spécifiées')
					+ ' · ' + product.stock + ' disponible(s) en stock';
			} else {
				heading.textContent = 'Produit indisponible';
				details.textContent = 'Référence #' + item.product_id;
			}
			article.appendChild(heading);
			article.appendChild(details);

			if (item.issue) {
				var issue = document.createElement('p');
				issue.className = 'cart-item-error';
				issue.textContent = item.issue;
				article.appendChild(issue);
			} else {
				var price = document.createElement('p');
				price.className = 'cart-item-price';
				price.textContent = formatPrice(product.price) + ' l’unité';
				article.appendChild(price);
			}

			var controls = document.createElement('div');
			controls.className = 'cart-item-controls';
			var quantityLabel = document.createElement('label');
			var inputId = 'cart-line-' + item.product_id;
			quantityLabel.htmlFor = inputId;
			quantityLabel.textContent = 'Quantité';
			var input = document.createElement('input');
			input.id = inputId;
			input.type = 'number';
			input.min = '1';
			input.value = String(item.quantity);
			if (product && product.stock > 0) {
				input.max = String(product.stock);
			}
			input.setAttribute('aria-label', 'Quantité de ' + (product ? product.name : 'ce produit'));
			input.addEventListener('change', function () {
				var quantity = Number(input.value);
				if (!Number.isSafeInteger(quantity) || quantity < 1) {
					showMessage('La quantité doit être un nombre entier supérieur à zéro.', 'error');
					return;
				}
				updateQuantity(item.product_id, quantity);
			});

			var subtotal = document.createElement('strong');
			subtotal.className = 'cart-item-subtotal';
			subtotal.textContent = item.available ? formatPrice(item.subtotal) : 'Sous-total indisponible';

			var remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'button-link secondary cart-remove';
			remove.textContent = 'Retirer';
			remove.setAttribute('aria-label', 'Retirer ' + (product ? product.name : 'ce produit') + ' du panier');
			remove.addEventListener('click', function () {
				removeProduct(item.product_id);
			});

			controls.appendChild(quantityLabel);
			controls.appendChild(input);
			controls.appendChild(subtotal);
			controls.appendChild(remove);
			article.appendChild(controls);
			cartItems.appendChild(article);
		});
	}

	function validateCart(items, successMessage) {
		var retryItems = items.map(function (item) {
			return { product_id: item.product_id, quantity: item.quantity };
		});
		var data = new URLSearchParams();
		data.set('csrf_token', form.elements.csrf_token.value);
		data.set('items', JSON.stringify(retryItems));

		function handleNetworkFailure(text) {
			setBusy(false);
			var saved = saveCart(retryItems);
			showMessage(text + (saved ? '' : ' Le panier reste affiché, mais le navigateur n’a pas pu le conserver.'), 'error');
			window.AkanjoNetwork.showRetry(message, sendValidation);
		}

		function sendValidation() {
			hideMessage();
			window.AkanjoNetwork.clearRetry(message);
			if (!window.AkanjoNetwork.isOnline()) {
				handleNetworkFailure('Vous êtes hors ligne. Les articles saisis sont conservés; reconnectez-vous pour réessayer.');
				return;
			}
			setBusy(true);

			var request = new XMLHttpRequest();
			request.open('POST', form.action, true);
			request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
			request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			request.timeout = 20000;
			request.onload = function () {
				setBusy(false);
				var response;
				try {
					response = JSON.parse(request.responseText);
				} catch (error) {
					showMessage('La réponse du serveur est invalide. Vos articles sont conservés; vérifiez votre connexion puis réessayez.', 'error');
					window.AkanjoNetwork.showRetry(message, sendValidation);
					return;
				}

				if (request.status < 200 || request.status >= 300 || !response.success) {
					showMessage(response.message || 'Impossible de vérifier le panier. Veuillez réessayer.', 'error');
					if (request.status >= 500) {
						window.AkanjoNetwork.showRetry(message, sendValidation);
					}
					return;
				}

				window.AkanjoNetwork.clearRetry(message);
				currentItems = retryItems;
				renderCart(response.items, response.total);
				var saved = saveCart(retryItems);
				if (response.hasIssues) {
					var issues = response.items.filter(function (item) { return item.issue; })
						.map(function (item) { return item.issue; });
					if (!saved) {
						issues.push('Le navigateur n’a pas pu conserver ces modifications.');
					}
					showMessage(issues.join(' '), 'error');
					return;
				}

				if (saved && successMessage) {
					showMessage(successMessage, 'success');
				}
			};
			request.onerror = function () {
				handleNetworkFailure('Impossible de joindre le serveur. Vos articles sont conservés; vérifiez votre connexion puis réessayez.');
			};
			request.ontimeout = function () {
				handleNetworkFailure('La vérification prend trop de temps. Vos articles sont conservés; vous pouvez réessayer.');
			};
			request.send(data.toString());
		}

		sendValidation();
	}

	function updateQuantity(productId, quantity) {
		var nextItems = currentItems.map(function (item) {
			return item.product_id === productId
				? { product_id: productId, quantity: quantity }
				: item;
		});
		validateCart(nextItems, 'La quantité a été mise à jour.');
	}

	function removeProduct(productId) {
		var nextItems = currentItems.filter(function (item) {
			return item.product_id !== productId;
		});
		if (nextItems.length === 0) {
			validateCart([], 'Le produit a été retiré du panier.');
			return;
		}
		validateCart(nextItems, 'Le produit a été retiré du panier.');
	}

	function updateProductInfo() {
		var option = productSelect.options[productSelect.selectedIndex];
		if (!option || !option.value) {
			productInfo.textContent = '';
			quantityInput.removeAttribute('max');
			return;
		}
		var stock = Number(option.dataset.stock);
		quantityInput.max = String(stock);
		productInfo.textContent = stock + ' disponible(s) en stock.';
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		var productId = Number(productSelect.value);
		var quantity = Number(quantityInput.value);
		if (!Number.isSafeInteger(productId) || productId < 1
			|| !Number.isSafeInteger(quantity) || quantity < 1) {
			showMessage('Choisissez un produit et une quantité entière supérieure à zéro.', 'error');
			return;
		}

		var nextItems = currentItems.map(function (item) {
			return { product_id: item.product_id, quantity: item.quantity };
		});
		var existing = nextItems.find(function (item) { return item.product_id === productId; });
		if (existing) {
			var combinedQuantity = existing.quantity + quantity;
			if (!Number.isSafeInteger(combinedQuantity)) {
				showMessage('La quantité demandée est trop élevée.', 'error');
				return;
			}
			existing.quantity = combinedQuantity;
		} else {
			nextItems.push({ product_id: productId, quantity: quantity });
		}
		validateCart(nextItems, 'Le produit a été ajouté au panier.');
	});

	productSelect.addEventListener('change', updateProductInfo);
	updateProductInfo();
	renderCart([], 0);
	currentItems = loadCart();
	if (currentItems.length > 0) {
		validateCart(currentItems, '');
	}
}());
