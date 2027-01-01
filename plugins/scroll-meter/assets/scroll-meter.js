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
    var template = (cfg.strings && cfg.strings.tall) || 'This page is %s tall.';
    el.textContent = template.replace('%s', formatMeters(docHeight()));
  }

  function paintRemain() {
    if (!cfg.progress) {
      return;
    }
    var el = document.getElementById('scroll-meter-remain');
    if (!el) {
      el = document.createElement('p');
      el.id = 'scroll-meter-remain';
      el.className = 'scroll-meter-remain';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    var left = remainPx();
    if (left < 12) {
      el.textContent = (cfg.strings && cfg.strings.ending) || 'You reached the ending.';
      return;
    }
    var template = (cfg.strings && cfg.strings.remain) || '%s left on this page';
    el.textContent = template.replace('%s', formatMeters(left));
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
      document.body.appendChild(nav);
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
    var pct = Math.round(depth() * 100);
    bar.setAttribute('aria-valuenow', String(pct));
    var fillEl = bar.querySelector('[data-sm-progress-fill]');
    if (fillEl) {
      fillEl.style.width = String(pct) + '%';
    }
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
    paintProgress();
    paintRemain();
    paintResume();
    paintHeads();
    paintMile();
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

  paintProgress();
  paintRemain();
  paintResume();
  paintHeads();
  paintTall();
  paintMile();
  window.addEventListener('resize', function () {
    headsBuilt = false;
    paintTall();
    paintRemain();
    paintHeads();
    paintMile();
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
