const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const code = fs.readFileSync('assets/js/scroll-reveal.js', 'utf8');
function run(reduced, supported = true) {
  let callback, observed = [], removed = [], added = [];
  const make = (top, opts = {}) => ({
    parentElement: { closest: () => opts.nested || null },
    matches: selector => selector === 'section',
    closest: () => opts.hidden || null,
    querySelector: () => opts.interactive || null,
    getBoundingClientRect: () => ({ top }),
    classList: { add: name => added.push(name) }
  });
  const items = [make(100), make(900), make(900, {hidden: true}), make(900, {interactive: true}), make(900, {nested: true})];
  class Observer {
    constructor(cb) { callback = cb; }
    observe(item) { observed.push(item); }
    unobserve(item) { removed.push(item); }
  }
  const window = { innerHeight: 800, matchMedia: () => ({ matches: reduced }) };
  if (supported) window.IntersectionObserver = Observer;
  const document = { readyState: 'complete', querySelector: () => ({ querySelectorAll: () => items }) };
  vm.runInNewContext(code, { window, document, IntersectionObserver: Observer });
  return { items, observed, removed, added, callback };
}
let a = run(false);
assert.deepStrictEqual(a.observed, [a.items[1]], 'only below-fold, non-nested, visible, non-form section observed');
a.callback([{ isIntersecting: false, target: a.items[1] }]);
assert.strictEqual(a.added.length, 0);
a.callback([{ isIntersecting: true, target: a.items[1] }]);
assert.deepStrictEqual(a.added, ['lakecare-scroll-reveal']);
assert.deepStrictEqual(a.removed, [a.items[1]]);
assert.strictEqual(run(true).observed.length, 0, 'reduced motion disables animation');
assert.strictEqual(run(false, false).observed.length, 0, 'content stays visible without observer support');
console.log('Scroll reveal progressive enhancement tests passed.');
