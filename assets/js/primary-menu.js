(function () {
	'use strict';

	function initPrimaryMenu() {
		var menuRegion = document.querySelector('.elementor-3359 .elementor-element-539276e');
		if (!menuRegion || menuRegion.dataset.lakecareMenuReady === 'true') return;
		var button = menuRegion.querySelector('.elementskit-menu-hamburger');
		var panel = menuRegion.querySelector('.elementskit-menu-container');
		if (!button || !panel) return;

		menuRegion.dataset.lakecareMenuReady = 'true';
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-label', 'Open navigation menu');

		function setOpen(open) {
			menuRegion.classList.toggle('lc-primary-menu-open', open);
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
			button.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
		}

		button.addEventListener('click', function (event) {
			event.preventDefault();
			setOpen(!menuRegion.classList.contains('lc-primary-menu-open'));
		});
		panel.addEventListener('click', function (event) {
			if (event.target.closest('a') && !event.target.closest('.menu-item-has-children > a')) setOpen(false);
		});
		document.addEventListener('click', function (event) {
			if (!menuRegion.contains(event.target)) setOpen(false);
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && menuRegion.classList.contains('lc-primary-menu-open')) {
				setOpen(false);
				button.focus();
			}
		});
		window.addEventListener('resize', function () {
			if (window.matchMedia('(min-width: 768px)').matches) setOpen(false);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPrimaryMenu);
	else initPrimaryMenu();
})();
