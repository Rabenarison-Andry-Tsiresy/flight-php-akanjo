(function () {
	'use strict';

	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.mobile-menu-toggle');
	if (!header || !toggle) {
		return;
	}

	toggle.addEventListener('click', function () {
		var isOpen = header.classList.toggle('menu-open');
		toggle.setAttribute('aria-expanded', String(isOpen));
		toggle.setAttribute('aria-label', isOpen ? 'Fermer le menu' : 'Ouvrir le menu');
	});

	header.querySelectorAll('.main-nav a, .header-actions a').forEach(function (link) {
		link.addEventListener('click', function () {
			header.classList.remove('menu-open');
			toggle.setAttribute('aria-expanded', 'false');
			toggle.setAttribute('aria-label', 'Ouvrir le menu');
		});
	});
})();
