(function () {
	'use strict';

	var settings = window.teamStatusSettings;
	if (!settings) {
		return;
	}

	function initialsFrom(name) {
		var trimmed = String(name || '').trim();
		if (!trimmed) {
			return '?';
		}
		var parts = trimmed.split(/\s+/);
		var letters = parts[0].charAt(0);
		if (parts[1]) {
			letters += parts[1].charAt(0);
		} else if (parts[0].length > 1) {
			letters += parts[0].charAt(1);
		}
		return letters.toUpperCase();
	}

	function personChrome(person) {
		var map = settings.people || {};
		var extra = map[String(person.id)] || {};
		return {
			initials: extra.initials || initialsFrom(person.name),
			hue: extra.hue != null ? extra.hue : (person.id * 47) % 360
		};
	}

	function appendText(parent, className, text) {
		var span = document.createElement('span');
		span.className = className;
		span.textContent = text;
		parent.appendChild(span);
		return span;
	}

	function createCard(person) {
		var chrome = personChrome(person);
		var row = document.createElement('div');
		row.className = 'ts-card';
		row.setAttribute('data-team-user', String(person.id));
		row.setAttribute('data-online', person.online ? '1' : '0');

		var avatar = document.createElement('span');
		avatar.className = 'ts-avatar';
		avatar.setAttribute('aria-hidden', 'true');
		avatar.style.setProperty('--ts-hue', String(chrome.hue));
		avatar.appendChild(document.createTextNode(chrome.initials));
		var presence = document.createElement('span');
		presence.className = 'ts-presence';
		avatar.appendChild(presence);

		var body = document.createElement('span');
		body.className = 'ts-card-body';
		appendText(body, 'team-status-name ts-card-name', person.name);

		var meta = document.createElement('span');
		meta.className = 'ts-card-meta';
		appendText(meta, 'team-status-emoji', person.emoji);
		appendText(meta, 'team-status-label', person.label);
		body.appendChild(meta);

		var note = appendText(body, 'team-status-note ts-card-note', person.note || '');
		if (!person.note) {
			note.hidden = true;
		}

		row.appendChild(avatar);
		row.appendChild(body);
		return row;
	}

	function fillList(list, team) {
		if (!list) {
			return;
		}
		list.textContent = '';
		team.forEach(function (person) {
			list.appendChild(createCard(person));
		});
	}

	function onlineCount(team) {
		var count = 0;
		team.forEach(function (person) {
			if (person.online) {
				count += 1;
			}
		});
		return count;
	}

	function applyTeam(team) {
		fillList(document.querySelector('#team_status_widget .team-status-list'), team);
		fillList(document.querySelector('#team-status-panel .ts-panel-list'), team);
		var count = String(onlineCount(team));
		document.querySelectorAll('[data-ts-online-count]').forEach(function (node) {
			node.textContent = count;
		});
	}

	if (window.wp && wp.hooks) {
		wp.hooks.addAction('heartbeat.send', 'team-status/send', function (data) {
			data.team_status = 1;
		});
		wp.hooks.addAction('heartbeat.tick', 'team-status/tick', function (response) {
			if (response && response.team_status && response.team_status.team) {
				applyTeam(response.team_status.team);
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
	var choiceButtons = panel.querySelectorAll('[data-team-status], [data-ts-preset]');
	var customEmojiInput = document.getElementById('team-status-custom-emoji');
	var customLabelInput = document.getElementById('team-status-custom-label');
	var statusLabel = link.querySelector('.ts-hub-status');

	link.setAttribute('aria-expanded', 'false');
	link.setAttribute('aria-controls', 'team-status-panel');
	link.setAttribute('aria-haspopup', 'dialog');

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
		var extra = panel.querySelector('[data-ts-preset][aria-pressed="true"]');
		if (extra) {
			return extra.getAttribute('data-ts-preset');
		}
		var pressed = panel.querySelector('[data-team-status][aria-pressed="true"]');
		return pressed ? pressed.getAttribute('data-team-status') : 'around';
	}

	function setHubStatus(emoji, label) {
		var text = emoji + ' ' + label;
		if (statusLabel) {
			statusLabel.textContent = text;
			return;
		}
		link.textContent = text;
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

	document.addEventListener('mousedown', function (event) {
		if (!isOpen()) {
			return;
		}
		if (panel.contains(event.target) || link.contains(event.target)) {
			return;
		}
		closePanel();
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
		saveButton.disabled = true;

		var body = {
			status: selectedKey(),
			note: noteInput.value,
			minutes: parseInt(minutesInput.value, 10) || 0,
			custom_emoji: customEmojiInput ? customEmojiInput.value : '',
			custom_label: customLabelInput ? customLabelInput.value : ''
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
				setHubStatus(result.data.emoji, result.data.label);
			})
			.catch(function () {
				message.textContent = settings.failed;
			})
			.then(function () {
				saveButton.disabled = false;
			});
	});
})();
