(function () {
	'use strict';
	// Update only service names in the plugin UI, never IDs, form values or customer text.
	function normalise(text) { return text.replace(/\s*&(?:amp;)?\s*/g, ' and '); }
	function start() {
		document.querySelectorAll('.ssb-app').forEach(function (root) {
			function update() {
				root.querySelectorAll('.ssb-svc').forEach(function (card) {
					var picker = card.querySelector('[data-id]');
					var serviceId = picker && picker.getAttribute('data-id');
					// Hide disputed public price labels until LakeCare confirms the approved service list.
					if (serviceId === 'clarity' || serviceId === 'spiritual-growth') {
						var unconfirmedPrice = card.querySelector('.ssb-tag');
						if (unconfirmedPrice) unconfirmedPrice.remove();
					}
				});
				root.querySelectorAll('.ssb-svc-main h3, .ssb-chosen strong').forEach(function (el) {
					var value = normalise(el.textContent);
					if (el.textContent !== value) el.textContent = value;
				});
				root.querySelectorAll('.ssb-facts div').forEach(function (row) {
					var term = row.querySelector('dt'), value = row.querySelector('dd');
					if (term && value && term.textContent.trim() === 'Session') {
						var name = normalise(value.textContent);
						if (value.textContent !== name) value.textContent = name;
					}
				});
				root.querySelectorAll('.ssb-svc [aria-label]').forEach(function (el) {
					var label = el.getAttribute('aria-label'), value = normalise(label);
					if (label !== value) el.setAttribute('aria-label', value);
				});
			}
			update();
			new MutationObserver(update).observe(root, { childList: true, subtree: true, characterData: true });
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
