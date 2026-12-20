(function () {
	'use strict';

	function mountHomeHero() {
		var widget = document.querySelector('.elementor-251 .elementor-element-4a7c74d');
		if (!widget) return;
		if (widget.dataset.lakecareSingleHero === 'ready') {
			if (typeof widget.lakecareHeroRefresh === 'function') widget.lakecareHeroRefresh();
			return;
		}
		var carousel = widget.querySelector('.e-n-carousel');
		var wrapper = carousel && carousel.querySelector('.swiper-wrapper');
		var slides = wrapper ? Array.prototype.filter.call(wrapper.children, function (child) {
			return child.classList && child.classList.contains('swiper-slide');
		}) : [];
		if (!wrapper || !slides.length) return;

		widget.dataset.lakecareSingleHero = 'ready';
		var index = 0;
		var interval;
		var duration = 650;
		var hovering = false;
		var focused = false;
		var reducedMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

		function applyLayout() {
			carousel.style.setProperty('overflow', 'hidden', 'important');
			carousel.style.setProperty('width', '100%', 'important');
			wrapper.style.setProperty('display', 'grid', 'important');
			wrapper.style.setProperty('width', '100%', 'important');
			wrapper.style.setProperty('max-width', '100%', 'important');
			wrapper.style.setProperty('transform', 'none', 'important');

			slides.forEach(function (slide) {
				slide.style.setProperty('display', 'block', 'important');
				slide.style.setProperty('width', '100%', 'important');
				slide.style.setProperty('max-width', '100%', 'important');
				slide.style.setProperty('min-width', '0', 'important');
				slide.style.setProperty('flex', 'none', 'important');
				slide.style.setProperty('grid-area', '1 / 1', 'important');
				slide.style.setProperty('transition', reducedMotion && reducedMotion.matches ? 'none' : 'opacity ' + duration + 'ms ease', 'important');
				slide.style.setProperty('transform', 'none', 'important');
				slide.style.setProperty('animation', 'none', 'important');
				slide.style.setProperty('visibility', 'visible', 'important');
				slide.style.setProperty('opacity', '1', 'important');
			});
		}
		applyLayout();

		function showSlide(nextIndex, animate) {
			index = (nextIndex + slides.length) % slides.length;
			wrapper.style.setProperty('transform', 'none', 'important');
			slides.forEach(function (slide, slideIndex) {
				var active = slideIndex === index;
				slide.style.setProperty('opacity', active ? '1' : '0', 'important');
				slide.style.setProperty('visibility', 'visible', 'important');
				slide.style.setProperty('z-index', active ? '2' : '1', 'important');
				slide.style.setProperty('pointer-events', active ? 'auto' : 'none', 'important');
				if (active) {
					slide.removeAttribute('aria-hidden');
					slide.inert = false;
				} else {
					slide.setAttribute('aria-hidden', 'true');
					slide.inert = true;
				}
			});
		}

		widget.lakecareHeroRefresh = function () { showSlide(index, false); };
		function layoutWasOverridden() {
			return wrapper.style.getPropertyValue('transform') !== 'none' ||
				wrapper.style.getPropertyPriority('transform') !== 'important' ||
				wrapper.style.getPropertyValue('display') !== 'grid' ||
				wrapper.style.getPropertyPriority('display') !== 'important' ||
				slides.some(function (slide) {
					return slide.style.getPropertyValue('display') !== 'block' ||
						slide.style.getPropertyPriority('display') !== 'important' ||
						slide.style.getPropertyPriority('grid-area') !== 'important' ||
						slide.style.getPropertyPriority('width') !== 'important';
				});
		}
		if (window.MutationObserver) {
			var refreshQueued = false;
			var observer = new MutationObserver(function () {
				if (!layoutWasOverridden() || refreshQueued) return;
				refreshQueued = true;
				window.requestAnimationFrame(function () {
					refreshQueued = false;
					applyLayout();
					showSlide(index, false);
				});
			});
			observer.observe(wrapper, { attributes: true, attributeFilter: ['style'] });
			slides.forEach(function (slide) { observer.observe(slide, { attributes: true, attributeFilter: ['style'] }); });
		}

		function restart() {
			window.clearInterval(interval);
			if (slides.length < 2 || document.hidden || hovering || focused || (reducedMotion && reducedMotion.matches)) return;
			interval = window.setInterval(function () { showSlide(index + 1, true); }, 3000);
		}
		widget.addEventListener('mouseenter', function () { hovering = true; restart(); });
		widget.addEventListener('mouseleave', function () { hovering = false; restart(); });
		widget.addEventListener('focusin', function () { focused = true; restart(); });
		widget.addEventListener('focusout', function (event) { focused = widget.contains(event.relatedTarget); restart(); });
		document.addEventListener('visibilitychange', restart);
		if (reducedMotion && typeof reducedMotion.addEventListener === 'function') {
			reducedMotion.addEventListener('change', function () { applyLayout(); showSlide(index, false); restart(); });
		}

		showSlide(0, false);
		restart();
		/* Elementor/Swiper may initialize after the snapshot markup is ready; reassert our
		   one-slide track after their startup pass so they cannot restore multi-card widths. */
		[150, 600, 1500].forEach(function (delay) {
			window.setTimeout(function () { showSlide(index, false); }, delay);
		});
		var next = widget.querySelector('.elementor-swiper-button-next');
		var previous = widget.querySelector('.elementor-swiper-button-prev');
		if (next) next.addEventListener('click', function () { showSlide(index + 1, true); restart(); });
		if (previous) previous.addEventListener('click', function () { showSlide(index - 1, true); restart(); });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mountHomeHero, { once: true });
	} else {
		mountHomeHero();
	}
})();
