(function () {
  'use strict';

  var cfg = window.promiseKeeper || {};
  var strings = cfg.strings || {};

  function rest(path, body) {
    return fetch((cfg.rest || '').replace(/\/$/, '') + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce || ''
      },
      body: JSON.stringify(body || {})
    }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          throw new Error((data && data.message) || strings.failed || 'Error');
        }
        return data;
      });
    });
  }

  var status = document.getElementById('pk-scan-status');
  var scanBtn = document.getElementById('pk-scan');
  if (scanBtn) {
    scanBtn.addEventListener('click', function () {
      scanBtn.disabled = true;
      if (status) {
        status.textContent = strings.scanning || '';
      }
      var after = 0;
      function step() {
        return rest('/scan', { after: after }).then(function (data) {
          after = data.after || 0;
          if (status) {
            status.textContent = (strings.scanning || '') + ' ' + after;
          }
          if (!data.done) {
            return step();
          }
          if (status) {
            status.textContent = strings.done || '';
          }
          window.location.reload();
          return data;
        });
      }
      step().catch(function (err) {
        scanBtn.disabled = false;
        if (status) {
          status.textContent = err.message;
        }
      });
    });
  }

  var ageFilter = 'all';
  var authorFilter = 'all';

  function applyFilters() {
    var visible = 0;
    document.querySelectorAll('.pk-row').forEach(function (row) {
      var ageOk = 'all' === ageFilter || row.getAttribute('data-pk-age') === ageFilter;
      var authorOk = 'all' === authorFilter || row.getAttribute('data-pk-author') === authorFilter;
      var show = ageOk && authorOk;
      row.hidden = !show;
      if (show) {
        visible += 1;
      }
    });
    var empty = document.getElementById('pk-filter-empty');
    if (empty) {
      empty.hidden = visible !== 0;
    }
  }

  document.querySelectorAll('[data-pk-age-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      ageFilter = btn.getAttribute('data-pk-age-filter') || 'all';
      document.querySelectorAll('[data-pk-age-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      applyFilters();
    });
  });

  var authorSelect = document.getElementById('pk-author');
  if (authorSelect) {
    authorSelect.addEventListener('change', function () {
      authorFilter = authorSelect.value || 'all';
      applyFilters();
    });
  }

  document.querySelectorAll('[data-pk-do]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.pk-row');
      if (!row) {
        return;
      }
      rest('/action', {
        post_id: parseInt(row.getAttribute('data-pk-post'), 10),
        hash: row.getAttribute('data-pk-hash'),
        do: btn.getAttribute('data-pk-do')
      }).then(function () {
        row.hidden = true;
      }).catch(function (err) {
        if (status) {
          status.textContent = err.message;
        }
      });
    });
  });
})();
