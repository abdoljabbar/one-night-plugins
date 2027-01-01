(function () {
  'use strict';

  var cfg = window.scrollMeter;
  if (!cfg || !cfg.endpoint || !cfg.nonce) {
    return;
  }
  if (navigator.doNotTrack === '1' || navigator.doNotTrack === 'yes') {
    return;
  }
  if (navigator.globalPrivacyControl === true) {
    return;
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
    if (delta < 1) {
      return;
    }
    pending += delta;
    session += delta;
    if (session >= 380) {
      showToast();
    }
  }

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
