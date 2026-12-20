/* Isolated carousel behavior checks; run with node tests/home_hero.js. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Style {
  constructor() { this.values = {}; this.priorities = {}; }
  setProperty(name, value, priority) { this.values[name] = value; this.priorities[name] = priority || ''; }
  getPropertyValue(name) { return this.values[name] || ''; }
  getPropertyPriority(name) { return this.priorities[name] || ''; }
}
function element() {
  return { style: new Style(), events: {}, attrs: {}, dataset: {},
    addEventListener(name, fn) { this.events[name] = fn; },
    setAttribute(name, value) { this.attrs[name] = value; },
    removeAttribute(name) { delete this.attrs[name]; },
    contains(item) { return item === this; } };
}
const slide = () => Object.assign(element(), { classList: { contains: name => name === 'swiper-slide' } });
const slides = [slide(), slide()];
const wrapper = Object.assign(element(), { children: slides });
const carousel = Object.assign(element(), { querySelector: () => wrapper });
const next = element(), prev = element();
const widget = Object.assign(element(), { querySelector(selector) {
  return ({ '.e-n-carousel': carousel, '.elementor-swiper-button-next': next, '.elementor-swiper-button-prev': prev })[selector];
} });
const document = { readyState: 'complete', hidden: false, events: {}, querySelector: () => widget,
  addEventListener(name, fn) { this.events[name] = fn; } };
let observer, running, ticks = 0;
const media = { matches: false, addEventListener(name, fn) { this[name] = fn; } };
const window = { matchMedia: () => media, clearInterval() { running = false; },
  setInterval(fn) { running = true; ticks++; this.tick = fn; return ticks; },
  setTimeout() {}, requestAnimationFrame(fn) { fn(); } };
class MutationObserver { constructor(fn) { observer = fn; } observe() {} }
window.MutationObserver = MutationObserver;
vm.runInNewContext(fs.readFileSync('assets/js/home-hero-single.js', 'utf8'), { document, window, MutationObserver });
assert.equal(wrapper.style.getPropertyValue('display'), 'grid');
assert.equal(slides[1].attrs['aria-hidden'], 'true');
assert.equal(running, true);
wrapper.style.setProperty('display', 'flex');
slides[0].style.setProperty('grid-area', 'auto');
observer();
assert.equal(wrapper.style.getPropertyValue('display'), 'grid');
assert.equal(slides[0].style.getPropertyValue('grid-area'), '1 / 1');
widget.events.focusin(); assert.equal(running, false);
widget.events.focusout({ relatedTarget: null }); assert.equal(running, true);
media.matches = true; media.change(); assert.equal(running, false);
assert.equal(slides[0].style.getPropertyValue('transition'), 'none');
next.events.click(); assert.equal(slides[0].attrs['aria-hidden'], 'true');
console.log('Home carousel behavior tests passed.');
