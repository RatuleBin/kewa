'use strict';
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
let callback;
const browse = { textContent: 'Browse courses', href: '/' };
const website = { textContent: 'Website', href: '/' };
let links = [browse, website];
const root = { querySelectorAll: () => links };
class Observer { constructor(fn) { callback = fn; } observe(element, options) { assert.strictEqual(element, root); assert(options.subtree); } }
vm.runInNewContext(fs.readFileSync('assets/js/academy-dashboard-links.js', 'utf8'), {
  document: { getElementById: () => root },
  window: { LakeCareDashboardLinks: { catalogUrl: '/academy-courses/' } },
  MutationObserver: Observer
});
assert.strictEqual(browse.href, '/academy-courses/');
assert.strictEqual(website.href, '/');
const later = { textContent: 'Browse courses', href: '/' };
links = [website, later];
callback();
assert.strictEqual(later.href, '/academy-courses/');
console.log('Dashboard browse-link tests passed.');
