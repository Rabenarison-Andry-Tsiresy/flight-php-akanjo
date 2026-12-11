'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class MockElement {
	constructor() {
		this.hidden = true;
		this.disabled = false;
		this.dataset = {};
		this.listeners = {};
		this.textContent = '';
		this.children = [];
		this.parentNode = this;
		this.nextElementSibling = null;
	}

	addEventListener(name, callback) {
		this.listeners[name] = callback;
	}

	insertAdjacentElement(position, element) {
		assert.equal(position, 'afterend');
		this.nextElementSibling = element;
		element.parentNode = this.parentNode;
		this.children.push(element);
	}

	click() {
		this.listeners.click();
	}
}

const banner = new MockElement();
const retryButtons = [];
const document = {
	getElementById(id) {
		return id === 'connection-status' ? banner : null;
	},
	createElement(tag) {
		assert.equal(tag, 'button');
		const element = new MockElement();
		retryButtons.push(element);
		return element;
	},
	querySelectorAll(selector) {
		assert.equal(selector, '[data-network-retry]');
		return retryButtons;
	},
};
const listeners = {};
const window = {
	addEventListener(name, callback) {
		listeners[name] = callback;
	},
	clearTimeout() {},
	setTimeout() {
		return 1;
	},
};
const navigator = { onLine: false };
const context = { document, navigator, window };
const source = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'network-status.js'), 'utf8');

vm.runInNewContext(source, context);
assert.equal(window.AkanjoNetwork.isOnline(), false);
assert.equal(banner.hidden, false);
assert.match(banner.textContent, /hors ligne/);

const message = new MockElement();
let attempts = 0;
window.AkanjoNetwork.showRetry(message, function () {
	attempts += 1;
});
const retryButton = message._networkRetryButton;
assert.ok(retryButton);
assert.equal(retryButton.hidden, false);
assert.equal(retryButton.disabled, true);

navigator.onLine = true;
listeners.online();
assert.equal(window.AkanjoNetwork.isOnline(), true);
assert.equal(retryButton.disabled, false);
assert.equal(banner.dataset.state, 'online');
retryButton.click();
retryButton.click();
assert.equal(attempts, 1);
assert.equal(retryButton.hidden, true);

navigator.onLine = false;
listeners.offline();
assert.equal(retryButton.disabled, true);
assert.equal(banner.dataset.state, 'offline');

console.log('Network status tests passed.');
