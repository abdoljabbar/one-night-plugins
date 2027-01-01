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
			hue: extra.hue != null ? extra.hue : (person.id * 47) % 360,
			role: extra.role || ''
		};
	}

	function appendText(parent, className, text) {
		var span = document.createElement('span');
		span.className = className;
		span.textContent = text;
		parent.appendChild(span);
		return span;
	}

	var clocks = settings.clocks || {};
	var flags = settings.flags || {};
	var screens = settings.screens || {};
	var times = settings.times || {};
	var seen = settings.seen || {};
	var weekEvents = Array.isArray(settings.week) ? settings.week.slice() : [];
	var oooWeek = Array.isArray(settings.oooWeek) ? settings.oooWeek.slice() : [];
	var planWeek = Array.isArray(settings.planWeek) ? settings.planWeek.slice() : [];
	var monthOoo = Array.isArray(settings.monthOoo) ? settings.monthOoo.slice() : [];
	var monthPlans = Array.isArray(settings.monthPlans) ? settings.monthPlans.slice() : [];
	var planHoldUntil = 0;
	var queueHoldUntil = 0;
	var lastPlan = settings.plan && settings.plan.at ? settings.plan : {};
	var lastQueue = Array.isArray(settings.queue) ? settings.queue.slice() : [];
	var lastEditorTeam = Array.isArray(settings.roster) ? settings.roster.slice() : [];
	var cheers = settings.cheers || {};
	var cheersHoldUntil = 0;
	function asOooMap(map) {
		var next = {};
		if (!map || typeof map !== 'object') {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].from) {
				next[key] = map[key];
			}
		});
		return next;
	}

	var ooo = asOooMap(settings.ooo);
	var oooHoldUntil = 0;
	function asPlaceMap(map) {
		var next = {};
		if (!map || typeof map !== 'object') {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].key) {
				next[key] = map[key];
			}
		});
		return next;
	}

	var places = asPlaceMap(settings.places);
	var placeHoldUntil = 0;
	function asSquadMap(map) {
		var next = {};
		if (!map || typeof map !== 'object') {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].key) {
				next[key] = map[key];
			}
		});
		return next;
	}
	var squads = asSquadMap(settings.squads);
	var squadHoldUntil = 0;
	function asSkillMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			var row = map[key];
			var keys = [];
			if (!row) {
				return;
			}
			(Array.isArray(row.keys) ? row.keys : []).forEach(function (item) {
				if (item) {
					keys.push(String(item));
				}
			});
			if (!keys.length) {
				return;
			}
			next[key] = {
				keys: keys,
				text: String(row.text || keys.join(' · '))
			};
		});
		return next;
	}
	var skills = asSkillMap(settings.skills);
	var skillHoldUntil = 0;
	function asBlockMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			var row = map[key];
			var items = [];
			if (!row) {
				return;
			}
			(Array.isArray(row.items) ? row.items : []).forEach(function (item) {
				if (item) {
					items.push(String(item));
				}
			});
			if (!items.length) {
				return;
			}
			next[key] = {
				items: items,
				text: String(row.text || items.join(' · '))
			};
		});
		return next;
	}
	var blocks = asBlockMap(settings.blocks);
	var blockHoldUntil = 0;
	function asWhereRows(list) {
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (row) {
			var people = [];
			if (!row || !row.key) {
				return;
			}
			(Array.isArray(row.people) ? row.people : []).forEach(function (person) {
				if (!person || !person.id) {
					return;
				}
				people.push({
					id: Number(person.id),
					name: String(person.name || '')
				});
			});
			next.push({
				key: String(row.key),
				emoji: String(row.emoji || ''),
				label: String(row.label || ''),
				count: people.length,
				people: people
			});
		});
		return next;
	}
	var lastWhere = asWhereRows(settings.where);
	applyPlaces(places);
	function asPairMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].id && map[key].name) {
				next[key] = {
					id: Number(map[key].id),
					name: String(map[key].name)
				};
			}
		});
		return next;
	}

	var pairs = asPairMap(settings.pairs);
	var pairHoldUntil = 0;
	applyPairs(pairs);
	function asStandupMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].note) {
				next[key] = { note: String(map[key].note) };
			}
		});
		return next;
	}

	var standups = asStandupMap(settings.standups);
	var standupHoldUntil = 0;
	applyStandups(standups);
	function asDriveMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (!map[key] || !map[key].title) {
				return;
			}
			var row = { title: String(map[key].title) };
			if (map[key].id) {
				row.id = Number(map[key].id);
			}
			next[key] = row;
		});
		return next;
	}

	function asInbox(map) {
		if (!map || typeof map !== 'object' || Array.isArray(map) || !map.id) {
			return {};
		}
		return {
			id: Number(map.id) || 0,
			title: String(map.title || ''),
			from: Number(map.from) || 0,
			fromName: String(map.fromName || ''),
			note: String(map.note || '')
		};
	}

	var drives = asDriveMap(settings.drives);
	var driveHoldUntil = 0;
	applyDrives(drives);
	var lastInbox = asInbox(settings.inbox);
	var inboxHoldUntil = 0;
	applyInbox(lastInbox);
	function asSetup(map) {
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return { hours: false, status: false, place: false, done: false };
		}
		return {
			hours: Boolean(map.hours),
			status: Boolean(map.status),
			place: Boolean(map.place),
			done: Boolean(map.done)
		};
	}

	var lastSetup = asSetup(settings.setup);
	var setupHoldUntil = 0;
	applySetup(lastSetup);
	var lastFree = Array.isArray(settings.free) ? settings.free.slice() : [];
	var lastHelp = Array.isArray(settings.help) ? settings.help.slice() : [];
	var helpHoldUntil = 0;
	function asQuietMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].quiet) {
				next[key] = { quiet: true };
			}
		});
		return next;
	}
	var lastQuiet = asQuietMap(settings.quiet);
	var quietHoldUntil = 0;
	var wantsQuiet = Boolean(settings.wantsQuiet);
	var quietInput = document.getElementById('team-status-quiet');

	function personIsQuiet(id) {
		var row = lastQuiet[String(id)];
		return Boolean(row && row.quiet);
	}

	function fillQuietBadges() {
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var hush = personIsQuiet(node.getAttribute('data-team-user'));
			node.classList.toggle('ts-quiet-card', hush);
			node.setAttribute('data-ts-quiet', hush ? '1' : '0');
			var badge = node.querySelector('.ts-quiet-badge');
			if (badge) {
				badge.hidden = !hush;
			}
		});
		var chip = document.querySelector('#wp-admin-bar-team-status .ts-hub');
		if (chip) {
			var mine = settings.currentId || 0;
			var asking = personNeedsHelp(mine);
			var flag = flags[String(mine)] || {};
			chip.classList.toggle('ts-hub-quiet', personIsQuiet(mine) && !asking && !flag.dnd);
		}
	}
	function asRoutineMap(map) {
		var next = {};
		var max = settings.routineMax || 3;
		if (!map || typeof map !== 'object') {
			return next;
		}
		var i;
		for (i = 0; i < max; i += 1) {
			var row = map[i] || map[String(i)];
			if (row && row.status) {
				next[String(i)] = row;
			}
		}
		return next;
	}
	var lastRoutines = asRoutineMap(settings.routines);
	var routineHoldUntil = 0;
	function asBackMap(map) {
		var next = {};
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return next;
		}
		Object.keys(map).forEach(function (key) {
			if (map[key] && map[key].label) {
				next[key] = {
					label: String(map[key].label),
					at: parseInt(map[key].at, 10) || 0,
					kind: String(map[key].kind || '')
				};
			}
		});
		return next;
	}
	var lastBacks = asBackMap(settings.backs);
	function asOverlap(map) {
		var empty = { from: '', to: '', from_mins: -1, to_mins: -1, count: 0, people: [] };
		if (!map || typeof map !== 'object' || Array.isArray(map)) {
			return empty;
		}
		var people = [];
		var fromMins = parseInt(map.from_mins, 10);
		var toMins = parseInt(map.to_mins, 10);
		(Array.isArray(map.people) ? map.people : []).forEach(function (row) {
			if (!row || !row.id) {
				return;
			}
			people.push({
				id: Number(row.id),
				name: String(row.name || '')
			});
		});
		return {
			from: String(map.from || ''),
			to: String(map.to || ''),
			from_mins: isFinite(fromMins) ? fromMins : -1,
			to_mins: isFinite(toMins) ? toMins : -1,
			count: people.length,
			people: people
		};
	}
	var lastOverlap = asOverlap(settings.overlap);
	function asMeetRows(list) {
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (row) {
			var item;
			if (!row || !row.day) {
				return;
			}
			item = asOverlap(row);
			item.day = String(row.day);
			next.push(item);
		});
		return next;
	}
	var lastMeet = asMeetRows(settings.meet);
	function asHolidays(list) {
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (day) {
			var value = String(day || '');
			if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
				next.push(value);
			}
		});
		next.sort();
		return next;
	}
	var lastHolidays = asHolidays(settings.holidays);
	var holidayHoldUntil = 0;
	function asDutyRows(list) {
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (row) {
			if (!row || !row.user || !row.from || !row.to) {
				return;
			}
			next.push({
				user: Number(row.user),
				from: String(row.from),
				to: String(row.to),
				name: String(row.name || '')
			});
		});
		return next;
	}
	var lastDuty = asDutyRows(settings.duty);
	var dutyHoldUntil = 0;
	function asRoomRows(list) {
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (row) {
			var people = [];
			if (!row || !row.name) {
				return;
			}
			(Array.isArray(row.people) ? row.people : []).forEach(function (person) {
				if (!person || !person.id) {
					return;
				}
				people.push({
					id: Number(person.id),
					name: String(person.name || '')
				});
			});
			next.push({
				name: String(row.name),
				people: people
			});
		});
		return next;
	}
	var lastRooms = asRoomRows(settings.rooms);
	var roomHoldUntil = 0;
	function asBulletin(row) {
		if (!row || typeof row !== 'object' || Array.isArray(row) || !row.text) {
			return { text: '', name: '', by: 0 };
		}
		return {
			text: String(row.text),
			name: String(row.name || ''),
			by: Number(row.by || 0)
		};
	}
	var lastBulletin = asBulletin(settings.bulletin);
	var bulletinHoldUntil = 0;
	function asAvailRows(list) {
		var kinds = { holiday: true, ooo: true, off: true, work: true, open: true };
		var next = [];
		(Array.isArray(list) ? list : []).forEach(function (row) {
			var days = [];
			if (!row || !row.id) {
				return;
			}
			(Array.isArray(row.days) ? row.days : []).forEach(function (cell) {
				var kind;
				if (!cell || !cell.day) {
					return;
				}
				kind = kinds[cell.kind] ? String(cell.kind) : 'open';
				days.push({
					day: String(cell.day),
					kind: kind,
					label: String(cell.label || ''),
					duty: Boolean(cell.duty)
				});
			});
			next.push({
				id: Number(row.id),
				name: String(row.name || ''),
				days: days
			});
		});
		return next;
	}
	var lastAvail = asAvailRows(settings.avail);
	var clockOffset = ((settings.now || 0) * 1000) - Date.now();

	function serverNow() {
		return Date.now() + clockOffset;
	}

	function formatRemain(expires) {
		var seconds = expires * 1000 - serverNow();
		if (seconds <= 0) {
			return '';
		}
		var minutes = Math.ceil(seconds / 60000);
		if (minutes < 60) {
			return minutes + 'm';
		}
		var hours = Math.floor(minutes / 60);
		minutes = minutes % 60;
		if (hours >= 24) {
			return Math.floor(hours / 24) + 'd';
		}
		return minutes ? hours + 'h ' + minutes + 'm' : hours + 'h';
	}

	function paintClocks() {
		document.querySelectorAll('[data-ts-countdown]').forEach(function (node) {
			var expires = parseInt(node.getAttribute('data-ts-expires'), 10) || 0;
			var text = expires ? formatRemain(expires) : '';
			node.textContent = text;
			node.hidden = !text;
		});
		paintDay();
		tickWorldClocks();
		paintWallClock();
	}

	function paintWallClock() {
		var node = document.getElementById('team-status-wall-clock');
		if (!node) {
			return;
		}
		node.textContent = liveClock({ tz: node.getAttribute('data-ts-tz') || settings.siteTz || 'UTC' });
	}

	function editingText(title) {
		var tpl = settings.editingTemplate || 'Editing %s';
		return tpl.replace('%s', title);
	}

	function fillEditing(node, row) {
		if (!node) {
			return;
		}
		if (!row || !row.title) {
			node.textContent = '';
			node.hidden = true;
			return;
		}
		node.textContent = editingText(row.title);
		node.hidden = false;
	}

	function parseHHMM(value) {
		var match = /^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/.exec(String(value || ''));
		if (!match) {
			return -1;
		}
		return parseInt(match[1], 10) * 60 + parseInt(match[2], 10);
	}

	function liveClock(row) {
		var tz = (row && row.tz) || settings.siteTz || 'UTC';
		try {
			return new Date().toLocaleTimeString('en-GB', {
				timeZone: tz,
				hour: '2-digit',
				minute: '2-digit',
				hour12: false
			});
		} catch (err) {
			return (row && row.clock) || '';
		}
	}

	function isOffHours(row) {
		if (!row || !row.from || !row.to) {
			return false;
		}
		var clock = liveClock(row);
		var bits = clock.split(':');
		if (bits.length < 2) {
			return Boolean(row.off);
		}
		var mins = parseInt(bits[0], 10) * 60 + parseInt(bits[1], 10);
		var from = parseHHMM(row.from);
		var to = parseHHMM(row.to);
		if (from < 0 || to < 0 || from === to) {
			return false;
		}
		if (from < to) {
			return mins < from || mins >= to;
		}
		return mins < from && mins >= to;
	}

	function fillWhen(card, row) {
		if (!card) {
			return;
		}
		var wrap = card.querySelector('.ts-card-when');
		var clockNode = card.querySelector('.ts-card-clock');
		var offNode = card.querySelector('.ts-off-hours');
		if (!wrap || !clockNode) {
			return;
		}
		if (row && row.tz) {
			wrap.setAttribute('data-ts-tz', row.tz);
		}
		clockNode.textContent = liveClock(row);
		if (offNode) {
			offNode.textContent = settings.offHoursLabel || 'Off hours';
			offNode.hidden = !isOffHours(row);
		}
	}

	function applyTimes(map) {
		times = map || {};
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			fillWhen(card, times[card.getAttribute('data-team-user')]);
		});
		paintDay();
		paintWeekHours();
		paintWorld();
	}

	function zoneOffsetMinutes(tz) {
		try {
			var site = settings.siteTz || 'UTC';
			var now = Date.now();
			var wall = function (zone) {
				return new Date(new Date(now).toLocaleString('en-US', { timeZone: zone })).getTime();
			};
			return Math.round((wall(tz) - wall(site)) / 60000);
		} catch (err) {
			return 0;
		}
	}

	function formatWorldOffset(minutes) {
		if (!minutes) {
			return settings.worldSame || 'Same time';
		}
		var abs = Math.abs(minutes);
		var hours = Math.floor(abs / 60);
		var mins = abs % 60;
		var span = hours && mins ? hours + 'h ' + mins + 'm' : hours ? hours + 'h' : mins + 'm';
		var tpl = minutes > 0 ? settings.worldAhead || '%s ahead' : settings.worldBehind || '%s behind';
		return tpl.replace('%s', span);
	}

	function worldCity(tz) {
		var parts = String(tz || '').split('/');
		return (parts[parts.length - 1] || tz || '').replace(/_/g, ' ');
	}

	function worldRows() {
		var groups = {};
		var people = lastEditorTeam.length ? lastEditorTeam : settings.roster || [];
		people.forEach(function (person) {
			var id = String(person.id || '');
			var row = times[id] || {};
			var tz = row.tz || settings.siteTz || 'UTC';
			if (!groups[tz]) {
				var offset = zoneOffsetMinutes(tz);
				var day = '';
				try {
					day = new Date().toLocaleDateString('en-GB', { timeZone: tz, weekday: 'short' });
				} catch (err) {
					day = '';
				}
				groups[tz] = {
					tz: tz,
					city: worldCity(tz),
					clock: liveClock(row),
					day: day,
					label: formatWorldOffset(offset),
					offset: offset,
					names: []
				};
			}
			if (person.name) {
				groups[tz].names.push(person.name);
			}
		});
		return Object.keys(groups)
			.sort(function (left, right) {
				if (groups[left].offset !== groups[right].offset) {
					return groups[left].offset - groups[right].offset;
				}
				return left.localeCompare(right);
			})
			.map(function (tz) {
				return groups[tz];
			});
	}

	function paintWorld() {
		var wraps = document.querySelectorAll('.ts-world');
		if (!wraps.length) {
			return;
		}
		var rows = worldRows();
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-world-list');
			var empty = wrap.querySelector('.ts-world-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-world-row';
					li.setAttribute('data-ts-tz', row.tz || '');
					var clock = appendText(li, 'ts-world-clock', row.clock || '');
					clock.setAttribute('dir', 'ltr');
					appendText(li, 'ts-world-city', row.city || '');
					var meta = document.createElement('span');
					meta.className = 'ts-world-meta';
					appendText(meta, 'ts-world-day', row.day || '');
					appendText(meta, 'ts-world-offset', row.label || '');
					li.appendChild(meta);
					appendText(li, 'ts-world-who', (row.names || []).join(', '));
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function tickWorldClocks() {
		document.querySelectorAll('.ts-world-row[data-ts-tz]').forEach(function (row) {
			var clock = row.querySelector('.ts-world-clock');
			if (!clock) {
				return;
			}
			clock.textContent = liveClock({ tz: row.getAttribute('data-ts-tz') });
		});
	}

	function rosterPeople() {
		if (lastEditorTeam && lastEditorTeam.length) {
			return lastEditorTeam;
		}
		return Array.isArray(settings.roster) ? settings.roster : [];
	}

	function pairLabel(name) {
		return (settings.pairWith || 'With %s').replace('%s', name || '');
	}

	function driveLabel(title) {
		return (settings.driveLabel || 'Driving %s').replace('%s', title || '');
	}

	function paintPairs() {
		var wraps = document.querySelectorAll('.ts-pairs');
		if (!wraps.length) {
			return;
		}
		var rows = [];
		rosterPeople().forEach(function (person) {
			var row = pairs[String(person.id)];
			if (!row || !row.name) {
				return;
			}
			rows.push({
				id: person.id,
				name: person.name,
				with: row.name
			});
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-pairs-list');
			var empty = wrap.querySelector('.ts-pairs-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-pair-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-pair-name', row.name || '');
					appendText(li, 'ts-pair-with', row.with || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function paintStandups() {
		var wraps = document.querySelectorAll('.ts-standups');
		if (!wraps.length) {
			return;
		}
		var rows = [];
		rosterPeople().forEach(function (person) {
			var row = standups[String(person.id)];
			if (!row || !row.note) {
				return;
			}
			rows.push({
				id: person.id,
				name: person.name,
				note: row.note
			});
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-standups-list');
			var empty = wrap.querySelector('.ts-standups-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-standup-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-standup-name', row.name || '');
					appendText(li, 'ts-standup-note', row.note || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function paintDrives() {
		var wraps = document.querySelectorAll('.ts-drives');
		if (!wraps.length) {
			return;
		}
		var rows = [];
		rosterPeople().forEach(function (person) {
			var row = drives[String(person.id)];
			if (!row || !row.title) {
				return;
			}
			rows.push({
				id: person.id,
				name: person.name,
				title: driveLabel(row.title)
			});
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-drives-list');
			var empty = wrap.querySelector('.ts-drives-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-drive-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-drive-name', row.name || '');
					appendText(li, 'ts-drive-title', row.title || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function paintOverlap() {
		var wraps = document.querySelectorAll('.ts-overlap');
		if (!wraps.length) {
			return;
		}
		var row = lastOverlap || {};
		var has = Boolean(row.from && row.to);
		var people = Array.isArray(row.people) ? row.people : [];
		var layout = has ? hourBandStyle(parseHourMinutes(row.from), parseHourMinutes(row.to)) : null;
		if (has && (row.from_mins >= 0 || row.to_mins >= 0)) {
			layout = hourBandStyle(row.from_mins, row.to_mins);
		}
		var range = '';
		if (has) {
			var tpl = settings.overlapLabel || 'Shared hours %1$s–%2$s';
			range = tpl.replace('%1$s', row.from).replace('%2$s', row.to);
		}
		wraps.forEach(function (wrap) {
			var rangeNode = wrap.querySelector('.ts-overlap-range');
			var track = wrap.querySelector('.ts-overlap-track');
			var band = wrap.querySelector('.ts-overlap-band');
			var list = wrap.querySelector('.ts-overlap-list');
			var empty = wrap.querySelector('.ts-overlap-empty');
			if (rangeNode) {
				rangeNode.textContent = range;
				rangeNode.hidden = !has;
			}
			if (track) {
				track.hidden = !has;
			}
			if (band) {
				if (layout && layout.hours) {
					band.setAttribute('style', layout.hours);
				} else {
					band.removeAttribute('style');
				}
			}
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				if (has) {
					people.forEach(function (person) {
						var li = document.createElement('li');
						li.className = 'ts-overlap-chip';
						li.setAttribute('data-team-user', String(person.id || ''));
						var chrome = personChrome(person);
						var avatar = document.createElement('span');
						avatar.className = 'ts-avatar';
						avatar.setAttribute('aria-hidden', 'true');
						avatar.style.setProperty('--ts-hue', String(chrome.hue));
						avatar.appendChild(document.createTextNode(chrome.initials));
						var presence = document.createElement('span');
						presence.className = 'ts-presence';
						avatar.appendChild(presence);
						li.appendChild(avatar);
						appendText(li, 'ts-overlap-name', person.name || '');
						list.appendChild(li);
					});
				}
				list.hidden = !has || !list.firstChild;
			}
			if (empty) {
				empty.hidden = has;
			}
		});
	}

	function paintMeet() {
		var wraps = document.querySelectorAll('.ts-meet');
		if (!wraps.length) {
			return;
		}
		var rows = Array.isArray(lastMeet) ? lastMeet : [];
		var any = false;
		rows.forEach(function (row) {
			if (row && row.from && row.to) {
				any = true;
			}
		});
		wraps.forEach(function (wrap) {
			var empty = wrap.querySelector('.ts-meet-empty');
			rows.forEach(function (row) {
				var col = wrap.querySelector('.ts-meet-day[data-ts-day="' + row.day + '"]');
				var rangeNode;
				var track;
				var band;
				var has;
				var layout;
				if (!col) {
					return;
				}
				has = Boolean(row.from && row.to);
				rangeNode = col.querySelector('.ts-meet-range');
				track = col.querySelector('.ts-meet-track');
				band = col.querySelector('.ts-meet-band');
				layout = has ? hourBandStyle(row.from_mins, row.to_mins) : null;
				if (has && (row.from_mins < 0 || row.to_mins < 0)) {
					layout = hourBandStyle(parseHourMinutes(row.from), parseHourMinutes(row.to));
				}
				if (rangeNode) {
					rangeNode.textContent = has ? row.from + '–' + row.to : '';
					rangeNode.hidden = !has;
				}
				if (track) {
					track.hidden = !has;
				}
				if (band) {
					if (layout && layout.hours) {
						band.setAttribute('style', layout.hours);
					} else {
						band.removeAttribute('style');
					}
				}
			});
			if (empty) {
				empty.hidden = any;
				if (!any) {
					empty.textContent = settings.meetEmpty || '';
				}
			}
		});
	}

	function paintFree() {
		var wraps = document.querySelectorAll('.ts-free');
		if (!wraps.length) {
			return;
		}
		var rows = Array.isArray(lastFree) ? lastFree : [];
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-free-list');
			var empty = wrap.querySelector('.ts-free-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-free-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-free-name', row.name || '');
					appendText(li, 'team-status-emoji', row.emoji || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function personNeedsHelp(id) {
		return lastHelp.some(function (row) {
			return String(row.id) === String(id);
		});
	}

	function fillHelpBadges() {
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var asking = personNeedsHelp(node.getAttribute('data-team-user'));
			node.classList.toggle('ts-help-card', asking);
			node.setAttribute('data-ts-help', asking ? '1' : '0');
			var badge = node.querySelector('.ts-help-badge');
			if (badge) {
				badge.hidden = !asking;
			}
		});
		if (hub) {
			var asking = personNeedsHelp(settings.currentId || 0);
			hub.classList.toggle('ts-hub-help', asking);
			if (asking) {
				hub.classList.remove('ts-hub-dnd');
				hub.classList.remove('ts-hub-quiet');
			}
		}
	}

	function paintHelp() {
		var wraps = document.querySelectorAll('.ts-help');
		if (!wraps.length) {
			fillHelpBadges();
			return;
		}
		var rows = Array.isArray(lastHelp) ? lastHelp : [];
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-help-list');
			var empty = wrap.querySelector('.ts-help-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-help-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-help-name', row.name || '');
					appendText(li, 'team-status-emoji', row.emoji || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
		fillHelpBadges();
	}

	function paintBlocks() {
		var wraps = document.querySelectorAll('.ts-blocks');
		if (!wraps.length) {
			return;
		}
		var rows = [];
		rosterPeople().forEach(function (person) {
			var row = blocks[String(person.id)];
			if (!row || !row.items || !row.items.length) {
				return;
			}
			rows.push({
				id: person.id,
				name: person.name,
				text: row.items[0] || row.text || ''
			});
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-blocks-list');
			var empty = wrap.querySelector('.ts-blocks-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-block-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-block-name', row.name || '');
					appendText(li, 'ts-block-note', row.text || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function paintYouBlocks() {
		var list = document.getElementById('team-status-blocks');
		if (!list) {
			return;
		}
		var mine = blocks[String(settings.currentId || '')];
		var items = mine && Array.isArray(mine.items) ? mine.items : [];
		while (list.firstChild) {
			list.removeChild(list.firstChild);
		}
		items.forEach(function (line) {
			var li = document.createElement('li');
			li.setAttribute('data-ts-block', line);
			appendText(li, 'ts-block-item', line);
			var drop = document.createElement('button');
			drop.type = 'button';
			drop.className = 'ts-block-drop';
			drop.setAttribute('data-ts-block-drop', line);
			drop.textContent = settings.blockRemove || 'Remove';
			li.appendChild(drop);
			list.appendChild(li);
		});
		list.hidden = items.length === 0;
	}

	function fillBacks() {
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			var row = lastBacks[card.getAttribute('data-team-user')];
			var node = card.querySelector('.ts-card-back');
			if (!node) {
				return;
			}
			if (!row || !row.label) {
				node.textContent = '';
				node.hidden = true;
				return;
			}
			node.textContent = row.label;
			node.hidden = false;
		});
		document.querySelectorAll('.ts-user-status').forEach(function (wrap) {
			var pill = wrap.querySelector('.ts-user-pill[data-team-user]');
			var node = wrap.querySelector('.ts-user-back');
			if (!pill || !node) {
				return;
			}
			var row = lastBacks[pill.getAttribute('data-team-user')];
			if (!row || !row.label) {
				node.textContent = '';
				node.hidden = true;
				return;
			}
			node.textContent = row.label;
			node.hidden = false;
		});
	}

	function paintBacks() {
		var wraps = document.querySelectorAll('.ts-backs');
		var rows = [];
		Object.keys(lastBacks).forEach(function (id) {
			var row = lastBacks[id];
			if (!row || !row.label) {
				return;
			}
			var name = '';
			var emoji = '';
			document.querySelectorAll('.ts-card[data-team-user="' + id + '"]').forEach(function (card) {
				if (!name) {
					name = card.getAttribute('data-ts-name') || '';
				}
				var emojiNode = card.querySelector('.team-status-emoji');
				if (emojiNode && !emoji) {
					emoji = emojiNode.textContent || '';
				}
			});
			rows.push({ id: id, name: name, emoji: emoji, label: row.label });
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-backs-list');
			var empty = wrap.querySelector('.ts-backs-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-back-chip';
					li.setAttribute('data-team-user', String(row.id || ''));
					var chrome = personChrome(row);
					var avatar = document.createElement('span');
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					var presence = document.createElement('span');
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					li.appendChild(avatar);
					appendText(li, 'ts-back-name', row.name || '');
					appendText(li, 'ts-back-when', row.label || '');
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
		fillBacks();
	}

	function fillSeen(card) {
		if (!card) {
			return;
		}
		var node = card.querySelector('.ts-card-seen');
		if (!node) {
			return;
		}
		var online = card.getAttribute('data-online') === '1';
		var label = seen[card.getAttribute('data-team-user')] || '';
		node.textContent = online ? '' : label;
		node.hidden = online || !label;
	}

	function fillUserSeen(pill) {
		if (!pill) {
			return;
		}
		var wrap = pill.closest('.ts-user-status');
		var node = wrap ? wrap.querySelector('.ts-user-seen') : null;
		if (!node) {
			return;
		}
		var online = pill.getAttribute('data-online') === '1';
		var label = seen[pill.getAttribute('data-team-user')] || '';
		node.textContent = online ? '' : label;
		node.hidden = online || !label;
	}

	function applySeen(map) {
		seen = map || {};
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			fillSeen(card);
		});
		document.querySelectorAll('.ts-user-pill[data-team-user]').forEach(function (pill) {
			fillUserSeen(pill);
		});
	}

	function weekDayKey(at) {
		var date = new Date((at || 0) * 1000);
		try {
			return date.toLocaleDateString('en-CA', { timeZone: settings.siteTz || undefined });
		} catch (err) {
			var month = String(date.getMonth() + 1);
			var day = String(date.getDate());
			if (month.length < 2) {
				month = '0' + month;
			}
			if (day.length < 2) {
				day = '0' + day;
			}
			return date.getFullYear() + '-' + month + '-' + day;
		}
	}

	function viewerName() {
		var card = document.querySelector('.ts-card.ts-you');
		return card ? (card.getAttribute('data-ts-name') || '') : '';
	}

	function rememberWeekEvent(data) {
		if (!data || !settings.currentId) {
			return;
		}
		weekEvents.unshift({
			id: settings.currentId,
			name: viewerName(),
			key: data.key || '',
			emoji: data.emoji || '',
			label: data.label || '',
			note: data.note || '',
			at: Math.floor(Date.now() / 1000)
		});
		paintWeek(weekEvents);
	}

	function paintHolidayMarks() {
		var set = {};
		lastHolidays.forEach(function (day) {
			set[day] = true;
		});
		document.querySelectorAll('.ts-week-day[data-ts-day], .ts-month-day[data-ts-day]').forEach(function (col) {
			var day = col.getAttribute('data-ts-day') || '';
			var on = Boolean(set[day]);
			if (on) {
				col.classList.add('is-holiday');
			} else {
				col.classList.remove('is-holiday');
			}
			var mark = col.querySelector('.ts-week-holiday, .ts-month-holiday');
			if (!mark) {
				return;
			}
			if (on) {
				mark.removeAttribute('hidden');
			} else {
				mark.setAttribute('hidden', '');
			}
		});
	}

	function paintHolidays() {
		paintHolidayMarks();
		var wraps = document.querySelectorAll('.ts-holidays');
		if (!wraps.length) {
			return;
		}
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-holidays-list');
			var empty = wrap.querySelector('.ts-holidays-empty');
			if (!list) {
				return;
			}
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			lastHolidays.forEach(function (day) {
				var li = document.createElement('li');
				var btn = document.createElement('button');
				li.className = 'ts-holiday-chip';
				li.setAttribute('data-ts-day', day);
				appendText(li, 'ts-holiday-day', day);
				btn.type = 'button';
				btn.className = 'ts-holiday-clear';
				btn.setAttribute('data-ts-day', day);
				btn.textContent = settings.holidayRemove || 'Remove';
				li.appendChild(btn);
				list.appendChild(li);
			});
			list.hidden = lastHolidays.length < 1;
			if (empty) {
				empty.hidden = lastHolidays.length > 0;
				if (lastHolidays.length < 1) {
					empty.textContent = settings.holidayEmpty || '';
				}
			}
		});
	}

	function applyHolidays(list, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < holidayHoldUntil) {
			return;
		}
		lastHolidays = asHolidays(list);
		paintHolidays();
	}

	function dutyCoversDay(row, day) {
		return Boolean(row && row.from && row.to && row.from <= day && day <= row.to);
	}

	function personOnDuty(id) {
		var today = settings.siteToday || '';
		return lastDuty.some(function (row) {
			return String(row.user) === String(id) && dutyCoversDay(row, today);
		});
	}

	function fillDutyBadges() {
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var on = personOnDuty(node.getAttribute('data-team-user'));
			node.classList.toggle('ts-duty-card', on);
			node.setAttribute('data-ts-duty', on ? '1' : '0');
			var badge = node.querySelector('.ts-duty-badge');
			if (badge) {
				badge.hidden = !on;
				if (on) {
					badge.textContent = settings.dutyLabel || 'On call';
				}
			}
		});
		if (hub) {
			hub.classList.toggle('ts-hub-duty', personOnDuty(settings.currentId || 0));
		}
	}

	function paintDutyMarks() {
		document.querySelectorAll('.ts-week-day[data-ts-day], .ts-month-day[data-ts-day]').forEach(function (col) {
			var day = col.getAttribute('data-ts-day') || '';
			var on = lastDuty.some(function (row) {
				return dutyCoversDay(row, day);
			});
			if (on) {
				col.classList.add('is-duty');
			} else {
				col.classList.remove('is-duty');
			}
			var mark = col.querySelector('.ts-week-duty, .ts-month-duty');
			if (!mark) {
				return;
			}
			if (on) {
				mark.removeAttribute('hidden');
			} else {
				mark.setAttribute('hidden', '');
			}
		});
	}

	function paintDuty() {
		paintDutyMarks();
		fillDutyBadges();
		var wraps = document.querySelectorAll('.ts-duty');
		if (!wraps.length) {
			return;
		}
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-duty-list');
			var empty = wrap.querySelector('.ts-duty-empty');
			var today = settings.siteToday || '';
			if (!list) {
				return;
			}
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			lastDuty.forEach(function (row) {
				var li = document.createElement('li');
				var chrome = personChrome({ id: row.user, name: row.name });
				var avatar = document.createElement('span');
				var presence = document.createElement('span');
				var btn = document.createElement('button');
				var when = row.from === row.to ? row.from : row.from + '–' + row.to;
				li.className = 'ts-duty-chip' + (dutyCoversDay(row, today) ? ' is-now' : '');
				li.setAttribute('data-team-user', String(row.user || ''));
				li.setAttribute('data-ts-from', row.from);
				avatar.className = 'ts-avatar';
				avatar.setAttribute('aria-hidden', 'true');
				avatar.style.setProperty('--ts-hue', String(chrome.hue));
				avatar.appendChild(document.createTextNode(chrome.initials));
				presence.className = 'ts-presence';
				avatar.appendChild(presence);
				li.appendChild(avatar);
				appendText(li, 'ts-duty-name', row.name || '');
				appendText(li, 'ts-duty-when', when);
				btn.type = 'button';
				btn.className = 'ts-duty-clear';
				btn.setAttribute('data-team-user', String(row.user || ''));
				btn.setAttribute('data-ts-from', row.from);
				btn.textContent = settings.dutyRemove || 'Remove';
				li.appendChild(btn);
				list.appendChild(li);
			});
			list.hidden = lastDuty.length < 1;
			if (empty) {
				empty.hidden = lastDuty.length > 0;
				if (lastDuty.length < 1) {
					empty.textContent = settings.dutyEmpty || '';
				}
			}
		});
	}

	function applyDuty(list, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < dutyHoldUntil) {
			return;
		}
		lastDuty = asDutyRows(list);
		paintDuty();
	}

	function roomLabel(name) {
		var template = settings.roomIn || 'In %s';
		return template.replace('%s', name);
	}

	function personRoom(id) {
		var found = '';
		var want = Number(id);
		lastRooms.forEach(function (row) {
			(row.people || []).forEach(function (person) {
				if (Number(person.id) === want) {
					found = row.name;
				}
			});
		});
		return found;
	}

	function fillRoomBadges() {
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var name = personRoom(node.getAttribute('data-team-user'));
			node.classList.toggle('ts-room-card', Boolean(name));
			var badge = node.querySelector('.ts-room-badge');
			if (badge) {
				badge.hidden = !name;
				if (name) {
					badge.textContent = roomLabel(name);
				}
			}
		});
	}

	function fillRoomField() {
		var input = document.getElementById('team-status-room');
		if (!input || document.activeElement === input) {
			return;
		}
		input.value = personRoom(settings.currentId || 0);
	}

	function paintRooms() {
		fillRoomBadges();
		fillRoomField();
		var wraps = document.querySelectorAll('.ts-rooms');
		if (!wraps.length) {
			return;
		}
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-rooms-list');
			var empty = wrap.querySelector('.ts-rooms-empty');
			var mine = Number(settings.currentId || 0);
			if (!list) {
				return;
			}
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			lastRooms.forEach(function (row) {
				var li = document.createElement('li');
				var title = document.createElement('span');
				var people = document.createElement('ul');
				var inRoom = false;
				li.className = 'ts-room-group';
				li.setAttribute('data-ts-room', row.name);
				title.className = 'ts-room-title';
				title.textContent = row.name;
				li.appendChild(title);
				people.className = 'ts-room-people';
				(row.people || []).forEach(function (person) {
					var chip = document.createElement('li');
					var chrome = personChrome(person);
					var avatar = document.createElement('span');
					var presence = document.createElement('span');
					chip.className = 'ts-room-chip';
					chip.setAttribute('data-team-user', String(person.id || ''));
					avatar.className = 'ts-avatar';
					avatar.setAttribute('aria-hidden', 'true');
					avatar.style.setProperty('--ts-hue', String(chrome.hue));
					avatar.appendChild(document.createTextNode(chrome.initials));
					presence.className = 'ts-presence';
					avatar.appendChild(presence);
					chip.appendChild(avatar);
					appendText(chip, 'ts-room-who', person.name || '');
					people.appendChild(chip);
					if (Number(person.id) === mine) {
						inRoom = true;
					}
				});
				li.appendChild(people);
				if (inRoom) {
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'ts-room-leave';
					btn.setAttribute('data-ts-room', row.name);
					btn.textContent = settings.roomLeave || 'Leave';
					li.appendChild(btn);
				}
				list.appendChild(li);
			});
			list.hidden = lastRooms.length < 1;
			if (empty) {
				empty.hidden = lastRooms.length > 0;
				if (lastRooms.length < 1) {
					empty.textContent = settings.roomEmpty || '';
				}
			}
		});
	}

	function applyRooms(list, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < roomHoldUntil) {
			return;
		}
		lastRooms = asRoomRows(list);
		paintRooms();
	}

	function paintBulletin() {
		var wraps = document.querySelectorAll('.ts-bulletin');
		if (!wraps.length) {
			return;
		}
		var has = Boolean(lastBulletin.text);
		wraps.forEach(function (wrap) {
			var body = wrap.querySelector('.ts-bulletin-body');
			var text = wrap.querySelector('.ts-bulletin-text');
			var by = wrap.querySelector('.ts-bulletin-by');
			var empty = wrap.querySelector('.ts-bulletin-empty');
			if (text) {
				text.textContent = lastBulletin.text || '';
			}
			if (by) {
				by.textContent = lastBulletin.name || '';
				by.hidden = !lastBulletin.name;
			}
			if (body) {
				body.hidden = !has;
			}
			if (empty) {
				empty.hidden = has;
				if (!has) {
					empty.textContent = settings.bulletinEmpty || '';
				}
			}
		});
		var field = document.getElementById('team-status-bulletin');
		if (field && document.activeElement !== field) {
			field.value = lastBulletin.text || '';
		}
	}

	function applyBulletin(row, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < bulletinHoldUntil) {
			return;
		}
		lastBulletin = asBulletin(row);
		paintBulletin();
	}

	function paintAvail() {
		var wraps = document.querySelectorAll('.ts-avail');
		if (!wraps.length) {
			return;
		}
		var today = settings.siteToday || '';
		wraps.forEach(function (wrap) {
			var body = wrap.querySelector('.ts-avail-body');
			var head = wrap.querySelector('.ts-avail-head');
			if (head) {
				head.querySelectorAll('.ts-avail-dow[data-ts-day]').forEach(function (node) {
					if ((node.getAttribute('data-ts-day') || '') === today) {
						node.classList.add('is-today');
					} else {
						node.classList.remove('is-today');
					}
				});
			}
			if (!body) {
				return;
			}
			while (body.firstChild) {
				body.removeChild(body.firstChild);
			}
			lastAvail.forEach(function (row) {
				var line = document.createElement('div');
				var who = document.createElement('span');
				var chrome = personChrome(row);
				var avatar = document.createElement('span');
				var presence = document.createElement('span');
				line.className = 'ts-avail-row';
				line.setAttribute('data-team-user', String(row.id || ''));
				who.className = 'ts-avail-who';
				avatar.className = 'ts-avatar';
				avatar.setAttribute('aria-hidden', 'true');
				avatar.style.setProperty('--ts-hue', String(chrome.hue));
				avatar.appendChild(document.createTextNode(chrome.initials));
				presence.className = 'ts-presence';
				avatar.appendChild(presence);
				who.appendChild(avatar);
				appendText(who, 'ts-avail-name', row.name || '');
				line.appendChild(who);
				(row.days || []).forEach(function (cell) {
					var node = document.createElement('span');
					var kind = cell.kind || 'open';
					node.className = 'ts-avail-cell is-' + kind;
					if (cell.duty) {
						node.classList.add('is-duty');
					}
					if (cell.day === today) {
						node.classList.add('is-today');
					}
					node.setAttribute('data-ts-day', cell.day || '');
					node.setAttribute('data-team-user', String(row.id || ''));
					appendText(node, 'ts-avail-kind', cell.label || '');
					if (cell.duty) {
						appendText(node, 'ts-avail-duty', settings.dutyLabel || 'On call');
					}
					line.appendChild(node);
				});
				body.appendChild(line);
			});
		});
	}

	function applyAvail(list) {
		lastAvail = asAvailRows(list);
		paintAvail();
	}

	function paintWeek(events) {
		document.querySelectorAll('.ts-week').forEach(function (board) {
			board.querySelectorAll('.ts-week-events').forEach(function (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
			});
			(events || []).forEach(function (event) {
				var col = board.querySelector('.ts-week-day[data-ts-day="' + weekDayKey(event.at) + '"]');
				var list = col ? col.querySelector('.ts-week-events') : null;
				if (!list) {
					return;
				}
				var li = document.createElement('li');
				li.className = 'ts-week-event';
				li.setAttribute('data-team-user', String(event.id || ''));
				var chrome = personChrome({ id: event.id, name: event.name });
				li.style.setProperty('--ts-hue', String(chrome.hue));
				appendText(li, 'ts-week-who', event.name || '');
				appendText(li, 'team-status-emoji', event.emoji || '');
				appendText(li, 'team-status-label', event.label || '');
				list.appendChild(li);
			});
			paintWeekOoo(oooWeek, board);
			paintWeekPlans(planWeek, board);
			paintWeekHours(board);
		});
		paintDutyMarks();
		paintFeed(events);
	}

	function paintFeed(events) {
		var wraps = document.querySelectorAll('.ts-feed');
		if (!wraps.length) {
			return;
		}
		var cap = parseInt(String(settings.feedMax || 12), 10) || 12;
		var rows = (events || weekEvents || []).slice().sort(function (a, b) {
			return (b.at || 0) - (a.at || 0);
		}).slice(0, cap);
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-feed-list');
			var empty = wrap.querySelector('.ts-feed-empty');
			if (!list) {
				return;
			}
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			rows.forEach(function (event) {
				var li = document.createElement('li');
				var whenEl;
				li.className = 'ts-feed-row';
				li.setAttribute('data-team-user', String(event.id || ''));
				li.style.setProperty('--ts-hue', String(personChrome({ id: event.id, name: event.name }).hue));
				appendText(li, 'ts-feed-when', formatUpcomingWhen(event.at));
				whenEl = li.querySelector('.ts-feed-when');
				if (whenEl) {
					whenEl.setAttribute('dir', 'ltr');
				}
				appendText(li, 'ts-week-who', event.name || '');
				appendText(li, 'team-status-emoji', event.emoji || '');
				appendText(li, 'team-status-label', event.label || '');
				if (event.note) {
					appendText(li, 'team-status-note', event.note);
				}
				list.appendChild(li);
			});
			if (rows.length) {
				list.removeAttribute('hidden');
				if (empty) {
					empty.setAttribute('hidden', '');
				}
			} else {
				list.setAttribute('hidden', '');
				if (empty) {
					empty.removeAttribute('hidden');
					empty.textContent = settings.feedEmpty || '';
				}
			}
		});
	}

	function parseHourMinutes(value) {
		var match = /^(\d{2}):(\d{2})$/.exec(String(value || ''));
		if (!match) {
			return -1;
		}
		return parseInt(match[1], 10) * 60 + parseInt(match[2], 10);
	}

	function hourBandStyle(fromMins, toMins) {
		function pct(mins) {
			if (mins <= 0) {
				return 0;
			}
			if (mins >= 1440) {
				return 100;
			}
			return (mins / 1440) * 100;
		}
		if (fromMins < 0 || toMins < 0) {
			return null;
		}
		if (fromMins === toMins) {
			return { hours: 'left:0%;width:100%;', hours2: '', split: false };
		}
		if (fromMins < toMins) {
			return {
				hours: 'left:' + pct(fromMins).toFixed(4) + '%;width:' + pct(toMins - fromMins).toFixed(4) + '%;',
				hours2: '',
				split: false
			};
		}
		return {
			hours: 'left:' + pct(fromMins).toFixed(4) + '%;width:' + pct(1440 - fromMins).toFixed(4) + '%;',
			hours2: 'left:0;width:' + pct(toMins).toFixed(4) + '%;',
			split: true
		};
	}

	function weekdayFromDayKey(day) {
		var parts = String(day || '').split('-');
		if (parts.length !== 3) {
			return -1;
		}
		return new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 12, 0, 0)).getUTCDay();
	}

	function hoursForDay(row, dayKey) {
		var w = weekdayFromDayKey(dayKey);
		var days = row && row.days && typeof row.days === 'object' && !Array.isArray(row.days) ? row.days : {};
		var slot = days[String(w)] || days[w];
		if (slot && slot.off) {
			return null;
		}
		if (slot && slot.from && slot.to) {
			return { from: slot.from, to: slot.to };
		}
		if (row && row.from && row.to) {
			return { from: row.from, to: row.to };
		}
		return null;
	}

	function paintWeekHours(board) {
		var boards = board ? [board] : Array.prototype.slice.call(document.querySelectorAll('.ts-week'));
		var roster = lastEditorTeam && lastEditorTeam.length ? lastEditorTeam : settings.roster || [];
		boards.forEach(function (node) {
			node.querySelectorAll('.ts-week-day').forEach(function (col) {
				var dayKey = col.getAttribute('data-ts-day') || '';
				var list = col.querySelector('.ts-week-hours-list');
				if (!list) {
					return;
				}
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				roster.forEach(function (person) {
					var id = String(person.id || '');
					var win = hoursForDay(times[id], dayKey);
					if (!win) {
						return;
					}
					var layout = hourBandStyle(parseHourMinutes(win.from), parseHourMinutes(win.to));
					if (!layout) {
						return;
					}
					var li = document.createElement('li');
					li.className = 'ts-week-hours';
					li.setAttribute('data-team-user', id);
					appendText(li, 'ts-week-who', person.name || '');
					var track = document.createElement('span');
					track.className = 'ts-week-hours-track';
					track.setAttribute('dir', 'ltr');
					var band = document.createElement('span');
					band.className = 'ts-day-hours';
					if (layout.hours) {
						band.setAttribute('style', layout.hours);
					}
					track.appendChild(band);
					var band2 = document.createElement('span');
					band2.className = 'ts-day-hours ts-day-hours-2';
					if (layout.split && layout.hours2) {
						band2.setAttribute('style', layout.hours2);
					} else {
						band2.hidden = true;
					}
					track.appendChild(band2);
					li.appendChild(track);
					appendText(li, 'ts-week-hours-range', win.from + '–' + win.to);
					list.appendChild(li);
				});
			});
		});
	}

	function paintWeekOoo(rows, board) {
		var boards = board ? [board] : Array.prototype.slice.call(document.querySelectorAll('.ts-week'));
		boards.forEach(function (node) {
			node.querySelectorAll('.ts-week-ooo-list').forEach(function (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
			});
			(rows || []).forEach(function (row) {
				if (!row || !row.from || !row.to) {
					return;
				}
				node.querySelectorAll('.ts-week-day').forEach(function (col) {
					var day = col.getAttribute('data-ts-day') || '';
					if (day < row.from || day > row.to) {
						return;
					}
					var list = col.querySelector('.ts-week-ooo-list');
					if (!list) {
						return;
					}
					var li = document.createElement('li');
					li.className = 'ts-week-ooo';
					li.setAttribute('data-team-user', String(row.id || ''));
					appendText(li, 'ts-week-who', row.name || '');
					appendText(li, 'ts-ooo-badge', settings.oooLabel || 'OOO');
					if (row.note) {
						appendText(li, 'ts-week-ooo-note', row.note);
					}
					if (row.coverName) {
						appendText(li, 'ts-week-ooo-cover', (settings.coveredBy || 'Covered by %s').replace('%s', row.coverName));
					}
					list.appendChild(li);
				});
			});
		});
	}

	function applyWeekOoo(rows, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < oooHoldUntil) {
			return;
		}
		oooWeek = Array.isArray(rows) ? rows.slice() : [];
		paintWeekOoo(oooWeek);
	}

	function paintMonthOoo(rows) {
		var listed = Array.isArray(rows) ? rows : monthOoo;
		document.querySelectorAll('.ts-month').forEach(function (board) {
			board.querySelectorAll('.ts-month-ooo-list').forEach(function (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
			});
			(listed || []).forEach(function (row) {
				if (!row || !row.from || !row.to) {
					return;
				}
				board.querySelectorAll('.ts-month-day[data-ts-day]').forEach(function (col) {
					var day = col.getAttribute('data-ts-day') || '';
					var list = col.querySelector('.ts-month-ooo-list');
					if (!list || day < row.from || day > row.to) {
						return;
					}
					var li = document.createElement('li');
					li.className = 'ts-month-ooo';
					li.setAttribute('data-team-user', String(row.id || ''));
					appendText(li, 'ts-week-who', row.name || '');
					appendText(li, 'ts-ooo-badge', settings.oooLabel || 'OOO');
					list.appendChild(li);
				});
			});
		});
	}

	function paintMonthPlans(rows) {
		var listed = Array.isArray(rows) ? rows : monthPlans;
		document.querySelectorAll('.ts-month').forEach(function (board) {
			board.querySelectorAll('.ts-month-plan-list').forEach(function (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
			});
			(listed || []).forEach(function (row) {
				if (!row || !row.at) {
					return;
				}
				var day = row.day || weekDayKey(row.at);
				var col = board.querySelector('.ts-month-day[data-ts-day="' + day + '"]');
				var list = col ? col.querySelector('.ts-month-plan-list') : null;
				if (!list) {
					return;
				}
				var li = document.createElement('li');
				li.className = 'ts-month-plan';
				li.setAttribute('data-team-user', String(row.id || ''));
				appendText(li, 'team-status-emoji', row.emoji || '');
				appendText(li, 'team-status-label', row.label || '');
				list.appendChild(li);
			});
		});
	}

	function applyMonthOoo(rows, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < oooHoldUntil) {
			return;
		}
		monthOoo = Array.isArray(rows) ? rows.slice() : [];
		paintMonthOoo(monthOoo);
	}

	function applyMonthPlans(rows, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < planHoldUntil) {
			return;
		}
		monthPlans = Array.isArray(rows) ? rows.slice() : [];
		paintMonthPlans(monthPlans);
	}

	function repeatLabel(repeat) {
		if (repeat === 'daily') {
			return settings.repeatDaily || 'Every day';
		}
		if (repeat === 'weekly') {
			return settings.repeatWeekly || 'Every week';
		}
		return '';
	}

	function paintRepeatBadge(parent, repeat) {
		var text = repeatLabel(repeat);
		if (!parent || !text) {
			return;
		}
		appendText(parent, 'ts-repeat-badge', text);
	}

	function formatPlanWhen(at) {
		var stamp = (at || 0) * 1000;
		if (!stamp) {
			return '';
		}
		try {
			return new Date(stamp).toLocaleTimeString([], {
				hour: '2-digit',
				minute: '2-digit',
				timeZone: settings.siteTz || undefined
			});
		} catch (err) {
			return '';
		}
	}

	function paintWeekPlans(rows, board) {
		var boards = board ? [board] : Array.prototype.slice.call(document.querySelectorAll('.ts-week'));
		boards.forEach(function (node) {
			node.querySelectorAll('.ts-week-plan-list').forEach(function (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
			});
			(rows || []).forEach(function (row) {
				if (!row || !row.at) {
					return;
				}
				var day = row.day || weekDayKey(row.at);
				var col = node.querySelector('.ts-week-day[data-ts-day="' + day + '"]');
				var list = col ? col.querySelector('.ts-week-plan-list') : null;
				if (!list) {
					return;
				}
				var li = document.createElement('li');
				li.className = 'ts-week-plan';
				li.setAttribute('data-team-user', String(row.id || ''));
				appendText(li, 'ts-week-who', row.name || '');
				appendText(li, 'ts-plan-badge', settings.planWeekLabel || 'Scheduled');
				appendText(li, 'team-status-emoji', row.emoji || '');
				appendText(li, 'team-status-label', row.label || '');
				var when = formatPlanWhen(row.at);
				if (when) {
					appendText(li, 'ts-week-plan-when', when);
				}
				paintRepeatBadge(li, row.repeat);
				list.appendChild(li);
			});
		});
	}

	function applyWeekPlans(rows, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < planHoldUntil) {
			return;
		}
		planWeek = Array.isArray(rows) ? rows.slice() : [];
		paintWeekPlans(planWeek);
		paintToday();
		paintDay();
	}

	function pushWeekPlan(row) {
		if (!row || !row.at) {
			return;
		}
		planWeek.push({
			id: settings.currentId,
			name: viewerName(),
			key: row.key || '',
			emoji: row.emoji || '',
			label: row.label || '',
			note: row.note || '',
			at: row.at,
			day: weekDayKey(row.at),
			repeat: row.repeat || ''
		});
	}

	function rememberViewerPlans(plan, queue) {
		var mine = String(settings.currentId || '');
		planWeek = (planWeek || []).filter(function (row) {
			return String(row.id) !== mine;
		});
		pushWeekPlan(plan);
		(queue || []).forEach(pushWeekPlan);
		paintWeekPlans(planWeek);
		monthPlans = (monthPlans || []).filter(function (row) {
			return String(row.id) !== mine;
		});
		if (plan && plan.at) {
			monthPlans.push({
				id: settings.currentId,
				name: viewerName(),
				key: plan.key || '',
				emoji: plan.emoji || '',
				label: plan.label || '',
				note: plan.note || '',
				at: plan.at,
				day: weekDayKey(plan.at),
				repeat: plan.repeat || ''
			});
		}
		(queue || []).forEach(function (row) {
			if (!row || !row.at) {
				return;
			}
			monthPlans.push({
				id: settings.currentId,
				name: viewerName(),
				key: row.key || '',
				emoji: row.emoji || '',
				label: row.label || '',
				note: row.note || '',
				at: row.at,
				day: weekDayKey(row.at),
				repeat: row.repeat || ''
			});
		});
		paintMonthPlans(monthPlans);
		paintToday();
		paintDay();
	}

	function rememberWeekPlan(plan) {
		rememberViewerPlans(plan, lastQueue);
	}

	function rememberWeekOoo(range) {
		var mine = String(settings.currentId || '');
		oooWeek = (oooWeek || []).filter(function (row) {
			return String(row.id) !== mine;
		});
		if (range && range.from && range.to) {
			oooWeek.push({
				id: settings.currentId,
				name: viewerName(),
				from: range.from,
				to: range.to,
				note: range.note || '',
				cover: range.cover || '',
				coverName: range.coverName || coverNameFromId(range.cover)
			});
		}
		paintWeekOoo(oooWeek);
		monthOoo = (monthOoo || []).filter(function (row) {
			return String(row.id) !== mine;
		});
		if (range && range.from && range.to) {
			monthOoo.push({
				id: settings.currentId,
				name: viewerName(),
				from: range.from,
				to: range.to,
				note: range.note || '',
				cover: range.cover || '',
				coverName: range.coverName || coverNameFromId(range.cover)
			});
		}
		paintMonthOoo(monthOoo);
	}

	function applyScreens(map) {
		screens = map || {};
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			fillEditing(card.querySelector('.ts-card-editing'), screens[card.getAttribute('data-team-user')]);
		});
		applyPostEditors();
	}

	function applyPostEditors() {
		document.querySelectorAll('.ts-post-editors[data-ts-post]').forEach(function (slot) {
			var postId = String(slot.getAttribute('data-ts-post') || '');
			var people = [];
			(lastEditorTeam || []).forEach(function (person) {
				if (!person || !person.online) {
					return;
				}
				var screen = screens[String(person.id)] || {};
				if (!screen.id || String(screen.id) !== postId) {
					return;
				}
				people.push(person);
			});
			while (slot.firstChild) {
				slot.removeChild(slot.firstChild);
			}
			people.forEach(function (person) {
				var chrome = personChrome(person);
				var pill = document.createElement('span');
				pill.className = 'ts-here-pill';
				pill.setAttribute('data-team-user', String(person.id));
				var avatar = document.createElement('span');
				avatar.className = 'ts-avatar';
				avatar.setAttribute('aria-hidden', 'true');
				avatar.style.setProperty('--ts-hue', String(chrome.hue));
				avatar.textContent = chrome.initials;
				var name = document.createElement('span');
				name.className = 'ts-here-name';
				name.textContent = person.name || '';
				pill.appendChild(avatar);
				pill.appendChild(name);
				slot.appendChild(pill);
			});
			slot.hidden = people.length === 0;
		});
	}

	function applyClocks(map) {
		clocks = map || {};
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			var node = card.querySelector('[data-ts-countdown]');
			if (!node) {
				return;
			}
			var stamp = clocks[card.getAttribute('data-team-user')];
			node.setAttribute('data-ts-expires', stamp ? String(stamp) : '0');
		});
		paintClocks();
	}

	function createCard(person) {
		var chrome = personChrome(person);
		var row = document.createElement('div');
		row.className = 'ts-card';
		row.setAttribute('data-team-user', String(person.id));
		row.setAttribute('data-online', person.online ? '1' : '0');
		row.setAttribute('data-ts-name', person.name);
		row.setAttribute('data-ts-role', chrome.role);
		var flag = flags[String(person.id)] || {};
		row.setAttribute('data-ts-dnd', flag.dnd ? '1' : '0');
		if (flag.dnd) {
			row.classList.add('ts-dnd');
		}
		row.setAttribute('data-ts-quiet', personIsQuiet(person.id) ? '1' : '0');
		if (personIsQuiet(person.id)) {
			row.classList.add('ts-quiet-card');
		}
		var away = ooo[String(person.id)];
		row.setAttribute('data-ts-ooo', away ? '1' : '0');
		if (away) {
			row.classList.add('ts-ooo');
		}
		var asking = personNeedsHelp(person.id);
		row.setAttribute('data-ts-help', asking ? '1' : '0');
		if (asking) {
			row.classList.add('ts-help-card');
		}
		var blockRow = blocks[String(person.id)];
		var blockItems = blockRow && blockRow.items ? blockRow.items : [];
		if (blockItems.length) {
			row.classList.add('ts-block-card');
		}
		row.setAttribute('data-ts-duty', personOnDuty(person.id) ? '1' : '0');
		var squadRow = squads[String(person.id)];
		row.setAttribute('data-ts-squad', squadRow && squadRow.key ? squadRow.key : '');
		var skillRow = skills[String(person.id)];
		row.setAttribute('data-ts-skills', skillRow && skillRow.keys ? skillRow.keys.join(' ') : '');
		if (settings.currentId && Number(person.id) === Number(settings.currentId)) {
			row.classList.add('ts-you');
		}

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
		var head = document.createElement('span');
		head.className = 'ts-card-head';
		appendText(head, 'team-status-name ts-card-name', person.name);
		if (row.classList.contains('ts-you')) {
			appendText(head, 'ts-you-badge', settings.youLabel || 'You');
		}
		body.appendChild(head);

		var when = document.createElement('span');
		when.className = 'ts-card-when';
		var timeRow = times[String(person.id)] || {};
		if (timeRow.tz) {
			when.setAttribute('data-ts-tz', timeRow.tz);
		}
		appendText(when, 'ts-card-clock', liveClock(timeRow));
		var off = appendText(when, 'ts-off-hours', settings.offHoursLabel || 'Off hours');
		off.hidden = !isOffHours(timeRow);
		body.appendChild(when);

		var meta = document.createElement('span');
		meta.className = 'ts-card-meta';
		appendText(meta, 'team-status-emoji', person.emoji);
		appendText(meta, 'team-status-label', person.label);
		var badge = appendText(meta, 'ts-dnd-badge', settings.dndLabel || 'DND');
		badge.hidden = !flag.dnd;
		var quietBadge = appendText(meta, 'ts-quiet-badge', settings.quietLabel || 'Quiet');
		quietBadge.hidden = !personIsQuiet(person.id);
		var helpBadge = appendText(meta, 'ts-help-badge', settings.helpLabel || 'Help');
		helpBadge.hidden = !personNeedsHelp(person.id);
		var dutyBadge = appendText(meta, 'ts-duty-badge', settings.dutyLabel || 'On call');
		dutyBadge.hidden = !personOnDuty(person.id);
		if (personOnDuty(person.id)) {
			row.classList.add('ts-duty-card');
		}
		var oooBadge = appendText(meta, 'ts-ooo-badge', settings.oooLabel || 'OOO');
		oooBadge.hidden = !away;
		var placeBadge = appendText(meta, 'ts-place-badge', '');
		placeBadge.hidden = true;
		var squadBadge = appendText(meta, 'ts-squad-badge', '');
		squadBadge.hidden = true;
		var skillBadge = appendText(meta, 'ts-skill-badge', '');
		skillBadge.hidden = true;
		var pairBadge = appendText(meta, 'ts-pair-badge', '');
		pairBadge.hidden = true;
		var roomBadge = appendText(meta, 'ts-room-badge', '');
		roomBadge.hidden = true;
		var blockBadge = appendText(meta, 'ts-block-badge', settings.blockLabel || 'Blocked');
		blockBadge.hidden = !blockItems.length;
		body.appendChild(meta);

		var note = appendText(body, 'team-status-note ts-card-note', person.note || '');
		if (!person.note) {
			note.hidden = true;
		}
		var focus = appendText(body, 'ts-card-standup', '');
		focus.hidden = true;
		var driving = appendText(body, 'ts-card-drive', '');
		driving.hidden = true;
		var blocked = appendText(body, 'ts-card-block', blockRow && blockRow.text ? blockRow.text : '');
		blocked.hidden = !(blockRow && blockRow.text);

		var editing = appendText(body, 'ts-card-editing', '');
		fillEditing(editing, screens[String(person.id)]);

		appendText(body, 'ts-card-seen', '');
		appendText(body, 'ts-cover', '');
		appendText(body, 'ts-card-handover', '');
		var backLine = appendText(body, 'ts-card-back', '');
		backLine.hidden = true;

		var countdown = document.createElement('span');
		countdown.className = 'ts-countdown';
		countdown.setAttribute('data-ts-countdown', '');
		var stamp = clocks[String(person.id)] || 0;
		countdown.setAttribute('data-ts-expires', stamp ? String(stamp) : '0');
		countdown.hidden = true;
		body.appendChild(countdown);

		var cheersWrap = document.createElement('span');
		cheersWrap.className = 'ts-cheers';
		cheersWrap.hidden = true;
		body.appendChild(cheersWrap);

		if (!row.classList.contains('ts-you')) {
			var bar = document.createElement('span');
			bar.className = 'ts-cheer-bar';
			var toggle = document.createElement('button');
			toggle.type = 'button';
			toggle.className = 'ts-cheer-toggle';
			toggle.setAttribute('aria-expanded', 'false');
			toggle.setAttribute('aria-label', settings.cheerLabel || 'React');
			toggle.textContent = settings.cheerLabel || 'React';
			var picks = document.createElement('span');
			picks.className = 'ts-cheer-picks';
			picks.hidden = true;
			var emojis = settings.cheerEmojis || {};
			Object.keys(emojis).forEach(function (key) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.setAttribute('data-ts-cheer', key);
				btn.setAttribute('aria-pressed', 'false');
				btn.setAttribute('aria-label', emojis[key]);
				btn.textContent = emojis[key];
				picks.appendChild(btn);
			});
			bar.appendChild(toggle);
			bar.appendChild(picks);
			body.appendChild(bar);
		}

		row.appendChild(avatar);
		row.appendChild(body);
		fillSeen(row);
		fillCover(row);
		fillCheerCard(row);
		return row;
	}

	function fillCheerCard(card) {
		var wrap = card.querySelector('.ts-cheers');
		if (!wrap) {
			return;
		}
		var id = card.getAttribute('data-team-user');
		var raw = (cheers && (cheers[id] || cheers[String(id)])) || [];
		var incoming = Array.isArray(raw)
			? raw
			: Object.keys(raw).map(function (k) {
					return raw[k];
			  });
		wrap.textContent = '';
		incoming.forEach(function (row) {
			if (!row) {
				return;
			}
			var chip = document.createElement('span');
			chip.className = 'ts-cheer';
			if (settings.currentId && Number(row.id) === Number(settings.currentId)) {
				chip.classList.add('is-mine');
			}
			chip.title = row.name || '';
			chip.textContent = row.emoji || '';
			wrap.appendChild(chip);
		});
		wrap.hidden = incoming.length === 0;
		var mine = '';
		incoming.forEach(function (row) {
			if (row && settings.currentId && Number(row.id) === Number(settings.currentId)) {
				mine = row.key || '';
			}
		});
		card.querySelectorAll('[data-ts-cheer]').forEach(function (btn) {
			btn.setAttribute('aria-pressed', btn.getAttribute('data-ts-cheer') === mine ? 'true' : 'false');
		});
	}

	function applyCheers(map, fromHeartbeat) {
		// An in-flight Heartbeat left before this reaction was saved and would wipe the chip.
		if (fromHeartbeat && Date.now() < cheersHoldUntil) {
			return;
		}
		cheers = map && !Array.isArray(map) ? map : {};
		document.querySelectorAll('.ts-card[data-team-user]').forEach(fillCheerCard);
	}

	function closeCheerPicks() {
		document.querySelectorAll('.ts-cheer-picks').forEach(function (node) {
			node.hidden = true;
		});
		document.querySelectorAll('.ts-cheer-toggle').forEach(function (node) {
			node.setAttribute('aria-expanded', 'false');
		});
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

	function paintHistory(items) {
		var wrap = document.querySelector('.ts-history-wrap');
		var list = document.getElementById('team-status-history');
		if (!list) {
			return;
		}
		list.textContent = '';
		(items || []).forEach(function (item) {
			var li = document.createElement('li');
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.setAttribute('data-ts-history-key', item.key || '');
			btn.setAttribute('data-ts-history-note', item.note || '');
			btn.setAttribute('data-ts-history-emoji', item.emoji || '');
			btn.setAttribute('data-ts-history-label', item.label || '');
			appendText(btn, 'team-status-emoji', item.emoji || '');
			appendText(btn, 'team-status-label', item.label || '');
			if (item.note) {
				appendText(btn, 'ts-history-note', item.note);
			}
			li.appendChild(btn);
			list.appendChild(li);
		});
		if (wrap) {
			wrap.hidden = !list.childElementCount;
		}
	}

	function cardHaystack(card) {
		return (
			(card.getAttribute('data-ts-name') || '') +
			' ' +
			(card.getAttribute('data-ts-role') || '') +
			' ' +
			(card.querySelector('.team-status-label') ? card.querySelector('.team-status-label').textContent : '') +
			' ' +
			(card.querySelector('.team-status-note') ? card.querySelector('.team-status-note').textContent : '') +
			' ' +
			(card.querySelector('.ts-card-editing') ? card.querySelector('.ts-card-editing').textContent : '') +
			' ' +
			(card.querySelector('.ts-off-hours') ? card.querySelector('.ts-off-hours').textContent : '') +
			' ' +
			(card.querySelector('.ts-card-seen') ? card.querySelector('.ts-card-seen').textContent : '') +
			' ' +
			(card.querySelector('.ts-you-badge') ? card.querySelector('.ts-you-badge').textContent : '') +
			' ' +
			(card.querySelector('.ts-cover') ? card.querySelector('.ts-cover').textContent : '')
		).toLowerCase();
	}

	function sortTeamCards(container, mode) {
		if (!container) {
			return;
		}
		var cards = Array.prototype.slice.call(container.querySelectorAll('.ts-card'));
		cards.sort(function (a, b) {
			var aYou = a.classList.contains('ts-you') ? 1 : 0;
			var bYou = b.classList.contains('ts-you') ? 1 : 0;
			if (aYou !== bYou) {
				return bYou - aYou;
			}
			if (mode === 'online') {
				var diff = Number(b.getAttribute('data-online')) - Number(a.getAttribute('data-online'));
				if (diff) {
					return diff;
				}
			}
			if (mode === 'role') {
				var roles = (a.getAttribute('data-ts-role') || '').localeCompare(b.getAttribute('data-ts-role') || '');
				if (roles) {
					return roles;
				}
			}
			return (a.getAttribute('data-ts-name') || '').localeCompare(b.getAttribute('data-ts-name') || '');
		});
		cards.forEach(function (card) {
			container.appendChild(card);
		});
	}

	function chipValue(wrap) {
		return wrap && wrap.getAttribute('data-ts-active') ? wrap.getAttribute('data-ts-active') : 'all';
	}

	function cardMatchesChip(card, chip) {
		if (!chip || chip === 'all') {
			return true;
		}
		if (chip === 'online') {
			return card.getAttribute('data-online') === '1';
		}
		if (chip === 'ooo') {
			return card.getAttribute('data-ts-ooo') === '1';
		}
		if (chip.indexOf('label:') === 0) {
			var want = chip.slice(6);
			var lab = card.querySelector('.team-status-label');
			return Boolean(lab && lab.textContent === want);
		}
		return true;
	}

	function squadChipValue(list) {
		var wrap = null;
		if (list && list.id === 'team-status-grid') {
			wrap = document.getElementById('team-status-page-squads');
		} else if (list && list.closest && list.closest('#team-status-panel')) {
			wrap = document.getElementById('team-status-hub-squads');
		}
		return wrap && wrap.getAttribute('data-ts-active') ? wrap.getAttribute('data-ts-active') : 'all';
	}

	function cardMatchesSquad(card, squad) {
		if (!squad || squad === 'all') {
			return true;
		}
		return (card.getAttribute('data-ts-squad') || '') === squad;
	}

	function skillChipValue(list) {
		var wrap = null;
		if (list && list.id === 'team-status-grid') {
			wrap = document.getElementById('team-status-page-skills');
		} else if (list && list.closest && list.closest('#team-status-panel')) {
			wrap = document.getElementById('team-status-hub-skills');
		}
		return wrap && wrap.getAttribute('data-ts-active') ? wrap.getAttribute('data-ts-active') : 'all';
	}

	function cardMatchesSkill(card, skill) {
		if (!skill || skill === 'all') {
			return true;
		}
		var raw = (card.getAttribute('data-ts-skills') || '').split(/\s+/);
		return raw.indexOf(skill) !== -1;
	}

	function listForChips(wrap) {
		if (!wrap) {
			return null;
		}
		if (wrap.id === 'team-status-hub-chips') {
			return document.querySelector('#team-status-panel .ts-panel-list');
		}
		if (wrap.id === 'team-status-page-chips') {
			return document.getElementById('team-status-grid');
		}
		return null;
	}

	function appendChip(wrap, id, emoji, label, count, active) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.setAttribute('data-ts-chip', id);
		btn.setAttribute('aria-pressed', id === active ? 'true' : 'false');
		if (emoji) {
			appendText(btn, 'ts-chip-emoji', emoji);
		}
		appendText(btn, 'ts-chip-label', label);
		appendText(btn, 'ts-chip-count', String(count));
		wrap.appendChild(btn);
	}

	function paintChips(wrap, list) {
		if (!wrap || !list) {
			return;
		}
		var active = chipValue(wrap);
		var online = 0;
		var oooN = 0;
		var labels = {};
		var order = [];
		var total = 0;
		list.querySelectorAll('.ts-card').forEach(function (card) {
			total += 1;
			if (card.getAttribute('data-online') === '1') {
				online += 1;
			}
			if (card.getAttribute('data-ts-ooo') === '1') {
				oooN += 1;
			}
			var lab = card.querySelector('.team-status-label');
			var emojiNode = card.querySelector('.team-status-emoji');
			var name = lab ? String(lab.textContent || '') : '';
			if (!labels[name]) {
				labels[name] = {
					emoji: emojiNode ? String(emojiNode.textContent || '') : '',
					count: 0
				};
				order.push(name);
			}
			labels[name].count += 1;
		});
		var still = active === 'all' || active === 'online' || (active === 'ooo' && oooN > 0);
		if (active.indexOf('label:') === 0 && labels[active.slice(6)]) {
			still = true;
		}
		if (!still) {
			active = 'all';
			wrap.setAttribute('data-ts-active', 'all');
		}
		while (wrap.firstChild) {
			wrap.removeChild(wrap.firstChild);
		}
		appendChip(wrap, 'all', '', settings.chipAll || 'All', total, active);
		appendChip(wrap, 'online', '', settings.chipOnline || 'Online', online, active);
		if (oooN > 0) {
			appendChip(wrap, 'ooo', '', settings.oooLabel || 'OOO', oooN, active);
		}
		order.sort(function (a, b) {
			return labels[b].count - labels[a].count || a.localeCompare(b);
		});
		order.forEach(function (name) {
			if (!name) {
				return;
			}
			appendChip(wrap, 'label:' + name, labels[name].emoji, name, labels[name].count, active);
		});
	}

	function applyListFilter(list, queryInput, empty, chip) {
		if (!list) {
			return;
		}
		chip = chip || 'all';
		var squad = squadChipValue(list);
		var skill = skillChipValue(list);
		var query = queryInput ? queryInput.value.toLowerCase() : '';
		var shown = 0;
		list.querySelectorAll('.ts-card').forEach(function (card) {
			var hide = !cardMatchesChip(card, chip) || !cardMatchesSquad(card, squad) || !cardMatchesSkill(card, skill) || (Boolean(query) && cardHaystack(card).indexOf(query) === -1);
			card.hidden = hide;
			if (!hide) {
				shown += 1;
			}
		});
		if (empty) {
			empty.hidden = shown > 0 || (!query && chip === 'all' && squad === 'all' && skill === 'all');
		}
	}

	function refreshChipFilters() {
		var hub = document.getElementById('team-status-hub-chips');
		var page = document.getElementById('team-status-page-chips');
		paintChips(hub, listForChips(hub));
		paintChips(page, listForChips(page));
		applyHubFilter();
		var pageSort = document.getElementById('team-status-sort');
		if (pageSort) {
			pageSort.dispatchEvent(new Event('change'));
		}
	}

	function bindChipWrap(wrap, onChange) {
		if (!wrap) {
			return;
		}
		wrap.addEventListener('click', function (event) {
			var btn = event.target.closest('[data-ts-chip]');
			if (!btn || !wrap.contains(btn)) {
				return;
			}
			wrap.setAttribute('data-ts-active', btn.getAttribute('data-ts-chip') || 'all');
			wrap.querySelectorAll('[data-ts-chip]').forEach(function (el) {
				el.setAttribute('aria-pressed', el === btn ? 'true' : 'false');
			});
			if (onChange) {
				onChange();
			}
		});
	}

	function patchOwnRoster(data) {
		var id = String(settings.currentId || '');
		if (!id || !data) {
			return;
		}
		lastEditorTeam = (lastEditorTeam || []).map(function (row) {
			if (String(row.id) !== id) {
				return row;
			}
			return {
				id: row.id,
				name: row.name,
				online: true,
				emoji: data.emoji,
				label: data.label,
				note: data.note
			};
		});
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			if (card.getAttribute('data-team-user') !== id) {
				return;
			}
			var emoji = card.querySelector('.team-status-emoji');
			var label = card.querySelector('.team-status-label');
			var note = card.querySelector('.team-status-note');
			if (emoji) {
				emoji.textContent = data.emoji || '';
			}
			if (label) {
				label.textContent = data.label || '';
			}
			if (note) {
				note.textContent = data.note || '';
				note.hidden = !data.note;
			}
		});
		refreshChipFilters();
		notifyEditor(lastEditorTeam);
		paintToday();
	}

	function applyHubFilter() {
		var list = document.querySelector('#team-status-panel .ts-panel-list');
		var chips = document.getElementById('team-status-hub-chips');
		applyListFilter(
			list,
			document.getElementById('team-status-filter'),
			document.getElementById('team-status-panel-empty'),
			chipValue(chips)
		);
		var hubSort = document.getElementById('team-status-hub-sort');
		sortTeamCards(list, hubSort ? hubSort.value : 'online');
	}

	function applyWidgetFilter() {
		var list = document.querySelector('#team_status_widget .team-status-list');
		applyListFilter(
			list,
			document.getElementById('team-status-widget-filter'),
			document.getElementById('team-status-widget-empty')
		);
		var widgetSort = document.getElementById('team-status-widget-sort');
		sortTeamCards(list, widgetSort ? widgetSort.value : 'online');
	}

	function applyTeam(team) {
		fillList(document.querySelector('#team_status_widget .team-status-list'), team);
		fillList(document.querySelector('#team-status-panel .ts-panel-list'), team);
		fillList(document.getElementById('team-status-grid'), team);
		fillList(document.getElementById('team-status-wall-grid'), team);
		sortTeamCards(document.getElementById('team-status-wall-grid'), 'online');
		refreshChipFilters();
		applyWidgetFilter();
		var count = String(onlineCount(team));
		document.querySelectorAll('[data-ts-online-count]').forEach(function (node) {
			node.textContent = count;
		});
		applyUserPills(team);
		applyPlaces(places);
		paintWhere();
		applySquads(squads);
		applySkills(skills);
		applyBlocks(blocks);
		applyPairs(pairs);
		applyStandups(standups);
		applyDrives(drives);
		applyInbox(lastInbox);
		applySetup(lastSetup);
		notifyEditor(team);
		paintToday();
		paintWorld();
		paintFree();
		paintOverlap();
		paintMeet();
		paintAvail();
		paintHolidays();
		paintDuty();
		paintHelp();
		paintBlocks();
		paintBacks();
		paintPairs();
		paintRooms();
		paintBulletin();
		paintStandups();
		paintDrives();
	}

	function notifyEditor(team) {
		lastEditorTeam = team || [];
		document.dispatchEvent(new CustomEvent('team-status-roster', { detail: lastEditorTeam }));
	}

	function applyUserPills(team) {
		document.querySelectorAll('.ts-user-pill[data-team-user]').forEach(function (pill) {
			var id = pill.getAttribute('data-team-user');
			var online = false;
			(team || []).forEach(function (person) {
				if (String(person.id) === id) {
					online = Boolean(person.online);
				}
			});
			pill.setAttribute('data-online', online ? '1' : '0');
			var flag = flags[id] || {};
			var dnd = Boolean(online && flag.dnd);
			pill.setAttribute('data-ts-dnd', dnd ? '1' : '0');
			var badge = pill.querySelector('.ts-dnd-badge');
			if (badge) {
				badge.hidden = !dnd;
			}
			var away = Boolean(ooo[id]);
			pill.setAttribute('data-ts-ooo', away ? '1' : '0');
			var oooBadge = pill.querySelector('.ts-ooo-badge');
			if (oooBadge) {
				oooBadge.hidden = !away;
			}
			var asking = personNeedsHelp(id);
			pill.setAttribute('data-ts-help', asking ? '1' : '0');
			var helpBadge = pill.querySelector('.ts-help-badge');
			if (helpBadge) {
				helpBadge.hidden = !asking;
			}
			var onDuty = personOnDuty(id);
			pill.setAttribute('data-ts-duty', onDuty ? '1' : '0');
			var dutyBadge = pill.querySelector('.ts-duty-badge');
			if (dutyBadge) {
				dutyBadge.hidden = !onDuty;
				if (onDuty) {
					dutyBadge.textContent = settings.dutyLabel || 'On call';
				}
			}
			var blockRow = blocks[id];
			var blocked = Boolean(blockRow && blockRow.items && blockRow.items.length);
			var blockBadge = pill.querySelector('.ts-block-badge');
			if (blockBadge) {
				blockBadge.hidden = !blocked;
				if (blocked) {
					blockBadge.textContent = settings.blockLabel || 'Blocked';
				}
			}
			fillUserSeen(pill);
			var wrap = pill.closest('.ts-user-status');
			if (wrap) {
				fillCover(wrap);
			}
		});
	}

	if (window.wp && wp.hooks) {
		wp.hooks.addAction('heartbeat.send', 'team-status/send', function (data) {
			var post = 0;
			var field = document.getElementById('post_ID');
			if (field && field.value) {
				post = parseInt(field.value, 10) || 0;
			}
			if (!post && window.wp && wp.data && wp.data.select) {
				try {
					var editor = wp.data.select('core/editor');
					if (editor && editor.getCurrentPostId) {
						post = parseInt(editor.getCurrentPostId(), 10) || 0;
					}
				} catch (err) {
					post = 0;
				}
			}
			if (!post) {
				var params = new URLSearchParams(window.location.search);
				var path = window.location.pathname || '';
				if (path.indexOf('post.php') !== -1 && params.get('action') === 'edit') {
					post = parseInt(params.get('post'), 10) || 0;
				}
			}
			data.team_status = { ping: 1, post: post };
		});
		wp.hooks.addAction('heartbeat.tick', 'team-status/tick', function (response) {
			if (response && response.team_status && response.team_status.team) {
				flags = response.team_status.flags || {};
				applyOoo(response.team_status.ooo || {}, true);
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'where')) {
					lastWhere = asWhereRows(response.team_status.where);
				}
				applyPlaces(response.team_status.places || {}, true);
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'squads')) {
					applySquads(response.team_status.squads, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'skills')) {
					applySkills(response.team_status.skills, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'blocks')) {
					applyBlocks(response.team_status.blocks, true);
				}
				applyPairs(response.team_status.pairs || {}, true);
				applyStandups(response.team_status.standups || {}, true);
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'drives')) {
					applyDrives(response.team_status.drives, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'inbox')) {
					applyInbox(response.team_status.inbox, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'setup')) {
					applySetup(response.team_status.setup, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'free')) {
					lastFree = Array.isArray(response.team_status.free) ? response.team_status.free.slice() : [];
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'help') && Date.now() >= helpHoldUntil) {
					lastHelp = Array.isArray(response.team_status.help) ? response.team_status.help.slice() : [];
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'quiet') && Date.now() >= quietHoldUntil) {
					lastQuiet = asQuietMap(response.team_status.quiet);
					if (Object.prototype.hasOwnProperty.call(response.team_status, 'wantsQuiet')) {
						wantsQuiet = Boolean(response.team_status.wantsQuiet);
						if (quietInput) {
							quietInput.checked = wantsQuiet;
						}
					}
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'routines') && Date.now() >= routineHoldUntil) {
					lastRoutines = asRoutineMap(response.team_status.routines);
					paintRoutines();
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'backs')) {
					lastBacks = asBackMap(response.team_status.backs);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'overlap')) {
					lastOverlap = asOverlap(response.team_status.overlap);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'meet')) {
					lastMeet = asMeetRows(response.team_status.meet);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'holidays')) {
					applyHolidays(response.team_status.holidays, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'duty')) {
					applyDuty(response.team_status.duty, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'avail')) {
					applyAvail(response.team_status.avail);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'rooms')) {
					applyRooms(response.team_status.rooms, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'bulletin')) {
					applyBulletin(response.team_status.bulletin, true);
				}
				applyTeam(response.team_status.team);
				applyClocks(response.team_status.clocks || {});
				applyScreens(response.team_status.screens || {});
				applyTimes(response.team_status.times || {});
				fillQuietBadges();
				applySeen(response.team_status.seen || {});
				paintPlan(response.team_status.plan || {});
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'queue') && Date.now() >= queueHoldUntil) {
					lastQueue = Array.isArray(response.team_status.queue) ? response.team_status.queue.slice() : [];
					paintQueue();
				}
				weekEvents = response.team_status.week || [];
				paintWeek(weekEvents);
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'oooWeek')) {
					applyWeekOoo(response.team_status.oooWeek, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'planWeek')) {
					applyWeekPlans(response.team_status.planWeek, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'monthOoo')) {
					applyMonthOoo(response.team_status.monthOoo, true);
				}
				if (Object.prototype.hasOwnProperty.call(response.team_status, 'monthPlans')) {
					applyMonthPlans(response.team_status.monthPlans, true);
				}
				applyCheers(response.team_status.cheers || {}, true);
				if (response.team_status.history) {
					paintHistory(response.team_status.history);
				}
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
	var customMinutesInput = document.getElementById('team-status-minutes-custom');
	var customMinutesWrap = document.getElementById('team-status-custom-minutes-wrap');

	function syncCustomMinutes() {
		if (!customMinutesWrap || !minutesInput) {
			return;
		}
		customMinutesWrap.hidden = minutesInput.value !== 'custom';
	}
	if (minutesInput) {
		minutesInput.addEventListener('change', syncCustomMinutes);
		syncCustomMinutes();
	}

	function paintNoteCount() {
		var node = document.getElementById('team-status-note-count');
		if (!node || !noteInput) {
			return;
		}
		var max = parseInt(noteInput.getAttribute('maxlength'), 10) || 60;
		var tpl = settings.noteCount || '%1$s / %2$s';
		node.textContent = tpl.replace('%1$s', String(noteInput.value.length)).replace('%2$s', String(max));
	}
	if (noteInput) {
		noteInput.addEventListener('input', paintNoteCount);
		paintNoteCount();
	}
	var saveButton = document.getElementById('team-status-save');
	var message = document.getElementById('team-status-message');
	var choiceButtons = panel.querySelectorAll('[data-team-status], [data-ts-preset]');
	var customEmojiInput = document.getElementById('team-status-custom-emoji');
	var customLabelInput = document.getElementById('team-status-custom-label');
	var dndInput = document.getElementById('team-status-dnd');
	var helpInput = document.getElementById('team-status-help');
	var tzInput = document.getElementById('team-status-tz');
	var workFromInput = document.getElementById('team-status-work-from');
	var workToInput = document.getElementById('team-status-work-to');
	var hoursDaysWrap = document.getElementById('team-status-hours-days');
	var statusLabel = link.querySelector('.ts-hub-status');
	var hub = link.querySelector('.ts-hub');

	var tabYou = document.getElementById('team-status-tab-you');
	var tabTeam = document.getElementById('team-status-tab-team');
	var tabWeek = document.getElementById('team-status-tab-week');
	var paneYou = document.getElementById('team-status-pane-you');
	var paneTeam = document.getElementById('team-status-pane-team');
	var paneWeek = document.getElementById('team-status-pane-week');
	var hubTab = 'you';
	var hubTabOrder = ['you', 'team', 'week'];
	var wideHub = window.matchMedia('(min-width: 40rem)');

	function paintHubTabs() {
		var wide = Boolean(wideHub.matches);
		if (tabYou) {
			tabYou.setAttribute('aria-selected', hubTab === 'you' ? 'true' : 'false');
		}
		if (tabTeam) {
			tabTeam.setAttribute('aria-selected', hubTab === 'team' ? 'true' : 'false');
		}
		if (tabWeek) {
			tabWeek.setAttribute('aria-selected', hubTab === 'week' ? 'true' : 'false');
		}
		if (paneYou) {
			paneYou.hidden = wide ? hubTab === 'week' : hubTab !== 'you';
			paneYou.classList.toggle('is-active', wide ? hubTab !== 'week' : hubTab === 'you');
		}
		if (paneTeam) {
			paneTeam.hidden = wide ? hubTab === 'week' : hubTab !== 'team';
			paneTeam.classList.toggle('is-active', wide ? hubTab !== 'week' : hubTab === 'team');
		}
		if (paneWeek) {
			paneWeek.hidden = hubTab !== 'week';
			paneWeek.classList.toggle('is-active', hubTab === 'week');
		}
	}

	function showHubTab(name) {
		hubTab = hubTabOrder.indexOf(name) === -1 ? 'you' : name;
		paintHubTabs();
	}

	function focusHubFilter() {
		var filter = document.getElementById('team-status-filter');
		if (!filter) {
			return;
		}
		filter.focus();
		if (filter.scrollIntoView) {
			filter.scrollIntoView({ block: 'nearest' });
		}
	}

	if (tabYou) {
		tabYou.addEventListener('click', function () {
			showHubTab('you');
		});
	}
	if (tabTeam) {
		tabTeam.addEventListener('click', function () {
			showHubTab('team');
			focusHubFilter();
		});
	}
	if (tabWeek) {
		tabWeek.addEventListener('click', function () {
			showHubTab('week');
		});
	}
	var tabsRoot = document.getElementById('team-status-tabs');
	if (tabsRoot) {
		tabsRoot.addEventListener('keydown', function (event) {
			if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft' && event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
				return;
			}
			event.preventDefault();
			var i = hubTabOrder.indexOf(hubTab);
			if (i < 0) {
				i = 0;
			}
			if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
				i = (i + 1) % hubTabOrder.length;
			} else {
				i = (i + hubTabOrder.length - 1) % hubTabOrder.length;
			}
			showHubTab(hubTabOrder[i]);
			var focusTab = hubTab === 'week' ? tabWeek : hubTab === 'team' ? tabTeam : tabYou;
			if (focusTab) {
				focusTab.focus();
			}
		});
	}
	if (wideHub.addEventListener) {
		wideHub.addEventListener('change', paintHubTabs);
	}
	paintHubTabs();

	var skipTeam = panel.querySelector('.ts-skip-team');
	if (skipTeam) {
		skipTeam.addEventListener('click', function (event) {
			event.preventDefault();
			showHubTab('team');
			focusHubFilter();
		});
	}

	var closeBtn = document.getElementById('team-status-close');
	if (closeBtn) {
		closeBtn.addEventListener('click', function () {
			closePanel();
			link.focus();
		});
	}

	var themeBtn = document.getElementById('team-status-theme');

	function paintTheme(theme) {
		var light = theme === 'light';
		if (panel) {
			panel.setAttribute('data-ts-theme', light ? 'light' : 'dark');
		}
		var wall = document.getElementById('team-status-wall');
		if (wall) {
			wall.setAttribute('data-ts-theme', light ? 'light' : 'dark');
		}
		if (!themeBtn) {
			return;
		}
		themeBtn.setAttribute('aria-pressed', light ? 'true' : 'false');
		themeBtn.setAttribute('aria-label', light ? (settings.themeDarkLabel || 'Switch to dark appearance') : (settings.themeLightLabel || 'Switch to light appearance'));
		var sun = themeBtn.querySelector('.ts-theme-sun');
		var moon = themeBtn.querySelector('.ts-theme-moon');
		if (sun) {
			if (light) {
				sun.setAttribute('hidden', '');
			} else {
				sun.removeAttribute('hidden');
			}
		}
		if (moon) {
			if (light) {
				moon.removeAttribute('hidden');
			} else {
				moon.setAttribute('hidden', '');
			}
		}
	}

	if (themeBtn && settings.themeUrl) {
		themeBtn.addEventListener('click', function () {
			var next = panel.getAttribute('data-ts-theme') === 'light' ? 'dark' : 'light';
			paintTheme(next);
			fetch(settings.themeUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': settings.nonce
				},
				body: JSON.stringify({ theme: next })
			})
				.then(function (response) {
					return response.json().then(function (data) {
						if (response.ok && data && data.theme) {
							paintTheme(data.theme);
						}
					});
				})
				.catch(function () {});
		});
	}
	paintTheme(settings.theme || 'dark');

	link.setAttribute('aria-expanded', 'false');
	link.setAttribute('aria-controls', 'team-status-panel');
	link.setAttribute('aria-haspopup', 'dialog');

	function isOpen() {
		return !panel.hasAttribute('hidden');
	}

	function openPanel() {
		panel.removeAttribute('hidden');
		panel.setAttribute('aria-modal', 'true');
		link.setAttribute('aria-expanded', 'true');
		var current = panel.querySelector('[data-team-status][aria-pressed="true"], [data-ts-preset][aria-pressed="true"]');
		if (current) {
			current.focus();
		}
	}

	function closePanel() {
		panel.setAttribute('hidden', '');
		panel.setAttribute('aria-modal', 'false');
		link.setAttribute('aria-expanded', 'false');
	}

	function panelFocusables() {
		var nodes = panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), summary');
		return Array.prototype.filter.call(nodes, function (el) {
			if (el.hidden || el.closest('[hidden]')) {
				return false;
			}
			var details = el.closest('details');
			if (details && !details.open && el !== details.querySelector('summary')) {
				return false;
			}
			return true;
		});
	}

	function selectedKey() {
		var extra = panel.querySelector('[data-ts-preset][aria-pressed="true"]');
		if (extra) {
			return extra.getAttribute('data-ts-preset');
		}
		var pressed = panel.querySelector('[data-team-status][aria-pressed="true"]');
		return pressed ? pressed.getAttribute('data-team-status') : 'around';
	}

	function setHubStatus(emoji, label, dnd) {
		var text = emoji + ' ' + label;
		if (statusLabel) {
			statusLabel.textContent = text;
		} else {
			link.textContent = text;
		}
		if (hub) {
			var asking = personNeedsHelp(settings.currentId || 0);
			hub.classList.toggle('ts-hub-help', asking);
			hub.classList.toggle('ts-hub-dnd', Boolean(dnd) && !asking);
			hub.classList.toggle('ts-hub-quiet', personIsQuiet(settings.currentId || 0) && !asking && !dnd);
			hub.classList.toggle('ts-hub-duty', personOnDuty(settings.currentId || 0));
		}
	}

	function setLocalDnd(on) {
		var id = String(settings.currentId || '');
		if (!id) {
			return;
		}
		flags[id] = flags[id] || { dnd: false, idle: false };
		flags[id].dnd = on;
		document.querySelectorAll('.ts-card[data-team-user="' + id + '"], .ts-user-pill[data-team-user="' + id + '"]').forEach(function (node) {
			node.classList.toggle('ts-dnd', on);
			node.setAttribute('data-ts-dnd', on ? '1' : '0');
			var badge = node.querySelector('.ts-dnd-badge');
			if (badge) {
				badge.hidden = !on;
			}
		});
		var mine = Number(settings.currentId || 0);
		if (on) {
			lastFree = lastFree.filter(function (row) {
				return Number(row.id) !== mine;
			});
			paintFree();
		}
	}

	function formatOooDay(ymd) {
		var parts = String(ymd || '').split('-');
		if (parts.length !== 3) {
			return String(ymd || '');
		}
		try {
			return new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))).toLocaleDateString(undefined, {
				day: 'numeric',
				month: 'short',
				timeZone: 'UTC'
			});
		} catch (err) {
			return String(ymd);
		}
	}

	function coverNameFromId(id) {
		var sid = String(id || '');
		if (!sid || sid === '0') {
			return '';
		}
		var opt = document.querySelector('#team-status-ooo-cover option[value="' + sid + '"]');
		if (opt && opt.textContent) {
			return opt.textContent.replace(/\s+/g, ' ').trim();
		}
		var card = document.querySelector('.ts-card[data-team-user="' + sid + '"]');
		return card ? (card.getAttribute('data-ts-name') || '') : '';
	}

	function coverTextFor(userId) {
		var id = String(userId);
		var row = ooo[id];
		if (row && row.cover) {
			var name = row.coverName || coverNameFromId(row.cover);
			if (name) {
				return (settings.coveredBy || 'Covered by %s').replace('%s', name);
			}
		}
		var covering = '';
		Object.keys(ooo).forEach(function (oid) {
			var item = ooo[oid];
			if (!item || String(item.cover) !== id) {
				return;
			}
			covering = (settings.coveringLabel || 'Covering %s').replace('%s', item.name || coverNameFromId(oid) || '');
		});
		return covering;
	}

	function handoverTextFor(userId) {
		var id = String(userId);
		var row = ooo[id];
		if (row && row.handover) {
			return row.handover;
		}
		var lines = [];
		Object.keys(ooo).forEach(function (oid) {
			var item = ooo[oid];
			if (!item || String(item.cover) !== id || !item.handover) {
				return;
			}
			var name = item.name || coverNameFromId(oid) || '';
			lines.push(name ? name + ': ' + item.handover : item.handover);
		});
		return lines.join(' · ');
	}

	function fillCover(node) {
		var id = node.getAttribute('data-team-user');
		if (!id) {
			var pill = node.querySelector('.ts-user-pill');
			id = pill ? pill.getAttribute('data-team-user') : '';
		}
		var slot = node.querySelector('.ts-cover, .ts-user-cover');
		if (slot) {
			var text = coverTextFor(id);
			slot.textContent = text;
			slot.hidden = !text;
		}
		var hand = node.querySelector('.ts-card-handover, .ts-user-handover');
		if (hand) {
			var note = handoverTextFor(id);
			hand.textContent = note;
			hand.hidden = !note;
		}
	}

	function applyCovers() {
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-status').forEach(fillCover);
		paintCovering();
	}

	function paintCovering() {
		var wrap = document.getElementById('team-status-covering');
		if (!wrap) {
			return;
		}
		var list = wrap.querySelector('.ts-covering-list');
		var empty = wrap.querySelector('.ts-covering-empty');
		var mine = String(settings.currentId || '');
		var rows = [];
		Object.keys(ooo).forEach(function (oid) {
			var item = ooo[oid];
			if (!item || String(item.cover) !== mine) {
				return;
			}
			rows.push({
				id: oid,
				name: item.name || coverNameFromId(oid) || '',
				note: item.handover || ''
			});
		});
		if (list) {
			list.textContent = '';
			rows.forEach(function (row) {
				var li = document.createElement('li');
				li.className = 'ts-covering-row';
				li.setAttribute('data-team-user', row.id);
				var name = document.createElement('span');
				name.className = 'ts-covering-name';
				name.textContent = row.name;
				li.appendChild(name);
				if (row.note) {
					var note = document.createElement('span');
					note.className = 'ts-covering-note';
					note.textContent = row.note;
					li.appendChild(note);
				}
				list.appendChild(li);
			});
			list.hidden = !rows.length;
		}
		if (empty) {
			empty.hidden = Boolean(rows.length);
		}
	}

	function paintOooForm(row) {
		var summary = document.getElementById('team-status-ooo-summary');
		var clearBtn = document.getElementById('team-status-ooo-clear');
		var wrap = panel ? panel.querySelector('details.ts-ooo') : null;
		if (!summary) {
			return;
		}
		var coverSel = document.getElementById('team-status-ooo-cover');
		var handInput = document.getElementById('team-status-ooo-handover');
		if (!row || !row.from || !row.to) {
			summary.textContent = '';
			summary.hidden = true;
			if (clearBtn) {
				clearBtn.hidden = true;
			}
			if (coverSel) {
				coverSel.value = '0';
			}
			if (handInput) {
				handInput.value = '';
			}
			return;
		}
		if (coverSel) {
			coverSel.value = row.cover ? String(row.cover) : '0';
		}
		if (handInput) {
			handInput.value = row.handover || '';
		}
		var tpl = settings.oooSummary || 'Out %1$s – %2$s';
		summary.textContent = tpl.replace('%1$s', formatOooDay(row.from)).replace('%2$s', formatOooDay(row.to));
		summary.hidden = false;
		if (clearBtn) {
			clearBtn.hidden = false;
		}
		if (wrap) {
			wrap.open = true;
		}
	}

	function minutesPercent(mins) {
		if (mins <= 0) {
			return 0;
		}
		if (mins >= 1440) {
			return 100;
		}
		return (mins / 1440) * 100;
	}

	function viewerTz() {
		var row = times[String(settings.currentId || '')] || {};
		return row.tz || settings.siteTz || undefined;
	}

	function stampParts(unix, tz) {
		try {
			var map = {};
			new Intl.DateTimeFormat('en-CA', {
				timeZone: tz || undefined,
				year: 'numeric',
				month: '2-digit',
				day: '2-digit',
				hour: '2-digit',
				minute: '2-digit',
				hour12: false
			}).formatToParts(new Date((unix || 0) * 1000)).forEach(function (part) {
				map[part.type] = part.value;
			});
			var hour = map.hour === '24' ? '00' : map.hour;
			return {
				day: map.year + '-' + map.month + '-' + map.day,
				mins: (parseInt(hour, 10) || 0) * 60 + (parseInt(map.minute, 10) || 0)
			};
		} catch (err) {
			var date = new Date((unix || 0) * 1000);
			var month = String(date.getMonth() + 1);
			var day = String(date.getDate());
			if (month.length < 2) {
				month = '0' + month;
			}
			if (day.length < 2) {
				day = '0' + day;
			}
			return {
				day: date.getFullYear() + '-' + month + '-' + day,
				mins: date.getHours() * 60 + date.getMinutes()
			};
		}
	}

	function setDayBand(node, left, width, on) {
		if (!node) {
			return;
		}
		node.hidden = !on;
		if (!on) {
			node.removeAttribute('style');
			return;
		}
		node.style.left = String(left) + '%';
		node.style.width = String(width) + '%';
	}

	function setDayMark(node, left, on) {
		if (!node) {
			return;
		}
		node.hidden = !on;
		if (on) {
			node.style.left = String(left) + '%';
		}
	}

	function dayPlanFor(id) {
		var sid = String(id);
		if (sid === String(settings.currentId || '') && lastPlan && lastPlan.at) {
			return lastPlan;
		}
		var found = null;
		(planWeek || []).forEach(function (row) {
			if (String(row.id) === sid) {
				found = row;
			}
		});
		return found;
	}

	function paintTeamDays() {
		var roster = lastEditorTeam && lastEditorTeam.length ? lastEditorTeam : settings.roster || [];
		document.querySelectorAll('.ts-days').forEach(function (wrap) {
			var list = wrap.querySelector('.ts-days-list');
			if (!list) {
				return;
			}
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			roster.forEach(function (person) {
				var sid = String(person.id);
				var row = document.createElement('li');
				row.className = 'ts-days-row';
				row.setAttribute('data-team-user', sid);
				if (settings.currentId && Number(person.id) === Number(settings.currentId)) {
					row.classList.add('ts-you');
				}
				appendText(row, 'ts-days-who', person.name || '');
				var track = document.createElement('span');
				track.className = 'ts-day-track ts-days-track';
				track.setAttribute('dir', 'ltr');
				track.setAttribute('role', 'presentation');
				var hours1 = document.createElement('span');
				hours1.className = 'ts-day-hours';
				var hours2 = document.createElement('span');
				hours2.className = 'ts-day-hours ts-day-hours-2';
				var oooBand = document.createElement('span');
				oooBand.className = 'ts-day-ooo-band';
				var planMark = document.createElement('span');
				planMark.className = 'ts-day-plan';
				var nowMark = document.createElement('span');
				nowMark.className = 'ts-day-now';
				track.appendChild(hours1);
				track.appendChild(hours2);
				track.appendChild(oooBand);
				track.appendChild(planMark);
				track.appendChild(nowMark);
				row.appendChild(track);

				var timeRow = times[sid] || {};
				var from = parseHHMM(timeRow.from);
				var to = parseHHMM(timeRow.to);
				if (from < 0 || to < 0) {
					setDayBand(hours1, 0, 0, false);
					setDayBand(hours2, 0, 0, false);
				} else if (from === to) {
					setDayBand(hours1, 0, 100, true);
					setDayBand(hours2, 0, 0, false);
				} else if (from < to) {
					setDayBand(hours1, minutesPercent(from), minutesPercent(to - from), true);
					setDayBand(hours2, 0, 0, false);
				} else {
					setDayBand(hours1, minutesPercent(from), minutesPercent(1440 - from), true);
					setDayBand(hours2, 0, minutesPercent(to), true);
				}
				oooBand.hidden = !ooo[sid];

				var tz = timeRow.tz || settings.siteTz;
				var nowParts = stampParts(Math.floor(serverNow() / 1000), tz);
				var plan = dayPlanFor(sid);
				var planParts = plan && plan.at ? stampParts(plan.at, tz) : null;
				if (!plan || !planParts || planParts.day !== nowParts.day) {
					setDayMark(planMark, 0, false);
				} else {
					setDayMark(planMark, minutesPercent(planParts.mins), true);
				}
				var clockMins = parseHHMM(liveClock(timeRow));
				if (clockMins < 0) {
					clockMins = nowParts.mins;
				}
				setDayMark(nowMark, minutesPercent(clockMins), true);
				list.appendChild(row);
			});
		});
	}

	function paintDay() {
		var wrap = document.getElementById('team-status-day');
		if (!wrap) {
			paintTeamDays();
			return;
		}
		var mine = String(settings.currentId || '');
		var row = times[mine] || {};
		var caption = document.getElementById('team-status-day-caption');
		var hours1 = document.getElementById('team-status-day-hours');
		var hours2 = document.getElementById('team-status-day-hours-2');
		var oooBand = document.getElementById('team-status-day-ooo');
		var planMark = document.getElementById('team-status-day-plan');
		var nowMark = document.getElementById('team-status-day-now');
		var from = parseHHMM(row.from);
		var to = parseHHMM(row.to);
		var out = Boolean(ooo[mine]);
		var bits = [];
		if (out) {
			bits.push(settings.oooLabel || 'OOO');
		} else if (from < 0 || to < 0) {
			bits.push(settings.dayNoHours || 'No hours set');
		} else if (isOffHours(row)) {
			bits.push(settings.offHoursLabel || 'Off hours');
		} else {
			bits.push(settings.dayInHours || 'In hours');
		}

		if (from < 0 || to < 0) {
			setDayBand(hours1, 0, 0, false);
			setDayBand(hours2, 0, 0, false);
		} else if (from === to) {
			setDayBand(hours1, 0, 100, true);
			setDayBand(hours2, 0, 0, false);
		} else if (from < to) {
			setDayBand(hours1, minutesPercent(from), minutesPercent(to - from), true);
			setDayBand(hours2, 0, 0, false);
		} else {
			setDayBand(hours1, minutesPercent(from), minutesPercent(1440 - from), true);
			setDayBand(hours2, 0, minutesPercent(to), true);
		}

		if (oooBand) {
			oooBand.hidden = !out;
		}

		var plan = lastPlan && lastPlan.at ? lastPlan : null;
		var tz = viewerTz();
		var nowParts = stampParts(Math.floor(serverNow() / 1000), tz);
		if (plan) {
			var planParts = stampParts(plan.at, tz);
			if (planParts.day !== nowParts.day) {
				plan = null;
			} else {
				var when = formatPlanWhen(plan.at);
				var name = ((plan.emoji || '') + ' ' + (plan.label || '')).trim();
				if (name) {
					bits.push(when ? name + ' at ' + when : name);
				}
			}
			setDayMark(planMark, plan ? minutesPercent(planParts.mins) : 0, Boolean(plan));
		} else {
			setDayMark(planMark, 0, false);
		}

		if (caption) {
			caption.textContent = bits.join(' · ');
		}
		var clockMins = parseHHMM(liveClock(row));
		if (clockMins < 0) {
			clockMins = nowParts.mins;
		}
		setDayMark(nowMark, minutesPercent(clockMins), true);
		paintTeamDays();
	}

	function todayKey() {
		return settings.siteToday || weekDayKey(Math.floor(serverNow() / 1000));
	}

	function briefingDay(wrap) {
		return (wrap && wrap.getAttribute('data-ts-today')) || todayKey();
	}

	function planIsToday(row, day) {
		if (!row || !row.at) {
			return false;
		}
		var planDay = row.day || weekDayKey(row.at);
		return planDay === day;
	}

	function paintToday() {
		var wraps = document.querySelectorAll('.ts-today');
		if (!wraps.length) {
			return;
		}
		var roster = lastEditorTeam && lastEditorTeam.length ? lastEditorTeam : settings.roster || [];
		var count = onlineCount(roster);
		var label = (settings.todayOnline || '%s online').replace('%s', String(count));
		wraps.forEach(function (wrap) {
			var day = briefingDay(wrap);
			var onlineNode = wrap.querySelector('.ts-today-online');
			if (onlineNode) {
				onlineNode.textContent = label;
			}
			var oooList = wrap.querySelector('.ts-today-ooo-list');
			if (oooList) {
				while (oooList.firstChild) {
					oooList.removeChild(oooList.firstChild);
				}
				Object.keys(ooo).forEach(function (id) {
					var row = ooo[id];
					if (!row) {
						return;
					}
					var li = document.createElement('li');
					li.className = 'ts-today-ooo';
					li.setAttribute('data-team-user', id);
					appendText(li, 'ts-week-who', row.name || coverNameFromId(id));
					appendText(li, 'ts-ooo-badge', settings.oooLabel || 'OOO');
					if (row.cover || row.coverName) {
						var coverName = row.coverName || coverNameFromId(row.cover);
						if (coverName) {
							appendText(
								li,
								'ts-today-cover',
								(settings.coveredBy || 'Covered by %s').replace('%s', coverName)
							);
						}
					}
					oooList.appendChild(li);
				});
				oooList.hidden = !oooList.firstChild;
			}
			var planList = wrap.querySelector('.ts-today-plan-list');
			if (planList) {
				while (planList.firstChild) {
					planList.removeChild(planList.firstChild);
				}
				(planWeek || []).forEach(function (row) {
					if (!planIsToday(row, day)) {
						return;
					}
					var li = document.createElement('li');
					li.className = 'ts-today-plan';
					li.setAttribute('data-team-user', String(row.id || ''));
					appendText(li, 'ts-week-who', row.name || '');
					appendText(li, 'ts-plan-badge', settings.planWeekLabel || 'Scheduled');
					appendText(li, 'team-status-emoji', row.emoji || '');
					appendText(li, 'team-status-label', row.label || '');
					var when = formatPlanWhen(row.at);
					if (when) {
						appendText(li, 'ts-week-plan-when', when);
					}
					paintRepeatBadge(li, row.repeat);
					planList.appendChild(li);
				});
				planList.hidden = !planList.firstChild;
			}
		});
		paintUpcoming();
	}

	function formatUpcomingWhen(at) {
		var stamp = (at || 0) * 1000;
		if (!stamp) {
			return '';
		}
		try {
			return new Date(stamp).toLocaleString(undefined, {
				weekday: 'short',
				hour: '2-digit',
				minute: '2-digit',
				hour12: false,
				timeZone: settings.siteTz || undefined
			});
		} catch (err) {
			return formatPlanWhen(at);
		}
	}

	function paintUpcoming() {
		var wraps = document.querySelectorAll('.ts-upcoming');
		if (!wraps.length) {
			return;
		}
		var now = Math.floor(Date.now() / 1000);
		var days = settings.weekDays || [];
		var rows = (planWeek || []).filter(function (row) {
			if (!row || !row.at || row.at < now) {
				return false;
			}
			var day = row.day || weekDayKey(row.at);
			return days.indexOf(day) !== -1;
		}).sort(function (left, right) {
			return (left.at || 0) - (right.at || 0);
		});
		wraps.forEach(function (wrap) {
			var list = wrap.querySelector('.ts-upcoming-list');
			var empty = wrap.querySelector('.ts-upcoming-empty');
			if (list) {
				while (list.firstChild) {
					list.removeChild(list.firstChild);
				}
				rows.forEach(function (row) {
					var li = document.createElement('li');
					li.className = 'ts-upcoming-row';
					li.setAttribute('data-team-user', String(row.id || ''));
					appendText(li, 'ts-week-who', row.name || '');
					appendText(li, 'ts-plan-badge', settings.planWeekLabel || 'Scheduled');
					appendText(li, 'team-status-emoji', row.emoji || '');
					appendText(li, 'team-status-label', row.label || '');
					var when = formatUpcomingWhen(row.at);
					if (when) {
						appendText(li, 'ts-upcoming-when', when);
					}
					paintRepeatBadge(li, row.repeat);
					list.appendChild(li);
				});
				list.hidden = !list.firstChild;
			}
			if (empty) {
				empty.hidden = rows.length > 0;
			}
		});
	}

	function applyPlaces(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < placeHoldUntil) {
			return;
		}
		places = asPlaceMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var row = places[id];
			var badge = node.querySelector('.ts-place-badge');
			if (!badge) {
				return;
			}
			if (!row || !row.label) {
				badge.textContent = '';
				badge.hidden = true;
				return;
			}
			badge.textContent = ((row.emoji || '') + ' ' + (row.label || '')).trim();
			badge.hidden = false;
		});
		var wrap = document.getElementById('team-status-place');
		if (wrap) {
			var mine = String(settings.currentId || '');
			var mineRow = places[mine];
			var key = mineRow && mineRow.key ? mineRow.key : '';
			wrap.querySelectorAll('[data-ts-place]').forEach(function (btn) {
				btn.setAttribute('aria-pressed', btn.getAttribute('data-ts-place') === key ? 'true' : 'false');
			});
		}
		if (!fromHeartbeat) {
			rebuildWhereFromPlaces();
		}
		paintWhere();
	}

	function applySquads(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < squadHoldUntil) {
			return;
		}
		squads = asSquadMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var row = squads[id];
			var key = row && row.key ? row.key : '';
			node.setAttribute('data-ts-squad', key);
			var badge = node.querySelector('.ts-squad-badge');
			if (!badge) {
				return;
			}
			if (!row || !row.label) {
				badge.textContent = '';
				badge.hidden = true;
				return;
			}
			badge.textContent = ((row.emoji || '') + ' ' + (row.label || '')).trim();
			badge.hidden = false;
		});
		var wrap = document.getElementById('team-status-squad');
		if (wrap) {
			var mine = String(settings.currentId || '');
			var mineRow = squads[mine];
			var mineKey = mineRow && mineRow.key ? mineRow.key : '';
			wrap.querySelectorAll('[data-ts-squad]').forEach(function (btn) {
				btn.setAttribute('aria-pressed', btn.getAttribute('data-ts-squad') === mineKey ? 'true' : 'false');
			});
		}
		paintSquadCounts();
		applyHubFilter();
		var pageSort = document.getElementById('team-status-sort');
		if (pageSort) {
			pageSort.dispatchEvent(new Event('change'));
		}
	}

	function paintSquadCounts() {
		document.querySelectorAll('.ts-squad-chips').forEach(function (wrap) {
			var list = wrap.id === 'team-status-page-squads'
				? document.getElementById('team-status-grid')
				: document.querySelector('#team-status-panel .ts-panel-list');
			wrap.querySelectorAll('[data-ts-squad-chip]').forEach(function (btn) {
				var key = btn.getAttribute('data-ts-squad-chip') || 'all';
				var n = 0;
				if (list) {
					list.querySelectorAll('.ts-card').forEach(function (card) {
						if (key === 'all' || (card.getAttribute('data-ts-squad') || '') === key) {
							n += 1;
						}
					});
				}
				var count = btn.querySelector('.ts-chip-count');
				if (count) {
					count.textContent = String(n);
				}
			});
		});
	}

	function bindSquadWrap(wrap, onChange) {
		if (!wrap) {
			return;
		}
		wrap.addEventListener('click', function (event) {
			var btn = event.target.closest('[data-ts-squad-chip]');
			if (!btn || !wrap.contains(btn)) {
				return;
			}
			wrap.setAttribute('data-ts-active', btn.getAttribute('data-ts-squad-chip') || 'all');
			wrap.querySelectorAll('[data-ts-squad-chip]').forEach(function (el) {
				el.setAttribute('aria-pressed', el === btn ? 'true' : 'false');
			});
			if (onChange) {
				onChange();
			}
		});
	}

	function applySkills(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < skillHoldUntil) {
			return;
		}
		skills = asSkillMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var row = skills[id];
			var keys = row && row.keys ? row.keys : [];
			node.setAttribute('data-ts-skills', keys.join(' '));
			var badge = node.querySelector('.ts-skill-badge');
			if (!badge) {
				return;
			}
			if (!row || !row.text) {
				badge.textContent = '';
				badge.hidden = true;
				return;
			}
			badge.textContent = row.text;
			badge.hidden = false;
		});
		var wrap = document.getElementById('team-status-skills');
		if (wrap) {
			var mine = String(settings.currentId || '');
			var mineRow = skills[mine];
			var mineKeys = mineRow && mineRow.keys ? mineRow.keys : [];
			wrap.querySelectorAll('[data-ts-skill]').forEach(function (btn) {
				var key = btn.getAttribute('data-ts-skill') || '';
				btn.setAttribute('aria-pressed', mineKeys.indexOf(key) !== -1 ? 'true' : 'false');
			});
		}
		paintSkillCounts();
		applyHubFilter();
		var pageSort = document.getElementById('team-status-sort');
		if (pageSort) {
			pageSort.dispatchEvent(new Event('change'));
		}
	}

	function applyBlocks(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < blockHoldUntil) {
			return;
		}
		blocks = asBlockMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var row = blocks[id];
			var has = Boolean(row && row.items && row.items.length);
			node.classList.toggle('ts-block-card', has);
			var badge = node.querySelector('.ts-block-badge');
			if (badge) {
				badge.textContent = settings.blockLabel || 'Blocked';
				badge.hidden = !has;
			}
			var line = node.querySelector('.ts-card-block');
			if (!line) {
				return;
			}
			if (!has) {
				line.textContent = '';
				line.hidden = true;
				return;
			}
			line.textContent = row.text || '';
			line.hidden = false;
		});
		paintYouBlocks();
		paintBlocks();
	}

	function paintSkillCounts() {
		document.querySelectorAll('.ts-skill-chips').forEach(function (wrap) {
			var list = wrap.id === 'team-status-page-skills'
				? document.getElementById('team-status-grid')
				: document.querySelector('#team-status-panel .ts-panel-list');
			wrap.querySelectorAll('[data-ts-skill-chip]').forEach(function (btn) {
				var key = btn.getAttribute('data-ts-skill-chip') || 'all';
				var n = 0;
				if (list) {
					list.querySelectorAll('.ts-card').forEach(function (card) {
						if (cardMatchesSkill(card, key)) {
							n += 1;
						}
					});
				}
				var count = btn.querySelector('.ts-chip-count');
				if (count) {
					count.textContent = String(n);
				}
			});
		});
	}

	function bindSkillWrap(wrap, onChange) {
		if (!wrap) {
			return;
		}
		wrap.addEventListener('click', function (event) {
			var btn = event.target.closest('[data-ts-skill-chip]');
			if (!btn || !wrap.contains(btn)) {
				return;
			}
			wrap.setAttribute('data-ts-active', btn.getAttribute('data-ts-skill-chip') || 'all');
			wrap.querySelectorAll('[data-ts-skill-chip]').forEach(function (el) {
				el.setAttribute('aria-pressed', el === btn ? 'true' : 'false');
			});
			if (onChange) {
				onChange();
			}
		});
	}

	function rebuildWhereFromPlaces() {
		var order = [];
		var labels = {};
		var groups = {};
		(lastWhere || []).forEach(function (row) {
			if (!row || !row.key) {
				return;
			}
			order.push(row.key);
			labels[row.key] = {
				emoji: row.emoji || '',
				label: row.label || row.key
			};
		});
		document.querySelectorAll('#team-status-place [data-ts-place]').forEach(function (btn) {
			var key = btn.getAttribute('data-ts-place') || '';
			var emoji = btn.querySelector('.ts-choice-emoji');
			var label = btn.querySelector('.ts-choice-label');
			if (!key) {
				return;
			}
			if (order.indexOf(key) === -1) {
				order.push(key);
			}
			labels[key] = {
				emoji: emoji ? String(emoji.textContent || '').trim() : (labels[key] ? labels[key].emoji : ''),
				label: label ? String(label.textContent || '').trim() : (labels[key] ? labels[key].label : key)
			};
		});
		order.forEach(function (key) {
			groups[key] = {
				key: key,
				emoji: labels[key] ? labels[key].emoji : '',
				label: labels[key] ? labels[key].label : key,
				count: 0,
				people: []
			};
		});
		rosterPeople().forEach(function (person) {
			var row = places[String(person.id)];
			if (!row || !row.key || !groups[row.key]) {
				return;
			}
			groups[row.key].people.push({
				id: Number(person.id),
				name: String(person.name || '')
			});
			groups[row.key].count += 1;
		});
		lastWhere = order.map(function (key) {
			return groups[key];
		});
	}

	function paintWhere() {
		var wraps = document.querySelectorAll('.ts-where');
		if (!wraps.length) {
			return;
		}
		(lastWhere || []).forEach(function (row) {
			if (!row || !row.key) {
				return;
			}
			wraps.forEach(function (wrap) {
				var col = wrap.querySelector('.ts-where-col[data-ts-place="' + row.key + '"]');
				var list;
				var empty;
				var countNode;
				var people;
				if (!col) {
					return;
				}
				people = Array.isArray(row.people) ? row.people : [];
				list = col.querySelector('.ts-where-list');
				empty = col.querySelector('.ts-where-empty');
				countNode = col.querySelector('.ts-where-count');
				if (countNode) {
					countNode.textContent = String(row.count || people.length);
				}
				if (list) {
					while (list.firstChild) {
						list.removeChild(list.firstChild);
					}
					people.forEach(function (person) {
						var li = document.createElement('li');
						var chrome = personChrome(person);
						var avatar = document.createElement('span');
						var presence = document.createElement('span');
						li.className = 'ts-where-chip';
						li.setAttribute('data-team-user', String(person.id || ''));
						avatar.className = 'ts-avatar';
						avatar.setAttribute('aria-hidden', 'true');
						avatar.style.setProperty('--ts-hue', String(chrome.hue));
						avatar.appendChild(document.createTextNode(chrome.initials));
						presence.className = 'ts-presence';
						avatar.appendChild(presence);
						li.appendChild(avatar);
						appendText(li, 'ts-where-name', person.name || '');
						list.appendChild(li);
					});
					list.hidden = !list.firstChild;
				}
				if (empty) {
					empty.hidden = people.length > 0;
					if (people.length < 1) {
						empty.textContent = settings.whereEmpty || '';
					}
				}
			});
		});
	}

	function applyPairs(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < pairHoldUntil) {
			return;
		}
		pairs = asPairMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var row = pairs[id];
			var badge = node.querySelector('.ts-pair-badge');
			if (!badge) {
				return;
			}
			if (!row || !row.name) {
				badge.textContent = '';
				badge.hidden = true;
				return;
			}
			badge.textContent = pairLabel(row.name);
			badge.hidden = false;
		});
		var select = document.getElementById('team-status-pair');
		if (select) {
			var mine = pairs[String(settings.currentId || '')];
			select.value = mine && mine.id ? String(mine.id) : '0';
		}
		paintPairs();
	}

	function applyStandups(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < standupHoldUntil) {
			return;
		}
		standups = asStandupMap(map);
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			var id = card.getAttribute('data-team-user');
			var row = standups[id];
			var node = card.querySelector('.ts-card-standup');
			if (!node) {
				return;
			}
			if (!row || !row.note) {
				node.textContent = '';
				node.hidden = true;
				return;
			}
			node.textContent = row.note;
			node.hidden = false;
		});
		var field = document.getElementById('team-status-standup');
		if (field && document.activeElement !== field) {
			var mine = standups[String(settings.currentId || '')];
			field.value = mine && mine.note ? mine.note : '';
		}
		paintStandups();
	}

	function applyDrives(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < driveHoldUntil) {
			return;
		}
		drives = asDriveMap(map);
		document.querySelectorAll('.ts-card[data-team-user]').forEach(function (card) {
			var id = card.getAttribute('data-team-user');
			var row = drives[id];
			var node = card.querySelector('.ts-card-drive');
			if (!node) {
				return;
			}
			if (!row || !row.title) {
				node.textContent = '';
				node.hidden = true;
				return;
			}
			node.textContent = driveLabel(row.title);
			node.hidden = false;
		});
		var select = document.getElementById('team-status-drive');
		if (select && document.activeElement !== select) {
			var mine = drives[String(settings.currentId || '')];
			select.value = mine && mine.id ? String(mine.id) : '0';
		}
		paintDrives();
	}

	function applyInbox(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < inboxHoldUntil) {
			return;
		}
		lastInbox = asInbox(map);
		var wrap = document.getElementById('team-status-inbox');
		if (!wrap) {
			return;
		}
		var row = wrap.querySelector('.ts-inbox-row');
		var empty = wrap.querySelector('.ts-inbox-empty');
		var title = wrap.querySelector('.ts-inbox-title');
		var from = wrap.querySelector('.ts-inbox-from');
		var note = wrap.querySelector('.ts-inbox-note');
		var has = Boolean(lastInbox.id);
		if (title) {
			title.textContent = lastInbox.title || '';
		}
		if (from) {
			from.textContent = lastInbox.fromName || '';
		}
		if (note) {
			note.textContent = lastInbox.note || '';
			note.hidden = !has || !lastInbox.note;
		}
		if (row) {
			row.hidden = !has;
		}
		if (empty) {
			empty.hidden = has;
		}
	}

	function applySetup(map, fromHeartbeat) {
		if (fromHeartbeat && Date.now() < setupHoldUntil) {
			return;
		}
		lastSetup = asSetup(map);
		var wrap = document.getElementById('team-status-setup');
		if (!wrap) {
			return;
		}
		wrap.querySelectorAll('[data-ts-setup]').forEach(function (node) {
			var key = node.getAttribute('data-ts-setup');
			node.classList.toggle('is-done', Boolean(lastSetup[key]));
		});
		var skip = document.getElementById('team-status-setup-skip');
		if (skip) {
			skip.hidden = Boolean(lastSetup.done);
		}
		var done = document.getElementById('team-status-setup-done');
		if (done) {
			done.hidden = !lastSetup.done;
		}
	}

	function noteSetup(partial) {
		lastSetup = asSetup(lastSetup);
		if (partial && partial.hours) {
			lastSetup.hours = true;
		}
		if (partial && partial.status) {
			lastSetup.status = true;
		}
		if (partial && partial.place) {
			lastSetup.place = true;
		}
		if (partial && partial.done) {
			lastSetup.done = true;
		}
		lastSetup.done = lastSetup.done || (lastSetup.hours && lastSetup.status && lastSetup.place);
		applySetup(lastSetup);
	}

	function applyOoo(map, fromHeartbeat) {
		// An in-flight Heartbeat left before this range was saved and would hide the badge.
		if (fromHeartbeat && Date.now() < oooHoldUntil) {
			return;
		}
		ooo = asOooMap(map);
		document.querySelectorAll('.ts-card[data-team-user], .ts-user-pill[data-team-user]').forEach(function (node) {
			var id = node.getAttribute('data-team-user');
			var on = Boolean(ooo[id]);
			node.classList.toggle('ts-ooo', on);
			node.setAttribute('data-ts-ooo', on ? '1' : '0');
			var badge = node.querySelector('.ts-ooo-badge');
			if (badge) {
				badge.hidden = !on;
			}
		});
		applyCovers();
		paintToday();
		paintDay();
		refreshChipFilters();
		paintFree();
	}

	function paintPlan(plan) {
		var summary = document.getElementById('team-status-plan-summary');
		var clearBtn = document.getElementById('team-status-plan-clear');
		var wrap = panel ? panel.querySelector('details.ts-schedule') : null;
		if (!summary) {
			return;
		}
		var repeatInput = document.getElementById('team-status-plan-repeat');
		if (!plan || !plan.at) {
			lastPlan = {};
			summary.textContent = '';
			summary.hidden = true;
			if (clearBtn) {
				clearBtn.hidden = true;
			}
			if (repeatInput) {
				repeatInput.value = '';
			}
			paintDay();
			paintQueue();
			return;
		}
		var when = '';
		try {
			when = new Date(plan.at * 1000).toLocaleString();
		} catch (err) {
			when = String(plan.at);
		}
		var tpl = settings.planSummary || 'Scheduled: %1$s at %2$s';
		var name = ((plan.emoji || '') + ' ' + (plan.label || '')).trim();
		summary.textContent = tpl.replace('%1$s', name).replace('%2$s', when);
		paintRepeatBadge(summary, plan.repeat);
		summary.hidden = false;
		if (clearBtn) {
			clearBtn.hidden = false;
		}
		if (wrap) {
			wrap.open = true;
		}
		if (repeatInput) {
			repeatInput.value = plan.repeat === 'daily' || plan.repeat === 'weekly' ? plan.repeat : '';
		}
		lastPlan = plan;
		paintDay();
		paintQueue();
	}

	function paintQueue() {
		var list = document.getElementById('team-status-queue');
		var addBtn = document.getElementById('team-status-queue-add');
		var max = parseInt(settings.queueMax, 10) || 3;
		if (list) {
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			(lastQueue || []).forEach(function (row) {
				if (!row || !row.at) {
					return;
				}
				var item = document.createElement('li');
				item.setAttribute('data-ts-queue', String(row.at));
				appendText(item, 'team-status-emoji', row.emoji || '');
				appendText(item, 'team-status-label', row.label || '');
				var when = '';
				try {
					when = new Date(row.at * 1000).toLocaleString();
				} catch (err) {
					when = String(row.at);
				}
				appendText(item, 'ts-queue-when', when);
				paintRepeatBadge(item, row.repeat);
				var drop = document.createElement('button');
				drop.type = 'button';
				drop.className = 'ts-queue-drop';
				drop.setAttribute('data-ts-queue-drop', String(row.at));
				drop.textContent = settings.queueRemove || 'Remove';
				item.appendChild(drop);
				list.appendChild(item);
			});
			list.hidden = !list.firstChild;
		}
		if (addBtn) {
			addBtn.hidden = !(lastPlan && lastPlan.at) || (lastQueue || []).length >= max;
		}
	}

	function postStatus(body) {
		return fetch(settings.statusUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify(body)
		}).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	function collectHoursDays() {
		var days = {};
		if (!hoursDaysWrap) {
			return days;
		}
		hoursDaysWrap.querySelectorAll('[data-ts-w]').forEach(function (row) {
			var w = row.getAttribute('data-ts-w');
			var on = row.querySelector('input[type="checkbox"]');
			var from = row.querySelector('input[data-ts-day-from]');
			var to = row.querySelector('input[data-ts-day-to]');
			if (!on || !on.checked) {
				days[w] = 'off';
				return;
			}
			var fromVal = from ? from.value : '';
			var toVal = to ? to.value : '';
			if (fromVal && toVal) {
				days[w] = { from: fromVal, to: toVal };
			}
		});
		return days;
	}

	function postHoursDays() {
		if (!settings.hoursDaysUrl) {
			return Promise.resolve({ ok: true, data: {} });
		}
		return fetch(settings.hoursDaysUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ days: collectHoursDays() })
		}).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	if (hoursDaysWrap) {
		hoursDaysWrap.querySelectorAll('[data-ts-w]').forEach(function (row) {
			var on = row.querySelector('input[type="checkbox"]');
			var from = row.querySelector('input[data-ts-day-from]');
			var to = row.querySelector('input[data-ts-day-to]');
			function syncDay() {
				var enabled = Boolean(on && on.checked);
				if (from) {
					from.disabled = !enabled;
				}
				if (to) {
					to.disabled = !enabled;
				}
			}
			if (on) {
				on.addEventListener('change', syncDay);
			}
			syncDay();
		});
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
		if (event.altKey && event.shiftKey && !event.ctrlKey && !event.metaKey && (event.key === 'S' || event.key === 's')) {
			event.preventDefault();
			if (isOpen()) {
				closePanel();
				link.focus();
			} else {
				openPanel();
			}
			return;
		}
		if (event.key === 'Tab' && isOpen()) {
			var list = panelFocusables();
			if (!list.length) {
				return;
			}
			var first = list[0];
			var last = list[list.length - 1];
			var active = document.activeElement;
			if (event.shiftKey) {
				if (active === first || !panel.contains(active)) {
					event.preventDefault();
					last.focus();
				}
			} else if (active === last || !panel.contains(active)) {
				event.preventDefault();
				first.focus();
			}
			return;
		}
		if (event.key !== 'Escape' || !isOpen()) {
			return;
		}
		var command = document.getElementById('team-status-command');
		if (command && command.value) {
			event.preventDefault();
			command.value = '';
			command.dispatchEvent(new Event('input'));
			return;
		}
		var filter = document.getElementById('team-status-filter');
		if (filter && filter.value) {
			event.preventDefault();
			filter.value = '';
			applyHubFilter();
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

	document.addEventListener('click', function (event) {
		var node = event.target;
		if (node && node.nodeType === 3) {
			node = node.parentElement;
		}
		if (!node || !node.closest) {
			return;
		}
		var toggle = node.closest('.ts-cheer-toggle');
		if (toggle) {
			event.preventDefault();
			var bar = toggle.closest('.ts-cheer-bar');
			var picks = bar ? bar.querySelector('.ts-cheer-picks') : null;
			var willOpen = Boolean(picks && picks.hidden);
			closeCheerPicks();
			if (willOpen && picks) {
				picks.hidden = false;
				toggle.setAttribute('aria-expanded', 'true');
			}
			return;
		}
		var pick = node.closest('[data-ts-cheer]');
		if (pick) {
			event.preventDefault();
			event.stopPropagation();
			var card = pick.closest('.ts-card[data-team-user]');
			if (!card || !settings.cheerUrl) {
				return;
			}
			fetch(settings.cheerUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': settings.nonce
				},
				body: JSON.stringify({
					user: parseInt(card.getAttribute('data-team-user'), 10) || 0,
					cheer: pick.getAttribute('data-ts-cheer') || ''
				})
			})
				.then(function (response) {
					return response.json().then(function (data) {
						if (response.ok) {
							cheersHoldUntil = Date.now() + 8000;
							applyCheers(data);
						}
					});
				})
				.catch(function () {});
			closeCheerPicks();
			return;
		}
		if (!node.closest('.ts-cheer-bar')) {
			closeCheerPicks();
		}
	});

	choiceButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			choiceButtons.forEach(function (other) {
				other.setAttribute('aria-pressed', 'false');
			});
			button.setAttribute('aria-pressed', 'true');
			if (dndInput && button.getAttribute('data-team-status') === 'focus') {
				dndInput.checked = true;
			}
		});
	});

	function postPlace(key) {
		if (!settings.placeUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var wrap = document.getElementById('team-status-place');
		if (key && wrap) {
			var btn = wrap.querySelector('[data-ts-place="' + key + '"]');
			var emojiNode = btn ? btn.querySelector('.ts-choice-emoji') : null;
			var labelNode = btn ? btn.querySelector('.ts-choice-label') : null;
			places[mine] = {
				key: key,
				emoji: emojiNode ? String(emojiNode.textContent || '').trim() : '',
				label: labelNode ? String(labelNode.textContent || '').trim() : key
			};
		} else if (mine) {
			delete places[mine];
		}
		placeHoldUntil = Date.now() + 8000;
		applyPlaces(places);
		fetch(settings.placeUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ place: key || '' })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						placeHoldUntil = Date.now() + 8000;
						if (data && data.where) {
							lastWhere = asWhereRows(data.where);
							applyPlaces(data.places || places, true);
						} else {
							applyPlaces(data && data.places ? data.places : places);
						}
						if (Object.prototype.hasOwnProperty.call(data || {}, 'setup')) {
							applySetup(data.setup);
						} else {
							noteSetup({ place: Boolean(key) });
						}
						if (message) {
							message.textContent = key ? settings.placeSaved || '' : settings.placeCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	panel.addEventListener('click', function (event) {
		var btn = event.target.closest('#team-status-place [data-ts-place]');
		if (!btn || !panel.contains(btn)) {
			return;
		}
		event.preventDefault();
		var key = btn.getAttribute('data-ts-place') || '';
		if (btn.getAttribute('aria-pressed') === 'true') {
			key = '';
		}
		postPlace(key);
	});

	function postSquad(key) {
		if (!settings.squadUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var wrap = document.getElementById('team-status-squad');
		if (key && wrap) {
			var btn = wrap.querySelector('[data-ts-squad="' + key + '"]');
			var emojiNode = btn ? btn.querySelector('.ts-choice-emoji') : null;
			var labelNode = btn ? btn.querySelector('.ts-choice-label') : null;
			squads[mine] = {
				key: key,
				emoji: emojiNode ? String(emojiNode.textContent || '').trim() : '',
				label: labelNode ? String(labelNode.textContent || '').trim() : key
			};
		} else if (mine) {
			delete squads[mine];
		}
		squadHoldUntil = Date.now() + 8000;
		applySquads(squads);
		fetch(settings.squadUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ squad: key || '' })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						squadHoldUntil = Date.now() + 8000;
						applySquads(data && data.squads ? data.squads : squads);
						if (message) {
							message.textContent = key ? settings.squadSaved || '' : settings.squadCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	panel.addEventListener('click', function (event) {
		var btn = event.target.closest('#team-status-squad [data-ts-squad]');
		if (!btn || !panel.contains(btn)) {
			return;
		}
		event.preventDefault();
		var key = btn.getAttribute('data-ts-squad') || '';
		if (btn.getAttribute('aria-pressed') === 'true') {
			key = '';
		}
		postSquad(key);
	});

	function postSkills(keys) {
		if (!settings.skillUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var listed = [];
		(Array.isArray(keys) ? keys : []).forEach(function (key) {
			if (key) {
				listed.push(String(key));
			}
		});
		if (listed.length && mine) {
			var bits = [];
			var wrap = document.getElementById('team-status-skills');
			listed.forEach(function (key) {
				var btn = wrap ? wrap.querySelector('[data-ts-skill="' + key + '"]') : null;
				var emojiNode = btn ? btn.querySelector('.ts-choice-emoji') : null;
				var labelNode = btn ? btn.querySelector('.ts-choice-label') : null;
				bits.push(((emojiNode ? String(emojiNode.textContent || '').trim() : '') + ' ' + (labelNode ? String(labelNode.textContent || '').trim() : key)).trim());
			});
			skills[mine] = {
				keys: listed,
				text: bits.join(' · ')
			};
		} else if (mine) {
			delete skills[mine];
		}
		skillHoldUntil = Date.now() + 8000;
		applySkills(skills);
		fetch(settings.skillUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ skills: listed })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						skillHoldUntil = Date.now() + 8000;
						applySkills(data && data.skills ? data.skills : skills);
						if (message) {
							message.textContent = listed.length ? settings.skillSaved || '' : settings.skillCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	panel.addEventListener('click', function (event) {
		var btn = event.target.closest('#team-status-skills [data-ts-skill]');
		if (!btn || !panel.contains(btn)) {
			return;
		}
		event.preventDefault();
		var key = btn.getAttribute('data-ts-skill') || '';
		if (!key) {
			return;
		}
		var mine = skills[String(settings.currentId || '')] || { keys: [] };
		var next = (mine.keys || []).slice();
		var at = next.indexOf(key);
		if (at === -1) {
			next.push(key);
		} else {
			next.splice(at, 1);
		}
		postSkills(next);
	});

	function postPair(userId) {
		if (!settings.pairUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var target = parseInt(userId, 10) || 0;
		if (target && mine) {
			var select = document.getElementById('team-status-pair');
			var option = select ? select.querySelector('option[value="' + String(target) + '"]') : null;
			var name = option ? String(option.textContent || '').replace(/\s+/g, ' ').trim() : '';
			pairs[mine] = {
				id: target,
				name: name
			};
		} else if (mine) {
			delete pairs[mine];
		}
		pairHoldUntil = Date.now() + 8000;
		applyPairs(pairs);
		fetch(settings.pairUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ user: target })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						pairHoldUntil = Date.now() + 8000;
						applyPairs(data && data.pairs ? data.pairs : pairs);
						if (message) {
							message.textContent = target ? settings.pairSaved || '' : settings.pairCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var pairSelect = document.getElementById('team-status-pair');
	if (pairSelect) {
		pairSelect.addEventListener('change', function () {
			postPair(pairSelect.value);
		});
	}

	function postStandup(note) {
		if (!settings.standupUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var line = String(note || '').trim();
		if (line && mine) {
			standups[mine] = { note: line };
		} else if (mine) {
			delete standups[mine];
		}
		standupHoldUntil = Date.now() + 8000;
		applyStandups(standups);
		fetch(settings.standupUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ note: line })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						standupHoldUntil = Date.now() + 8000;
						applyStandups(data && data.standups ? data.standups : standups);
						if (message) {
							message.textContent = line ? settings.standupSaved || '' : settings.standupCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var standupInput = document.getElementById('team-status-standup');
	if (standupInput) {
		standupInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || event.isComposing) {
				return;
			}
			event.preventDefault();
			postStandup(standupInput.value);
		});
		standupInput.addEventListener('change', function () {
			postStandup(standupInput.value);
		});
	}

	function postDrive(entryId) {
		if (!settings.driveUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var id = parseInt(entryId, 10) || 0;
		var select = document.getElementById('team-status-drive');
		var title = '';
		if (select && id) {
			var picked = select.options[select.selectedIndex];
			title = picked ? String(picked.textContent || '').trim() : '';
		}
		if (id && mine) {
			drives[mine] = { id: id, title: title };
		} else if (mine) {
			delete drives[mine];
		}
		driveHoldUntil = Date.now() + 8000;
		applyDrives(drives);
		fetch(settings.driveUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ post: id })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						driveHoldUntil = Date.now() + 8000;
						applyDrives(data && data.drives ? data.drives : drives);
						if (Object.prototype.hasOwnProperty.call(data || {}, 'inbox')) {
							applyInbox(data.inbox);
						}
						if (message) {
							message.textContent = id ? settings.driveSaved || '' : settings.driveCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var driveSelect = document.getElementById('team-status-drive');
	if (driveSelect) {
		driveSelect.addEventListener('change', function () {
			postDrive(driveSelect.value);
		});
	}

	function postHandoff() {
		if (!settings.handoffUrl) {
			return;
		}
		var to = document.getElementById('team-status-drive-to');
		var noteField = document.getElementById('team-status-drive-note');
		var target = to ? parseInt(to.value, 10) || 0 : 0;
		var note = noteField ? String(noteField.value || '') : '';
		var mine = String(settings.currentId || '');
		if (mine) {
			delete drives[mine];
		}
		driveHoldUntil = Date.now() + 8000;
		inboxHoldUntil = Date.now() + 8000;
		applyDrives(drives);
		fetch(settings.handoffUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ user: target, note: note })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						driveHoldUntil = Date.now() + 8000;
						inboxHoldUntil = Date.now() + 8000;
						applyDrives(data && data.drives ? data.drives : drives);
						applyInbox(data && Object.prototype.hasOwnProperty.call(data, 'inbox') ? data.inbox : lastInbox);
						if (message) {
							message.textContent = settings.handoffSaved || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var driveSend = document.getElementById('team-status-drive-send');
	if (driveSend) {
		driveSend.addEventListener('click', function () {
			postHandoff();
		});
	}

	function postInbox(on) {
		if (!settings.inboxUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		if (on && lastInbox.id && mine) {
			drives[mine] = { id: lastInbox.id, title: lastInbox.title || '' };
			lastInbox = {};
		} else if (!on) {
			lastInbox = {};
		}
		driveHoldUntil = Date.now() + 8000;
		inboxHoldUntil = Date.now() + 8000;
		applyDrives(drives);
		applyInbox(lastInbox);
		fetch(settings.inboxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ on: Boolean(on) })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						driveHoldUntil = Date.now() + 8000;
						inboxHoldUntil = Date.now() + 8000;
						applyDrives(data && data.drives ? data.drives : drives);
						applyInbox(data && Object.prototype.hasOwnProperty.call(data, 'inbox') ? data.inbox : lastInbox);
						if (message) {
							message.textContent = on ? settings.inboxTaken || '' : settings.inboxPassed || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var inboxTake = document.getElementById('team-status-inbox-take');
	if (inboxTake) {
		inboxTake.addEventListener('click', function () {
			postInbox(true);
		});
	}
	var inboxPass = document.getElementById('team-status-inbox-pass');
	if (inboxPass) {
		inboxPass.addEventListener('click', function () {
			postInbox(false);
		});
	}

	function postSetup(on) {
		if (!settings.setupUrl) {
			return;
		}
		if (on) {
			noteSetup({ done: true });
		} else {
			lastSetup.done = false;
			applySetup(lastSetup);
		}
		setupHoldUntil = Date.now() + 8000;
		fetch(settings.setupUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ on: Boolean(on) })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						setupHoldUntil = Date.now() + 8000;
						applySetup(data && data.setup ? data.setup : lastSetup);
						if (message) {
							message.textContent = on ? settings.setupSaved || '' : settings.setupCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var setupSkip = document.getElementById('team-status-setup-skip');
	if (setupSkip) {
		setupSkip.addEventListener('click', function () {
			postSetup(true);
		});
	}
	var setupStatus = document.getElementById('team-status-setup-status');
	if (setupStatus) {
		setupStatus.addEventListener('click', function () {
			var first = panel ? panel.querySelector('[data-team-status]') : document.querySelector('[data-team-status]');
			if (first && first.focus) {
				first.focus();
			}
		});
	}
	var setupHours = document.getElementById('team-status-setup-hours');
	if (setupHours) {
		setupHours.addEventListener('click', function () {
			var hours = panel ? panel.querySelector('details.ts-hours') : document.querySelector('details.ts-hours');
			if (hours) {
				hours.open = true;
			}
			var tz = document.getElementById('team-status-tz');
			if (tz && tz.focus) {
				tz.focus();
			}
		});
	}
	var setupPlace = document.getElementById('team-status-setup-place');
	if (setupPlace) {
		setupPlace.addEventListener('click', function () {
			var firstPlace = document.querySelector('#team-status-place [data-ts-place]');
			if (firstPlace && firstPlace.focus) {
				firstPlace.focus();
			}
		});
	}

	function postHelp(on) {
		if (!settings.helpUrl) {
			return;
		}
		var mine = Number(settings.currentId || 0);
		if (on) {
			if (dndInput) {
				dndInput.checked = false;
				setLocalDnd(false);
			}
			if (mine && !personNeedsHelp(mine)) {
				var own = document.querySelector('.ts-card[data-team-user="' + mine + '"]');
				var emojiNode = own ? own.querySelector('.team-status-emoji') : null;
				lastHelp = lastHelp.concat([
					{
						id: mine,
						name: own ? own.getAttribute('data-ts-name') || '' : '',
						emoji: emojiNode ? emojiNode.textContent : '',
						label: ''
					}
				]);
			}
		} else {
			lastHelp = lastHelp.filter(function (row) {
				return Number(row.id) !== mine;
			});
		}
		helpHoldUntil = Date.now() + 8000;
		if (helpInput) {
			helpInput.checked = Boolean(on);
		}
		paintHelp();
		fetch(settings.helpUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ on: Boolean(on) })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						helpHoldUntil = Date.now() + 8000;
						lastHelp = Array.isArray(data.help) ? data.help.slice() : [];
						paintHelp();
						if (helpInput) {
							helpInput.checked = personNeedsHelp(mine);
						}
						if (message) {
							message.textContent = on ? settings.helpSaved || '' : settings.helpCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	if (helpInput) {
		helpInput.addEventListener('change', function () {
			postHelp(Boolean(helpInput.checked));
		});
	}

	function postQuiet(on) {
		if (!settings.quietUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		wantsQuiet = Boolean(on);
		if (quietInput) {
			quietInput.checked = Boolean(on);
		}
		if (on && mine && isOffHours(times[mine] || {})) {
			lastQuiet[mine] = { quiet: true };
		} else if (mine) {
			delete lastQuiet[mine];
		}
		quietHoldUntil = Date.now() + 8000;
		fillQuietBadges();
		fetch(settings.quietUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ on: Boolean(on) })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						quietHoldUntil = Date.now() + 8000;
						lastQuiet = asQuietMap(data.quiet);
						if (Object.prototype.hasOwnProperty.call(data, 'wantsQuiet')) {
							wantsQuiet = Boolean(data.wantsQuiet);
						}
						fillQuietBadges();
						if (quietInput) {
							quietInput.checked = wantsQuiet;
						}
						if (message) {
							message.textContent = on ? settings.quietSaved || '' : settings.quietCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	if (quietInput) {
		quietInput.addEventListener('change', function () {
			postQuiet(Boolean(quietInput.checked));
		});
	}

	function postBlocks(lines) {
		if (!settings.blockUrl) {
			return;
		}
		var mine = String(settings.currentId || '');
		var listed = [];
		(Array.isArray(lines) ? lines : []).forEach(function (line) {
			var item = String(line || '').trim();
			if (item) {
				listed.push(item);
			}
		});
		if (listed.length && mine) {
			blocks[mine] = {
				items: listed,
				text: listed.join(' · ')
			};
		} else if (mine) {
			delete blocks[mine];
		}
		blockHoldUntil = Date.now() + 8000;
		applyBlocks(blocks);
		fetch(settings.blockUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ blocks: listed })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						blockHoldUntil = Date.now() + 8000;
						applyBlocks(data && data.blocks ? data.blocks : blocks);
						if (message) {
							message.textContent = listed.length ? settings.blockSaved || '' : settings.blockCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	function addBlocker() {
		if (!blockInput) {
			return;
		}
		var line = String(blockInput.value || '').trim();
		if (!line) {
			return;
		}
		var mine = blocks[String(settings.currentId || '')] || { items: [] };
		var next = (mine.items || []).slice();
		var fold = line.toLowerCase();
		var dup = next.some(function (item) {
			return String(item).toLowerCase() === fold;
		});
		if (dup) {
			blockInput.value = '';
			return;
		}
		var max = settings.blockMax || 3;
		if (next.length >= max) {
			return;
		}
		next.push(line);
		blockInput.value = '';
		postBlocks(next);
	}

	var blockInput = document.getElementById('team-status-block');
	var blockAdd = document.getElementById('team-status-block-add');
	if (blockAdd) {
		blockAdd.addEventListener('click', addBlocker);
	}
	if (blockInput) {
		blockInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || event.isComposing) {
				return;
			}
			event.preventDefault();
			addBlocker();
		});
	}
	if (panel) {
		panel.addEventListener('click', function (event) {
			var drop = event.target.closest('[data-ts-block-drop]');
			if (!drop || !panel.contains(drop)) {
				return;
			}
			var line = drop.getAttribute('data-ts-block-drop') || '';
			var mine = blocks[String(settings.currentId || '')] || { items: [] };
			var next = (mine.items || []).filter(function (item) {
				return item !== line;
			});
			postBlocks(next);
		});
	}
	if (dndInput) {
		dndInput.addEventListener('change', function () {
			if (dndInput.checked && helpInput && helpInput.checked) {
				helpInput.checked = false;
				postHelp(false);
			}
		});
	}

	function setMinutesSelect(minutes) {
		if (!minutesInput) {
			return;
		}
		var value = String(minutes || 0);
		if (minutesInput.querySelector('option[value="' + value + '"]')) {
			minutesInput.value = value;
		} else if (minutes >= 15) {
			minutesInput.value = 'custom';
			if (customMinutesInput) {
				customMinutesInput.value = value;
			}
		} else {
			minutesInput.value = '0';
		}
		syncCustomMinutes();
	}

	function selectStatusKey(key) {
		choiceButtons.forEach(function (other) {
			var match =
				other.getAttribute('data-team-status') === key || other.getAttribute('data-ts-preset') === key;
			other.setAttribute('aria-pressed', match ? 'true' : 'false');
		});
		var extra = panel.querySelector('[data-ts-preset="' + key + '"]');
		if (extra) {
			var more = extra.closest('details.ts-more');
			if (more) {
				more.open = true;
			}
		}
	}

	function applyScene(key) {
		if (!settings.sceneUrl || !key) {
			return;
		}
		var btn = panel.querySelector('#team-status-scenes [data-ts-scene="' + key + '"]');
		var statusKey = btn ? btn.getAttribute('data-ts-scene-status') || '' : '';
		var minutes = btn ? parseInt(btn.getAttribute('data-ts-scene-minutes') || '0', 10) : 0;
		var dnd = btn ? btn.getAttribute('data-ts-scene-dnd') === '1' : false;
		panel.querySelectorAll('#team-status-scenes [data-ts-scene]').forEach(function (other) {
			other.setAttribute('aria-pressed', other.getAttribute('data-ts-scene') === key ? 'true' : 'false');
		});
		if (statusKey) {
			selectStatusKey(statusKey);
		}
		if (noteInput) {
			noteInput.value = '';
			paintNoteCount();
		}
		setMinutesSelect(minutes);
		if (dndInput) {
			dndInput.checked = dnd;
		}
		fetch(settings.sceneUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ scene: key })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data || !data.status) {
						if (message) {
							message.textContent = settings.failed;
						}
						return;
					}
					var live = data.status;
					var on = Boolean(data.dnd);
					selectStatusKey(live.key || statusKey);
					if (noteInput) {
						noteInput.value = live.note || '';
						paintNoteCount();
					}
					if (dndInput) {
						dndInput.checked = on;
					}
					setHubStatus(live.emoji, live.label, on);
					patchOwnRoster(live);
					setLocalDnd(on);
					var hubClock = link.querySelector('[data-ts-countdown]');
					if (hubClock) {
						hubClock.setAttribute('data-ts-expires', String(live.expires || 0));
					}
					paintClocks();
					rememberWeekEvent(live);
					refreshHistory();
					if (message) {
						message.textContent = settings.sceneSaved || settings.saved || '';
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	panel.addEventListener('click', function (event) {
		var btn = event.target.closest('#team-status-scenes [data-ts-scene]');
		if (!btn || !panel.contains(btn)) {
			return;
		}
		event.preventDefault();
		applyScene(btn.getAttribute('data-ts-scene') || '');
	});

	function paintRoutines() {
		var wrap = document.getElementById('team-status-routines');
		if (!wrap) {
			return;
		}
		var slots = wrap.querySelector('.ts-routine-slots');
		if (!slots) {
			return;
		}
		while (slots.firstChild) {
			slots.removeChild(slots.firstChild);
		}
		var max = settings.routineMax || 3;
		var i;
		for (i = 0; i < max; i += 1) {
			var holder = document.createElement('span');
			holder.className = 'ts-routine-slot';
			var row = lastRoutines[String(i)];
			if (row && row.status) {
				var applyBtn = document.createElement('button');
				applyBtn.type = 'button';
				applyBtn.setAttribute('data-ts-routine', String(i));
				applyBtn.setAttribute('data-ts-routine-status', row.status || '');
				applyBtn.setAttribute('data-ts-routine-minutes', String(row.minutes || 0));
				applyBtn.setAttribute('data-ts-routine-until', row.until || '');
				applyBtn.setAttribute('data-ts-routine-dnd', row.dnd ? '1' : '0');
				var emoji = appendText(applyBtn, 'ts-choice-emoji', row.emoji || '');
				emoji.setAttribute('aria-hidden', 'true');
				appendText(applyBtn, 'ts-choice-label', row.name || '');
				holder.appendChild(applyBtn);
				var clearBtn = document.createElement('button');
				clearBtn.type = 'button';
				clearBtn.className = 'ts-routine-clear';
				clearBtn.setAttribute('data-ts-routine-clear', String(i));
				clearBtn.setAttribute('aria-label', settings.routineClear || 'Clear routine');
				clearBtn.textContent = '×';
				holder.appendChild(clearBtn);
			} else {
				var saveBtn = document.createElement('button');
				saveBtn.type = 'button';
				saveBtn.setAttribute('data-ts-routine-save', String(i));
				saveBtn.textContent = settings.routineSaveHere || 'Save here';
				holder.appendChild(saveBtn);
			}
			slots.appendChild(holder);
		}
	}

	function applyRoutine(slot) {
		if (!settings.routineUrl) {
			return;
		}
		var btn = panel.querySelector('#team-status-routines [data-ts-routine="' + slot + '"]');
		var statusKey = btn ? btn.getAttribute('data-ts-routine-status') || '' : '';
		var until = btn ? btn.getAttribute('data-ts-routine-until') || '' : '';
		var minutes = btn ? parseInt(btn.getAttribute('data-ts-routine-minutes') || '0', 10) : 0;
		var dnd = btn ? btn.getAttribute('data-ts-routine-dnd') === '1' : false;
		if (statusKey) {
			selectStatusKey(statusKey);
		}
		if (noteInput) {
			noteInput.value = '';
			paintNoteCount();
		}
		if (until === 'today' || until === 'week') {
			if (minutesInput) {
				minutesInput.value = until;
				syncCustomMinutes();
			}
		} else {
			setMinutesSelect(minutes);
		}
		if (dndInput) {
			dndInput.checked = dnd;
		}
		fetch(settings.routineUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ slot: parseInt(slot, 10) })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data || !data.status) {
						if (message) {
							message.textContent = settings.failed;
						}
						return;
					}
					routineHoldUntil = Date.now() + 8000;
					lastRoutines = asRoutineMap(data.routines);
					paintRoutines();
					var live = data.status;
					var on = Boolean(data.dnd);
					selectStatusKey(live.key || statusKey);
					if (noteInput) {
						noteInput.value = live.note || '';
						paintNoteCount();
					}
					if (dndInput) {
						dndInput.checked = on;
					}
					setHubStatus(live.emoji, live.label, on);
					patchOwnRoster(live);
					setLocalDnd(on);
					var hubClock = link.querySelector('[data-ts-countdown]');
					if (hubClock) {
						hubClock.setAttribute('data-ts-expires', String(live.expires || 0));
					}
					paintClocks();
					rememberWeekEvent(live);
					refreshHistory();
					if (message) {
						message.textContent = settings.routineApplied || settings.saved || '';
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	function saveRoutine(slot) {
		if (!settings.routineSaveUrl) {
			return;
		}
		routineHoldUntil = Date.now() + 8000;
		fetch(settings.routineSaveUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ slot: parseInt(slot, 10), name: '' })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok) {
						if (message) {
							message.textContent = settings.failed;
						}
						return;
					}
					routineHoldUntil = Date.now() + 8000;
					lastRoutines = asRoutineMap(data.routines);
					paintRoutines();
					if (message) {
						message.textContent = settings.routineSaved || '';
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	function clearRoutine(slot) {
		if (!settings.routineUrl) {
			return;
		}
		routineHoldUntil = Date.now() + 8000;
		fetch(settings.routineUrl + (settings.routineUrl.indexOf('?') === -1 ? '?' : '&') + 'slot=' + encodeURIComponent(slot), {
			method: 'DELETE',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok) {
						if (message) {
							message.textContent = settings.failed;
						}
						return;
					}
					routineHoldUntil = Date.now() + 8000;
					lastRoutines = asRoutineMap(data.routines);
					paintRoutines();
					if (message) {
						message.textContent = settings.routineCleared || '';
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	panel.addEventListener('click', function (event) {
		var clearBtn = event.target.closest('#team-status-routines [data-ts-routine-clear]');
		if (clearBtn && panel.contains(clearBtn)) {
			event.preventDefault();
			clearRoutine(clearBtn.getAttribute('data-ts-routine-clear') || '0');
			return;
		}
		var saveBtn = event.target.closest('#team-status-routines [data-ts-routine-save]');
		if (saveBtn && panel.contains(saveBtn)) {
			event.preventDefault();
			saveRoutine(saveBtn.getAttribute('data-ts-routine-save') || '0');
			return;
		}
		var applyBtn = event.target.closest('#team-status-routines [data-ts-routine]');
		if (applyBtn && panel.contains(applyBtn)) {
			event.preventDefault();
			applyRoutine(applyBtn.getAttribute('data-ts-routine') || '0');
		}
	});

	(function bindCommand() {
		var input = document.getElementById('team-status-command');
		var list = document.getElementById('team-status-command-list');
		var saveBtn = document.getElementById('team-status-save');
		if (!input || !list) {
			return;
		}

		var active = -1;
		var hits = [];

		function optionId(index) {
			return 'team-status-command-opt-' + String(index);
		}

		function collectHits(query) {
			var q = String(query || '').trim().toLowerCase();
			var out = [];
			if (!q) {
				return out;
			}
			choiceButtons.forEach(function (button) {
				if (button.getAttribute('data-ts-preset') === 'custom') {
					return;
				}
				var key = button.getAttribute('data-team-status') || button.getAttribute('data-ts-preset') || '';
				var labelNode = button.querySelector('.ts-choice-label');
				var emojiNode = button.querySelector('.ts-choice-emoji');
				var label = labelNode ? String(labelNode.textContent || '').trim() : '';
				var emoji = emojiNode ? String(emojiNode.textContent || '').trim() : '';
				if (label.toLowerCase().indexOf(q) === -1 && key.toLowerCase().indexOf(q) === -1) {
					return;
				}
				out.push({
					key: key,
					label: label,
					emoji: emoji,
					button: button
				});
			});
			return out;
		}

		function paintCommand() {
			hits = collectHits(input.value);
			active = hits.length ? 0 : -1;
			while (list.firstChild) {
				list.removeChild(list.firstChild);
			}
			hits.forEach(function (hit, index) {
				var li = document.createElement('li');
				li.id = optionId(index);
				li.className = 'ts-command-option' + (index === active ? ' is-active' : '');
				li.setAttribute('role', 'option');
				li.setAttribute('data-ts-command', hit.key);
				if (index === active) {
					li.setAttribute('aria-selected', 'true');
				} else {
					li.setAttribute('aria-selected', 'false');
				}
				appendText(li, 'ts-choice-emoji', hit.emoji);
				appendText(li, 'ts-choice-label', hit.label);
				li.addEventListener('mousedown', function (event) {
					event.preventDefault();
					applyHit(hit);
				});
				list.appendChild(li);
			});
			var open = hits.length > 0;
			list.hidden = !open;
			input.setAttribute('aria-expanded', open ? 'true' : 'false');
			input.setAttribute('aria-activedescendant', active >= 0 ? optionId(active) : '');
		}

		function markActive() {
			var items = list.querySelectorAll('.ts-command-option');
			items.forEach(function (item, index) {
				var on = index === active;
				item.classList.toggle('is-active', on);
				item.setAttribute('aria-selected', on ? 'true' : 'false');
			});
			input.setAttribute('aria-activedescendant', active >= 0 ? optionId(active) : '');
			if (active >= 0 && items[active] && items[active].scrollIntoView) {
				items[active].scrollIntoView({ block: 'nearest' });
			}
		}

		function applyHit(hit) {
			if (!hit || !hit.button) {
				return;
			}
			var more = panel.querySelector('details.ts-more');
			if (hit.button.getAttribute('data-ts-preset') && more) {
				more.open = true;
			}
			hit.button.click();
			if (saveBtn) {
				saveBtn.click();
			}
			input.value = '';
			paintCommand();
		}

		input.addEventListener('input', paintCommand);
		input.addEventListener('keydown', function (event) {
			if (event.isComposing) {
				return;
			}
			if (event.key === 'ArrowDown') {
				if (!hits.length) {
					return;
				}
				event.preventDefault();
				active = (active + 1) % hits.length;
				markActive();
				return;
			}
			if (event.key === 'ArrowUp') {
				if (!hits.length) {
					return;
				}
				event.preventDefault();
				active = (active - 1 + hits.length) % hits.length;
				markActive();
				return;
			}
			if (event.key === 'Enter') {
				if (active < 0 || !hits[active]) {
					return;
				}
				event.preventDefault();
				applyHit(hits[active]);
			}
		});
	})();

	paintClocks();
	setInterval(paintClocks, 15000);
	applyTimes(times);
	applySeen(seen);
	paintPlan(settings.plan || {});
	paintQueue();
	paintWeek(weekEvents);
	paintMonthOoo(monthOoo);
	paintMonthPlans(monthPlans);
	applyCovers();
	paintToday();
	applyCheers(cheers);
	setInterval(function () {
		applyTimes(times);
	}, 30000);

	(function armIdle() {
		var idleMs = settings.idleAfter || 300000;
		var timer = null;
		var away = false;

		function applyResult(result) {
			if (!result || !result.ok || !result.data) {
				return;
			}
			setHubStatus(result.data.emoji, result.data.label, dndInput && dndInput.checked);
			var hubClock = link.querySelector('[data-ts-countdown]');
			if (hubClock) {
				hubClock.setAttribute('data-ts-expires', String(result.data.expires || 0));
			}
			paintClocks();
		}

		function becomeIdle() {
			if (away) {
				return;
			}
			away = true;
			postStatus({ status: 'afk', idle: true })
				.then(applyResult)
				.catch(function () {
					away = false;
				});
		}

		function bump() {
			if (timer) {
				clearTimeout(timer);
			}
			if (away) {
				away = false;
				postStatus({ status: 'around', idle: false }).then(applyResult);
			}
			timer = setTimeout(becomeIdle, idleMs);
		}

		['mousemove', 'keydown', 'click', 'scroll'].forEach(function (eventName) {
			document.addEventListener(eventName, bump, { passive: true });
		});
		bump();
		document.addEventListener('team-status-test-idle', becomeIdle);
	})();

	function refreshHistory() {
		if (!settings.historyUrl) {
			return;
		}
		fetch(settings.historyUrl, {
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		})
			.then(function (response) {
				return response.json();
			})
			.then(paintHistory)
			.catch(function () {});
	}

	function restoreHistory(button) {
		var key = button.getAttribute('data-ts-history-key') || 'around';
		choiceButtons.forEach(function (other) {
			var match =
				other.getAttribute('data-team-status') === key || other.getAttribute('data-ts-preset') === key;
			other.setAttribute('aria-pressed', match ? 'true' : 'false');
		});
		if (noteInput) {
			noteInput.value = button.getAttribute('data-ts-history-note') || '';
		}
		if (key === 'custom') {
			if (customEmojiInput) {
				customEmojiInput.value = button.getAttribute('data-ts-history-emoji') || '';
			}
			if (customLabelInput) {
				customLabelInput.value = button.getAttribute('data-ts-history-label') || '';
			}
			var extras = panel.querySelector('details.ts-more');
			if (extras) {
				extras.open = true;
			}
		}
		if (saveButton) {
			saveButton.click();
		}
	}

	panel.addEventListener('click', function (event) {
		var button = event.target.closest('[data-ts-history-key]');
		if (!button || !panel.contains(button)) {
			return;
		}
		event.preventDefault();
		restoreHistory(button);
	});

	paintHistory(settings.history || []);

	var hubFilter = document.getElementById('team-status-filter');
	if (hubFilter) {
		hubFilter.addEventListener('input', applyHubFilter);
	}
	var hubSort = document.getElementById('team-status-hub-sort');
	if (hubSort) {
		hubSort.addEventListener('change', applyHubFilter);
	}
	bindChipWrap(document.getElementById('team-status-hub-chips'), applyHubFilter);
	bindSquadWrap(document.getElementById('team-status-hub-squads'), applyHubFilter);
	paintSquadCounts();
	bindSkillWrap(document.getElementById('team-status-hub-skills'), applyHubFilter);
	paintSkillCounts();
	var widgetFilter = document.getElementById('team-status-widget-filter');
	if (widgetFilter) {
		widgetFilter.addEventListener('input', applyWidgetFilter);
	}
	var widgetSort = document.getElementById('team-status-widget-sort');
	if (widgetSort) {
		widgetSort.addEventListener('change', applyWidgetFilter);
	}

	if (!saveButton || !noteInput || !minutesInput || !message) {
		return;
	}

	function currentStatusCopyText() {
		var extra = panel.querySelector('[data-ts-preset][aria-pressed="true"]');
		var emoji = '';
		var label = '';
		if (extra && extra.getAttribute('data-ts-preset') === 'custom') {
			emoji = customEmojiInput ? customEmojiInput.value.trim() : '';
			label = customLabelInput ? customLabelInput.value.trim() : '';
		} else {
			var current = panel.querySelector('[data-team-status][aria-pressed="true"], [data-ts-preset][aria-pressed="true"]');
			if (current) {
				var emojiNode = current.querySelector('.ts-choice-emoji');
				var labelNode = current.querySelector('.ts-choice-label');
				emoji = emojiNode ? emojiNode.textContent.trim() : '';
				label = labelNode ? labelNode.textContent.trim() : '';
			}
		}
		var line = (emoji + ' ' + label).trim();
		var note = noteInput.value.trim();
		if (note) {
			line += ' — ' + note;
		}
		return line;
	}

	function copyWithFallback(text) {
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'fixed';
		area.style.insetInlineStart = '-9999px';
		document.body.appendChild(area);
		area.select();
		var ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (err) {
			ok = false;
		}
		document.body.removeChild(area);
		return ok;
	}

	var copyButton = document.getElementById('team-status-copy');
	function postPlan(method, body) {
		var opts = {
			method: method,
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		};
		if (body) {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		return fetch(settings.planUrl, opts).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	var planSave = document.getElementById('team-status-plan-save');
	var planClear = document.getElementById('team-status-plan-clear');
	var planAtInput = document.getElementById('team-status-plan-at');
	var queueAdd = document.getElementById('team-status-queue-add');
	var queueList = document.getElementById('team-status-queue');

	function scheduleBody() {
		var rawPlanMinutes = minutesInput ? minutesInput.value : '0';
		var planMinutes = 0;
		var planUntil = '';
		if (rawPlanMinutes === 'today' || rawPlanMinutes === 'week') {
			planUntil = rawPlanMinutes;
		} else if (rawPlanMinutes === 'custom') {
			planMinutes = customMinutesInput ? parseInt(customMinutesInput.value, 10) : 0;
		} else {
			planMinutes = parseInt(rawPlanMinutes, 10) || 0;
		}
		var repeatInput = document.getElementById('team-status-plan-repeat');
		return {
			status: selectedKey(),
			note: noteInput ? noteInput.value : '',
			when: planAtInput ? planAtInput.value : '',
			minutes: planMinutes,
			until: planUntil,
			custom_emoji: customEmojiInput ? customEmojiInput.value : '',
			custom_label: customLabelInput ? customLabelInput.value : '',
			dnd: Boolean(dndInput && dndInput.checked),
			repeat: repeatInput ? repeatInput.value : ''
		};
	}

	function postQueue(method, body) {
		var url = settings.queueUrl || '';
		var opts = {
			method: method,
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		};
		if (body) {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		if (method === 'DELETE' && body && body.at) {
			url += (url.indexOf('?') === -1 ? '?' : '&') + 'at=' + encodeURIComponent(String(body.at));
		}
		return fetch(url, opts).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	if (planSave && settings.planUrl) {
		planSave.addEventListener('click', function () {
			if (!planAtInput || !planAtInput.value) {
				message.textContent = settings.failed;
				return;
			}
			planSave.disabled = true;
			postPlan('POST', scheduleBody())
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.planned || '';
					paintPlan(result.data || {});
					planHoldUntil = Date.now() + 8000;
					rememberWeekPlan(result.data || {});
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					planSave.disabled = false;
				});
		});
	}

	function postOoo(method, body) {
		var opts = {
			method: method,
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		};
		if (body) {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		return fetch(settings.oooUrl, opts).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		});
	}

	var oooSave = document.getElementById('team-status-ooo-save');
	var oooClear = document.getElementById('team-status-ooo-clear');
	var oooFromInput = document.getElementById('team-status-ooo-from');
	var oooToInput = document.getElementById('team-status-ooo-to');
	var oooNoteInput = document.getElementById('team-status-ooo-note');
	var oooCoverInput = document.getElementById('team-status-ooo-cover');
	var oooHandoverInput = document.getElementById('team-status-ooo-handover');
	if (oooSave && settings.oooUrl) {
		oooSave.addEventListener('click', function () {
			if (!oooFromInput || !oooFromInput.value || !oooToInput || !oooToInput.value) {
				message.textContent = settings.failed;
				return;
			}
			oooSave.disabled = true;
			postOoo('POST', {
				from: oooFromInput.value,
				to: oooToInput.value,
				note: oooNoteInput ? oooNoteInput.value : '',
				cover: oooCoverInput ? parseInt(oooCoverInput.value, 10) || 0 : 0,
				handover: oooHandoverInput ? oooHandoverInput.value : ''
			})
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.oooSaved || '';
					paintOooForm(result.data || {});
					var mine = String(settings.currentId || '');
					if (mine && result.data && result.data.from) {
						ooo[mine] = result.data;
						if (ooo[mine].cover && !ooo[mine].coverName) {
							ooo[mine].coverName = coverNameFromId(ooo[mine].cover);
						}
						ooo[mine].name = viewerName();
					} else if (mine) {
						delete ooo[mine];
					}
					oooHoldUntil = Date.now() + 8000;
					applyOoo(ooo);
					rememberWeekOoo(result.data && result.data.from ? result.data : {});
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					oooSave.disabled = false;
				});
		});
	}
	if (oooClear && settings.oooUrl) {
		oooClear.addEventListener('click', function () {
			oooClear.disabled = true;
			postOoo('DELETE')
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.oooCleared || '';
					paintOooForm({});
					var mine = String(settings.currentId || '');
					if (mine) {
						delete ooo[mine];
					}
					oooHoldUntil = Date.now() + 8000;
					applyOoo(ooo);
					rememberWeekOoo({});
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					oooClear.disabled = false;
				});
		});
	}

	if (planClear && settings.planUrl) {
		planClear.addEventListener('click', function () {
			planClear.disabled = true;
			postPlan('DELETE')
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.planCleared || '';
					lastQueue = [];
					paintPlan({});
					planHoldUntil = Date.now() + 8000;
					queueHoldUntil = Date.now() + 8000;
					rememberViewerPlans({}, []);
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					planClear.disabled = false;
				});
		});
	}

	if (queueAdd && settings.queueUrl) {
		queueAdd.addEventListener('click', function () {
			if (!planAtInput || !planAtInput.value) {
				message.textContent = settings.failed;
				return;
			}
			queueAdd.disabled = true;
			postQueue('POST', scheduleBody())
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.queueAdded || '';
					lastQueue = Array.isArray(result.data) ? result.data.slice() : [];
					paintQueue();
					queueHoldUntil = Date.now() + 8000;
					rememberViewerPlans(lastPlan, lastQueue);
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					queueAdd.disabled = false;
				});
		});
	}

	if (queueList && settings.queueUrl) {
		queueList.addEventListener('click', function (event) {
			var drop = event.target.closest('[data-ts-queue-drop]');
			if (!drop || !queueList.contains(drop)) {
				return;
			}
			var at = parseInt(drop.getAttribute('data-ts-queue-drop'), 10) || 0;
			if (!at) {
				return;
			}
			drop.disabled = true;
			postQueue('DELETE', { at: at })
				.then(function (result) {
					if (!result.ok) {
						message.textContent = settings.failed;
						return;
					}
					message.textContent = settings.queueRemoved || '';
					lastQueue = Array.isArray(result.data) ? result.data.slice() : [];
					paintQueue();
					queueHoldUntil = Date.now() + 8000;
					rememberViewerPlans(lastPlan, lastQueue);
				})
				.catch(function () {
					message.textContent = settings.failed;
				})
				.then(function () {
					drop.disabled = false;
				});
		});
	}

	if (copyButton) {
		copyButton.addEventListener('click', function () {
			var text = currentStatusCopyText();
			function ok() {
				message.textContent = settings.copied || '';
			}
			function fail() {
				message.textContent = settings.copyFailed || '';
			}
			if (!text) {
				fail();
				return;
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(ok).catch(function () {
					if (copyWithFallback(text)) {
						ok();
					} else {
						fail();
					}
				});
				return;
			}
			if (copyWithFallback(text)) {
				ok();
			} else {
				fail();
			}
		});
	}

	noteInput.addEventListener('keydown', function (event) {
		if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || event.isComposing) {
			return;
		}
		event.preventDefault();
		if (!saveButton.disabled) {
			saveButton.click();
		}
	});

	saveButton.addEventListener('click', function () {
		message.textContent = '';
		saveButton.disabled = true;
		if (standupInput) {
			postStandup(standupInput.value);
		}
		if (bulletinInput) {
			postBulletin(bulletinInput.value);
		}

		var rawMinutes = minutesInput.value;
		var minutes = 0;
		var until = '';
		if (rawMinutes === 'today' || rawMinutes === 'week') {
			until = rawMinutes;
		} else if (rawMinutes === 'custom') {
			minutes = customMinutesInput ? parseInt(customMinutesInput.value, 10) : 0;
			if (!minutes) {
				message.textContent = settings.failed;
				saveButton.disabled = false;
				return;
			}
		} else {
			minutes = parseInt(rawMinutes, 10) || 0;
		}

		var body = {
			status: selectedKey(),
			note: noteInput.value,
			minutes: minutes,
			until: until,
			custom_emoji: customEmojiInput ? customEmojiInput.value : '',
			custom_label: customLabelInput ? customLabelInput.value : '',
			dnd: Boolean(dndInput && dndInput.checked),
			tz: tzInput ? tzInput.value : '',
			work_from: workFromInput ? workFromInput.value : '',
			work_to: workToInput ? workToInput.value : ''
		};

		postStatus(body)
			.then(function (result) {
				if (!result.ok) {
					message.textContent = settings.failed;
					return;
				}
				setHubStatus(result.data.emoji, result.data.label, body.dnd);
				patchOwnRoster(result.data);
				setLocalDnd(body.dnd);
				var uid = String(settings.currentId || '');
				if (uid) {
					times[uid] = times[uid] || {};
					if (body.tz) {
						times[uid].tz = body.tz;
					}
					times[uid].from = body.work_from || '';
					times[uid].to = body.work_to || '';
					times[uid].off = isOffHours(times[uid]);
					if (wantsQuiet && times[uid].off) {
						lastQuiet[uid] = { quiet: true };
					} else {
						delete lastQuiet[uid];
					}
					fillQuietBadges();
				}
				noteSetup({
					status: true,
					hours: Boolean(body.work_from && body.work_to)
				});
				if (body.dnd) {
					var mine = Number(settings.currentId || 0);
					lastHelp = lastHelp.filter(function (row) {
						return Number(row.id) !== mine;
					});
					helpHoldUntil = Date.now() + 8000;
					if (helpInput) {
						helpInput.checked = false;
					}
					paintHelp();
				}
				var hubClock = link.querySelector('[data-ts-countdown]');
				if (hubClock) {
					hubClock.setAttribute('data-ts-expires', String(result.data.expires || 0));
				}
				paintClocks();
				rememberWeekEvent(result.data);
				refreshHistory();
				return postHoursDays().then(function (daysResult) {
					if (daysResult && daysResult.ok && daysResult.data && daysResult.data.overlap) {
						lastOverlap = asOverlap(daysResult.data.overlap);
						paintOverlap();
					}
					if (daysResult && daysResult.ok && daysResult.data && daysResult.data.meet) {
						lastMeet = asMeetRows(daysResult.data.meet);
						paintMeet();
					}
					if (daysResult && daysResult.ok && daysResult.data && daysResult.data.avail) {
						applyAvail(daysResult.data.avail);
					}
					if (daysResult && daysResult.ok && daysResult.data && daysResult.data.times) {
						applyTimes(daysResult.data.times);
					} else if (settings.currentId) {
						times[String(settings.currentId)] = {
							tz: body.tz || settings.siteTz || 'UTC',
							from: body.work_from || '',
							to: body.work_to || '',
							clock: '',
							off: false
						};
						applyTimes(times);
					}
					message.textContent = settings.saved;
				});
			})
			.catch(function () {
				message.textContent = settings.failed;
			})
			.then(function () {
				saveButton.disabled = false;
			});
	});

	(function bindTeamPage() {
		var search = document.getElementById('team-status-search');
		var sort = document.getElementById('team-status-sort');
		var grid = document.getElementById('team-status-grid');
		if (!grid) {
			return;
		}

		function apply() {
			var query = search ? search.value.toLowerCase() : '';
			var mode = sort ? sort.value : 'online';
			var chips = document.getElementById('team-status-page-chips');
			var chip = chipValue(chips);
			var squadWrap = document.getElementById('team-status-page-squads');
			var squad = squadWrap && squadWrap.getAttribute('data-ts-active') ? squadWrap.getAttribute('data-ts-active') : 'all';
			var skillWrap = document.getElementById('team-status-page-skills');
			var skill = skillWrap && skillWrap.getAttribute('data-ts-active') ? skillWrap.getAttribute('data-ts-active') : 'all';
			var cards = Array.prototype.slice.call(grid.querySelectorAll('.ts-card'));
			var shown = 0;
			cards.forEach(function (card) {
				var hide = !cardMatchesChip(card, chip) || !cardMatchesSquad(card, squad) || !cardMatchesSkill(card, skill) || (Boolean(query) && cardHaystack(card).indexOf(query) === -1);
				card.hidden = hide;
				if (!hide) {
					shown += 1;
				}
			});
			var empty = document.getElementById('team-status-empty');
			if (empty) {
				empty.hidden = shown > 0 || (!query && chip === 'all' && squad === 'all' && skill === 'all');
			}
			sortTeamCards(grid, mode);
		}

		if (search) {
			search.addEventListener('input', apply);
		}
		if (sort) {
			sort.addEventListener('change', apply);
		}
		bindChipWrap(document.getElementById('team-status-page-chips'), apply);
		bindSquadWrap(document.getElementById('team-status-page-squads'), apply);
		bindSkillWrap(document.getElementById('team-status-page-skills'), apply);
	})();

	function downloadCalendar() {
		if (!settings.calendarUrl) {
			return;
		}
		fetch(settings.calendarUrl, {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.ics) {
					if (message) {
						message.textContent = settings.calendarFailed || 'Could not download the calendar.';
					}
					return;
				}
				var blob = new Blob([result.data.ics], { type: 'text/calendar;charset=utf-8' });
				var url = URL.createObjectURL(blob);
				var link = document.createElement('a');
				link.href = url;
				link.setAttribute('download', 'team-status.ics');
				link.rel = 'noopener';
				document.body.appendChild(link);
				link.click();
				document.body.removeChild(link);
				URL.revokeObjectURL(url);
				if (message) {
					message.textContent = settings.calendarSaved || 'Calendar downloaded.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.calendarFailed || 'Could not download the calendar.';
				}
			});
	}

	['team-status-hub-ics', 'team-status-ics'].forEach(function (id) {
		var btn = document.getElementById(id);
		if (btn) {
			btn.addEventListener('click', downloadCalendar);
		}
	});

	function postHoliday(day) {
		if (!settings.holidaysUrl || !day) {
			return;
		}
		holidayHoldUntil = Date.now() + 8000;
		fetch(settings.holidaysUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ day: day })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.holidays) {
					if (message) {
						message.textContent = settings.holidayFailed || 'Could not save the holiday.';
					}
					return;
				}
				applyHolidays(result.data.holidays);
				if (Object.prototype.hasOwnProperty.call(result.data, 'overlap')) {
					lastOverlap = asOverlap(result.data.overlap);
					paintOverlap();
				}
				if (Object.prototype.hasOwnProperty.call(result.data, 'meet')) {
					lastMeet = asMeetRows(result.data.meet);
					paintMeet();
				}
				if (Object.prototype.hasOwnProperty.call(result.data, 'avail')) {
					applyAvail(result.data.avail);
				}
				if (message) {
					message.textContent = settings.holidaySaved || 'Team holiday saved.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.holidayFailed || 'Could not save the holiday.';
				}
			});
	}

	function removeHoliday(day) {
		if (!settings.holidaysUrl || !day) {
			return;
		}
		holidayHoldUntil = Date.now() + 8000;
		fetch(settings.holidaysUrl + '?day=' + encodeURIComponent(day), {
			method: 'DELETE',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': settings.nonce
			}
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.holidays) {
					if (message) {
						message.textContent = settings.holidayFailed || 'Could not save the holiday.';
					}
					return;
				}
				applyHolidays(result.data.holidays);
				if (Object.prototype.hasOwnProperty.call(result.data, 'overlap')) {
					lastOverlap = asOverlap(result.data.overlap);
					paintOverlap();
				}
				if (Object.prototype.hasOwnProperty.call(result.data, 'meet')) {
					lastMeet = asMeetRows(result.data.meet);
					paintMeet();
				}
				if (Object.prototype.hasOwnProperty.call(result.data, 'avail')) {
					applyAvail(result.data.avail);
				}
				if (message) {
					message.textContent = settings.holidayCleared || 'Team holiday removed.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.holidayFailed || 'Could not save the holiday.';
				}
			});
	}

	document.querySelectorAll('.ts-holidays').forEach(function (wrap) {
		wrap.addEventListener('click', function (event) {
			var btn = event.target.closest ? event.target.closest('.ts-holiday-clear') : null;
			if (!btn || !wrap.contains(btn)) {
				return;
			}
			event.preventDefault();
			removeHoliday(btn.getAttribute('data-ts-day') || '');
		});
		var add = wrap.querySelector('.ts-holiday-add');
		var input = wrap.querySelector('.ts-holiday-day-input');
		if (add) {
			add.addEventListener('click', function () {
				postHoliday(input ? input.value : '');
			});
		}
	});
	paintHolidays();

	function postDuty(user, from, to) {
		if (!settings.dutyUrl || !user || !from || !to) {
			return;
		}
		dutyHoldUntil = Date.now() + 8000;
		fetch(settings.dutyUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ user: Number(user), from: from, to: to })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.duty) {
					if (message) {
						message.textContent = settings.dutyFailed || 'Could not save the on-call shift.';
					}
					return;
				}
				applyDuty(result.data.duty);
				if (Object.prototype.hasOwnProperty.call(result.data, 'avail')) {
					applyAvail(result.data.avail);
				}
				if (message) {
					message.textContent = settings.dutySaved || 'On-call saved.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.dutyFailed || 'Could not save the on-call shift.';
				}
			});
	}

	function removeDuty(user, from) {
		if (!settings.dutyUrl || !user || !from) {
			return;
		}
		dutyHoldUntil = Date.now() + 8000;
		fetch(settings.dutyUrl + '?user=' + encodeURIComponent(user) + '&from=' + encodeURIComponent(from), {
			method: 'DELETE',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': settings.nonce }
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.duty) {
					if (message) {
						message.textContent = settings.dutyFailed || 'Could not save the on-call shift.';
					}
					return;
				}
				applyDuty(result.data.duty);
				if (Object.prototype.hasOwnProperty.call(result.data, 'avail')) {
					applyAvail(result.data.avail);
				}
				if (message) {
					message.textContent = settings.dutyCleared || 'On-call removed.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.dutyFailed || 'Could not save the on-call shift.';
				}
			});
	}

	document.querySelectorAll('.ts-duty').forEach(function (wrap) {
		wrap.addEventListener('click', function (event) {
			var btn = event.target.closest ? event.target.closest('.ts-duty-clear') : null;
			if (!btn || !wrap.contains(btn)) {
				return;
			}
			event.preventDefault();
			removeDuty(btn.getAttribute('data-team-user') || '', btn.getAttribute('data-ts-from') || '');
		});
		var add = wrap.querySelector('.ts-duty-add');
		var userInput = wrap.querySelector('.ts-duty-user');
		var fromInput = wrap.querySelector('.ts-duty-from');
		var toInput = wrap.querySelector('.ts-duty-to');
		if (add) {
			add.addEventListener('click', function () {
				postDuty(userInput ? userInput.value : '', fromInput ? fromInput.value : '', toInput ? toInput.value : '');
			});
		}
	});
	paintDuty();
	paintAvail();

	function postRoom(name) {
		if (!settings.roomUrl) {
			return;
		}
		roomHoldUntil = Date.now() + 8000;
		fetch(settings.roomUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ name: String(name || '') })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				var message = document.getElementById('team-status-message');
				if (!result.ok || !result.data || !result.data.rooms) {
					if (message) {
						message.textContent = settings.roomFailed || 'Could not join the room.';
					}
					return;
				}
				applyRooms(result.data.rooms);
				if (message) {
					message.textContent = String(name || '').trim()
						? settings.roomSaved || 'Joined the room.'
						: settings.roomCleared || 'Left the room.';
				}
			})
			.catch(function () {
				var message = document.getElementById('team-status-message');
				if (message) {
					message.textContent = settings.roomFailed || 'Could not join the room.';
				}
			});
	}

	document.querySelectorAll('.ts-rooms').forEach(function (wrap) {
		wrap.addEventListener('click', function (event) {
			var leave = event.target.closest ? event.target.closest('.ts-room-leave') : null;
			if (leave && wrap.contains(leave)) {
				event.preventDefault();
				postRoom('');
				return;
			}
		});
		var add = wrap.querySelector('.ts-room-join');
		var input = wrap.querySelector('.ts-room-name');
		if (add) {
			add.addEventListener('click', function () {
				postRoom(input ? input.value : '');
			});
		}
		if (input) {
			input.addEventListener('keydown', function (event) {
				if (event.key !== 'Enter' || event.isComposing) {
					return;
				}
				event.preventDefault();
				postRoom(input.value);
			});
		}
	});

	var roomInput = document.getElementById('team-status-room');
	var roomJoin = document.getElementById('team-status-room-join');
	var roomLeave = document.getElementById('team-status-room-leave');
	if (roomJoin) {
		roomJoin.addEventListener('click', function () {
			postRoom(roomInput ? roomInput.value : '');
		});
	}
	if (roomLeave) {
		roomLeave.addEventListener('click', function () {
			postRoom('');
		});
	}
	if (roomInput) {
		roomInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter' || event.isComposing) {
				return;
			}
			event.preventDefault();
			postRoom(roomInput.value);
		});
	}
	paintRooms();
	paintBulletin();

	function postBulletin(text) {
		if (!settings.bulletinUrl) {
			return;
		}
		var line = String(text || '').trim();
		lastBulletin = {
			text: line,
			name: line ? lastBulletin.name || '' : '',
			by: line ? Number(settings.currentId || 0) : 0
		};
		if (line && !lastBulletin.name) {
			lastBulletin.name = settings.youLabel || '';
		}
		bulletinHoldUntil = Date.now() + 8000;
		paintBulletin();
		fetch(settings.bulletinUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify({ text: line })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (response.ok) {
						bulletinHoldUntil = Date.now() + 8000;
						applyBulletin(data && data.bulletin ? data.bulletin : lastBulletin);
						if (message) {
							message.textContent = line ? settings.bulletinSaved || '' : settings.bulletinCleared || '';
						}
					} else if (message) {
						message.textContent = settings.failed;
					}
				});
			})
			.catch(function () {
				if (message) {
					message.textContent = settings.failed;
				}
			});
	}

	var bulletinInput = document.getElementById('team-status-bulletin');
	var bulletinClear = document.getElementById('team-status-bulletin-clear');
	if (bulletinInput) {
		bulletinInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter' || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || event.isComposing) {
				return;
			}
			event.preventDefault();
			postBulletin(bulletinInput.value);
		});
		bulletinInput.addEventListener('change', function () {
			postBulletin(bulletinInput.value);
		});
	}
	if (bulletinClear) {
		bulletinClear.addEventListener('click', function () {
			if (bulletinInput) {
				bulletinInput.value = '';
			}
			postBulletin('');
		});
	}

	(function bindBlockEditor() {
		if (!window.wp || !wp.plugins || !wp.editPost || !wp.element || !wp.plugins.registerPlugin) {
			return;
		}

		var el = wp.element.createElement;
		var useState = wp.element.useState;
		var useEffect = wp.element.useEffect;
		var Fragment = wp.element.Fragment;
		var PluginSidebar = wp.editPost.PluginSidebar;
		var PluginSidebarMoreMenuItem = wp.editPost.PluginSidebarMoreMenuItem;
		var PluginPostStatusInfo = wp.editPost.PluginPostStatusInfo;

		function currentPostId() {
			if (window.wp && wp.data && wp.data.select) {
				try {
					var editor = wp.data.select('core/editor');
					if (editor && editor.getCurrentPostId) {
						return parseInt(editor.getCurrentPostId(), 10) || 0;
					}
				} catch (err) {
					return 0;
				}
			}
			return 0;
		}

		function isHere(person) {
			var screen = screens[String(person.id)] || {};
			var post = currentPostId();
			return Boolean(post && screen.id && Number(screen.id) === post);
		}

		function editorPerson(person) {
			var chrome = personChrome(person);
			var flag = flags[String(person.id)] || {};
			var className = 'ts-card ts-editor-card';
			if (person.online) {
				className += ' is-online';
			}
			if (flag.dnd && person.online) {
				className += ' ts-dnd';
			}
			if (settings.currentId && Number(person.id) === Number(settings.currentId)) {
				className += ' ts-you';
			}
			if (isHere(person)) {
				className += ' ts-editor-here-card';
			}

			var metaKids = [
				el('span', { key: 'emoji', className: 'team-status-emoji' }, person.emoji || ''),
				el('span', { key: 'label', className: 'team-status-label' }, person.label || '')
			];
			if (flag.dnd && person.online) {
				metaKids.push(el('span', { key: 'dnd', className: 'ts-dnd-badge' }, settings.dndLabel || 'DND'));
			}
			if (personIsQuiet(person.id)) {
				className += ' ts-quiet-card';
				metaKids.push(el('span', { key: 'quiet', className: 'ts-quiet-badge' }, settings.quietLabel || 'Quiet'));
			}
			if (personNeedsHelp(person.id)) {
				className += ' ts-help-card';
				metaKids.push(el('span', { key: 'help', className: 'ts-help-badge' }, settings.helpLabel || 'Help'));
			}
			if (personOnDuty(person.id)) {
				className += ' ts-duty-card';
				metaKids.push(el('span', { key: 'duty', className: 'ts-duty-badge' }, settings.dutyLabel || 'On call'));
			}
			if (ooo[String(person.id)]) {
				className += ' ts-ooo';
				metaKids.push(el('span', { key: 'ooo', className: 'ts-ooo-badge' }, settings.oooLabel || 'OOO'));
			}
			var here = places[String(person.id)];
			if (here && here.label) {
				metaKids.push(
					el(
						'span',
						{ key: 'place', className: 'ts-place-badge' },
						((here.emoji || '') + ' ' + (here.label || '')).trim()
					)
				);
			}
			var squadRow = squads[String(person.id)];
			if (squadRow && squadRow.label) {
				metaKids.push(
					el(
						'span',
						{ key: 'squad', className: 'ts-squad-badge' },
						((squadRow.emoji || '') + ' ' + (squadRow.label || '')).trim()
					)
				);
			}
			var skillRow = skills[String(person.id)];
			if (skillRow && skillRow.text) {
				metaKids.push(
					el(
						'span',
						{ key: 'skill', className: 'ts-skill-badge' },
						skillRow.text
					)
				);
			}
			var blockRow = blocks[String(person.id)];
			if (blockRow && blockRow.items && blockRow.items.length) {
				className += ' ts-block-card';
				metaKids.push(
					el(
						'span',
						{ key: 'block', className: 'ts-block-badge' },
						settings.blockLabel || 'Blocked'
					)
				);
			}
			var paired = pairs[String(person.id)];
			if (paired && paired.name) {
				metaKids.push(
					el(
						'span',
						{ key: 'pair', className: 'ts-pair-badge' },
						pairLabel(paired.name)
					)
				);
			}
			var roomName = personRoom(person.id);
			if (roomName) {
				className += ' ts-room-card';
				metaKids.push(
					el(
						'span',
						{ key: 'room', className: 'ts-room-badge' },
						roomLabel(roomName)
					)
				);
			}
			var coverLine = coverTextFor(person.id);

			var bodyKids = [
				el(
					'span',
					{ key: 'head', className: 'ts-card-head' },
					el('span', { className: 'team-status-name ts-card-name' }, person.name || ''),
					settings.currentId && Number(person.id) === Number(settings.currentId)
						? el('span', { className: 'ts-you-badge' }, settings.youLabel || 'You')
						: null
				),
				el('span', { key: 'meta', className: 'ts-card-meta' }, metaKids)
			];
			var aim = standups[String(person.id)];
			if (aim && aim.note) {
				bodyKids.push(el('span', { key: 'standup', className: 'ts-card-standup' }, aim.note));
			}
			var driving = drives[String(person.id)];
			if (driving && driving.title) {
				bodyKids.push(el('span', { key: 'drive', className: 'ts-card-drive' }, driveLabel(driving.title)));
			}
			if (blockRow && blockRow.text) {
				bodyKids.push(el('span', { key: 'block-line', className: 'ts-card-block' }, blockRow.text));
			}

			var screen = screens[String(person.id)] || {};
			if (isHere(person) && Number(person.id) !== Number(settings.currentId)) {
				bodyKids.push(el('span', { key: 'here', className: 'ts-editor-here-badge' }, settings.editorHere || 'On this post'));
			} else if (screen.title) {
				bodyKids.push(
					el('span', { key: 'editing', className: 'ts-card-editing' }, (settings.editingTemplate || 'Editing %s').replace('%s', screen.title))
				);
			}
			if (coverLine) {
				bodyKids.push(el('span', { key: 'cover', className: 'ts-cover' }, coverLine));
			}
			var handLine = handoverTextFor(person.id);
			if (handLine) {
				bodyKids.push(el('span', { key: 'handover', className: 'ts-card-handover' }, handLine));
			}
			var backRow = lastBacks[String(person.id)];
			if (backRow && backRow.label) {
				bodyKids.push(el('span', { key: 'back', className: 'ts-card-back' }, backRow.label));
			}

			return el(
				'div',
				{
					key: String(person.id),
					className: className,
					'data-team-user': String(person.id),
					'data-online': person.online ? '1' : '0'
				},
				el(
					'span',
					{
						className: 'ts-avatar',
						'aria-hidden': 'true',
						style: { '--ts-hue': String(chrome.hue) }
					},
					chrome.initials,
					el('span', { className: 'ts-presence' })
				),
				el('span', { className: 'ts-card-body' }, bodyKids)
			);
		}

		function herePeople(team) {
			var out = [];
			(team || []).forEach(function (person) {
				if (isHere(person) && Number(person.id) !== Number(settings.currentId)) {
					out.push(person);
				}
			});
			return out;
		}

		function EditorPresence() {
			var pair = useState(lastEditorTeam);
			var team = pair[0];
			var setTeam = pair[1];
			useEffect(function () {
				function onTeam(event) {
					setTeam(event.detail || []);
				}
				document.addEventListener('team-status-roster', onTeam);
				return function () {
					document.removeEventListener('team-status-roster', onTeam);
				};
			}, []);

			var here = herePeople(team);
			var kids = [
				el(
					'p',
					{ key: 'online', className: 'ts-editor-online' },
					el('span', { 'data-ts-online-count': '' }, String(onlineCount(team))),
					' ',
					settings.editorOnline || 'online'
				)
			];
			if (here.length) {
				kids.push(el('h3', { key: 'here-h', className: 'ts-editor-heading', id: 'team-status-editor-here-label' }, settings.editorHere || 'On this post'));
				kids.push(el('div', { key: 'here', id: 'team-status-editor-here', className: 'ts-editor-here' }, here.map(editorPerson)));
			}
			kids.push(el('h3', { key: 'all-h', className: 'ts-editor-heading' }, settings.editorAround || 'The team'));
			kids.push(el('div', { key: 'all', id: 'team-status-editor-list', className: 'ts-editor-list' }, (team || []).map(editorPerson)));

			return el('div', { id: 'team-status-editor', className: 'ts-editor' }, kids);
		}

		function PostStatusPresence() {
			var pair = useState(lastEditorTeam);
			var team = pair[0];
			var setTeam = pair[1];
			useEffect(function () {
				function onTeam(event) {
					setTeam(event.detail || []);
				}
				document.addEventListener('team-status-roster', onTeam);
				return function () {
					document.removeEventListener('team-status-roster', onTeam);
				};
			}, []);
			var here = herePeople(team);
			var names = here.map(function (person) {
				return person.name;
			}).join(', ');
			return el(
				'div',
				{ id: 'team-status-editor-status', className: 'ts-editor-status' },
				el('span', { className: 'ts-editor-status-count' }, String(onlineCount(team)) + ' ' + (settings.editorOnline || 'online')),
				names ? el('span', { className: 'ts-editor-status-here' }, (settings.editorHere || 'On this post') + ': ' + names) : null
			);
		}

		function PluginRoot() {
			var items = [
				el(PluginSidebarMoreMenuItem, { key: 'more', target: 'team-status', icon: 'groups' }, settings.editorTitle || 'Team Status'),
				el(
					PluginSidebar,
					{ key: 'side', name: 'team-status', title: settings.editorTitle || 'Team Status', icon: 'groups' },
					el(EditorPresence)
				)
			];
			if (PluginPostStatusInfo) {
				items.push(el(PluginPostStatusInfo, { key: 'status' }, el(PostStatusPresence)));
			}
			return el(Fragment, null, items);
		}

		wp.plugins.registerPlugin('team-status', {
			icon: 'groups',
			render: PluginRoot
		});
	})();
})();
