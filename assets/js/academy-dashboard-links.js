(function () {
	'use strict';
	var root = document.getElementById('cfd-app');
	if (!root || !window.LakeCareDashboardLinks || !window.LakeCareDashboardLinks.catalogUrl) return;
	function updateLinks() {
		root.querySelectorAll('a.cfd-link, a.cfd-btn').forEach(function (link) {
			if (link.textContent.trim() === 'Browse courses') link.href = window.LakeCareDashboardLinks.catalogUrl;
		});
	}
	updateLinks();
	new MutationObserver(updateLinks).observe(root, { childList: true, subtree: true });
})();
