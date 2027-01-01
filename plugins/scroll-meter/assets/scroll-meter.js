(function () {
  'use strict';

  var cfg = window.scrollMeter;
  if (!cfg) {
    return;
  }

  var track = !!cfg.track;
  if (navigator.doNotTrack === '1' || navigator.doNotTrack === 'yes') {
    track = false;
  }
  if (navigator.globalPrivacyControl === true) {
    track = false;
  }

  var lastY = window.scrollY || window.pageYOffset || 0;
  var maxY = lastY;
  var pending = 0;
  var session = 0;
  var sending = false;
  var toastTimer = 0;
  var toasted = false;
  var velSamples = [];
  var doneDismissed = false;
  var lanternStamped = false;
  var lanternHeld = false;

  function docHeight() {
    var el = document.documentElement;
    var body = document.body;
    return Math.max(
      el ? el.scrollHeight : 0,
      body ? body.scrollHeight : 0,
      el ? el.offsetHeight : 0
    );
  }

  function depth() {
    var view = window.innerHeight || 0;
    var total = docHeight() - view;
    if (total <= 0) {
      return 1;
    }
    var ratio = maxY / total;
    if (ratio < 0) {
      return 0;
    }
    if (ratio > 1) {
      return 1;
    }
    return ratio;
  }

  function formatMeters(px) {
    var meters = (px * 2.54) / 96 / 100;
    if (meters >= 1000) {
      return (meters / 1000).toFixed(2) + ' km';
    }
    if (meters >= 1) {
      return meters.toFixed(1) + ' m';
    }
    return Math.round(meters * 100) + ' cm';
  }

  function remainPx() {
    var view = window.innerHeight || 0;
    var total = docHeight() - view;
    var y = window.scrollY || window.pageYOffset || 0;
    var left = total - y;
    return left > 0 ? left : 0;
  }

  function resumeKey() {
    var id = parseInt(cfg.postId, 10) || 0;
    if (id < 1) {
      return '';
    }
    return 'scroll-meter-resume-' + String(id);
  }

  function saveResume() {
    var key = resumeKey();
    if (!cfg.progress || !key || !window.localStorage) {
      return;
    }
    var y = Math.floor(maxY);
    if (y < 320) {
      return;
    }
    try {
      window.localStorage.setItem(key, String(y));
    } catch (err) {
      // Quota or private-mode failures must not break the page.
    }
  }

  function readResume() {
    var key = resumeKey();
    if (!key || !window.localStorage) {
      return 0;
    }
    var n = 0;
    try {
      n = parseInt(window.localStorage.getItem(key), 10);
    } catch (err) {
      return 0;
    }
    return n > 0 ? n : 0;
  }

  function notesMap() {
    return cfg.notes && typeof cfg.notes === 'object' ? cfg.notes : {};
  }

  function hasNotes() {
    var n = notesMap();
    var key;
    for (key in n) {
      if (Object.prototype.hasOwnProperty.call(n, key) && n[key]) {
        return true;
      }
    }
    return false;
  }

  function paintMile() {
    if (!hasNotes()) {
      return;
    }
    var ratio = depth();
    var steps = [25, 50, 75, 100];
    var pick = '';
    var i;
    var n = notesMap();
    for (i = 0; i < steps.length; i++) {
      var key = String(steps[i]);
      var need = 100 === steps[i] ? 0.98 : steps[i] / 100;
      if (ratio >= need && n[key]) {
        pick = n[key];
      }
    }
    var el = document.getElementById('scroll-meter-mile');
    if (!pick) {
      if (el) {
        el.hidden = true;
        el.textContent = '';
      }
      return;
    }
    if (!el) {
      el = document.createElement('p');
      el.id = 'scroll-meter-mile';
      el.className = 'scroll-meter-mile';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    var copy = document.getElementById('scroll-meter-atlas') ? atlasCopy() : null;
    if (copy && el.parentNode !== copy) {
      copy.appendChild(el);
    }
    el.hidden = false;
    el.textContent = pick;
  }

  function paintTall() {
    if (!cfg.tall) {
      return;
    }
    var el = document.getElementById('scroll-meter-tall');
    if (!el) {
      el = document.createElement('aside');
      el.id = 'scroll-meter-tall';
      el.className = 'scroll-meter-tall';
      document.body.appendChild(el);
    }
    var copy = document.getElementById('scroll-meter-atlas') ? atlasCopy() : null;
    if (copy && el.parentNode !== copy) {
      copy.appendChild(el);
    }
    var template = (cfg.strings && cfg.strings.tall) || 'This page is %s tall.';
    el.textContent = template.replace('%s', formatMeters(docHeight()));
  }

  function jumpToRatio(ratio) {
    var view = window.innerHeight || 0;
    var total = docHeight() - view;
    if (total < 0) {
      total = 0;
    }
    if (ratio < 0) {
      ratio = 0;
    }
    if (ratio > 1) {
      ratio = 1;
    }
    var y = Math.ceil(total * ratio);
    if (y > total) {
      y = total;
    }
    var from = lastY;
    var delta = Math.abs(y - from);
    window.scrollTo(0, y);
    maxY = Math.max(maxY, y);
    lastY = y;
    if (delta >= 1) {
      pending += delta;
      session += delta;
    }
    paintProgress();
    paintRemain();
    paintHeads();
    paintAtlas();
    paintEta();
    paintDone();
    paintMile();
    paintRide();
    paintLantern();
  }

  function atlasCopy() {
    var root = document.getElementById('scroll-meter-atlas');
    if (!root) {
      return document.body;
    }
    return root.querySelector('.scroll-meter-atlas-copy') || root;
  }

  function atlasExtras() {
    if (!cfg.progress) {
      return null;
    }
    var root = ensureAtlas();
    if (!root) {
      return null;
    }
    var extra = document.getElementById('scroll-meter-atlas-extras');
    if (!extra) {
      extra = document.createElement('div');
      extra.id = 'scroll-meter-atlas-extras';
      extra.className = 'scroll-meter-atlas-extras';
      extra.setAttribute('role', 'toolbar');
      extra.setAttribute('aria-label', (cfg.strings && cfg.strings.dock) || 'Reading extras');
      root.appendChild(extra);
    }
    return extra;
  }

  function settleMiles() {
    var miles = document.getElementById('scroll-meter-miles');
    var copy = document.getElementById('scroll-meter-atlas') ? atlasCopy() : null;
    if (miles && copy && miles.parentNode !== copy) {
      copy.appendChild(miles);
    }
  }

  function ensureAtlas() {
    if (!cfg.progress) {
      return null;
    }
    var el = document.getElementById('scroll-meter-atlas');
    if (el) {
      return el;
    }
    el = document.createElement('aside');
    el.id = 'scroll-meter-atlas';
    el.className = 'scroll-meter-atlas';
    el.setAttribute('aria-label', (cfg.strings && cfg.strings.atlas) || 'Page map');

    var kicker = document.createElement('p');
    kicker.className = 'scroll-meter-atlas-kicker';
    kicker.textContent = (cfg.strings && cfg.strings.atlas) || 'Page map';

    var body = document.createElement('div');
    body.className = 'scroll-meter-atlas-body';

    var rail = document.createElement('div');
    rail.id = 'scroll-meter-atlas-rail';
    rail.className = 'scroll-meter-atlas-rail';

    var map = document.createElement('div');
    map.id = 'scroll-meter-atlas-track';
    map.className = 'scroll-meter-atlas-track';
    map.setAttribute('role', 'presentation');

    var fill = document.createElement('span');
    fill.id = 'scroll-meter-atlas-fill';
    fill.className = 'scroll-meter-atlas-fill';
    fill.setAttribute('aria-hidden', 'true');

    var view = document.createElement('span');
    view.id = 'scroll-meter-atlas-view';
    view.className = 'scroll-meter-atlas-view';
    view.setAttribute('aria-hidden', 'true');

    var here = document.createElement('span');
    here.id = 'scroll-meter-atlas-here';
    here.className = 'scroll-meter-atlas-here';
    here.setAttribute('aria-hidden', 'true');

    map.appendChild(fill);
    map.appendChild(view);
    map.appendChild(here);

    [25, 50, 75, 100].forEach(function (step) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-sm-atlas-stop', String(step));
      btn.style.insetBlockStart = String(100 === step ? 98 : step) + '%';
      btn.textContent = String(step);
      btn.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        jumpToRatio(100 === step ? 1 : step / 100);
      });
      map.appendChild(btn);
    });

    map.addEventListener('click', function (ev) {
      if (ev.target && ev.target.getAttribute && ev.target.getAttribute('data-sm-atlas-stop')) {
        return;
      }
      var rect = map.getBoundingClientRect();
      if (rect.height < 1) {
        return;
      }
      jumpToRatio((ev.clientY - rect.top) / rect.height);
    });

    rail.appendChild(map);

    var copy = document.createElement('div');
    copy.className = 'scroll-meter-atlas-copy';

    var eta = document.createElement('p');
    eta.id = 'scroll-meter-atlas-eta';
    eta.className = 'scroll-meter-atlas-eta';
    eta.setAttribute('role', 'status');

    copy.appendChild(eta);
    body.appendChild(rail);
    body.appendChild(copy);
    el.appendChild(kicker);
    el.appendChild(body);
    document.body.appendChild(el);
    return el;
  }

  function paintAtlas() {
    if (!cfg.progress) {
      return;
    }
    ensureAtlas();
    var fill = document.getElementById('scroll-meter-atlas-fill');
    var view = document.getElementById('scroll-meter-atlas-view');
    var here = document.getElementById('scroll-meter-atlas-here');
    var ratio = depth();
    var pct = Math.round(ratio * 100);
    if (fill) {
      fill.style.height = String(pct) + '%';
    }
    if (here) {
      here.style.insetBlockStart = String(pct) + '%';
    }
    if (view) {
      var total = docHeight();
      var win = window.innerHeight || 0;
      var y = window.scrollY || window.pageYOffset || 0;
      if (total < 1) {
        total = 1;
      }
      var top = (y / total) * 100;
      var h = (win / total) * 100;
      if (h < 4) {
        h = 4;
      }
      if (top + h > 100) {
        top = 100 - h;
      }
      if (top < 0) {
        top = 0;
      }
      view.style.insetBlockStart = String(top) + '%';
      view.style.height = String(h) + '%';
    }
    var stops = document.querySelectorAll('#scroll-meter-atlas-track [data-sm-atlas-stop]');
    var i;
    for (i = 0; i < stops.length; i++) {
      var step = parseInt(stops[i].getAttribute('data-sm-atlas-stop'), 10);
      var need = 100 === step ? 0.98 : step / 100;
      if (ratio >= need) {
        stops[i].setAttribute('data-sm-on', '1');
      } else {
        stops[i].removeAttribute('data-sm-on');
      }
    }
  }

  function paintRemain() {
    if (!cfg.progress) {
      return;
    }
    ensureAtlas();
    var el = document.getElementById('scroll-meter-remain');
    if (!el) {
      el = document.createElement('p');
      el.id = 'scroll-meter-remain';
      el.className = 'scroll-meter-remain';
      el.setAttribute('role', 'status');
      atlasCopy().insertBefore(el, atlasCopy().firstChild);
    } else if (el.parentNode !== atlasCopy()) {
      atlasCopy().insertBefore(el, atlasCopy().firstChild);
    }
    var left = remainPx();
    if (left < 12) {
      el.textContent = (cfg.strings && cfg.strings.ending) || 'You reached the ending.';
      return;
    }
    var template = (cfg.strings && cfg.strings.remain) || '%s left on this page';
    el.textContent = template.replace('%s', formatMeters(left));
  }

  function sampleVelocity() {
    var now = Date.now();
    var y = window.scrollY || window.pageYOffset || 0;
    velSamples.push({ t: now, y: y });
    while (velSamples.length > 1 && now - velSamples[0].t > 4000) {
      velSamples.shift();
    }
  }

  function etaMs() {
    if (velSamples.length < 2) {
      return 0;
    }
    var a = velSamples[0];
    var b = velSamples[velSamples.length - 1];
    var dt = b.t - a.t;
    var dy = b.y - a.y;
    if (dt < 400 || dy < 48) {
      return 0;
    }
    var pxPerMs = dy / dt;
    if (pxPerMs <= 0) {
      return 0;
    }
    return remainPx() / pxPerMs;
  }

  function paintEta() {
    if (!cfg.progress) {
      return;
    }
    ensureAtlas();
    var el = document.getElementById('scroll-meter-atlas-eta');
    if (!el) {
      return;
    }
    var left = remainPx();
    if (left < 12) {
      el.textContent = '';
      el.hidden = true;
      return;
    }
    el.hidden = false;
    var ms = etaMs();
    if (ms < 1000) {
      el.textContent = (cfg.strings && cfg.strings.etaWait) || 'Keep scrolling to estimate the rest';
      return;
    }
    var label = '';
    if (ms < 90000) {
      var secTpl = (cfg.strings && cfg.strings.etaSec) || '%s s';
      label = secTpl.replace('%s', String(Math.max(1, Math.round(ms / 1000))));
    } else {
      var minTpl = (cfg.strings && cfg.strings.etaMin) || '%s min';
      label = minTpl.replace('%s', String(Math.max(1, Math.round(ms / 60000))));
    }
    var template = (cfg.strings && cfg.strings.eta) || 'About %s left';
    el.textContent = template.replace('%s', label);
  }

  var resumeSkipped = false;

  function paintResume() {
    if (!cfg.progress || resumeSkipped) {
      return;
    }
    var saved = readResume();
    var y = window.scrollY || window.pageYOffset || 0;
    var cap = Math.max(0, docHeight() - (window.innerHeight || 0) - 8);
    if (saved > cap) {
      saved = cap;
    }
    var chip = document.getElementById('scroll-meter-resume');
    if (saved < 400 || y > 80 || saved <= y + 200) {
      if (chip) {
        chip.hidden = true;
      }
      return;
    }
    if (!chip) {
      chip = document.createElement('div');
      chip.id = 'scroll-meter-resume';
      chip.className = 'scroll-meter-resume';
      var note = document.createElement('p');
      note.id = 'scroll-meter-resume-note';
      var go = document.createElement('button');
      go.type = 'button';
      go.id = 'scroll-meter-resume-go';
      go.textContent = (cfg.strings && cfg.strings.resumeGo) || 'Continue';
      var skip = document.createElement('button');
      skip.type = 'button';
      skip.id = 'scroll-meter-resume-skip';
      skip.textContent = (cfg.strings && cfg.strings.resumeSkip) || 'Stay here';
      chip.appendChild(note);
      chip.appendChild(go);
      chip.appendChild(skip);
      document.body.appendChild(chip);
      go.addEventListener('click', function () {
        var target = readResume();
        window.scrollTo(0, target);
        maxY = Math.max(maxY, target);
        lastY = target;
        chip.hidden = true;
        paintProgress();
        paintRemain();
        paintAtlas();
        paintEta();
      });
      skip.addEventListener('click', function () {
        resumeSkipped = true;
        chip.hidden = true;
      });
    }
    chip.hidden = false;
    var noteEl = document.getElementById('scroll-meter-resume-note');
    if (noteEl) {
      var template = (cfg.strings && cfg.strings.resume) || 'Continue from %s';
      noteEl.textContent = template.replace('%s', formatMeters(saved));
    }
  }

  var headItems = [];
  var headsBuilt = false;

  function headingRoot() {
    return document.querySelector('.wp-block-post-content, .entry-content, .post-content') || document.querySelector('article') || document.body;
  }

  function collectHeads() {
    var root = headingRoot();
    var nodes = root ? root.querySelectorAll('h2') : [];
    var cap = parseInt(cfg.headsMax, 10) || 8;
    var out = [];
    var i;
    for (i = 0; i < nodes.length && out.length < cap; i++) {
      var text = (nodes[i].textContent || '').replace(/\s+/g, ' ').trim();
      if (!text) {
        continue;
      }
      if (text.length > 48) {
        text = text.slice(0, 45) + '…';
      }
      out.push({ el: nodes[i], text: text });
    }
    return out;
  }

  function buildHeads() {
    if (!cfg.progress) {
      return;
    }
    ensureAtlas();
    var items = collectHeads();
    var nav = document.getElementById('scroll-meter-heads');
    if (items.length < 2) {
      if (nav && nav.parentNode) {
        nav.parentNode.removeChild(nav);
      }
      headItems = [];
      return;
    }
    if (!nav) {
      nav = document.createElement('nav');
      nav.id = 'scroll-meter-heads';
      nav.className = 'scroll-meter-heads';
      nav.setAttribute('aria-label', (cfg.strings && cfg.strings.heads) || 'On this page');
      atlasCopy().appendChild(nav);
    } else if (nav.parentNode !== atlasCopy()) {
      atlasCopy().appendChild(nav);
    }
    nav.textContent = '';
    items.forEach(function (item, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-sm-head', String(i));
      btn.textContent = item.text;
      btn.addEventListener('click', function () {
        item.el.scrollIntoView({ block: 'start' });
      });
      nav.appendChild(btn);
    });
    headItems = items;
  }

  function paintHeads() {
    if (!cfg.progress) {
      return;
    }
    if (!headsBuilt) {
      buildHeads();
      headsBuilt = true;
    }
    var nav = document.getElementById('scroll-meter-heads');
    if (!nav || !headItems.length) {
      return;
    }
    var y = window.scrollY || window.pageYOffset || 0;
    var current = 0;
    var i;
    for (i = 0; i < headItems.length; i++) {
      var top = headItems[i].el.getBoundingClientRect().top + y;
      if (top <= y + 96) {
        current = i;
      }
    }
    var buttons = nav.querySelectorAll('[data-sm-head]');
    for (i = 0; i < buttons.length; i++) {
      if (i === current) {
        buttons[i].setAttribute('aria-current', 'true');
      } else {
        buttons[i].removeAttribute('aria-current');
      }
    }
  }

  function paintProgress() {
    if (!cfg.progress) {
      return;
    }
    var bar = document.getElementById('scroll-meter-progress');
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'scroll-meter-progress';
      bar.className = 'scroll-meter-progress';
      bar.setAttribute('role', 'progressbar');
      bar.setAttribute('aria-valuemin', '0');
      bar.setAttribute('aria-valuemax', '100');
      bar.setAttribute('aria-label', (cfg.strings && cfg.strings.progress) || 'Reading progress');
      var fill = document.createElement('span');
      fill.className = 'scroll-meter-progress-fill';
      fill.setAttribute('data-sm-progress-fill', '');
      bar.appendChild(fill);
      [25, 50, 75, 98].forEach(function (tick) {
        var mark = document.createElement('span');
        mark.className = 'scroll-meter-tick';
        mark.setAttribute('data-sm-tick', String(tick));
        mark.setAttribute('aria-hidden', 'true');
        mark.style.insetInlineStart = String(tick) + '%';
        bar.appendChild(mark);
      });
      document.body.appendChild(bar);
    }
    var atlas = ensureAtlas();
    if (atlas && bar.parentNode !== atlas) {
      atlas.insertBefore(bar, atlas.firstChild);
    }
    var pct = Math.round(depth() * 100);
    bar.setAttribute('aria-valuenow', String(pct));
    var fillEl = bar.querySelector('[data-sm-progress-fill]');
    if (fillEl) {
      fillEl.style.width = String(pct) + '%';
    }
    var ticks = bar.querySelectorAll('[data-sm-tick]');
    var i;
    for (i = 0; i < ticks.length; i++) {
      var markAt = parseInt(ticks[i].getAttribute('data-sm-tick'), 10);
      if (pct >= markAt) {
        ticks[i].setAttribute('data-sm-on', '1');
      } else {
        ticks[i].removeAttribute('data-sm-on');
      }
    }
  }

  function sessionMeters() {
    return (session * 2.54) / 96 / 100;
  }

  function replaceTwo(template, a, b) {
    return template.replace('%s', a).replace('%s', b);
  }

  function sessionHeadline(meters) {
    var marks = cfg.marks && cfg.marks.length ? cfg.marks : [];
    var i;
    var pick = null;
    for (i = 0; i < marks.length; i++) {
      if (meters >= (parseFloat(marks[i].meters) || 0)) {
        pick = marks[i];
      }
    }
    if (!pick) {
      pick = marks[0] || { meters: 330, kind: 'height', label: 'Eiffel Tower' };
    }
    var height = parseFloat(pick.meters) || 1;
    var times = meters / height;
    var label = pick.label || '';
    var kind = pick.kind || 'height';
    var strings = cfg.strings || {};
    if (times >= 1) {
      if ('distance' === kind) {
        return replaceTwo(strings.sessionOverDist || 'You scrolled %s %s×', label, times.toFixed(1));
      }
      return replaceTwo(strings.sessionOver || 'You scrolled the height of the %s %s×', label, times.toFixed(1));
    }
    var percent = String(Math.round(times * 100));
    if ('distance' === kind) {
      return replaceTwo(strings.sessionPctDist || 'You are %s%% of %s', percent, label);
    }
    return replaceTwo(strings.sessionPct || 'You are %s%% of the way to the top of the %s', percent, label);
  }

  function interestLabel(meters, ratio) {
    var score = Math.round(ratio * 55 + Math.min(45, meters * 8));
    var strings = cfg.strings || {};
    if (score >= 90) {
      return strings.moodScholar || 'Scroll scholar';
    }
    if (score >= 70) {
      return strings.moodStop || 'Cannot stop';
    }
    if (score >= 45) {
      return strings.moodHooked || 'Hooked';
    }
    if (score >= 20) {
      return strings.moodCurious || 'Mildly curious';
    }
    return strings.moodBrowse || 'Just browsing';
  }

  function svgNode(name, attrs, text) {
    var node = document.createElementNS('http://www.w3.org/2000/svg', name);
    var key;
    for (key in attrs) {
      if (Object.prototype.hasOwnProperty.call(attrs, key)) {
        node.setAttribute(key, attrs[key]);
      }
    }
    if (text) {
      node.textContent = text;
    }
    return node;
  }

  function ridePayload() {
    var ride = cfg.ride && typeof cfg.ride === 'object' ? cfg.ride : {};
    var stops = Array.isArray(ride.stops) ? ride.stops : [];
    return {
      name: typeof ride.name === 'string' ? ride.name : '',
      pitch: typeof ride.pitch === 'string' ? ride.pitch : '',
      here: parseInt(ride.here, 10),
      stops: stops
    };
  }

  function rideStampKey() {
    return 'scroll-meter-ride';
  }

  function readStamps() {
    if (!window.localStorage) {
      return {};
    }
    try {
      var raw = window.localStorage.getItem(rideStampKey());
      var parsed = raw ? JSON.parse(raw) : {};
      return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
    } catch (err) {
      return {};
    }
  }

  function writeStamp(id) {
    var key = String(id);
    if (!id || !window.localStorage) {
      return;
    }
    var stamps = readStamps();
    stamps[key] = 1;
    try {
      window.localStorage.setItem(rideStampKey(), JSON.stringify(stamps));
    } catch (err) {
      // Quota or private-mode failures must not break the page.
    }
  }

  function stampCurrentRide() {
    var ride = ridePayload();
    if (ride.here < 0 || !ride.stops[ride.here]) {
      return;
    }
    var id = parseInt(ride.stops[ride.here].id, 10) || 0;
    if (id < 1) {
      return;
    }
    writeStamp(id);
  }

  function rideNextStop() {
    var ride = ridePayload();
    if (ride.here < 0) {
      return null;
    }
    var stop = ride.stops[ride.here + 1];
    if (!stop || !stop.url) {
      return null;
    }
    return {
      id: parseInt(stop.id, 10) || 0,
      url: String(stop.url),
      title: String(stop.title || '')
    };
  }

  function fillRideStation(template, a, b, c) {
    if (template.indexOf('%1$s') !== -1) {
      return template.replace('%1$s', a).replace('%2$s', b).replace('%3$s', c);
    }
    return template.replace('%s', a).replace('%s', b).replace('%s', c);
  }

  function fillTwo(template, a, b) {
    if (template.indexOf('%1$s') !== -1) {
      return template.replace('%1$s', a).replace('%2$s', b);
    }
    return template.replace('%s', a).replace('%s', b);
  }

  function nextPayload() {
    var next = cfg.next && typeof cfg.next === 'object' ? cfg.next : {};
    var url = typeof next.url === 'string' ? next.url : '';
    var title = typeof next.title === 'string' ? next.title : '';
    var id = parseInt(next.id, 10) || 0;
    if (id > 0 && url) {
      return { id: id, url: url, title: title };
    }
    return rideNextStop();
  }

  function ensureRide() {
    var ride = ridePayload();
    if (!ride.name || ride.stops.length < 2 || ride.here < 0) {
      return null;
    }
    var el = document.getElementById('scroll-meter-ride');
    if (el) {
      return el;
    }
    el = document.createElement('aside');
    el.id = 'scroll-meter-ride';
    el.className = 'scroll-meter-ride';
    el.setAttribute('aria-label', (cfg.strings && cfg.strings.ride) || 'Night ride');

    var kicker = document.createElement('p');
    kicker.className = 'scroll-meter-ride-kicker';
    kicker.textContent = (cfg.strings && cfg.strings.ride) || 'Night ride';

    var name = document.createElement('p');
    name.id = 'scroll-meter-ride-title';
    name.className = 'scroll-meter-ride-title';
    name.textContent = ride.name;

    var pitch = document.createElement('p');
    pitch.id = 'scroll-meter-ride-pitch';
    pitch.className = 'scroll-meter-ride-pitch';
    if (ride.pitch) {
      pitch.textContent = ride.pitch;
    } else {
      pitch.hidden = true;
    }

    var line = document.createElement('ol');
    line.id = 'scroll-meter-ride-line';
    line.className = 'scroll-meter-ride-line';

    ride.stops.forEach(function (stop, i) {
      var item = document.createElement('li');
      var link = document.createElement('a');
      link.className = 'scroll-meter-ride-stop';
      link.setAttribute('data-sm-ride-stop', String(stop.id));
      link.setAttribute('href', stop.url || '#');
      link.setAttribute('rel', 'noopener');
      var num = document.createElement('span');
      num.className = 'scroll-meter-ride-num';
      num.textContent = String(i + 1);
      var titleEl = document.createElement('span');
      titleEl.className = 'scroll-meter-ride-stop-title';
      titleEl.textContent = stop.title || '';
      link.appendChild(num);
      link.appendChild(titleEl);
      item.appendChild(link);
      line.appendChild(item);
    });

    el.appendChild(kicker);
    el.appendChild(name);
    el.appendChild(pitch);
    el.appendChild(line);
    document.body.appendChild(el);
    return el;
  }

  function paintRide() {
    var ride = ridePayload();
    if (!ride.name || ride.stops.length < 2 || ride.here < 0) {
      return;
    }
    ensureRide();
    if (depth() >= 0.98) {
      stampCurrentRide();
    }
    var stamps = readStamps();
    var links = document.querySelectorAll('#scroll-meter-ride [data-sm-ride-stop]');
    var i;
    for (i = 0; i < links.length; i++) {
      var id = links[i].getAttribute('data-sm-ride-stop') || '';
      if (stamps[id]) {
        links[i].setAttribute('data-sm-on', '1');
      } else {
        links[i].removeAttribute('data-sm-on');
      }
      if (ride.here === i) {
        links[i].setAttribute('aria-current', 'true');
      } else {
        links[i].removeAttribute('aria-current');
      }
    }
    paintHarbour();
    paintFerry();
    layoutRide();
  }

  function layoutRide() {
    var ride = document.getElementById('scroll-meter-ride');
    var root = document.documentElement;
    if (!root) {
      return;
    }
    if (!ride) {
      root.style.removeProperty('--sm-ride-below');
      return;
    }
    var box = ride.getBoundingClientRect();
    root.style.setProperty('--sm-ride-below', Math.ceil(box.bottom + 12) + 'px');
  }

  function harbourWanted() {
    var ride = ridePayload();
    return !!(ride.name && ride.stops.length >= 2 && ride.here >= 0);
  }

  function harbourDockPoints(n) {
    var out = [];
    var i;
    var left = 130;
    var right = 828;
    var t;
    for (i = 0; i < n; i++) {
      t = 1 === n ? 1 : (i / (n - 1));
      out.push([left + Math.round((right - left) * t), i === n - 1 ? 1 : 0]);
    }
    return out;
  }

  function harbourRows() {
    var ride = ridePayload();
    var stamps = readStamps();
    var logs = readLantern();
    var byId = {};
    var i;
    for (i = 0; i < logs.length; i++) {
      byId[String(logs[i].id)] = logs[i];
    }
    var out = [];
    if (!ride.name || ride.stops.length < 2) {
      return out;
    }
    for (i = 0; i < ride.stops.length; i++) {
      var stop = ride.stops[i];
      var id = parseInt(stop.id, 10) || 0;
      if (id < 1) {
        continue;
      }
      var hit = byId[String(id)];
      out.push({
        id: id,
        title: clipLanternTitle(stop.title || (hit ? hit.title : '')),
        px: hit ? hit.px : 0,
        lit: !!stamps[String(id)],
        url: stop.url || (hit ? hit.url : ''),
        harbour: i === ride.stops.length - 1,
        station: i + 1
      });
    }
    return out;
  }

  function harbourProgress() {
    var rows = harbourRows();
    var done = 0;
    var i;
    for (i = 0; i < rows.length; i++) {
      if (rows[i].lit) {
        done += 1;
      }
    }
    return {
      done: done,
      need: rows.length,
      complete: rows.length >= 2 && done >= rows.length
    };
  }

  function harbourClose() {
    var panel = document.getElementById('scroll-meter-harbour-panel');
    if (panel) {
      panel.hidden = true;
    }
    var btn = document.getElementById('scroll-meter-harbour');
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.focus();
    }
  }

  function harbourOpen() {
    lanternClose();
    ferryClose();
    var panel = ensureHarbourPanel();
    if (!panel) {
      return;
    }
    panel.hidden = false;
    var btn = document.getElementById('scroll-meter-harbour');
    if (btn) {
      btn.setAttribute('aria-expanded', 'true');
    }
    paintHarbourChart();
    var close = document.getElementById('scroll-meter-harbour-close');
    if (close) {
      close.focus();
    }
  }

  function resetHarbourVoyage() {
    try {
      if (window.localStorage) {
        window.localStorage.removeItem(rideStampKey());
      }
    } catch (err) {
      // Private-mode failures must not break the page.
    }
    paintRide();
    paintHarbourChart();
    paintTicketHarbour();
    paintFerry();
  }

  function highlightHarbourDock(id) {
    var key = String(id);
    var note = document.getElementById('scroll-meter-harbour-note');
    var links = document.querySelectorAll('#scroll-meter-harbour-list [data-sm-harbour-dock]');
    var i;
    var pick = null;
    for (i = 0; i < links.length; i++) {
      if (links[i].getAttribute('data-sm-harbour-dock') === key) {
        links[i].setAttribute('aria-current', 'true');
        pick = links[i];
      } else {
        links[i].removeAttribute('aria-current');
      }
    }
    var docks = document.querySelectorAll('#scroll-meter-harbour-svg [data-sm-harbour-dock]');
    for (i = 0; i < docks.length; i++) {
      if (docks[i].getAttribute('data-sm-harbour-dock') === key) {
        docks[i].classList.add('is-on');
      } else {
        docks[i].classList.remove('is-on');
      }
    }
    if (note && pick) {
      var label = pick.querySelector('.scroll-meter-harbour-dock-title');
      note.textContent = label ? label.textContent : '';
    }
  }

  function harbourSvgNode(rows, rideName, complete) {
    var strings = cfg.strings || {};
    var svg = svgNode('svg', {
      xmlns: 'http://www.w3.org/2000/svg',
      id: 'scroll-meter-harbour-svg',
      viewBox: '0 0 960 420',
      width: '100%',
      role: 'img'
    });
    var defs = svgNode('defs');
    var sky = svgNode('linearGradient', { id: 'smHarbourDlSky', x1: '0', y1: '0', x2: '0', y2: '1' });
    sky.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#10182a' }));
    sky.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#15284a' }));
    var water = svgNode('linearGradient', { id: 'smHarbourDlWater', x1: '0', y1: '0', x2: '0', y2: '1' });
    water.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#12344c' }));
    water.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#0b1c2e' }));
    defs.appendChild(sky);
    defs.appendChild(water);
    svg.appendChild(defs);
    svg.appendChild(svgNode('rect', { width: '960', height: '420', rx: '28', fill: 'url(#smHarbourDlSky)' }));
    svg.appendChild(svgNode('circle', { cx: '88', cy: '78', r: '34', fill: '#e8fbff', 'fill-opacity': '0.16' }));
    svg.appendChild(svgNode('circle', { cx: '76', cy: '70', r: '26', fill: '#10182a' }));
    var dust = [
      [86, 72], [160, 118], [240, 54], [318, 96], [410, 44],
      [520, 78], [610, 36], [700, 88], [880, 48], [930, 110]
    ];
    dust.forEach(function (speck) {
      svg.appendChild(svgNode('circle', {
        cx: String(speck[0]),
        cy: String(speck[1]),
        r: '1.5',
        fill: '#e8fbff',
        'fill-opacity': '0.38'
      }));
    });
    svg.appendChild(svgNode('path', {
      d: 'M0 292 C 160 276, 320 310, 480 288 S 800 270, 960 300 L 960 420 L 0 420 Z',
      fill: 'url(#smHarbourDlWater)'
    }));
    svg.appendChild(svgNode('path', {
      d: 'M0 268 C 200 250, 420 278, 640 256 S 860 248, 960 262 L 960 292 L 0 292 Z',
      fill: '#152238'
    }));
    svg.appendChild(svgNode('path', {
      d: 'M0 304 C 180 322, 360 290, 540 312 S 820 296, 960 320',
      fill: 'none',
      stroke: '#2ee6c8',
      'stroke-width': '2',
      'stroke-opacity': '0.22'
    }));
    svg.appendChild(svgNode('text', {
      x: '72',
      y: '44',
      fill: '#ffd27a',
      'font-size': '12',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '3'
    }, strings.harbour || 'Night harbour'));
    svg.appendChild(svgNode('text', {
      x: '232',
      y: '46',
      fill: '#e8fbff',
      'font-size': '22',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, rideName || (strings.brand || 'Scroll Meter')));
    var seats = harbourDockPoints(rows.length);
    rows.forEach(function (row, i) {
      if (!seats[i]) {
        return;
      }
      var x = seats[i][0];
      var isLight = !!seats[i][1] || !!row.harbour;
      var lamp = row.lit ? '#ffd27a' : '#7f93ad';
      var glow = row.lit ? '0.55' : '0.12';
      var g = svgNode('g', { 'data-sm-harbour-dock': String(row.id), 'pointer-events': 'all' });
      if (row.lit) {
        g.setAttribute('data-sm-on', '1');
      }
      if (isLight) {
        g.appendChild(svgNode('polygon', {
          points: '828,118 960,168 960,268',
          fill: '#ffd27a',
          'fill-opacity': complete ? '0.28' : (row.lit ? '0.14' : '0.05')
        }));
        g.appendChild(svgNode('ellipse', { cx: '828', cy: '278', rx: '58', ry: '20', fill: '#1a2744' }));
        g.appendChild(svgNode('rect', {
          x: '812',
          y: '132',
          width: '32',
          height: '138',
          rx: '4',
          fill: '#152238',
          stroke: '#ffb020',
          'stroke-width': '3'
        }));
        g.appendChild(svgNode('rect', {
          x: '806',
          y: '118',
          width: '44',
          height: '22',
          rx: '4',
          fill: '#10182a',
          stroke: '#ffd27a',
          'stroke-width': '2'
        }));
        g.appendChild(svgNode('circle', {
          class: 'sm-harbour-lamp',
          cx: '828',
          cy: '128',
          r: '11',
          fill: lamp,
          'fill-opacity': glow
        }));
        g.appendChild(svgNode('circle', { cx: '828', cy: '128', r: '6', fill: lamp }));
        g.appendChild(svgNode('text', {
          x: '828',
          y: '248',
          fill: '#ffd27a',
          'font-size': '12',
          'font-family': 'system-ui,sans-serif',
          'font-weight': '800',
          'text-anchor': 'middle'
        }, String(row.station || i + 1)));
      } else {
        g.appendChild(svgNode('line', {
          x1: String(x),
          y1: '268',
          x2: String(x),
          y2: '318',
          stroke: '#2ee6c8',
          'stroke-width': '4',
          'stroke-linecap': 'round',
          'stroke-opacity': '0.45'
        }));
        g.appendChild(svgNode('rect', {
          x: String(x - 18),
          y: '258',
          width: '36',
          height: '12',
          rx: '3',
          fill: '#1a2744',
          stroke: '#2ee6c8',
          'stroke-width': '2'
        }));
        g.appendChild(svgNode('rect', {
          x: String(x - 3),
          y: '228',
          width: '6',
          height: '32',
          fill: '#c9d7ea'
        }));
        g.appendChild(svgNode('circle', {
          class: 'sm-harbour-lamp',
          cx: String(x),
          cy: '224',
          r: '9',
          fill: lamp,
          'fill-opacity': glow
        }));
        g.appendChild(svgNode('circle', { cx: String(x), cy: '224', r: '5', fill: lamp }));
        g.appendChild(svgNode('text', {
          x: String(x),
          y: '254',
          fill: '#e8fbff',
          'font-size': '11',
          'font-family': 'system-ui,sans-serif',
          'font-weight': '800',
          'text-anchor': 'middle'
        }, String(row.station || i + 1)));
      }
      g.appendChild(svgNode('text', {
        x: String(x),
        y: '348',
        fill: '#e8fbff',
        'font-size': '13',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, clipLanternTitle(row.title).slice(0, 16)));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: '368',
        fill: '#2ee6c8',
        'font-size': '12',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, row.lit ? formatMeters(row.px) : ''));
      g.addEventListener('click', function () {
        highlightHarbourDock(row.id);
      });
      svg.appendChild(g);
    });
    return svg;
  }

  function downloadHarbour(kind) {
    var ride = ridePayload();
    var rows = harbourRows();
    var svg = harbourSvgNode(rows, ride.name, harbourProgress().complete);
    svg.setAttribute('width', '960');
    svg.setAttribute('height', '420');
    var xml = new XMLSerializer().serializeToString(svg);
    if ('png' !== kind) {
      downloadBlob(new Blob([xml], { type: 'image/svg+xml;charset=utf-8' }), 'scroll-meter-harbour.svg');
      return;
    }
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = 960;
      canvas.height = 420;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#10182a';
      ctx.fillRect(0, 0, 960, 420);
      ctx.drawImage(img, 0, 0, 960, 420);
      canvas.toBlob(function (blob) {
        if (blob) {
          downloadBlob(blob, 'scroll-meter-harbour.png');
        }
      });
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
  }

  function paintHarbourChart() {
    var frame = document.getElementById('scroll-meter-harbour-frame');
    var list = document.getElementById('scroll-meter-harbour-list');
    var empty = document.getElementById('scroll-meter-harbour-empty');
    var story = document.getElementById('scroll-meter-harbour-story');
    var title = document.getElementById('scroll-meter-harbour-title');
    var done = document.getElementById('scroll-meter-harbour-done');
    var note = document.getElementById('scroll-meter-harbour-note');
    if (!frame || !list) {
      return;
    }
    var ride = ridePayload();
    var rows = harbourRows();
    var prog = harbourProgress();
    var strings = cfg.strings || {};
    if (title) {
      title.textContent = ride.name || (strings.harbour || 'Night harbour');
    }
    if (story) {
      story.textContent = rows.length
        ? fillTwo(strings.harbourStory || '%s of %s docks lit', String(prog.done), String(prog.need))
        : '';
      story.hidden = rows.length < 1;
    }
    if (done) {
      done.textContent = strings.harbourDone || 'You made harbour.';
      done.hidden = !prog.complete;
    }
    if (empty) {
      empty.textContent = strings.harbourEmpty || 'Stamp every station of the night ride to make harbour in this browser.';
      empty.hidden = prog.done > 0;
    }
    if (note) {
      note.textContent = '';
    }
    list.textContent = '';
    rows.forEach(function (row) {
      var item = document.createElement('li');
      var link = document.createElement(row.url ? 'a' : 'button');
      if (!row.url) {
        link.type = 'button';
      } else {
        link.setAttribute('href', row.url);
        link.setAttribute('rel', 'noopener');
      }
      link.setAttribute('data-sm-harbour-dock', String(row.id));
      if (row.lit) {
        link.setAttribute('data-sm-on', '1');
      }
      var nameEl = document.createElement('span');
      nameEl.className = 'scroll-meter-harbour-dock-title';
      nameEl.textContent = row.harbour
        ? ((strings.harbourLast || 'Harbour') + ' · ' + row.title)
        : row.title;
      var distEl = document.createElement('span');
      distEl.className = 'scroll-meter-harbour-dock-dist';
      distEl.textContent = row.lit ? formatMeters(row.px) : '';
      link.appendChild(nameEl);
      link.appendChild(distEl);
      link.addEventListener('click', function (ev) {
        if (row.url && row.id === (parseInt(cfg.postId, 10) || 0)) {
          ev.preventDefault();
        }
        highlightHarbourDock(row.id);
      });
      item.appendChild(link);
      list.appendChild(item);
    });
    var old = document.getElementById('scroll-meter-harbour-svg');
    if (old && old.parentNode) {
      old.parentNode.removeChild(old);
    }
    frame.appendChild(harbourSvgNode(rows, ride.name, prog.complete));
  }

  function ensureHarbourPanel() {
    var el = document.getElementById('scroll-meter-harbour-panel');
    if (el) {
      return el;
    }
    if (!harbourWanted()) {
      return null;
    }
    var strings = cfg.strings || {};
    el = document.createElement('aside');
    el.id = 'scroll-meter-harbour-panel';
    el.className = 'scroll-meter-lantern-panel scroll-meter-harbour-panel';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-labelledby', 'scroll-meter-harbour-title');
    el.hidden = true;
    el.addEventListener('click', function (ev) {
      if (ev.target === el) {
        harbourClose();
      }
    });

    var card = document.createElement('div');
    card.className = 'scroll-meter-lantern-card';

    var kicker = document.createElement('p');
    kicker.className = 'scroll-meter-lantern-kicker';
    kicker.textContent = strings.harbour || 'Night harbour';

    var name = document.createElement('p');
    name.id = 'scroll-meter-harbour-title';
    name.className = 'scroll-meter-lantern-title';

    var story = document.createElement('p');
    story.id = 'scroll-meter-harbour-story';
    story.className = 'scroll-meter-lantern-total';
    story.setAttribute('role', 'status');

    var done = document.createElement('p');
    done.id = 'scroll-meter-harbour-done';
    done.className = 'scroll-meter-harbour-done';
    done.setAttribute('role', 'status');
    done.hidden = true;

    var frame = document.createElement('div');
    frame.id = 'scroll-meter-harbour-frame';
    frame.className = 'scroll-meter-lantern-frame';

    var note = document.createElement('p');
    note.id = 'scroll-meter-harbour-note';
    note.className = 'scroll-meter-lantern-note';
    note.setAttribute('role', 'status');

    var empty = document.createElement('p');
    empty.id = 'scroll-meter-harbour-empty';
    empty.className = 'scroll-meter-lantern-empty';

    var list = document.createElement('ol');
    list.id = 'scroll-meter-harbour-list';
    list.className = 'scroll-meter-lantern-list';

    var actions = document.createElement('div');
    actions.className = 'scroll-meter-lantern-actions';
    var svgBtn = document.createElement('button');
    svgBtn.type = 'button';
    svgBtn.id = 'scroll-meter-harbour-svg-dl';
    svgBtn.textContent = strings.ticketSvg || 'Download SVG';
    var pngBtn = document.createElement('button');
    pngBtn.type = 'button';
    pngBtn.id = 'scroll-meter-harbour-png';
    pngBtn.textContent = strings.ticketPng || 'Download PNG';
    var clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.id = 'scroll-meter-harbour-clear';
    clearBtn.textContent = strings.harbourClear || 'Reset this voyage';
    var close = document.createElement('button');
    close.type = 'button';
    close.id = 'scroll-meter-harbour-close';
    close.textContent = strings.doneClose || 'Close';
    svgBtn.addEventListener('click', function () {
      downloadHarbour('svg');
    });
    pngBtn.addEventListener('click', function () {
      downloadHarbour('png');
    });
    clearBtn.addEventListener('click', function () {
      resetHarbourVoyage();
    });
    close.addEventListener('click', function () {
      harbourClose();
    });
    actions.appendChild(svgBtn);
    actions.appendChild(pngBtn);
    actions.appendChild(clearBtn);
    actions.appendChild(close);
    card.appendChild(kicker);
    card.appendChild(name);
    card.appendChild(story);
    card.appendChild(done);
    card.appendChild(frame);
    card.appendChild(note);
    card.appendChild(empty);
    card.appendChild(list);
    card.appendChild(actions);
    el.appendChild(card);
    document.body.appendChild(el);
    if (!document.body.getAttribute('data-sm-harbour-esc')) {
      document.body.setAttribute('data-sm-harbour-esc', '1');
      document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') {
          return;
        }
        var ferry = document.getElementById('scroll-meter-ferry-panel');
        if (ferry && !ferry.hidden) {
          ev.preventDefault();
          ferryClose();
          return;
        }
        var harbour = document.getElementById('scroll-meter-harbour-panel');
        if (harbour && !harbour.hidden) {
          ev.preventDefault();
          harbourClose();
        }
      });
    }
    return el;
  }

  function pruneDock() {
    var dock = document.getElementById('scroll-meter-dock');
    if (dock && dock.parentNode && dock.childElementCount === 0) {
      dock.parentNode.removeChild(dock);
    }
  }

  function extrasHome() {
    var ride = document.getElementById('scroll-meter-ride');
    if (ride) {
      pruneDock();
      return ride;
    }
    var extra = atlasExtras();
    if (extra) {
      pruneDock();
      return extra;
    }
    var dock = document.getElementById('scroll-meter-dock');
    if (!dock) {
      dock = document.createElement('div');
      dock.id = 'scroll-meter-dock';
      dock.className = 'scroll-meter-dock';
      dock.setAttribute('role', 'toolbar');
      dock.setAttribute('aria-label', (cfg.strings && cfg.strings.dock) || 'Reading extras');
      document.body.appendChild(dock);
    }
    return dock;
  }

  function ensureHarbourButton() {
    if (!harbourWanted()) {
      var leftover = document.getElementById('scroll-meter-harbour');
      if (leftover && leftover.parentNode) {
        leftover.parentNode.removeChild(leftover);
      }
      pruneDock();
      return null;
    }
    var btn = document.getElementById('scroll-meter-harbour');
    var home = extrasHome();
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-harbour';
      btn.className = 'scroll-meter-harbour';
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-controls', 'scroll-meter-harbour-panel');
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-label', (cfg.strings && cfg.strings.harbour) || 'Night harbour');
      var glyph = document.createElement('span');
      glyph.className = 'scroll-meter-harbour-glyph';
      glyph.setAttribute('aria-hidden', 'true');
      var count = document.createElement('span');
      count.id = 'scroll-meter-harbour-count';
      count.className = 'scroll-meter-harbour-count';
      btn.appendChild(glyph);
      btn.appendChild(count);
      btn.addEventListener('click', function () {
        var panel = document.getElementById('scroll-meter-harbour-panel');
        if (panel && !panel.hidden) {
          harbourClose();
        } else {
          harbourOpen();
        }
      });
    }
    if (home && btn.parentNode !== home) {
      home.appendChild(btn);
    }
    return btn;
  }

  function paintHarbour() {
    if (!harbourWanted()) {
      var leftover = document.getElementById('scroll-meter-harbour');
      if (leftover && leftover.parentNode) {
        leftover.parentNode.removeChild(leftover);
      }
      return;
    }
    ensureHarbourPanel();
    var btn = ensureHarbourButton();
    if (!btn) {
      return;
    }
    var prog = harbourProgress();
    btn.setAttribute('data-sm-harbour-done', String(prog.done));
    btn.setAttribute('data-sm-harbour-need', String(prog.need));
    btn.setAttribute('data-sm-harbour-complete', prog.complete ? '1' : '0');
    var count = document.getElementById('scroll-meter-harbour-count');
    if (count) {
      count.textContent = String(prog.done) + '/' + String(prog.need);
    }
    var panel = document.getElementById('scroll-meter-harbour-panel');
    if (panel && !panel.hidden) {
      paintHarbourChart();
    }
    paintTicketHarbour();
  }

  function paintTicketHarbour() {
    var el = document.getElementById('scroll-meter-ticket-harbour');
    var prog = harbourProgress();
    if (el) {
      if (prog.complete) {
        el.hidden = false;
        el.textContent = (cfg.strings && cfg.strings.harbourDone) || 'You made harbour.';
      } else {
        el.hidden = true;
        el.textContent = '';
      }
    }
    var actions = document.querySelector('#scroll-meter-ticket .scroll-meter-ticket-actions');
    if (!actions) {
      return;
    }
    var btn = document.getElementById('scroll-meter-ticket-harbour-open');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-ticket-harbour-open';
      btn.textContent = (cfg.strings && cfg.strings.harbourOpen) || 'Open the harbour';
      btn.addEventListener('click', function () {
        harbourOpen();
      });
      var close = document.getElementById('scroll-meter-done-dismiss');
      if (close && close.parentNode === actions) {
        actions.insertBefore(btn, close);
      } else {
        actions.appendChild(btn);
      }
    }
    btn.hidden = !prog.complete;
  }

  function ferryWanted() {
    var ride = ridePayload();
    return !!(ride.name && ride.stops.length >= 2 && ride.here >= 0);
  }

  function ferryBerthPoints(n) {
    var out = [];
    var i;
    var left = 120;
    var right = 840;
    var t;
    for (i = 0; i < n; i++) {
      t = 1 === n ? 0.5 : (i / (n - 1));
      out.push(left + Math.round((right - left) * t));
    }
    return out;
  }

  function stopMinutes(stop) {
    var n = parseInt(stop && stop.minutes, 10);
    return n > 0 ? n : 0;
  }

  function ferryRows() {
    var ride = ridePayload();
    var stamps = readStamps();
    var logs = readLantern();
    var byId = {};
    var i;
    for (i = 0; i < logs.length; i++) {
      byId[String(logs[i].id)] = logs[i];
    }
    var out = [];
    if (!ride.name || ride.stops.length < 2) {
      return out;
    }
    for (i = 0; i < ride.stops.length; i++) {
      var stop = ride.stops[i];
      var id = parseInt(stop.id, 10) || 0;
      if (id < 1) {
        continue;
      }
      var hit = byId[String(id)];
      out.push({
        id: id,
        title: clipLanternTitle(stop.title || (hit ? hit.title : '')),
        px: hit ? hit.px : 0,
        lit: !!stamps[String(id)],
        url: stop.url || (hit ? hit.url : ''),
        minutes: stopMinutes(stop),
        station: i + 1
      });
    }
    return out;
  }

  function ferryProgress() {
    var rows = ferryRows();
    var total = 0;
    var left = 0;
    var next = null;
    var done = 0;
    var i;
    for (i = 0; i < rows.length; i++) {
      total += rows[i].minutes;
      if (rows[i].lit) {
        done += 1;
      } else {
        left += rows[i].minutes;
        if (!next) {
          next = rows[i];
        }
      }
    }
    return {
      done: done,
      need: rows.length,
      total: total,
      left: left,
      next: next,
      complete: rows.length >= 2 && done >= rows.length
    };
  }

  function ferryClose() {
    var panel = document.getElementById('scroll-meter-ferry-panel');
    if (panel) {
      panel.hidden = true;
    }
    var btn = document.getElementById('scroll-meter-ferry');
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.focus();
    }
  }

  function ferryOpen() {
    lanternClose();
    harbourClose();
    var panel = ensureFerryPanel();
    if (!panel) {
      return;
    }
    panel.hidden = false;
    var btn = document.getElementById('scroll-meter-ferry');
    if (btn) {
      btn.setAttribute('aria-expanded', 'true');
    }
    paintFerryChart();
    var close = document.getElementById('scroll-meter-ferry-close');
    if (close) {
      close.focus();
    }
  }

  function highlightFerryStop(id) {
    var key = String(id);
    var note = document.getElementById('scroll-meter-ferry-note');
    var links = document.querySelectorAll('#scroll-meter-ferry-list [data-sm-ferry-stop]');
    var i;
    var pick = null;
    for (i = 0; i < links.length; i++) {
      var on = (links[i].getAttribute('data-sm-ferry-stop') || '') === key;
      links[i].classList.toggle('is-on', on);
      if (on) {
        pick = links[i];
      }
    }
    var berths = document.querySelectorAll('#scroll-meter-ferry-svg [data-sm-ferry-stop]');
    for (i = 0; i < berths.length; i++) {
      berths[i].classList.toggle('is-on', (berths[i].getAttribute('data-sm-ferry-stop') || '') === key);
    }
    if (note) {
      if (pick) {
        var label = pick.querySelector('.scroll-meter-ferry-stop-title');
        var dist = pick.querySelector('.scroll-meter-ferry-stop-dist');
        var bits = [];
        if (label && label.textContent) {
          bits.push(label.textContent);
        }
        if (dist && dist.textContent) {
          bits.push(dist.textContent);
        }
        note.textContent = bits.join(' · ');
      } else {
        note.textContent = '';
      }
    }
  }

  function ferrySvgNode(rows, rideName, prog) {
    var strings = cfg.strings || {};
    var svg = svgNode('svg', {
      xmlns: 'http://www.w3.org/2000/svg',
      id: 'scroll-meter-ferry-svg',
      viewBox: '0 0 960 420',
      width: '100%',
      role: 'img'
    });
    var defs = svgNode('defs');
    var sky = svgNode('linearGradient', { id: 'smFerryDlSky', x1: '0', y1: '0', x2: '0', y2: '1' });
    sky.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#0e1a2e' }));
    sky.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#12344c' }));
    var water = svgNode('linearGradient', { id: 'smFerryDlWater', x1: '0', y1: '0', x2: '0', y2: '1' });
    water.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#0f3a4c' }));
    water.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#0b1c2e' }));
    defs.appendChild(sky);
    defs.appendChild(water);
    svg.appendChild(defs);
    svg.appendChild(svgNode('rect', { width: '960', height: '420', rx: '28', fill: 'url(#smFerryDlSky)' }));
    svg.appendChild(svgNode('circle', { cx: '872', cy: '64', r: '36', fill: '#e8fbff', 'fill-opacity': '0.14' }));
    svg.appendChild(svgNode('circle', { cx: '860', cy: '56', r: '28', fill: '#0e1a2e' }));
    var dust = [
      [70, 58], [150, 96], [230, 40], [340, 78], [470, 36],
      [590, 88], [720, 44], [850, 70], [910, 28]
    ];
    dust.forEach(function (speck) {
      svg.appendChild(svgNode('circle', {
        cx: String(speck[0]),
        cy: String(speck[1]),
        r: '1.5',
        fill: '#e8fbff',
        'fill-opacity': '0.4'
      }));
    });
    svg.appendChild(svgNode('path', {
      d: 'M0 300 C 180 278, 360 318, 540 292 S 820 270, 960 304 L 960 420 L 0 420 Z',
      fill: 'url(#smFerryDlWater)'
    }));
    svg.appendChild(svgNode('path', {
      d: 'M0 312 C 200 334, 400 300, 600 322 S 840 308, 960 330',
      fill: 'none',
      stroke: '#2ee6c8',
      'stroke-width': '2',
      'stroke-opacity': '0.22'
    }));
    svg.appendChild(svgNode('text', {
      x: '72',
      y: '44',
      fill: '#ffd27a',
      'font-size': '12',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '3'
    }, strings.ferry || 'Night ferry'));
    svg.appendChild(svgNode('text', {
      x: '220',
      y: '46',
      fill: '#e8fbff',
      'font-size': '22',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, rideName || (strings.brand || 'Scroll Meter')));
    var leftTpl = strings.ferryLeft || '%s min left';
    svg.appendChild(svgNode('text', {
      x: '72',
      y: '72',
      fill: '#2ee6c8',
      'font-size': '14',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, prog.complete ? (strings.ferryDone || 'Last crossing.') : leftTpl.replace('%s', String(prog.left))));
    var ratio = prog.need > 0 ? (prog.done / prog.need) : 0;
    var boatX = 160 + Math.round(ratio * 640);
    svg.appendChild(svgNode('ellipse', {
      cx: String(boatX),
      cy: '318',
      rx: '92',
      ry: '16',
      fill: '#2ee6c8',
      'fill-opacity': '0.12'
    }));
    svg.appendChild(svgNode('path', {
      d: 'M' + String(boatX - 74) + ' 292 L ' + String(boatX + 86) + ' 292 L ' + String(boatX + 54) + ' 328 L ' + String(boatX - 50) + ' 328 Z',
      fill: '#15284a',
      stroke: '#2ee6c8',
      'stroke-width': '3'
    }));
    svg.appendChild(svgNode('rect', {
      x: String(boatX - 18),
      y: '262',
      width: '42',
      height: '30',
      rx: '5',
      fill: '#10182a',
      stroke: '#ffd27a',
      'stroke-width': '2'
    }));
    svg.appendChild(svgNode('polygon', {
      points: String(boatX) + ',232 ' + String(boatX + 16) + ',262 ' + String(boatX - 16) + ',262',
      fill: '#ffd27a'
    }));
    var seats = ferryBerthPoints(rows.length);
    var minTpl = strings.ferryMin || '%s min';
    rows.forEach(function (row, i) {
      if (typeof seats[i] === 'undefined') {
        return;
      }
      var x = seats[i];
      var lamp = row.lit ? '#2ee6c8' : '#7f93ad';
      var glow = row.lit ? '0.6' : '0.14';
      var bar = row.lit ? 114 : 40;
      var g = svgNode('g', { 'data-sm-ferry-stop': String(row.id), 'pointer-events': 'all' });
      if (row.lit) {
        g.setAttribute('data-sm-on', '1');
      }
      if (prog.next && prog.next.id === row.id) {
        g.setAttribute('aria-current', 'true');
      }
      g.appendChild(svgNode('line', {
        x1: String(x),
        y1: String(248 - bar),
        x2: String(x),
        y2: '248',
        stroke: '#2ee6c8',
        'stroke-width': '4',
        'stroke-linecap': 'round',
        'stroke-opacity': '0.55'
      }));
      g.appendChild(svgNode('rect', {
        x: String(x - 22),
        y: '236',
        width: '44',
        height: '14',
        rx: '4',
        fill: '#1a2744',
        stroke: '#2ee6c8',
        'stroke-width': '2'
      }));
      g.appendChild(svgNode('circle', {
        class: 'sm-ferry-lamp',
        cx: String(x),
        cy: String(248 - bar),
        r: '16',
        fill: lamp,
        'fill-opacity': glow
      }));
      g.appendChild(svgNode('circle', {
        cx: String(x),
        cy: String(248 - bar),
        r: '11',
        fill: '#10182a',
        stroke: lamp,
        'stroke-width': '2'
      }));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: String(248 - bar + 4),
        fill: '#e8fbff',
        'font-size': '11',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '800',
        'text-anchor': 'middle'
      }, String(row.station || i + 1)));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: '348',
        fill: '#e8fbff',
        'font-size': '13',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, clipLanternTitle(row.title).slice(0, 16)));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: '368',
        fill: '#2ee6c8',
        'font-size': '12',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, minTpl.replace('%s', String(row.minutes))));
      g.addEventListener('click', function () {
        highlightFerryStop(row.id);
      });
      svg.appendChild(g);
    });
    return svg;
  }

  function downloadFerry(kind) {
    var ride = ridePayload();
    var rows = ferryRows();
    var svg = ferrySvgNode(rows, ride.name, ferryProgress());
    svg.setAttribute('width', '960');
    svg.setAttribute('height', '420');
    var xml = new XMLSerializer().serializeToString(svg);
    if ('png' !== kind) {
      downloadBlob(new Blob([xml], { type: 'image/svg+xml;charset=utf-8' }), 'scroll-meter-ferry.svg');
      return;
    }
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = 960;
      canvas.height = 420;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#0e1a2e';
      ctx.fillRect(0, 0, 960, 420);
      ctx.drawImage(img, 0, 0, 960, 420);
      canvas.toBlob(function (blob) {
        if (blob) {
          downloadBlob(blob, 'scroll-meter-ferry.png');
        }
      });
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
  }

  function paintFerryChart() {
    var frame = document.getElementById('scroll-meter-ferry-frame');
    var list = document.getElementById('scroll-meter-ferry-list');
    var empty = document.getElementById('scroll-meter-ferry-empty');
    var story = document.getElementById('scroll-meter-ferry-story');
    var title = document.getElementById('scroll-meter-ferry-title');
    var done = document.getElementById('scroll-meter-ferry-done');
    var note = document.getElementById('scroll-meter-ferry-note');
    var nextLink = document.getElementById('scroll-meter-ferry-next');
    var ride = ridePayload();
    var rows = ferryRows();
    var prog = ferryProgress();
    var strings = cfg.strings || {};
    if (title) {
      title.textContent = ride.name || (strings.ferry || 'Night ferry');
    }
    if (story) {
      story.textContent = fillTwo(
        strings.ferryStory || '%1$s min left of %2$s',
        String(prog.left),
        String(prog.total)
      );
    }
    if (done) {
      done.hidden = !prog.complete;
      done.textContent = prog.complete ? (strings.ferryDone || 'Last crossing. You made the timetable.') : '';
    }
    if (empty) {
      empty.hidden = rows.length > 0;
      empty.textContent = strings.ferryEmpty || '';
    }
    if (note) {
      note.textContent = '';
    }
    if (nextLink) {
      if (prog.next && prog.next.url && !prog.complete) {
        nextLink.hidden = false;
        nextLink.setAttribute('href', prog.next.url);
        var kicker = nextLink.querySelector('.scroll-meter-ferry-next-kicker');
        var nextTitle = nextLink.querySelector('.scroll-meter-ferry-next-title');
        if (kicker) {
          kicker.textContent = strings.ferryNext || 'Your crossing';
        }
        if (nextTitle) {
          nextTitle.textContent = prog.next.title || '';
        }
      } else {
        nextLink.hidden = true;
        nextLink.removeAttribute('href');
      }
    }
    if (list) {
      while (list.firstChild) {
        list.removeChild(list.firstChild);
      }
      rows.forEach(function (row) {
        var item = document.createElement('li');
        var link = document.createElement(row.url ? 'a' : 'button');
        if (row.url) {
          link.setAttribute('href', row.url);
          link.setAttribute('rel', 'noopener');
        } else {
          link.type = 'button';
        }
        link.setAttribute('data-sm-ferry-stop', String(row.id));
        if (row.lit) {
          link.setAttribute('data-sm-on', '1');
        }
        if (prog.next && prog.next.id === row.id) {
          link.setAttribute('aria-current', 'true');
        }
        var nameEl = document.createElement('span');
        nameEl.className = 'scroll-meter-ferry-stop-title';
        nameEl.textContent = row.title;
        var distEl = document.createElement('span');
        distEl.className = 'scroll-meter-ferry-stop-dist';
        distEl.textContent = (strings.ferryMin || '%s min').replace('%s', String(row.minutes));
        link.appendChild(nameEl);
        link.appendChild(distEl);
        link.addEventListener('click', function (ev) {
          if (!row.url) {
            ev.preventDefault();
          }
          highlightFerryStop(row.id);
        });
        item.appendChild(link);
        list.appendChild(item);
      });
    }
    var old = document.getElementById('scroll-meter-ferry-svg');
    if (old && old.parentNode) {
      old.parentNode.removeChild(old);
    }
    if (frame && rows.length) {
      frame.appendChild(ferrySvgNode(rows, ride.name, prog));
    }
  }

  function ensureFerryPanel() {
    var el = document.getElementById('scroll-meter-ferry-panel');
    if (el) {
      return el;
    }
    var strings = cfg.strings || {};
    el = document.createElement('div');
    el.id = 'scroll-meter-ferry-panel';
    el.className = 'scroll-meter-lantern-panel scroll-meter-ferry-panel';
    el.hidden = true;
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-labelledby', 'scroll-meter-ferry-title');

    var card = document.createElement('div');
    card.className = 'scroll-meter-lantern-card';

    var kicker = document.createElement('p');
    kicker.className = 'scroll-meter-lantern-kicker';
    kicker.textContent = strings.ferry || 'Night ferry';

    var name = document.createElement('p');
    name.id = 'scroll-meter-ferry-title';
    name.className = 'scroll-meter-lantern-title';

    var story = document.createElement('p');
    story.id = 'scroll-meter-ferry-story';
    story.className = 'scroll-meter-lantern-total';
    story.setAttribute('role', 'status');

    var done = document.createElement('p');
    done.id = 'scroll-meter-ferry-done';
    done.className = 'scroll-meter-ferry-done';
    done.hidden = true;

    var frame = document.createElement('div');
    frame.id = 'scroll-meter-ferry-frame';
    frame.className = 'scroll-meter-lantern-frame';

    var note = document.createElement('p');
    note.id = 'scroll-meter-ferry-note';
    note.className = 'scroll-meter-lantern-note';
    note.setAttribute('role', 'status');

    var empty = document.createElement('p');
    empty.id = 'scroll-meter-ferry-empty';
    empty.className = 'scroll-meter-lantern-empty';

    var list = document.createElement('ol');
    list.id = 'scroll-meter-ferry-list';
    list.className = 'scroll-meter-lantern-list';

    var nextLink = document.createElement('a');
    nextLink.id = 'scroll-meter-ferry-next';
    nextLink.className = 'scroll-meter-ferry-next';
    nextLink.setAttribute('rel', 'noopener');
    nextLink.hidden = true;
    var nextKicker = document.createElement('span');
    nextKicker.className = 'scroll-meter-ferry-next-kicker';
    var nextTitle = document.createElement('span');
    nextTitle.className = 'scroll-meter-ferry-next-title';
    nextLink.appendChild(nextKicker);
    nextLink.appendChild(nextTitle);

    var actions = document.createElement('div');
    actions.className = 'scroll-meter-lantern-actions';
    var svgBtn = document.createElement('button');
    svgBtn.type = 'button';
    svgBtn.id = 'scroll-meter-ferry-svg-dl';
    svgBtn.textContent = strings.ticketSvg || 'Download SVG';
    var pngBtn = document.createElement('button');
    pngBtn.type = 'button';
    pngBtn.id = 'scroll-meter-ferry-png';
    pngBtn.textContent = strings.ticketPng || 'Download PNG';
    var close = document.createElement('button');
    close.type = 'button';
    close.id = 'scroll-meter-ferry-close';
    close.textContent = strings.doneClose || 'Close';
    svgBtn.addEventListener('click', function () {
      downloadFerry('svg');
    });
    pngBtn.addEventListener('click', function () {
      downloadFerry('png');
    });
    close.addEventListener('click', function () {
      ferryClose();
    });
    actions.appendChild(svgBtn);
    actions.appendChild(pngBtn);
    actions.appendChild(close);
    card.appendChild(kicker);
    card.appendChild(name);
    card.appendChild(story);
    card.appendChild(done);
    card.appendChild(frame);
    card.appendChild(note);
    card.appendChild(empty);
    card.appendChild(list);
    card.appendChild(nextLink);
    card.appendChild(actions);
    el.appendChild(card);
    document.body.appendChild(el);
    if (!document.body.getAttribute('data-sm-ferry-esc')) {
      document.body.setAttribute('data-sm-ferry-esc', '1');
      document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') {
          return;
        }
        var ferry = document.getElementById('scroll-meter-ferry-panel');
        if (ferry && !ferry.hidden) {
          ev.preventDefault();
          ferryClose();
        }
      });
    }
    return el;
  }

  function ensureFerryButton() {
    if (!ferryWanted()) {
      var leftover = document.getElementById('scroll-meter-ferry');
      if (leftover && leftover.parentNode) {
        leftover.parentNode.removeChild(leftover);
      }
      pruneDock();
      return null;
    }
    var btn = document.getElementById('scroll-meter-ferry');
    var home = extrasHome();
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-ferry';
      btn.className = 'scroll-meter-ferry';
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-controls', 'scroll-meter-ferry-panel');
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-label', (cfg.strings && cfg.strings.ferry) || 'Night ferry');
      var glyph = document.createElement('span');
      glyph.className = 'scroll-meter-ferry-glyph';
      glyph.setAttribute('aria-hidden', 'true');
      var count = document.createElement('span');
      count.id = 'scroll-meter-ferry-count';
      count.className = 'scroll-meter-ferry-count';
      btn.appendChild(glyph);
      btn.appendChild(count);
      btn.addEventListener('click', function () {
        var panel = document.getElementById('scroll-meter-ferry-panel');
        if (panel && !panel.hidden) {
          ferryClose();
        } else {
          ferryOpen();
        }
      });
    }
    if (home && btn.parentNode !== home) {
      home.appendChild(btn);
    }
    return btn;
  }

  function paintFerry() {
    if (!ferryWanted()) {
      var leftover = document.getElementById('scroll-meter-ferry');
      if (leftover && leftover.parentNode) {
        leftover.parentNode.removeChild(leftover);
      }
      return;
    }
    ensureFerryPanel();
    var btn = ensureFerryButton();
    if (!btn) {
      return;
    }
    var prog = ferryProgress();
    btn.setAttribute('data-sm-ferry-left', String(prog.left));
    btn.setAttribute('data-sm-ferry-total', String(prog.total));
    btn.setAttribute('data-sm-ferry-done', prog.complete ? '1' : '0');
    if (prog.next) {
      btn.setAttribute('data-sm-ferry-next', String(prog.next.id));
    } else {
      btn.removeAttribute('data-sm-ferry-next');
    }
    var count = document.getElementById('scroll-meter-ferry-count');
    if (count) {
      count.textContent = String(prog.left) + 'm';
    }
    var panel = document.getElementById('scroll-meter-ferry-panel');
    if (panel && !panel.hidden) {
      paintFerryChart();
    }
    paintTicketFerry();
  }

  function paintTicketFerry() {
    var el = document.getElementById('scroll-meter-ticket-ferry');
    var prog = ferryProgress();
    var strings = cfg.strings || {};
    if (el) {
      if (ferryWanted()) {
        el.hidden = false;
        el.textContent = prog.complete
          ? (strings.ferryDone || 'Last crossing. You made the timetable.')
          : (strings.ferryLeft || '%s min left').replace('%s', String(prog.left));
      } else {
        el.hidden = true;
        el.textContent = '';
      }
    }
    var actions = document.querySelector('#scroll-meter-ticket .scroll-meter-ticket-actions');
    if (!actions) {
      return;
    }
    var btn = document.getElementById('scroll-meter-ticket-ferry-open');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-ticket-ferry-open';
      btn.textContent = strings.ferryOpen || 'Open the ferry timetable';
      btn.addEventListener('click', function () {
        ferryOpen();
      });
      var close = document.getElementById('scroll-meter-done-dismiss');
      if (close && close.parentNode === actions) {
        actions.insertBefore(btn, close);
      } else {
        actions.appendChild(btn);
      }
    }
    btn.hidden = !ferryWanted();
  }

  function lanternWanted() {
    var ride = ridePayload();
    if (ride.name && ride.stops.length >= 2 && ride.here >= 0) {
      return true;
    }
    return !!cfg.progress;
  }

  function lanternStoreKey() {
    return 'scroll-meter-lantern';
  }

  function lanternCap() {
    var n = parseInt(cfg.lanternMax, 10);
    return n > 0 ? n : 24;
  }

  function clipLanternTitle(text) {
    text = String(text || '').replace(/\s+/g, ' ').trim();
    if (text.length > 80) {
      return text.slice(0, 79) + '…';
    }
    return text;
  }

  function readLantern() {
    if (!window.localStorage) {
      return [];
    }
    try {
      var raw = window.localStorage.getItem(lanternStoreKey());
      var parsed = raw ? JSON.parse(raw) : [];
      if (!Array.isArray(parsed)) {
        return [];
      }
      var out = [];
      var i;
      for (i = 0; i < parsed.length; i++) {
        var row = parsed[i];
        if (!row || typeof row !== 'object') {
          continue;
        }
        var id = parseInt(row.id, 10) || 0;
        if (id < 1) {
          continue;
        }
        out.push({
          id: id,
          title: clipLanternTitle(row.title),
          px: Math.max(0, parseInt(row.px, 10) || 0),
          at: parseInt(row.at, 10) || 0,
          ride: clipLanternTitle(row.ride),
          station: parseInt(row.station, 10) || 0,
          url: typeof row.url === 'string' ? row.url : ''
        });
      }
      return out;
    } catch (err) {
      return [];
    }
  }

  function writeLantern(rows) {
    if (!window.localStorage) {
      return;
    }
    var cap = lanternCap();
    if (rows.length > cap) {
      rows = rows.slice(rows.length - cap);
    }
    try {
      window.localStorage.setItem(lanternStoreKey(), JSON.stringify(rows));
    } catch (err) {
      // Quota or private-mode failures must not break the page.
    }
  }

  function stampLantern() {
    if (lanternHeld || lanternStamped) {
      return;
    }
    var id = parseInt(cfg.postId, 10) || 0;
    if (id < 1) {
      return;
    }
    var ride = ridePayload();
    var onRide = !!(ride.name && ride.here >= 0);
    if (!cfg.progress && !onRide) {
      return;
    }
    var rows = readLantern();
    var next = [];
    var i;
    for (i = 0; i < rows.length; i++) {
      if (rows[i].id !== id) {
        next.push(rows[i]);
      }
    }
    var href = '';
    try {
      href = String(window.location.href || '').split('#')[0];
    } catch (err) {
      href = '';
    }
    next.push({
      id: id,
      title: clipLanternTitle(cfg.postTitle),
      px: Math.floor(session),
      at: Date.now(),
      ride: onRide ? clipLanternTitle(ride.name) : '',
      station: onRide ? ride.here + 1 : 0,
      url: href
    });
    writeLantern(next);
    lanternStamped = true;
  }

  function lanternStarSeats() {
    return [
      [168, 268],
      [268, 148],
      [388, 210],
      [508, 118],
      [628, 198],
      [748, 142],
      [838, 248],
      [438, 312]
    ];
  }

  function lanternRowsForSky() {
    var logs = readLantern();
    var byId = {};
    var i;
    for (i = 0; i < logs.length; i++) {
      byId[String(logs[i].id)] = logs[i];
    }
    var ride = ridePayload();
    var out = [];
    var seen = {};
    if (ride.name && ride.stops.length >= 2) {
      for (i = 0; i < ride.stops.length && out.length < 8; i++) {
        var stop = ride.stops[i];
        var sid = parseInt(stop.id, 10) || 0;
        if (sid < 1) {
          continue;
        }
        var hit = byId[String(sid)];
        out.push({
          id: sid,
          title: clipLanternTitle(stop.title || (hit ? hit.title : '')),
          px: hit ? hit.px : 0,
          lit: !!hit,
          url: stop.url || (hit ? hit.url : ''),
          station: i + 1,
          ride: ride.name
        });
        seen[String(sid)] = true;
      }
    }
    for (i = 0; i < logs.length && out.length < 8; i++) {
      if (seen[String(logs[i].id)]) {
        continue;
      }
      out.push({
        id: logs[i].id,
        title: logs[i].title,
        px: logs[i].px,
        lit: true,
        url: logs[i].url,
        station: logs[i].station,
        ride: logs[i].ride
      });
      seen[String(logs[i].id)] = true;
    }
    return out;
  }

  function lanternTotalPx(rows) {
    var sum = 0;
    var i;
    for (i = 0; i < rows.length; i++) {
      if (rows[i].lit) {
        sum += rows[i].px;
      }
    }
    return sum;
  }

  function lanternClose() {
    var panel = document.getElementById('scroll-meter-lantern-panel');
    if (panel) {
      panel.hidden = true;
    }
    var btn = document.getElementById('scroll-meter-lantern');
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.focus();
    }
  }

  function lanternOpen() {
    harbourClose();
    ferryClose();
    var panel = ensureLanternPanel();
    if (!panel) {
      return;
    }
    panel.hidden = false;
    var btn = document.getElementById('scroll-meter-lantern');
    if (btn) {
      btn.setAttribute('aria-expanded', 'true');
    }
    paintLanternSky();
    var close = document.getElementById('scroll-meter-lantern-close');
    if (close) {
      close.focus();
    }
  }

  function paintLanternSky() {
    var frame = document.getElementById('scroll-meter-lantern-frame');
    var list = document.getElementById('scroll-meter-lantern-list');
    var empty = document.getElementById('scroll-meter-lantern-empty');
    var total = document.getElementById('scroll-meter-lantern-total');
    var title = document.getElementById('scroll-meter-lantern-title');
    var note = document.getElementById('scroll-meter-lantern-note');
    if (!frame || !list) {
      return;
    }
    var ride = ridePayload();
    var rows = lanternRowsForSky();
    var logs = readLantern();
    if (title) {
      title.textContent = ride.name || ((cfg.strings && cfg.strings.lantern) || 'Night sky');
    }
    if (total) {
      var tpl = (cfg.strings && cfg.strings.lanternTotal) || 'This browser walked %s';
      total.textContent = logs.length ? tpl.replace('%s', formatMeters(lanternTotalPx(rows))) : '';
      total.hidden = logs.length < 1;
    }
    if (empty) {
      empty.textContent = (cfg.strings && cfg.strings.lanternEmpty) || 'Walk to the ending to light a star in this browser.';
      empty.hidden = logs.length > 0;
    }
    if (note) {
      note.textContent = '';
    }
    list.textContent = '';
    rows.forEach(function (row) {
      var item = document.createElement('li');
      var link = document.createElement(row.url ? 'a' : 'button');
      if (!row.url) {
        link.type = 'button';
      } else {
        link.setAttribute('href', row.url);
        link.setAttribute('rel', 'noopener');
      }
      link.setAttribute('data-sm-lantern-star', String(row.id));
      if (row.lit) {
        link.setAttribute('data-sm-on', '1');
      }
      var nameEl = document.createElement('span');
      nameEl.className = 'scroll-meter-lantern-star-title';
      nameEl.textContent = row.title;
      var distEl = document.createElement('span');
      distEl.className = 'scroll-meter-lantern-star-dist';
      distEl.textContent = row.lit ? formatMeters(row.px) : '';
      link.appendChild(nameEl);
      link.appendChild(distEl);
      link.addEventListener('click', function (ev) {
        if (row.url && row.id === (parseInt(cfg.postId, 10) || 0)) {
          ev.preventDefault();
        }
        highlightLanternStar(row.id);
      });
      item.appendChild(link);
      list.appendChild(item);
    });
    var old = document.getElementById('scroll-meter-lantern-svg');
    if (old && old.parentNode) {
      old.parentNode.removeChild(old);
    }
    frame.appendChild(lanternSvgNode(rows, ride.name));
  }

  function highlightLanternStar(id) {
    var key = String(id);
    var note = document.getElementById('scroll-meter-lantern-note');
    var links = document.querySelectorAll('#scroll-meter-lantern-list [data-sm-lantern-star]');
    var i;
    var pick = null;
    for (i = 0; i < links.length; i++) {
      if (links[i].getAttribute('data-sm-lantern-star') === key) {
        links[i].setAttribute('aria-current', 'true');
        pick = links[i];
      } else {
        links[i].removeAttribute('aria-current');
      }
    }
    var stars = document.querySelectorAll('#scroll-meter-lantern-svg [data-sm-lantern-star]');
    for (i = 0; i < stars.length; i++) {
      if (stars[i].getAttribute('data-sm-lantern-star') === key) {
        stars[i].setAttribute('data-sm-on', stars[i].getAttribute('data-sm-on') || '0');
        stars[i].classList.add('is-on');
      } else {
        stars[i].classList.remove('is-on');
      }
    }
    if (note && pick) {
      var label = pick.querySelector('.scroll-meter-lantern-star-title');
      note.textContent = label ? label.textContent : '';
    }
  }

  function lanternSvgNode(rows, rideName) {
    var strings = cfg.strings || {};
    var svg = svgNode('svg', {
      xmlns: 'http://www.w3.org/2000/svg',
      id: 'scroll-meter-lantern-svg',
      viewBox: '0 0 960 420',
      width: '960',
      height: '420',
      role: 'img'
    });
    var defs = svgNode('defs');
    var bg = svgNode('linearGradient', { id: 'smLanternBg', x1: '0', y1: '0', x2: '0', y2: '1' });
    bg.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#10182a' }));
    bg.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#1a2744' }));
    defs.appendChild(bg);
    svg.appendChild(defs);
    svg.appendChild(svgNode('rect', { width: '960', height: '420', rx: '28', fill: 'url(#smLanternBg)' }));
    svg.appendChild(svgNode('circle', { cx: '860', cy: '70', r: '36', fill: '#e8fbff', 'fill-opacity': '0.12' }));
    svg.appendChild(svgNode('circle', { cx: '848', cy: '62', r: '28', fill: '#10182a' }));
    var dust = [
      [92, 88], [140, 176], [220, 64], [310, 96], [360, 300], [470, 72],
      [560, 310], [670, 64], [720, 300], [800, 88], [880, 180], [900, 320]
    ];
    dust.forEach(function (speck) {
      svg.appendChild(svgNode('circle', {
        cx: String(speck[0]),
        cy: String(speck[1]),
        r: '1.6',
        fill: '#e8fbff',
        'fill-opacity': '0.35'
      }));
    });
    svg.appendChild(svgNode('text', {
      x: '72',
      y: '48',
      fill: '#ffd27a',
      'font-size': '12',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '3'
    }, strings.lantern || 'Night sky'));
    svg.appendChild(svgNode('text', {
      x: '200',
      y: '50',
      fill: '#e8fbff',
      'font-size': '22',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, rideName || (strings.brand || 'Scroll Meter')));
    var seats = lanternStarSeats();
    var maxPx = 1;
    rows.forEach(function (row) {
      if (row.px > maxPx) {
        maxPx = row.px;
      }
    });
    var poly = [];
    rows.forEach(function (row, i) {
      if (!seats[i]) {
        return;
      }
      poly.push(seats[i][0] + ',' + seats[i][1]);
    });
    if (poly.length >= 2) {
      svg.appendChild(svgNode('polyline', {
        points: poly.join(' '),
        fill: 'none',
        stroke: '#2ee6c8',
        'stroke-width': '2',
        'stroke-linecap': 'round',
        'stroke-linejoin': 'round',
        'stroke-opacity': '0.55'
      }));
    }
    rows.forEach(function (row, i) {
      if (!seats[i]) {
        return;
      }
      var x = seats[i][0];
      var y = seats[i][1];
      var r = 8 + ((row.px || (row.lit ? maxPx : 0)) / maxPx) * 10;
      if (!row.lit) {
        r = 7;
      }
      var g = svgNode('g', { 'data-sm-lantern-star': String(row.id) });
      if (row.lit) {
        g.setAttribute('data-sm-on', '1');
      }
      g.appendChild(svgNode('circle', {
        class: 'sm-sky-glow',
        cx: String(x),
        cy: String(y),
        r: String(r + 10),
        fill: row.lit ? '#2ee6c8' : '#7f93ad',
        'fill-opacity': row.lit ? '0.2' : '0.1'
      }));
      g.appendChild(svgNode('circle', {
        class: 'sm-sky-core',
        cx: String(x),
        cy: String(y),
        r: String(r),
        fill: row.lit ? '#ffd27a' : '#1a2744',
        stroke: row.lit ? '#ffb020' : '#7f93ad',
        'stroke-width': '2'
      }));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: String(y + 4),
        fill: row.lit ? '#201808' : '#9bb4c8',
        'font-size': '11',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '800',
        'text-anchor': 'middle'
      }, String(i + 1)));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: String(y + Math.round(r) + 18),
        fill: '#e8fbff',
        'font-size': '13',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, clipLanternTitle(row.title).slice(0, 18)));
      g.appendChild(svgNode('text', {
        x: String(x),
        y: String(y + Math.round(r) + 34),
        fill: '#2ee6c8',
        'font-size': '11',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700',
        'text-anchor': 'middle'
      }, row.lit ? formatMeters(row.px) : ''));
      g.addEventListener('click', function () {
        highlightLanternStar(row.id);
      });
      svg.appendChild(g);
    });
    return svg;
  }

  function downloadLantern(kind) {
    var ride = ridePayload();
    var svg = lanternSvgNode(lanternRowsForSky(), ride.name);
    var xml = new XMLSerializer().serializeToString(svg);
    if ('png' !== kind) {
      downloadBlob(new Blob([xml], { type: 'image/svg+xml;charset=utf-8' }), 'scroll-meter-sky.svg');
      return;
    }
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = 960;
      canvas.height = 420;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#10182a';
      ctx.fillRect(0, 0, 960, 420);
      ctx.drawImage(img, 0, 0, 960, 420);
      canvas.toBlob(function (blob) {
        if (blob) {
          downloadBlob(blob, 'scroll-meter-sky.png');
        }
      });
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
  }

  function forgetLantern() {
    lanternHeld = true;
    lanternStamped = true;
    try {
      if (window.localStorage) {
        window.localStorage.removeItem(lanternStoreKey());
        window.localStorage.removeItem(rideStampKey());
      }
    } catch (err) {
      // Private-mode failures must not break the page.
    }
    paintRide();
    paintLanternSky();
    paintLantern();
  }

  function ensureLanternPanel() {
    var el = document.getElementById('scroll-meter-lantern-panel');
    if (el) {
      return el;
    }
    var strings = cfg.strings || {};
    el = document.createElement('aside');
    el.id = 'scroll-meter-lantern-panel';
    el.className = 'scroll-meter-lantern-panel';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-labelledby', 'scroll-meter-lantern-title');
    el.hidden = true;
    el.addEventListener('click', function (ev) {
      if (ev.target === el) {
        lanternClose();
      }
    });

    var card = document.createElement('div');
    card.className = 'scroll-meter-lantern-card';

    var kicker = document.createElement('p');
    kicker.className = 'scroll-meter-lantern-kicker';
    kicker.textContent = strings.lantern || 'Night sky';

    var name = document.createElement('p');
    name.id = 'scroll-meter-lantern-title';
    name.className = 'scroll-meter-lantern-title';

    var total = document.createElement('p');
    total.id = 'scroll-meter-lantern-total';
    total.className = 'scroll-meter-lantern-total';
    total.setAttribute('role', 'status');

    var frame = document.createElement('div');
    frame.id = 'scroll-meter-lantern-frame';
    frame.className = 'scroll-meter-lantern-frame';

    var note = document.createElement('p');
    note.id = 'scroll-meter-lantern-note';
    note.className = 'scroll-meter-lantern-note';
    note.setAttribute('role', 'status');

    var empty = document.createElement('p');
    empty.id = 'scroll-meter-lantern-empty';
    empty.className = 'scroll-meter-lantern-empty';

    var list = document.createElement('ol');
    list.id = 'scroll-meter-lantern-list';
    list.className = 'scroll-meter-lantern-list';

    var actions = document.createElement('div');
    actions.className = 'scroll-meter-lantern-actions';
    var svgBtn = document.createElement('button');
    svgBtn.type = 'button';
    svgBtn.id = 'scroll-meter-lantern-svg-dl';
    svgBtn.textContent = strings.ticketSvg || 'Download SVG';
    var pngBtn = document.createElement('button');
    pngBtn.type = 'button';
    pngBtn.id = 'scroll-meter-lantern-png';
    pngBtn.textContent = strings.ticketPng || 'Download PNG';
    var clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.id = 'scroll-meter-lantern-clear';
    clearBtn.textContent = strings.lanternClear || 'Forget this sky';
    var close = document.createElement('button');
    close.type = 'button';
    close.id = 'scroll-meter-lantern-close';
    close.textContent = strings.doneClose || 'Close';
    svgBtn.addEventListener('click', function () {
      downloadLantern('svg');
    });
    pngBtn.addEventListener('click', function () {
      downloadLantern('png');
    });
    clearBtn.addEventListener('click', function () {
      forgetLantern();
    });
    close.addEventListener('click', function () {
      lanternClose();
    });
    actions.appendChild(svgBtn);
    actions.appendChild(pngBtn);
    actions.appendChild(clearBtn);
    actions.appendChild(close);
    card.appendChild(kicker);
    card.appendChild(name);
    card.appendChild(total);
    card.appendChild(frame);
    card.appendChild(note);
    card.appendChild(empty);
    card.appendChild(list);
    card.appendChild(actions);
    el.appendChild(card);
    document.body.appendChild(el);
    if (!document.body.getAttribute('data-sm-lantern-esc')) {
      document.body.setAttribute('data-sm-lantern-esc', '1');
      document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') {
          return;
        }
        var ferry = document.getElementById('scroll-meter-ferry-panel');
        if (ferry && !ferry.hidden) {
          ev.preventDefault();
          ferryClose();
          return;
        }
        var harbour = document.getElementById('scroll-meter-harbour-panel');
        if (harbour && !harbour.hidden) {
          ev.preventDefault();
          harbourClose();
          return;
        }
        var open = document.getElementById('scroll-meter-lantern-panel');
        if (open && !open.hidden) {
          ev.preventDefault();
          lanternClose();
        }
      });
    }
    return el;
  }

  function ensureLanternButton() {
    if (!lanternWanted()) {
      var leftover = document.getElementById('scroll-meter-lantern');
      if (leftover && leftover.parentNode) {
        leftover.parentNode.removeChild(leftover);
      }
      pruneDock();
      return null;
    }
    var btn = document.getElementById('scroll-meter-lantern');
    var home = extrasHome();
    var ride = document.getElementById('scroll-meter-ride');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-lantern';
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-controls', 'scroll-meter-lantern-panel');
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-label', (cfg.strings && cfg.strings.lantern) || 'Night sky');
      var glyph = document.createElement('span');
      glyph.className = 'scroll-meter-lantern-glyph';
      glyph.setAttribute('aria-hidden', 'true');
      var count = document.createElement('span');
      count.id = 'scroll-meter-lantern-count';
      count.className = 'scroll-meter-lantern-count';
      btn.appendChild(glyph);
      btn.appendChild(count);
      btn.addEventListener('click', function () {
        var panel = document.getElementById('scroll-meter-lantern-panel');
        if (panel && !panel.hidden) {
          lanternClose();
        } else {
          lanternOpen();
        }
      });
    }
    btn.className = ride ? 'scroll-meter-lantern is-inline' : 'scroll-meter-lantern';
    if (home && btn.parentNode !== home) {
      home.appendChild(btn);
    }
    return btn;
  }

  function paintLantern() {
    if (!lanternWanted()) {
      return;
    }
    if (depth() >= 0.98) {
      stampLantern();
    }
    ensureLanternPanel();
    var btn = ensureLanternButton();
    if (!btn) {
      return;
    }
    var n = readLantern().length;
    btn.setAttribute('data-sm-lantern-count', String(n));
    var count = document.getElementById('scroll-meter-lantern-count');
    if (count) {
      count.textContent = String(n);
    }
    var panel = document.getElementById('scroll-meter-lantern-panel');
    if (panel && !panel.hidden) {
      paintLanternSky();
    }
    layoutRide();
  }

  function paintTicketLantern() {
    var actions = document.querySelector('#scroll-meter-ticket .scroll-meter-ticket-actions');
    if (!actions) {
      return;
    }
    var btn = document.getElementById('scroll-meter-ticket-lantern');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'scroll-meter-ticket-lantern';
      btn.textContent = (cfg.strings && cfg.strings.lanternOpen) || 'Open the night sky';
      btn.addEventListener('click', function () {
        lanternOpen();
      });
      var close = document.getElementById('scroll-meter-done-dismiss');
      if (close && close.parentNode === actions) {
        actions.insertBefore(btn, close);
      } else {
        actions.appendChild(btn);
      }
    }
    btn.hidden = !lanternWanted();
  }

  function downloadBlob(blob, name) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.rel = 'noopener';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.setTimeout(function () {
      URL.revokeObjectURL(a.href);
    }, 1000);
  }

  function ticketSvgNode(meters, ratio) {
    var strings = cfg.strings || {};
    var title = cfg.postTitle || '';
    var next = nextPayload();
    var dest = next && next.title ? next.title : (strings.endLine || 'End of the line');
    var ride = ridePayload();
    var rideLine = '';
    if (ride.name && ride.here >= 0) {
      rideLine = fillRideStation(
        strings.rideStation || 'Station %s of %s · %s',
        String(ride.here + 1),
        String(ride.stops.length),
        ride.name
      );
    }
    var mood = interestLabel(meters, ratio);
    var score = Math.round(ratio * 55 + Math.min(45, meters * 8));
    if (score > 100) {
      score = 100;
    }
    if (score < 0) {
      score = 0;
    }
    var svg = svgNode('svg', {
      xmlns: 'http://www.w3.org/2000/svg',
      viewBox: '0 0 960 420',
      width: '960',
      height: '420',
      role: 'img'
    });
    var defs = svgNode('defs');
    var bg = svgNode('linearGradient', { id: 'smTicketDlBg', x1: '0', y1: '0', x2: '1', y2: '1' });
    bg.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#10182a' }));
    bg.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#1a2744' }));
    var stub = svgNode('linearGradient', { id: 'smTicketDlStub', x1: '0', y1: '0', x2: '1', y2: '1' });
    stub.appendChild(svgNode('stop', { offset: '0', 'stop-color': '#2ee6c8' }));
    stub.appendChild(svgNode('stop', { offset: '1', 'stop-color': '#ffb020' }));
    defs.appendChild(bg);
    defs.appendChild(stub);
    svg.appendChild(defs);
    svg.appendChild(svgNode('rect', { width: '960', height: '420', rx: '28', fill: 'url(#smTicketDlBg)' }));
    svg.appendChild(svgNode('path', { d: 'M0 28a28 28 0 0 1 28-28h150v420H28a28 28 0 0 1-28-28z', fill: 'url(#smTicketDlStub)' }));
    svg.appendChild(svgNode('text', {
      x: '88',
      y: '210',
      fill: '#102018',
      'font-size': '22',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '800',
      'letter-spacing': '4',
      transform: 'rotate(-90 88 210)'
    }, strings.brand || 'Scroll Meter'));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '64',
      fill: '#ffd27a',
      'font-size': '16',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '4'
    }, strings.ticket || 'Boarding pass'));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '118',
      fill: '#e8fbff',
      'font-size': '28',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, title));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '188',
      fill: '#ffffff',
      'font-size': '64',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '800'
    }, formatMeters(session)));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '236',
      fill: '#9bb4c8',
      'font-size': '18',
      'font-family': 'system-ui,sans-serif'
    }, sessionHeadline(meters)));
    svg.appendChild(svgNode('circle', { cx: '868', cy: '86', r: '46', fill: 'none', stroke: '#2ee6c8', 'stroke-width': '3' }));
    svg.appendChild(svgNode('text', {
      x: '868',
      y: '82',
      fill: '#2ee6c8',
      'font-size': '26',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '800',
      'text-anchor': 'middle'
    }, String(score)));
    svg.appendChild(svgNode('text', {
      x: '868',
      y: '104',
      fill: '#ffd27a',
      'font-size': '11',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'text-anchor': 'middle'
    }, mood));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '312',
      fill: '#7f93ad',
      'font-size': '12',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '2'
    }, strings.thisPage || 'This page'));
    svg.appendChild(svgNode('text', {
      x: '214',
      y: '342',
      fill: '#e8fbff',
      'font-size': '18',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, title));
    svg.appendChild(svgNode('text', {
      x: '560',
      y: '312',
      fill: '#7f93ad',
      'font-size': '12',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700',
      'letter-spacing': '2'
    }, strings.nextStop || 'Next stop'));
    svg.appendChild(svgNode('text', {
      x: '560',
      y: '342',
      fill: '#2ee6c8',
      'font-size': '18',
      'font-family': 'system-ui,sans-serif',
      'font-weight': '700'
    }, dest));
    if (rideLine) {
      svg.appendChild(svgNode('text', {
        x: '214',
        y: '384',
        fill: '#ffd27a',
        'font-size': '14',
        'font-family': 'system-ui,sans-serif',
        'font-weight': '700'
      }, rideLine));
    }
    return svg;
  }

  function downloadTicket(kind) {
    var svg = ticketSvgNode(sessionMeters(), depth());
    var xml = new XMLSerializer().serializeToString(svg);
    if ('png' !== kind) {
      downloadBlob(new Blob([xml], { type: 'image/svg+xml;charset=utf-8' }), 'scroll-meter-pass.svg');
      return;
    }
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      canvas.width = 960;
      canvas.height = 420;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#10182a';
      ctx.fillRect(0, 0, 960, 420);
      ctx.drawImage(img, 0, 0, 960, 420);
      canvas.toBlob(function (blob) {
        if (blob) {
          downloadBlob(blob, 'scroll-meter-pass.png');
        }
      });
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
  }

  function paintNextStop() {
    var link = document.getElementById('scroll-meter-next-stop');
    var next = nextPayload();
    var strings = cfg.strings || {};
    if (!link) {
      return;
    }
    if (!next) {
      link.hidden = true;
      link.removeAttribute('href');
      link.textContent = '';
      return;
    }
    link.hidden = false;
    link.setAttribute('href', next.url);
    link.setAttribute('rel', 'noopener');
    var kicker = link.querySelector('.scroll-meter-next-stop-kicker');
    var title = link.querySelector('.scroll-meter-next-stop-title');
    if (!kicker) {
      kicker = document.createElement('span');
      kicker.className = 'scroll-meter-next-stop-kicker';
      link.appendChild(kicker);
    }
    if (!title) {
      title = document.createElement('span');
      title.className = 'scroll-meter-next-stop-title';
      link.appendChild(title);
    }
    kicker.textContent = strings.nextStop || 'Next stop';
    title.textContent = next.title;
  }

  function paintDone() {
    if (!cfg.progress) {
      return;
    }
    var el = document.getElementById('scroll-meter-done');
    var atEnd = depth() >= 0.98;
    if (!atEnd) {
      var viewH = window.innerHeight || 0;
      var span = docHeight() - viewH;
      var yNow = window.scrollY || window.pageYOffset || 0;
      atEnd = span > 0 && (yNow >= span - 2 || maxY >= span - 2);
    }
    if (!atEnd || doneDismissed) {
      if (el) {
        el.hidden = true;
      }
      return;
    }
    if (!el) {
      el = document.createElement('aside');
      el.id = 'scroll-meter-done';
      el.className = 'scroll-meter-done';
      el.setAttribute('role', 'status');

      var pass = document.createElement('div');
      pass.id = 'scroll-meter-ticket';
      pass.className = 'scroll-meter-ticket';

      var stub = document.createElement('div');
      stub.className = 'scroll-meter-ticket-stub';
      var stubBrand = document.createElement('p');
      stubBrand.className = 'scroll-meter-ticket-brand';
      stubBrand.textContent = (cfg.strings && cfg.strings.brand) || 'Scroll Meter';
      var stubIndex = document.createElement('p');
      stubIndex.id = 'scroll-meter-ticket-score';
      stubIndex.className = 'scroll-meter-ticket-score';
      stub.appendChild(stubBrand);
      stub.appendChild(stubIndex);

      var body = document.createElement('div');
      body.className = 'scroll-meter-ticket-body';
      var kicker = document.createElement('p');
      kicker.className = 'scroll-meter-done-kicker';
      kicker.textContent = (cfg.strings && cfg.strings.ticket) || 'Boarding pass';
      var ending = document.createElement('p');
      ending.className = 'scroll-meter-ticket-ending';
      ending.textContent = (cfg.strings && cfg.strings.ending) || 'You reached the ending.';
      var pageTitle = document.createElement('p');
      pageTitle.id = 'scroll-meter-ticket-title';
      pageTitle.className = 'scroll-meter-ticket-title';
      var walk = document.createElement('p');
      walk.id = 'scroll-meter-done-walk';
      walk.className = 'scroll-meter-done-walk';
      var joke = document.createElement('p');
      joke.id = 'scroll-meter-done-joke';
      joke.className = 'scroll-meter-done-joke';
      var mood = document.createElement('p');
      mood.id = 'scroll-meter-done-index';
      mood.className = 'scroll-meter-done-index';
      var rideMeta = document.createElement('p');
      rideMeta.id = 'scroll-meter-ticket-ride';
      rideMeta.className = 'scroll-meter-ticket-ride';
      rideMeta.hidden = true;
      var harbourMeta = document.createElement('p');
      harbourMeta.id = 'scroll-meter-ticket-harbour';
      harbourMeta.className = 'scroll-meter-ticket-harbour';
      harbourMeta.hidden = true;
      var ferryMeta = document.createElement('p');
      ferryMeta.id = 'scroll-meter-ticket-ferry';
      ferryMeta.className = 'scroll-meter-ticket-ferry';
      ferryMeta.hidden = true;
      var nextLink = document.createElement('a');
      nextLink.id = 'scroll-meter-next-stop';
      nextLink.className = 'scroll-meter-next-stop';
      nextLink.hidden = true;
      var actions = document.createElement('div');
      actions.className = 'scroll-meter-ticket-actions';
      var svgBtn = document.createElement('button');
      svgBtn.type = 'button';
      svgBtn.id = 'scroll-meter-ticket-svg-dl';
      svgBtn.textContent = (cfg.strings && cfg.strings.ticketSvg) || 'Download SVG';
      var pngBtn = document.createElement('button');
      pngBtn.type = 'button';
      pngBtn.id = 'scroll-meter-ticket-png';
      pngBtn.textContent = (cfg.strings && cfg.strings.ticketPng) || 'Download PNG';
      var close = document.createElement('button');
      close.type = 'button';
      close.id = 'scroll-meter-done-dismiss';
      close.textContent = (cfg.strings && cfg.strings.doneClose) || 'Close';
      close.addEventListener('click', function () {
        doneDismissed = true;
        el.hidden = true;
        paintMile();
      });
      svgBtn.addEventListener('click', function () {
        downloadTicket('svg');
      });
      pngBtn.addEventListener('click', function () {
        downloadTicket('png');
      });
      actions.appendChild(svgBtn);
      actions.appendChild(pngBtn);
      actions.appendChild(close);
      body.appendChild(kicker);
      body.appendChild(ending);
      body.appendChild(pageTitle);
      body.appendChild(walk);
      body.appendChild(joke);
      body.appendChild(mood);
      body.appendChild(rideMeta);
      body.appendChild(harbourMeta);
      body.appendChild(ferryMeta);
      body.appendChild(nextLink);
      body.appendChild(actions);
      pass.appendChild(stub);
      pass.appendChild(body);
      el.appendChild(pass);
      document.body.appendChild(el);
    }
    el.hidden = false;
    var mile = document.getElementById('scroll-meter-mile');
    if (mile) {
      mile.hidden = true;
    }
    var meters = sessionMeters();
    var titleEl = document.getElementById('scroll-meter-ticket-title');
    if (titleEl) {
      titleEl.textContent = cfg.postTitle || '';
    }
    var scoreEl = document.getElementById('scroll-meter-ticket-score');
    if (scoreEl) {
      var score = Math.round(depth() * 55 + Math.min(45, meters * 8));
      if (score > 100) {
        score = 100;
      }
      if (score < 0) {
        score = 0;
      }
      scoreEl.textContent = String(score);
    }
    var walkEl = document.getElementById('scroll-meter-done-walk');
    if (walkEl) {
      var walkTpl = (cfg.strings && cfg.strings.doneWalk) || 'This visit walked %s';
      walkEl.textContent = walkTpl.replace('%s', formatMeters(session));
    }
    var jokeEl = document.getElementById('scroll-meter-done-joke');
    if (jokeEl) {
      jokeEl.textContent = sessionHeadline(meters);
    }
    var moodEl = document.getElementById('scroll-meter-done-index');
    if (moodEl) {
      moodEl.textContent = interestLabel(meters, depth());
    }
    var rideMetaEl = document.getElementById('scroll-meter-ticket-ride');
    if (rideMetaEl) {
      var rideNow = ridePayload();
      if (rideNow.name && rideNow.here >= 0) {
        var stationTpl = (cfg.strings && cfg.strings.rideStation) || 'Station %s of %s · %s';
        rideMetaEl.hidden = false;
        rideMetaEl.textContent = fillRideStation(
          stationTpl,
          String(rideNow.here + 1),
          String(rideNow.stops.length),
          rideNow.name
        );
      } else {
        rideMetaEl.hidden = true;
        rideMetaEl.textContent = '';
      }
    }
    paintRide();
    paintLantern();
    paintFerry();
    paintNextStop();
    paintTicketLantern();
  }

  function showToast() {
    if (!cfg.toast || session <= 0 || toasted) {
      return;
    }
    toasted = true;
    var el = document.getElementById('scroll-meter-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'scroll-meter-toast';
      el.className = 'scroll-meter-toast';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    var template = (cfg.strings && cfg.strings.toast) || 'You scrolled %s';
    el.textContent = template.replace('%s', formatMeters(session));
    el.classList.add('is-on');
    if (toastTimer) {
      window.clearTimeout(toastTimer);
    }
    toastTimer = window.setTimeout(function () {
      el.classList.remove('is-on');
    }, 2400);
  }

  function send(all) {
    if (!track || !cfg.endpoint || !cfg.nonce) {
      if (all) {
        showToast();
      }
      return;
    }
    var px = pending;
    if (px <= 0 || sending) {
      if (all) {
        showToast();
      }
      return;
    }
    pending = 0;
    sending = true;
    var payload = JSON.stringify({
      px: px,
      post_id: cfg.postId || 0,
      depth: depth(),
      vw: window.innerWidth || 0,
      arm: cfg.labArm || '',
      nonce: cfg.nonce
    });
    var done = function () {
      sending = false;
      if (all) {
        showToast();
      }
    };
    if (navigator.sendBeacon) {
      var blob = new Blob([payload], { type: 'application/json' });
      navigator.sendBeacon(cfg.endpoint, blob);
      sending = false;
      if (all) {
        showToast();
      }
      return;
    }
    fetch(cfg.endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce
      },
      body: payload,
      keepalive: true
    }).then(done).catch(done);
  }

  function onScroll() {
    var y = window.scrollY || window.pageYOffset || 0;
    var delta = Math.abs(y - lastY);
    lastY = y;
    if (y > maxY) {
      maxY = y;
    }
    sampleVelocity();
    paintProgress();
    paintRemain();
    paintResume();
    paintHeads();
    paintAtlas();
    paintEta();
    paintDone();
    paintMile();
    paintRide();
    paintLantern();
    saveResume();
    if (delta < 1) {
      return;
    }
    pending += delta;
    session += delta;
    if (session >= 380) {
      showToast();
    }
  }

  if (cfg.progress && window.history && 'scrollRestoration' in window.history) {
    window.history.scrollRestoration = 'manual';
  }

  paintAtlas();
  paintProgress();
  paintRemain();
  paintResume();
  paintHeads();
  paintTall();
  paintMile();
  settleMiles();
  paintEta();
  paintDone();
  paintRide();
  paintLantern();
  layoutRide();
  window.addEventListener('resize', function () {
    headsBuilt = false;
    paintTall();
    paintRemain();
    paintHeads();
    paintAtlas();
    paintEta();
    paintMile();
    settleMiles();
    paintRide();
    paintLantern();
    layoutRide();
  });

  var ticking = false;
  window.addEventListener(
    'scroll',
    function () {
      if (ticking) {
        return;
      }
      ticking = true;
      window.requestAnimationFrame(function () {
        onScroll();
        ticking = false;
      });
    },
    { passive: true }
  );

  window.setInterval(function () {
    send(false);
  }, 4000);

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') {
      saveResume();
      send(true);
    }
  });
  window.addEventListener('pagehide', function () {
    saveResume();
    send(true);
  });
})();
