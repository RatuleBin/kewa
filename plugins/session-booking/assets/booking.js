(function () {
	'use strict';
	var C = window.SSBData;
	if (!C) { return; }

	var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
	var DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
	var DOW = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function dur(m) {
		if (m < 60) { return m + ' minutes'; }
		var h = m / 60;
		return (h % 1 ? h.toFixed(1) : h) + (h === 1 ? ' hour' : ' hours');
	}
	function nice(key) {
		var p = key.split('-');
		var d = new Date(+p[0], +p[1] - 1, +p[2]);
		return DAYS[d.getDay()] + ', ' + MONTHS[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear();
	}
	function send(action, fd) {
		fd.append('action', action);
		fd.append('nonce', C.nonce);
		return fetch(C.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	var ARROW = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M12 4l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	function list(items) { return items.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join(''); }

	function init(root) {
		var locked = root.getAttribute('data-service') || '';
		var pre = locked || new URLSearchParams(window.location.search).get('service') || '';
		var t = C.today.split('-');
		var st = { step: 1, svc: null, date: null, time: null, slots: null, result: '', name: '', view: new Date(+t[0], +t[1] - 1, 1) };
		var slotRequest = 0;
		var bookingPending = false;

		var found = C.services.filter(function (s) { return s.id === pre || s.slug === pre; })[0];
		if (found) { st.svc = found; st.step = 2; }

		function backBtn(label) { return '<button type="button" class="ssb-back" data-act="back">' + ARROW + label + '</button>'; }

		function byId(id) { return C.services.filter(function (s) { return s.id === id; })[0]; }

		function stepsBar() {
			var labels = ['Session', 'Date and time', 'Your details'];
			return '<ol class="ssb-steps" aria-label="Booking progress">' + labels.map(function (l, i) {
				var n = i + 1;
				return '<li class="' + (st.step === n ? 'on' : (st.step > n ? 'done' : '')) + '"' + (st.step === n ? ' aria-current="step"' : '') + '><span>' + n + '</span>' + l + '</li>';
			}).join('') + '</ol>';
		}

		function viewServices() {
			if (!C.services.length) { return '<p class="ssb-hint">No sessions are available to book right now. Please check back soon.</p>'; }
			var h = '<h3 class="ssb-title">Choose a session</h3><div class="ssb-list">' + C.services.map(function (s) {
				var r = '<article class="ssb-svc"><div class="ssb-svc-main"><h3>' + esc(s.name) + '</h3>';
				if (s.subtitle) { r += '<p class="ssb-sub">' + esc(s.subtitle) + '</p>'; }
				r += '<div class="ssb-desc">' + s.summary + '</div>';
				if (s.points.length) { r += '<ul class="ssb-points">' + list(s.points) + '</ul>'; }
				if (s.prereq.length) { r += '<div class="ssb-prereq"><strong>Before you book</strong>You will be asked to confirm:<ul>' + list(s.prereq) + '</ul></div>'; }
				r += '</div><div class="ssb-svc-side"><span class="ssb-dur">' + dur(s.duration) + '</span>';
				if (s.tag) { r += '<span class="ssb-tag">' + esc(s.tag) + '</span>'; }
				r += '<button type="button" class="ssb-btn" data-act="pick" data-id="' + esc(s.id) + '" aria-label="Choose a time for ' + esc(s.name) + '">Choose a time</button></div></article>';
				return r;
			}).join('') + '</div>';
			return h;
		}

		function calendar() {
			var y = st.view.getFullYear(), m = st.view.getMonth();
			var first = new Date(y, m, 1).getDay(), n = new Date(y, m + 1, 0).getDate();
			var tp = C.today.split('-');
			var prevOff = (y < +tp[0]) || (y === +tp[0] && m <= +tp[1] - 1);
			var nextOff = ymd(new Date(y, m + 1, 1)) > C.maxDate;
			var h = '<div class="ssb-cal-head"><button type="button" class="ssb-nav" data-act="prev"' + (prevOff ? ' disabled' : '') + ' aria-label="Previous month">&lsaquo;</button><strong>' + MONTHS[m] + ' ' + y + '</strong><button type="button" class="ssb-nav" data-act="next"' + (nextOff ? ' disabled' : '') + ' aria-label="Next month">&rsaquo;</button></div><div class="ssb-grid">';
			DOW.forEach(function (d) { h += '<span class="ssb-dow" aria-hidden="true">' + d + '</span>'; });
			for (var i = 0; i < first; i++) { h += '<span></span>'; }
			for (var d = 1; d <= n; d++) {
				var dt = new Date(y, m, d), key = ymd(dt);
				var ok = C.days.indexOf(dt.getDay()) > -1 && key >= C.today && key <= C.maxDate && C.blocked.indexOf(key) < 0;
				var cls = 'ssb-day' + (key === C.today ? ' today' : '');
				h += ok
					? '<button type="button" class="' + cls + (key === st.date ? ' on' : '') + '" data-act="day" data-date="' + key + '" aria-pressed="' + (key === st.date ? 'true' : 'false') + '" aria-label="' + esc(nice(key)) + '">' + d + '</button>'
					: '<span class="' + cls + ' off" aria-hidden="true">' + d + '</span>';
			}
			return h + '</div>';
		}

		function slotsHtml() {
			if (!st.date) { return '<p class="ssb-hint">Select a date to see available times.</p>'; }
			var h = '<h4>' + esc(nice(st.date)) + '</h4>';
			if (st.slots === null) { return h + '<p class="ssb-hint" role="status">Loading times&hellip;</p>'; }
			if (!st.slots.length) { return h + '<p class="ssb-hint" role="status">No times are open on this day. Choose another date.</p>'; }
			return h + '<div class="ssb-slots">' + st.slots.map(function (s) {
				return '<button type="button" class="ssb-slot" data-act="time" data-time="' + s.value + '">' + esc(s.label) + '</button>';
			}).join('') + '</div>';
		}

		function viewDate() {
			var h = (locked ? '' : backBtn('Back to sessions')) + '<h3 class="ssb-title">Pick a date and time</h3>';
			h += '<div class="ssb-chosen"><div><strong>' + esc(st.svc.name) + '</strong><div class="ssb-muted">' + dur(st.svc.duration) + '</div></div>';
			if (!locked) { h += '<button type="button" class="ssb-link" data-act="back">Change session</button>'; }
			h += '</div><div class="ssb-dt"><div class="ssb-cal">' + calendar() + '</div><div class="ssb-times">' + slotsHtml() + '</div></div>';
			return h + '<p class="ssb-tz">Times are shown in ' + esc(C.tzLabel) + '.</p>';
		}

		function slotLabel() {
			var m = (st.slots || []).filter(function (x) { return x.value === st.time; })[0];
			return m ? m.label : st.time;
		}

		function facts() {
			return '<dl class="ssb-facts">'
				+ '<div><dt>Session</dt><dd>' + esc(st.svc.name) + '</dd></div>'
				+ '<div><dt>Date</dt><dd>' + esc(nice(st.date)) + '</dd></div>'
				+ '<div><dt>Time</dt><dd>' + esc(slotLabel()) + ' (' + esc(C.tzLabel) + ')</dd></div>'
				+ '<div><dt>Length</dt><dd>' + dur(st.svc.duration) + '</dd></div></dl>';
		}

		function viewForm() {
			var s = st.svc;
			var h = backBtn('Back to date and time') + '<h3 class="ssb-title">Your details</h3><div class="ssb-details">';
			h += '<aside class="ssb-summary" aria-label="Your session"><h4>Your session</h4>' + facts() + '<button type="button" class="ssb-link" data-act="back">Change time</button></aside>';
			h += '<form class="ssb-form" novalidate>';
			h += '<label><span>Full name</span><input type="text" name="name" required aria-required="true" autocomplete="name"></label>';
			h += '<label><span>Email</span><input type="email" name="email" required aria-required="true" autocomplete="email"></label>';
			h += '<label class="ssb-wide"><span>Phone <small>(optional)</small></span><input type="tel" name="phone" autocomplete="tel"></label>';
			h += '<label class="ssb-wide"><span>Anything we should know? <small>(optional)</small></span><textarea name="notes" rows="3"></textarea></label>';
			if (s.prereq.length) {
				h += '<div class="ssb-prereq"><strong>Before you book</strong>Please confirm each item to continue.';
				s.prereq.forEach(function (p, i) {
					h += '<label class="ssb-check"><input type="checkbox" name="prereq[' + i + ']" value="1"> <span>' + esc(p) + '</span></label>';
				});
				h += '</div>';
			}
			h += '<div class="ssb-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>';
			h += '<div class="ssb-msg" role="alert"></div>';
			h += '<div class="ssb-actions"><button type="submit" class="ssb-btn">Request booking</button><button type="button" class="ssb-btn ssb-btn-ghost" data-act="back">Back</button></div></form></div>';
			return h;
		}

		function viewDone() {
			var check = '<svg class="ssb-check-big" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="32" fill="currentColor" style="color:var(--ssb-accent)"/><path d="M19 33l9 9 17-19" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			return '<div class="ssb-done">' + check + '<h3>Thank you, ' + esc(st.name) + '</h3><p>' + esc(st.result) + '</p>' + facts()
				+ '<button type="button" class="ssb-btn ssb-btn-ghost" data-act="again">' + (locked ? 'Book another time' : 'Book another session') + '</button></div>';
		}

		/* o.enter: animate and move focus to the new view; o.focus: selector to refocus after re-render */
		function render(o) {
			o = o || {};
			var body = st.step === 1 ? viewServices() : st.step === 2 ? viewDate() : st.step === 3 ? viewForm() : viewDone();
			root.innerHTML = (st.step < 4 ? stepsBar() : '') + '<div class="ssb-view' + (o.enter ? ' ssb-enter' : '') + '" tabindex="-1">' + body + '</div>';
			var el = o.focus ? root.querySelector(o.focus) : (o.enter ? root.querySelector('.ssb-view') : null);
			if (el) { el.focus({ preventScroll: true }); }
		}

		function load() {
			var date = st.date, service = st.svc.id, requestId = ++slotRequest, fd = new FormData();
			fd.append('service', service);
			fd.append('date', date);
			send('ssb_slots', fd).then(function (r) {
				if (requestId !== slotRequest || st.date !== date || !st.svc || st.svc.id !== service) { return; }
				st.slots = r.success ? r.data.slots : [];
				render({ focus: '.ssb-slot' });
			}).catch(function () {
				if (requestId !== slotRequest || st.date !== date || !st.svc || st.svc.id !== service) { return; }
				st.slots = []; render();
			});
		}

		function top() { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); }

		root.addEventListener('click', function (e) {
			var b = e.target.closest('[data-act]');
			if (!b || !root.contains(b)) { return; }
			var a = b.getAttribute('data-act');
			if (a === 'pick') {
				slotRequest++;
				st.svc = byId(b.getAttribute('data-id')); st.step = 2; st.date = st.time = st.slots = null; render({ enter: true }); top();
			} else if (a === 'prev' || a === 'next') {
				st.view.setMonth(st.view.getMonth() + (a === 'next' ? 1 : -1)); render({ focus: '[data-act="' + a + '"]:not([disabled])' });
			} else if (a === 'day') {
				slotRequest++;
				st.date = b.getAttribute('data-date'); st.time = null; st.slots = null; render({ focus: '[data-date="' + st.date + '"]' }); load();
			} else if (a === 'time') {
				if (!st.slots || !st.slots.some(function (slot) { return slot.value === b.getAttribute('data-time'); })) { return; }
				st.time = b.getAttribute('data-time'); st.step = 3; render({ enter: true }); top();
			} else if (a === 'back') {
				if (st.step === 3) { st.step = 2; } else if (st.step === 2 && !locked) { st.step = 1; }
				render({ enter: true }); top();
			} else if (a === 'again') {
				bookingPending = false;
				st.step = locked ? 2 : 1; if (!locked) { st.svc = null; }
				st.date = st.time = st.slots = null; st.name = st.result = '';
				render({ enter: true }); top();
			}
		});

		root.addEventListener('submit', function (e) {
			e.preventDefault();
			var f = e.target, btn = f.querySelector('button[type=submit]'), msg = f.querySelector('.ssb-msg');
			var nameEl = f.elements.name, emailEl = f.elements.email;
			var name = nameEl.value.trim(), email = emailEl.value.trim();
			var nameBad = name.length < 2, emailBad = !/^\S+@\S+\.\S+$/.test(email);
			nameEl.setAttribute('aria-invalid', nameBad ? 'true' : 'false');
			emailEl.setAttribute('aria-invalid', emailBad ? 'true' : 'false');
			msg.textContent = '';
			if (bookingPending) { return; }
			if (nameBad || emailBad) { msg.textContent = 'Enter your name and a valid email address.'; (nameBad ? nameEl : emailEl).focus(); return; }
			if (st.svc.prereq.length && f.querySelectorAll('.ssb-prereq input:not(:checked)').length) { msg.textContent = 'Confirm every item under "Before you book" to continue.'; return; }

			var fd = new FormData(f);
			fd.append('service', st.svc.id);
			fd.append('date', st.date);
			fd.append('time', st.time);
			bookingPending = true;
			btn.disabled = true; btn.textContent = 'Booking\u2026';

			send('ssb_book', fd).then(function (r) {
				if (r.success) { st.name = name; st.result = r.data.message; st.step = 4; render({ enter: true }); top(); }
				else { msg.textContent = (r.data && r.data.message) || 'Something went wrong. Try again.'; bookingPending = false; btn.disabled = false; btn.textContent = 'Request booking'; }
			}).catch(function () { msg.textContent = 'Network error. Check your connection and try again.'; bookingPending = false; btn.disabled = false; btn.textContent = 'Request booking'; });
		});

		render();
	}

	function boot() { document.querySelectorAll('.ssb-app').forEach(init); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
