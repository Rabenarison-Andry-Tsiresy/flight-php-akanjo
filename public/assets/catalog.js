(function () {
	const form = document.getElementById('catalog-filters');
	if (!form) {
		return;
	}

	const productList = document.getElementById('product-list');
	const summary = document.getElementById('catalog-summary');
	const emptyState = document.getElementById('catalog-empty');
	const errorState = document.getElementById('catalog-error');
	const pagination = document.getElementById('catalog-pagination');
	const pageInput = document.getElementById('catalog-page');
	const pageLabel = document.getElementById('page-label');
	const previousPage = document.getElementById('previous-page');
	const nextPage = document.getElementById('next-page');
	let searchTimer;

	function element(tag, className, text) {
		const node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (text !== undefined) {
			node.textContent = text;
		}
		return node;
	}

	function productCard(product) {
		const canViewDetails = productList.dataset.canViewDetails === 'true';
		const card = element(canViewDetails ? 'a' : 'article', 'product-card');
		if (canViewDetails) {
			card.href = '/produits/' + encodeURIComponent(product.id);
		}
		const art = element('div', 'product-art');
		const placeholder = element('div', 'product-art-placeholder');
		placeholder.setAttribute('aria-hidden', 'true');
		placeholder.appendChild(element('span', '', 'AKANJO'));
		art.appendChild(placeholder);
		if (typeof product.image_path === 'string' && /^\/uploads\/products\/[a-f0-9]{32}\.(?:jpg|png|webp)$/.test(product.image_path)) {
			const image = element('img', 'product-image');
			image.src = product.image_path;
			image.alt = 'Photo de ' + product.name;
			image.loading = 'lazy';
			art.appendChild(image);
		}
		card.appendChild(art);

		const body = element('div', 'product-card-body');
		body.appendChild(element('p', 'product-category', product.category_name));
		body.appendChild(element('h3', '', product.name));
		if (product.description) {
			body.appendChild(element('p', 'product-description', product.description));
		}
		const attributes = [product.size, product.color].filter(Boolean).join(' · ');
		body.appendChild(element('p', 'product-meta', attributes));
		if (!canViewDetails) {
			body.appendChild(element('span', 'product-login-link', 'Connectez-vous pour voir les détails'));
		}

		const footer = element('div', 'product-card-footer');
		footer.appendChild(element('strong', '', new Intl.NumberFormat('fr-FR').format(Number(product.price)) + ' Ar'));
		footer.appendChild(element('span', '', product.stock + ' en stock'));
		body.appendChild(footer);
		card.appendChild(body);
		return card;
	}

	function showError(message) {
		errorState.textContent = message;
		errorState.hidden = false;
	}

	function loadProducts() {
		const query = new URLSearchParams(new FormData(form)).toString();
		const url = '/api/catalogue' + (query ? '?' + query : '');

		function sendRequest() {
			window.AkanjoNetwork.clearRetry(errorState);
			errorState.hidden = true;
			if (!window.AkanjoNetwork.isOnline()) {
				showError('Vous êtes hors ligne. Vos filtres sont conservés; reconnectez-vous pour réessayer.');
				window.AkanjoNetwork.showRetry(errorState, sendRequest);
				return;
			}

			const request = new XMLHttpRequest();
			request.open('GET', url);
			request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
			request.timeout = 15000;
			request.onload = function () {
				let response;
				try {
					response = JSON.parse(request.responseText);
				} catch (error) {
					showError('La réponse du catalogue est illisible. Vos filtres sont conservés; réessayez.');
					window.AkanjoNetwork.showRetry(errorState, sendRequest);
					return;
				}
				if (request.status < 200 || request.status >= 300) {
					showError(response.error || 'Impossible de charger le catalogue.');
					if (request.status >= 500) {
						window.AkanjoNetwork.showRetry(errorState, sendRequest);
					}
					return;
				}

				window.AkanjoNetwork.clearRetry(errorState);
				errorState.hidden = true;
				productList.replaceChildren();
				response.items.forEach(function (product) {
					productList.appendChild(productCard(product));
				});
				summary.textContent = response.total + ' article(s)';
				emptyState.hidden = response.total > 0;
				pageInput.value = response.page;
				pageLabel.textContent = 'Page ' + response.page + ' sur ' + response.pages;
				previousPage.dataset.page = Math.max(1, response.page - 1);
				previousPage.disabled = response.page <= 1;
				nextPage.dataset.page = Math.min(response.pages, response.page + 1);
				nextPage.disabled = response.page >= response.pages;
				pagination.hidden = response.pages <= 1;
			};
			request.onerror = function () {
				showError('Une erreur réseau empêche de charger le catalogue. Vos filtres sont conservés; réessayez.');
				window.AkanjoNetwork.showRetry(errorState, sendRequest);
			};
			request.ontimeout = function () {
				showError('Le catalogue met trop de temps à répondre. Vos filtres sont conservés; réessayez.');
				window.AkanjoNetwork.showRetry(errorState, sendRequest);
			};
			request.send();
		}

		sendRequest();
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		pageInput.value = 1;
		loadProducts();
	});

	form.querySelectorAll('select, input[type="number"]').forEach(function (field) {
		field.addEventListener('change', function () {
			pageInput.value = 1;
			loadProducts();
		});
	});

	form.elements.q.addEventListener('input', function () {
		window.clearTimeout(searchTimer);
		pageInput.value = 1;
		searchTimer = window.setTimeout(loadProducts, 250);
	});

	[previousPage, nextPage].forEach(function (button) {
		button.addEventListener('click', function () {
			pageInput.value = button.dataset.page;
			loadProducts();
		});
	});
})();
