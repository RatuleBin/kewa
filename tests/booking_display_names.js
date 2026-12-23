'use strict';
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
let observer;
const heading = { textContent: 'Faith & Spiritual Care' };
const chosen = { textContent: 'Growth &amp; Next Steps' };
const row = { querySelector: tag => tag === 'dt' ? {textContent: 'Session'} : row.value, value: {textContent: 'Faith & Spiritual Care'} };
const button = {label: 'Choose a time for Faith & Spiritual Care', getAttribute() { return this.label; }, setAttribute(key, value) { this.label = value; }};
const priceTag = { removed: false, remove() { this.removed = true; } };
const disputedCard = { querySelector(selector) { return selector === '[data-id]' ? { getAttribute() { return 'clarity'; } } : priceTag; } };
const root = {querySelectorAll(selector) {
  if (selector === '.ssb-svc') return [disputedCard];
  if (selector === '.ssb-svc-main h3, .ssb-chosen strong') return [heading, chosen];
  if (selector === '.ssb-facts div') return [row];
  if (selector === '.ssb-svc [aria-label]') return [button];
  return [];
}};
vm.runInNewContext(fs.readFileSync('assets/js/booking-display-names.js', 'utf8'), {
 document: {readyState: 'complete', querySelectorAll: () => [root]},
 MutationObserver: class { constructor(cb) {observer = cb;} observe() {} }
});
assert.equal(heading.textContent, 'Faith and Spiritual Care');
assert.equal(chosen.textContent, 'Growth and Next Steps');
assert.equal(row.value.textContent, 'Faith and Spiritual Care');
assert.equal(button.label, 'Choose a time for Faith and Spiritual Care');
assert.equal(priceTag.removed, true, 'unconfirmed service price is not displayed publicly');
heading.textContent = 'A & B'; observer();
assert.equal(heading.textContent, 'A and B');
console.log('Booking service display name tests passed.');
