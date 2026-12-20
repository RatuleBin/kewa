/* Enhance content as it enters the viewport; content never depends on JavaScript to be visible. */
(function () {
  'use strict';
  if (!('IntersectionObserver' in window) || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function start() {
    var main = document.querySelector('main#content');
    if (!main) return;
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('lakecare-scroll-reveal');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0 });
    main.querySelectorAll('section, .e-con.e-parent').forEach(function (element) {
      // Avoid nested animations, hidden legacy content, interactive forms and initially visible content.
      if ((element.matches('section') && element.parentElement.closest('section')) ||
          (element.matches('.e-con.e-parent') && (element.parentElement.closest('section, .e-con.e-parent') || element.querySelector('section'))) ||
          element.closest('[hidden], .elementor-hidden-desktop.elementor-hidden-tablet.elementor-hidden-mobile') ||
          element.querySelector('form, [role="dialog"], .ssb-app, #cfd-app') ||
          element.getBoundingClientRect().top < window.innerHeight) return;
      observer.observe(element);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
  else start();
}());
