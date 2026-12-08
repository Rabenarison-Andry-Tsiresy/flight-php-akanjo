(function () {
	const form = document.getElementById('catalog-filters');
	if (!form) {
		return;
	}

	const productList = document.getElementById('product-list');
	const summary = document.getElementById('catalog-summary');
	const emptyState = document.getElementById('catalog-empty');
	const errorState = document.getElementById('catalog-error');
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
		const card = element('article', 'product-card');
		const art = element('div', 'product-art');
		art.setAttribute('aria-hidden', 'true');
		card.appendChild(art);

		const body = element('div', 'product-card-body');
		body.appendChild(element('p', 'product-category', product.category_name));
		body.appendChild(element('h3', '', product.name));
		if (product.description) {
			body.appendChild(element('p', 'product-description', product.description));
		}
		const attributes = [product.size, product.color].filter(Boolean).join(' · ');
		body.appendChild(element('p', 'product-meta', attributes));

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
		const request = new XMLHttpRequest();
		request.open('GET', '/api/catalogue' + (query ? '?' + query : ''));
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.onload = function () {
			let response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				showError('La réponse du catalogue est illisible. Veuillez réessayer.');
				return;
			}
			if (request.status < 200 || request.status >= 300) {
				showError(response.error || 'Impossible de charger le catalogue.');
				return;
			}

			errorState.hidden = true;
			productList.replaceChildren();
			response.items.forEach(function (product) {
				productList.appendChild(productCard(product));
			});
			summary.textContent = response.total + ' article(s)';
			emptyState.hidden = response.items.length > 0;
		};
		request.onerror = function () {
			showError('Une erreur réseau empêche de charger le catalogue.');
		};
		request.send();
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		loadProducts();
	});

	form.querySelectorAll('select, input[type="number"]').forEach(function (field) {
		field.addEventListener('change', loadProducts);
	});

	form.elements.q.addEventListener('input', function () {
		window.clearTimeout(searchTimer);
		searchTimer = window.setTimeout(loadProducts, 250);
	});
})();
