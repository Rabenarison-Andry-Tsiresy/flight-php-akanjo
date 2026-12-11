(function () {
	'use strict';

	function showPlaceholder(image) {
		image.hidden = true;
		var placeholder = image.parentElement && image.parentElement.querySelector('.product-art-placeholder');
		if (placeholder) {
			placeholder.hidden = false;
		}
	}

	document.addEventListener('error', function (event) {
		var image = event.target;
		if (!(image instanceof HTMLImageElement) || !image.matches('.product-image, .detail-image, .product-image-preview-image')) {
			return;
		}

		showPlaceholder(image);
	}, true);

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.product-image, .detail-image, .product-image-preview-image').forEach(function (image) {
			if (image.complete && image.naturalWidth === 0) {
				showPlaceholder(image);
			}
		});
	});
}());
