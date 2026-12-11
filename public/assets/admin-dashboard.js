(function () {
	'use strict';

	var data = null;
	var numberFormat = new Intl.NumberFormat('fr-FR');
	var statusLabels = {
		en_attente: 'En attente',
		payee: 'Payée',
		livree: 'Livrée',
		annulee: 'Annulée'
	};
	var statusColors = {
		en_attente: '#b7791f',
		payee: '#476a53',
		livree: '#728d78',
		annulee: '#a44a3f'
	};

	function query(selector) {
		return document.querySelector(selector);
	}

	function makeElement(tag, className, text) {
		var element = document.createElement(tag);
		if (className) {
			element.className = className;
		}
		if (text !== undefined) {
			element.textContent = text;
		}
		return element;
	}

	function clear(element) {
		while (element.firstChild) {
			element.removeChild(element.firstChild);
		}
	}

	function formatNumber(value) {
		return numberFormat.format(Number(value) || 0);
	}

	function formatDate(value) {
		var dateValue = String(value);
		var date = new Date(dateValue.indexOf('Z') === -1 ? dateValue.replace(' ', 'T') + 'Z' : dateValue);
		if (Number.isNaN(date.getTime())) {
			return value;
		}
		return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: 'short' }).format(date);
	}

	function setEmptyList(element, message) {
		clear(element);
		element.appendChild(makeElement('li', 'admin-empty', message));
	}

	function setStats(stats) {
		Object.keys(stats).forEach(function (key) {
			var element = query('[data-stat="' + key + '"]');
			if (element) {
				element.textContent = key === 'revenue_total'
					? formatNumber(stats[key]) + ' Ar'
					: formatNumber(stats[key]);
			}
		});
	}

	function renderRevenue(period) {
		var chart = query('[data-revenue-chart]');
		var rows = data.revenue_by_day.slice(-period);
		var total = rows.reduce(function (sum, row) { return sum + Number(row.revenue); }, 0);
		var summary = query('[data-revenue-total]');
		clear(chart);
		summary.textContent = 'Total de la période : ' + formatNumber(total) + ' Ar';

		if (total === 0) {
			chart.appendChild(makeElement('p', 'admin-empty', 'Aucun chiffre d’affaires sur cette période.'));
			return;
		}

		var namespace = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(namespace, 'svg');
		svg.setAttribute('viewBox', '0 0 760 250');
		svg.setAttribute('role', 'img');
		svg.setAttribute('aria-label', 'Chiffre d’affaires journalier sur ' + period + ' jours');
		var max = Math.max.apply(null, rows.map(function (row) { return Number(row.revenue); }));
		var points = rows.map(function (row, index) {
			var x = 64 + (index * 670 / Math.max(1, rows.length - 1));
			var y = 204 - (Number(row.revenue) / max * 166);
			return { x: x, y: y, row: row };
		});

		[0, 1, 2, 3].forEach(function (index) {
			var y = 38 + index * 55;
			var line = document.createElementNS(namespace, 'line');
			line.setAttribute('x1', '64');
			line.setAttribute('x2', '734');
			line.setAttribute('y1', String(y));
			line.setAttribute('y2', String(y));
			line.setAttribute('class', 'admin-chart-gridline');
			svg.appendChild(line);

			var value = document.createElementNS(namespace, 'text');
			value.setAttribute('x', '2');
			value.setAttribute('y', String(y + 3));
			value.setAttribute('class', 'admin-chart-label');
			value.textContent = formatNumber(max * (1 - index / 3));
			svg.appendChild(value);
		});

		var path = document.createElementNS(namespace, 'polyline');
		path.setAttribute('points', points.map(function (point) {
			return point.x + ',' + point.y;
		}).join(' '));
		path.setAttribute('class', 'admin-revenue-line');
		svg.appendChild(path);

		points.forEach(function (point, index) {
			var circle = document.createElementNS(namespace, 'circle');
			circle.setAttribute('cx', String(point.x));
			circle.setAttribute('cy', String(point.y));
			circle.setAttribute('r', period === 7 ? '4' : '2.5');
			circle.setAttribute('class', 'admin-revenue-point');
			var title = document.createElementNS(namespace, 'title');
			title.textContent = formatDate(point.row.day) + ' : ' + formatNumber(point.row.revenue) + ' Ar';
			circle.appendChild(title);
			svg.appendChild(circle);
			if (index === 0 || index === points.length - 1 || index === Math.floor(points.length / 2)) {
				var label = document.createElementNS(namespace, 'text');
				label.setAttribute('x', String(point.x));
				label.setAttribute('y', '238');
				label.setAttribute('text-anchor', index === 0 ? 'start' : index === points.length - 1 ? 'end' : 'middle');
				label.setAttribute('class', 'admin-chart-label');
				label.textContent = formatDate(point.row.day);
				svg.appendChild(label);
			}
		});

		chart.appendChild(svg);
	}

	function renderOrders(rows) {
		var chart = query('[data-orders-chart]');
		var totals = {};
		var max = 1;
		rows.forEach(function (row) {
			totals[row.status] = Number(row.total);
			max = Math.max(max, Number(row.total));
		});
		clear(chart);
		['en_attente', 'payee', 'livree', 'annulee'].forEach(function (status) {
			var row = makeElement('div', 'admin-bar-row');
			var label = makeElement('span', 'admin-bar-label', statusLabels[status]);
			var track = makeElement('span', 'admin-bar-track');
			var fill = makeElement('span', 'admin-bar-fill');
			var total = totals[status] || 0;
			fill.style.width = (total / max * 100) + '%';
			fill.style.backgroundColor = statusColors[status];
			track.appendChild(fill);
			row.appendChild(label);
			row.appendChild(track);
			row.appendChild(makeElement('strong', 'admin-bar-total', formatNumber(total)));
			chart.appendChild(row);
		});
	}

	function renderCategories(rows) {
		var chart = query('[data-category-chart]');
		clear(chart);
		if (!rows.length) {
			chart.appendChild(makeElement('p', 'admin-empty', 'Aucune catégorie enregistrée.'));
			return;
		}
		var max = Math.max.apply(null, rows.map(function (row) { return Number(row.total); }).concat([1]));
		rows.forEach(function (category) {
			var row = makeElement('div', 'admin-category-row');
			var label = makeElement('span', 'admin-category-label', category.name);
			var track = makeElement('span', 'admin-bar-track');
			var fill = makeElement('span', 'admin-bar-fill');
			fill.style.width = (Number(category.total) / max * 100) + '%';
			track.appendChild(fill);
			row.appendChild(label);
			row.appendChild(track);
			row.appendChild(makeElement('strong', 'admin-bar-total', formatNumber(category.total)));
			chart.appendChild(row);
		});
	}

	function renderTopProducts(rows) {
		var body = query('[data-top-products]');
		clear(body);
		if (!rows.length) {
			var emptyRow = makeElement('tr');
			var cell = makeElement('td', 'admin-empty', 'Aucune vente confirmée.');
			cell.colSpan = 2;
			emptyRow.appendChild(cell);
			body.appendChild(emptyRow);
			return;
		}
		rows.forEach(function (product) {
			var row = makeElement('tr');
			var nameCell = makeElement('td');
			var link = makeElement('a', '', product.name);
			link.href = '/gestion/produits?product=' + encodeURIComponent(product.id);
			nameCell.appendChild(link);
			row.appendChild(nameCell);
			row.appendChild(makeElement('td', '', formatNumber(product.quantity_sold)));
			body.appendChild(row);
		});
	}

	function renderRecentOrders(rows) {
		var body = query('[data-recent-orders]');
		clear(body);
		if (!rows.length) {
			var emptyRow = makeElement('tr');
			var cell = makeElement('td', 'admin-empty', 'Aucune commande enregistrée.');
			cell.colSpan = 3;
			emptyRow.appendChild(cell);
			body.appendChild(emptyRow);
			return;
		}
		rows.forEach(function (order) {
			var row = makeElement('tr');
			var orderCell = makeElement('td');
			var link = makeElement('a', '', '#' + order.id);
			link.href = '/admin/commandes/' + encodeURIComponent(order.id);
			orderCell.appendChild(link);
			row.appendChild(orderCell);
			row.appendChild(makeElement('td', '', order.customer_name));
			row.appendChild(makeElement('td', '', statusLabels[order.status] || order.status));
			body.appendChild(row);
		});
	}

	function renderActivity(selector, rows, emptyMessage, renderItem) {
		var list = query(selector);
		clear(list);
		if (!rows.length) {
			list.appendChild(makeElement('li', 'admin-empty', emptyMessage));
			return;
		}
		rows.forEach(function (item) {
			list.appendChild(renderItem(item));
		});
	}

	function renderAlerts(alerts) {
		query('[data-notification-count]').textContent = formatNumber(
			Number(alerts.low_stock_count) + Number(alerts.overdue_orders_count)
		);
		var stockText = query('[data-alert-stock-text]');
		stockText.textContent = alerts.low_stock_count
			? formatNumber(alerts.low_stock_count) + ' produit(s) avec 5 unités ou moins.'
			: 'Aucun produit au seuil de stock bas.';
		renderActivity('[data-alert-stock-list]', alerts.low_stock_products, 'Aucun produit à signaler.', function (product) {
			var item = makeElement('li');
			var link = makeElement('a', '', product.name + ' · ' + formatNumber(product.stock) + ' en stock');
			link.href = '/gestion/produits?product=' + encodeURIComponent(product.id);
			item.appendChild(link);
			return item;
		});

		query('[data-alert-out-text]').textContent = alerts.out_of_stock_count
			? formatNumber(alerts.out_of_stock_count) + ' produit(s) actif(s) sans stock.'
			: 'Aucun produit actif en rupture.';
		query('[data-alert-out]').classList.toggle('is-clear', Number(alerts.out_of_stock_count) === 0);

		query('[data-alert-orders-text]').textContent = alerts.overdue_orders_count
			? formatNumber(alerts.overdue_orders_count) + ' commande(s) en attente depuis plus de 48 heures.'
			: 'Aucune commande en attente depuis plus de 48 heures.';
		renderActivity('[data-alert-orders-list]', alerts.overdue_orders, 'Aucune commande en retard.', function (order) {
			var item = makeElement('li');
			var link = makeElement('a', '', '#' + order.id + ' · ' + order.customer_name);
			link.href = '/admin/commandes/' + encodeURIComponent(order.id);
			item.appendChild(link);
			return item;
		});
		query('[data-alert-orders]').classList.toggle('is-clear', Number(alerts.overdue_orders_count) === 0);
	}

	function render(dataSet) {
		data = dataSet;
		setStats(data.stats);
		renderAlerts(data.alerts);
		renderOrders(data.orders_by_status);
		renderCategories(data.products_by_category);
		renderTopProducts(data.top_products);
		renderRecentOrders(data.recent.orders);
		renderActivity('[data-recent-customers]', data.recent.customers, 'Aucun nouveau client.', function (customer) {
			var item = makeElement('li');
			var link = makeElement('a', '', customer.name);
			link.href = '/admin/clients/' + encodeURIComponent(customer.id);
			item.appendChild(link);
			item.appendChild(makeElement('span', '', formatDate(customer.created_at)));
			return item;
		});
		renderActivity('[data-recent-products]', data.recent.products, 'Aucun nouveau produit.', function (product) {
			var item = makeElement('li');
			var link = makeElement('a', '', product.name);
			link.href = '/gestion/produits?product=' + encodeURIComponent(product.id);
			item.appendChild(link);
			item.appendChild(makeElement('span', '', formatDate(product.created_at)));
			return item;
		});
		renderActivity('[data-recent-audit]', data.recent.audit, 'Aucune action sensible enregistrée.', function (entry) {
			var item = makeElement('li');
			var link = makeElement('a', '', entry.action.replace(/_/g, ' ') + ' · ' + (entry.actor_name || 'Système'));
			link.href = '/admin/journal';
			item.appendChild(link);
			item.appendChild(makeElement('span', '', formatDate(entry.created_at)));
			return item;
		});
		query('[data-dashboard-loading]').hidden = true;
		query('[data-dashboard-error]').hidden = true;
		query('[data-dashboard-content]').hidden = false;
		renderRevenue(30);
	}

	function loadDashboard() {
		var loading = query('[data-dashboard-loading]');
		var errorPanel = query('[data-dashboard-error]');
		var content = query('[data-dashboard-content]');
		loading.hidden = false;
		errorPanel.hidden = true;
		content.hidden = true;

		var request = new XMLHttpRequest();
		request.open('GET', '/api/admin/dashboard', true);
		request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		request.timeout = 20000;
		request.onload = function () {
			var response;
			try {
				response = JSON.parse(request.responseText);
			} catch (error) {
				loading.hidden = true;
				errorPanel.hidden = false;
				return;
			}
			if (request.status < 200 || request.status >= 300 || !response.success || !response.data) {
				loading.hidden = true;
				errorPanel.hidden = false;
				return;
			}
			render(response.data);
		};
		request.onerror = function () {
			loading.hidden = true;
			errorPanel.hidden = false;
		};
		request.ontimeout = function () {
			loading.hidden = true;
			errorPanel.hidden = false;
		};
		request.send();
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-period]'), function (button) {
		button.addEventListener('click', function () {
			if (!data) {
				return;
			}
			Array.prototype.forEach.call(document.querySelectorAll('[data-period]'), function (periodButton) {
				periodButton.setAttribute('aria-pressed', periodButton === button ? 'true' : 'false');
			});
			renderRevenue(Number(button.dataset.period));
		});
	});

	query('[data-dashboard-retry]').addEventListener('click', loadDashboard);
	loadDashboard();
}());
