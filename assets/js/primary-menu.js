(function () {
	'use strict';

	function init() {
		var header = document.querySelector('.lc-site-header');
		if (!header || header.dataset.menuReady === 'true') return;
		var toggle = header.querySelector('.lc-site-menu-toggle');
		var nav = header.querySelector('.lc-primary-navigation');
		if (!toggle || !nav) return;
		header.dataset.menuReady = 'true';
		header.querySelectorAll('.lc-nav-has-children.is-current-parent').forEach(function (item) {
			item.classList.add('is-open');
			var submenuToggle = item.querySelector('.lc-submenu-toggle');
			if (submenuToggle) submenuToggle.setAttribute('aria-expanded', 'true');
		});

		function setMenuOpen(open) {
			header.classList.toggle('is-menu-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
		}
		toggle.addEventListener('click', function () {
			setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
		});
		header.querySelectorAll('.lc-submenu-toggle').forEach(function (button) {
			button.addEventListener('click', function () {
				var parent = button.closest('.lc-nav-has-children');
				var expanded = button.getAttribute('aria-expanded') !== 'true';
				button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
				button.setAttribute('aria-label', expanded ? 'Hide submenu' : 'Show submenu');
				parent.classList.toggle('is-open', expanded);
			});
		});
		nav.addEventListener('click', function (event) {
			if (event.target.closest('a')) setMenuOpen(false);
		});
		document.addEventListener('click', function (event) {
			if (!header.contains(event.target)) setMenuOpen(false);
		});
		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape') return;
			var openMenu = header.classList.contains('is-menu-open');
			var openSubmenu = header.querySelector('.lc-nav-has-children.is-open .lc-submenu-toggle');
			if (!openMenu && !openSubmenu) return;
			setMenuOpen(false);
			header.querySelectorAll('.lc-submenu-toggle').forEach(function (button) {
				button.setAttribute('aria-expanded', 'false');
				button.setAttribute('aria-label', 'Show submenu');
			});
			header.querySelectorAll('.lc-nav-has-children').forEach(function (item) { item.classList.remove('is-open'); });
			if (openMenu && window.matchMedia('(max-width: 767px)').matches) toggle.focus();
			else if (openSubmenu) openSubmenu.focus();
		});
		window.addEventListener('resize', function () {
			if (window.matchMedia('(min-width: 768px)').matches) setMenuOpen(false);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
