(function () {
	'use strict';
	if (!window.LakeCareFormConfig) return;

	// CARE Media quick-action buttons and the category select share one value.
	document.querySelectorAll('#cmInquiryForm').forEach(function (form) {
		var category = form.querySelector('#cmTopic');
		var actions = document.querySelector('.cm-inquiry-actions');
		if (!category || !actions) return;
		var buttons = actions.querySelectorAll('[data-cm-category]');
		function syncButtons() {
			buttons.forEach(function (button) {
				var selected = button.getAttribute('data-cm-category') === category.value;
				button.setAttribute('aria-pressed', selected ? 'true' : 'false');
			});
		}
		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				category.value = button.getAttribute('data-cm-category');
				category.dispatchEvent(new Event('change', { bubbles: true }));
				category.focus({ preventScroll: true });
				form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			});
		});
		category.addEventListener('change', syncButtons);
		form.addEventListener('reset', function () { window.setTimeout(syncButtons, 0); });
		syncButtons();
	});

	// Contact Us topic buttons are shortcuts for the authoritative select field.
	document.querySelectorAll('#careCustomContactForm').forEach(function (form) {
		var topic = form.querySelector('#inquiry_type');
		var buttons = form.querySelectorAll('[data-contact-topic]');
		if (!topic) return;
		function syncTopics() {
			buttons.forEach(function (button) {
				var selected = button.getAttribute('data-contact-topic') === topic.value;
				button.classList.toggle('is-selected', selected);
				button.setAttribute('aria-pressed', selected ? 'true' : 'false');
			});
		}
		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				topic.value = button.getAttribute('data-contact-topic');
				topic.dispatchEvent(new Event('change', { bubbles: true }));
				syncTopics();
			});
		});
		var params = new URLSearchParams(window.location.search);
		var requestedTopic = params.get('inquiry_type');
		if (requestedTopic === 'Workshop Request') requestedTopic = 'Request a Workshop';
		if (Array.prototype.some.call(topic.options, function (option) { return option.value === requestedTopic; })) {
			topic.value = requestedTopic;
			topic.dispatchEvent(new Event('change', { bubbles: true }));
		}
		var workshop = params.get('workshop');
		var program = params.get('program');
		var initiative = params.get('initiative');
		var messageField = form.querySelector('#message');
		if (workshop && messageField && !messageField.value) {
			messageField.value = 'I am interested in ' + workshop + '. Please contact me with more information.';
		}
		if (program && messageField && !messageField.value) {
			messageField.value = 'I am interested in enrolling in ' + program + '. Please contact me with enrollment information.';
		}
		if (initiative && messageField && !messageField.value) {
			messageField.value = 'I would like an update about ' + initiative + '. Please contact me with more information.';
		}
		topic.addEventListener('change', syncTopics);
		form.addEventListener('reset', function () { window.setTimeout(syncTopics, 0); });
		syncTopics();
	});

	document.querySelectorAll('form[data-lakecare-form]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (typeof form.reportValidity === 'function' && !form.reportValidity()) return;
			var button = form.querySelector('[type="submit"]');
			var status = form.querySelector('[role="status"]');
			if (!status) {
				status = document.createElement('p');
				status.className = 'lakecare-form-feedback';
				form.insertAdjacentElement('afterend', status);
			}
			status.classList.add('lakecare-form-feedback', 'is-visible');
			status.setAttribute('tabindex', '-1');
			status.setAttribute('role', 'status');
			status.setAttribute('aria-live', 'polite');
			status.setAttribute('aria-atomic', 'true');
			if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
			status.textContent = 'Sending…';
			status.classList.remove('is-success', 'is-error');

			var payload = new FormData(form);
			payload.set('action', 'lakecare_form_submit');
			payload.set('nonce', LakeCareFormConfig.nonce);
			payload.set('form_key', form.getAttribute('data-lakecare-form') || LakeCareFormConfig.formKey);

			window.fetch(LakeCareFormConfig.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: payload })
				.then(function (response) {
					return response.json().catch(function () { return null; }).then(function (data) { return { ok: response.ok, data: data }; });
				})
				.then(function (result) {
					var message = result.data && result.data.data && result.data.data.message;
					if (!result.ok || !result.data || !result.data.success) throw new Error(message || 'We could not send your inquiry. Please try again.');
					form.reset();
					status.textContent = message || LakeCareFormConfig.successMessage || 'Thank you. Your inquiry has been received.';
					status.classList.add('is-success');
					status.focus({ preventScroll: false });
				})
				.catch(function (error) {
					status.setAttribute('role', 'alert');
					status.setAttribute('aria-live', 'assertive');
					status.textContent = error.message && error.message !== 'Failed to fetch' ? error.message : 'We could not connect to send your inquiry. Please check your connection and try again.';
					status.classList.add('is-error');
				})
				.finally(function () {
					if (button) { button.disabled = false; button.removeAttribute('aria-busy'); }
				});
		});
	});
})();
