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
    if (delta < 1) {
      return;
    }
    pending += delta;
    session += delta;
    if (session >= 380) {
      showToast();
    }
  }

  paintProgress();
  paintTall();
  window.addEventListener('resize', paintTall);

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
      send(true);
    }
  });
  window.addEventListener('pagehide', function () {
    send(true);
  });
})();
