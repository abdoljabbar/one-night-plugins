(function () {
	'use strict';

	var settings = window.teamStatusSettings;
	if (!settings) {
		return;
	}

	function appendPart(row, className, text) {
		var span = document.createElement('span');
		span.className = className;
		span.textContent = text;
		row.appendChild(span);
		row.appendChild(document.createTextNode(' '));
	}

	function redrawWidget(team) {
		var list = document.querySelector('#team_status_widget .team-status-list');
		if (!list) {
			return;
		}

		list.textContent = '';
		team.forEach(function (person) {
			var row = document.createElement('div');
			row.setAttribute('data-team-user', String(person.id));
			row.setAttribute('data-online', person.online ? '1' : '0');
			appendPart(row, 'team-status-emoji', person.emoji);
			appendPart(row, 'team-status-name', person.name);
			appendPart(row, 'team-status-label', person.label);
			appendPart(row, 'team-status-note', person.note || '');
			list.appendChild(row);
		});
	}

	if (window.wp && wp.hooks) {
		wp.hooks.addAction('heartbeat.send', 'team-status/send', function (data) {
			data.team_status = 1;
		});
		wp.hooks.addAction('heartbeat.tick', 'team-status/tick', function (response) {
			if (response && response.team_status && response.team_status.team) {
				redrawWidget(response.team_status.team);
			}
		});
	}

	var link = document.querySelector('#wp-admin-bar-team-status > a');
	var panel = document.getElementById('team-status-panel');
	if (!link || !panel) {
		return;
	}

	var noteInput = document.getElementById('team-status-note');
	var minutesInput = document.getElementById('team-status-minutes');
	var saveButton = document.getElementById('team-status-save');
	var message = document.getElementById('team-status-message');
	var choiceButtons = panel.querySelectorAll('[data-team-status]');

	link.setAttribute('aria-expanded', 'false');

	function isOpen() {
		return !panel.hasAttribute('hidden');
	}

	function openPanel() {
		panel.removeAttribute('hidden');
		link.setAttribute('aria-expanded', 'true');
	}

	function closePanel() {
		panel.setAttribute('hidden', '');
		link.setAttribute('aria-expanded', 'false');
	}

	function selectedKey() {
		var pressed = panel.querySelector('[data-team-status][aria-pressed="true"]');
		return pressed ? pressed.getAttribute('data-team-status') : 'around';
	}

	link.addEventListener('click', function (event) {
		event.preventDefault();
		if (isOpen()) {
			closePanel();
		} else {
			openPanel();
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape' || !isOpen()) {
			return;
		}
		closePanel();
		link.focus();
	});

	choiceButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			choiceButtons.forEach(function (other) {
				other.setAttribute('aria-pressed', 'false');
			});
			button.setAttribute('aria-pressed', 'true');
		});
	});

	if (!saveButton || !noteInput || !minutesInput || !message) {
		return;
	}

	saveButton.addEventListener('click', function () {
		message.textContent = '';

		var body = {
			status: selectedKey(),
			note: noteInput.value,
			minutes: parseInt(minutesInput.value, 10) || 0
		};

		fetch(settings.statusUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify(body)
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				if (!result.ok) {
					message.textContent = settings.failed;
					return;
				}
				message.textContent = settings.saved;
				link.textContent = result.data.emoji + ' ' + result.data.label;
			})
			.catch(function () {
				message.textContent = settings.failed;
			});
	});
})();
