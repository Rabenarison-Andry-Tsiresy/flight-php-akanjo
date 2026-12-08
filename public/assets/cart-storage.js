(function (root) {
	'use strict';

	var key = 'akanjo_cart';

	function read() {
		var saved;
		try {
			saved = root.localStorage.getItem(key);
		} catch (error) {
			return { items: [], error: 'storage' };
		}
		if (saved === null) {
			return { items: [], error: null };
		}

		var parsed;
		try {
			parsed = JSON.parse(saved);
		} catch (error) {
			return { items: [], error: 'corrupt' };
		}
		if (!Array.isArray(parsed)) {
			return { items: [], error: 'invalid' };
		}

		var merged = Object.create(null);
		for (var i = 0; i < parsed.length; i += 1) {
			var line = parsed[i];
			if (!line || !Number.isSafeInteger(line.product_id) || line.product_id < 1
				|| !Number.isSafeInteger(line.quantity) || line.quantity < 1) {
				return { items: [], error: 'invalid' };
			}
			var quantity = (merged[line.product_id] || 0) + line.quantity;
			if (!Number.isSafeInteger(quantity)) {
				return { items: [], error: 'invalid' };
			}
			merged[line.product_id] = quantity;
		}

		return {
			items: Object.keys(merged).map(function (id) {
				return { product_id: Number(id), quantity: merged[id] };
			}),
			error: null,
		};
	}

	function save(items) {
		try {
			root.localStorage.setItem(key, JSON.stringify(items));
			return true;
		} catch (error) {
			return false;
		}
	}

	function clear() {
		try {
			root.localStorage.removeItem(key);
			return true;
		} catch (error) {
			return false;
		}
	}

	root.AkanjoCartStorage = {
		read: read,
		save: save,
		clear: clear,
	};
}(window));
