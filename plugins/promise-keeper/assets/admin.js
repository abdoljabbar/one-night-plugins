(function () {
  'use strict';

  var cfg = window.promiseKeeper || {};
  var strings = cfg.strings || {};
  var shareSvg = document.getElementById('pk-share-svg');
  var svgBtn = document.getElementById('pk-share-svg-dl');
  var pngBtn = document.getElementById('pk-share-png');

  function bakedShare() {
    if (!shareSvg) {
      return null;
    }
    var clone = shareSvg.cloneNode(true);
    var run = clone.querySelector('.pk-share-run');
    if (run) {
      run.removeAttribute('stroke-dasharray');
      run.removeAttribute('stroke-dashoffset');
    }
    clone.querySelectorAll('animate').forEach(function (node) {
      node.parentNode.removeChild(node);
    });
    if (!clone.getAttribute('xmlns')) {
      clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    }
    return clone;
  }

  function downloadBlob(blob, name) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.rel = 'noopener';
    a.click();
    setTimeout(function () {
      URL.revokeObjectURL(a.href);
    }, 1000);
  }

  if (svgBtn && shareSvg) {
    svgBtn.addEventListener('click', function () {
      var node = bakedShare();
      if (!node) {
        return;
      }
      downloadBlob(
        new Blob([new XMLSerializer().serializeToString(node)], { type: 'image/svg+xml;charset=utf-8' }),
        'promise-keeper.svg'
      );
    });
  }

  if (pngBtn && shareSvg) {
    pngBtn.addEventListener('click', function () {
      var node = bakedShare();
      if (!node) {
        return;
      }
      var xml = new XMLSerializer().serializeToString(node);
      var img = new Image();
      img.onload = function () {
        var canvas = document.createElement('canvas');
        canvas.width = 1200;
        canvas.height = 630;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#160d12';
        ctx.fillRect(0, 0, 1200, 630);
        ctx.drawImage(img, 0, 0, 1200, 630);
        canvas.toBlob(function (blob) {
          if (blob) {
            downloadBlob(blob, 'promise-keeper.png');
          }
        });
      };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
    });
  }

  var tabNames = ['inbox', 'time', 'people', 'share'];
  var currentTab = 'inbox';

  function showTab(name) {
    currentTab = allowedValue(name, tabNames, 'inbox');
    document.querySelectorAll('#pk-tabs [data-pk-tab]').forEach(function (btn) {
      var on = btn.getAttribute('data-pk-tab') === currentTab;
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-selected', on ? 'true' : 'false');
      btn.tabIndex = on ? 0 : -1;
    });
    document.querySelectorAll('[data-pk-pane]').forEach(function (pane) {
      pane.hidden = pane.getAttribute('data-pk-pane') !== currentTab;
    });
  }

  document.querySelectorAll('#pk-tabs [data-pk-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showTab(btn.getAttribute('data-pk-tab') || 'inbox');
      writeQuery();
    });
  });

  var tabList = document.getElementById('pk-tabs');
  if (tabList) {
    tabList.addEventListener('keydown', function (ev) {
      if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') {
        return;
      }
      var rtl = 'rtl' === document.documentElement.getAttribute('dir');
      var goNext = ('ArrowRight' === ev.key) !== rtl;
      var at = tabNames.indexOf(currentTab);
      if (at < 0) {
        at = 0;
      }
      var next = goNext ? at + 1 : at - 1;
      if (next < 0) {
        next = tabNames.length - 1;
      }
      if (next >= tabNames.length) {
        next = 0;
      }
      showTab(tabNames[next]);
      writeQuery();
      var focus = document.querySelector('#pk-tabs [data-pk-tab="' + currentTab + '"]');
      if (focus) {
        focus.focus();
      }
      ev.preventDefault();
    });
  }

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

  function restGet(path) {
    return fetch((cfg.rest || '').replace(/\/$/, '') + path, {
      method: 'GET',
      credentials: 'same-origin',
      headers: {
        'X-WP-Nonce': cfg.nonce || ''
      }
    }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          throw new Error((data && data.message) || strings.failed || 'Error');
        }
        return data;
      });
    });
  }

  var remind = document.getElementById('pk-remind');
  var remindBtn = document.getElementById('pk-remind-dismiss');
  if (remindBtn) {
    remindBtn.addEventListener('click', function () {
      rest('/reminders-dismiss', {}).then(function () {
        if (remind) {
          remind.hidden = true;
        }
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
  var statusFilter = 'open';
  var phraseFilter = 'all';
  var typeFilter = 'all';
  var yearFilter = 'all';
  var monthFilter = 'all';
  var actedFilter = 'all';
  var wakeFilter = 'all';
  var topicFilter = 'all';
  var followFilter = 'all';
  var postFilter = 'all';
  var lagFilter = 'all';
  var whoFilter = 'all';
  var planFilter = 'all';
  var searchNeedle = '';

  function queryParam(name) {
    try {
      return new URLSearchParams(window.location.search).get(name) || '';
    } catch (err) {
      return '';
    }
  }

  function allowedValue(value, list, fallback) {
    return list.indexOf(value) !== -1 ? value : fallback;
  }

  function pickChip(attr, value) {
    document.querySelectorAll('[' + attr + ']').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute(attr) === value);
    });
  }

  function writeQuery() {
    if (!window.history || !window.history.replaceState) {
      return;
    }
    var url;
    try {
      url = new URL(window.location.href);
    } catch (err) {
      return;
    }
    function setParam(key, val, fallback) {
      if (!val || val === fallback) {
        url.searchParams.delete(key);
      } else {
        url.searchParams.set(key, val);
      }
    }
    setParam('pk_age', ageFilter, 'all');
    setParam('pk_type', typeFilter, 'all');
    setParam('pk_status', statusFilter, 'open');
    setParam('pk_phrase', phraseFilter, 'all');
    setParam('pk_author', authorFilter, 'all');
    setParam('pk_year', yearFilter, 'all');
    setParam('pk_month', monthFilter, 'all');
    setParam('pk_acted', actedFilter, 'all');
    setParam('pk_wake', wakeFilter, 'all');
    setParam('pk_topic', topicFilter, 'all');
    setParam('pk_follow', followFilter, 'all');
    setParam('pk_post', postFilter, 'all');
    setParam('pk_lag', lagFilter, 'all');
    setParam('pk_speed', ( 'kept' === statusFilter && 'all' !== authorFilter ) ? authorFilter : 'all', 'all');
    setParam('pk_who', whoFilter, 'all');
    setParam('pk_plan', planFilter, 'all');
    setParam('pk_tab', currentTab, 'inbox');
    window.history.replaceState({}, '', url.toString());
  }

  function rowHaystack(row) {
    var hay = '';
    var title = row.querySelector('.pk-title');
    var sentence = row.querySelector('.pk-sentence');
    if (title) {
      hay += title.textContent || '';
    }
    if (sentence) {
      hay += ' ' + (sentence.textContent || '');
    }
    return hay;
  }

  function applyFilters() {
    var visible = 0;
    var needle = searchNeedle.toLowerCase();
    document.querySelectorAll('.pk-row').forEach(function (row) {
      var status = row.getAttribute('data-pk-status') || 'open';
      var statusOk = status === statusFilter;
      var ageOk = 'all' === ageFilter || row.getAttribute('data-pk-age') === ageFilter;
      var authorOk = 'all' === authorFilter || row.getAttribute('data-pk-author') === authorFilter;
      var phraseOk = 'all' === phraseFilter || row.getAttribute('data-pk-phrase') === phraseFilter;
      var typeOk = 'all' === typeFilter || row.getAttribute('data-pk-type') === typeFilter;
      var yearOk = 'all' === yearFilter || row.getAttribute('data-pk-year') === yearFilter;
      var monthOk = 'all' === monthFilter || row.getAttribute('data-pk-month') === monthFilter;
      var actedOk = 'all' === actedFilter || row.getAttribute('data-pk-acted') === actedFilter;
      var wakeOk = 'all' === wakeFilter || row.getAttribute('data-pk-wake-on') === wakeFilter;
      var topics = (row.getAttribute('data-pk-topics') || '').split(',');
      var topicOk = 'all' === topicFilter || topics.indexOf(topicFilter) !== -1;
      var followOk = 'all' === followFilter || row.getAttribute('data-pk-follow') === followFilter;
      var postOk = 'all' === postFilter || row.getAttribute('data-pk-post') === postFilter;
      var searchOk = !needle || rowHaystack(row).toLowerCase().indexOf(needle) !== -1;
      var lagOk = 'all' === lagFilter || row.getAttribute('data-pk-lag') === lagFilter;
      var whoOk = 'all' === whoFilter || row.getAttribute('data-pk-who') === whoFilter;
      var planOk = 'all' === planFilter || row.getAttribute('data-pk-plan') === planFilter;
      var show = statusOk && ageOk && authorOk && phraseOk && typeOk && yearOk && monthOk && actedOk && wakeOk && topicOk && followOk && postOk && lagOk && whoOk && planOk && searchOk;
      row.hidden = !show;
      if (show) {
        visible += 1;
      }
    });
    var list = document.getElementById('pk-list');
    var archive = document.getElementById('pk-archive');
    if (list) {
      list.hidden = 'open' !== statusFilter;
    }
    paintSpeedChips();
    paintWhoChips();
    if (archive) {
      archive.hidden = 'open' === statusFilter;
    }
    var emptyOpen = document.getElementById('pk-filter-empty');
    var emptyArchive = document.getElementById('pk-archive-empty');
    if (emptyOpen) {
      emptyOpen.hidden = !('open' === statusFilter && 0 === visible);
    }
    if (emptyArchive) {
      emptyArchive.hidden = !('open' !== statusFilter && 0 === visible);
    }
    writeQuery();
  }

  function paintAge(next) {
    ageFilter = next || 'all';
    document.querySelectorAll('[data-pk-age-filter]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pk-age-filter') === ageFilter);
    });
    document.querySelectorAll('[data-pk-debt-bar]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pk-debt-bar') === ageFilter);
    });
    applyFilters();
  }

  document.querySelectorAll('[data-pk-age-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      paintAge(btn.getAttribute('data-pk-age-filter') || 'all');
    });
  });
  document.querySelectorAll('[data-pk-debt-bar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      paintAge(btn.getAttribute('data-pk-debt-bar') || 'all');
    });
  });

  function paintLagNote(btn) {
    var note = document.getElementById('pk-lag-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-lag-note') || '') : '';
    }
  }

  function clearLagChips() {
    lagFilter = 'all';
    document.querySelectorAll('#pk-lag [data-pk-lag-bar]').forEach(function (other) {
      other.classList.remove('is-on');
    });
    paintLagNote(null);
  }

  function paintWhoNote(btn) {
    var note = document.getElementById('pk-who-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-who-note') || '') : '';
    }
  }

  function paintWhoChips() {
    document.querySelectorAll('#pk-who [data-pk-who-bar]').forEach(function (other) {
      other.classList.toggle('is-on', 'all' !== whoFilter && other.getAttribute('data-pk-who-bar') === whoFilter);
    });
  }

  function paintSpeedNote(btn) {
    var note = document.getElementById('pk-speed-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-speed-note') || '') : '';
    }
  }

  function paintSpeedChips() {
    document.querySelectorAll('#pk-speed [data-pk-speed]').forEach(function (other) {
      var on = 'kept' === statusFilter && 'all' !== authorFilter && other.getAttribute('data-pk-speed') === authorFilter;
      other.classList.toggle('is-on', on);
    });
  }

  document.querySelectorAll('[data-pk-status-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      statusFilter = btn.getAttribute('data-pk-status-filter') || 'open';
      actedFilter = 'all';
      wakeFilter = 'all';
      clearLagChips();
      document.querySelectorAll('[data-pk-status-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      document.querySelectorAll('[data-pk-week-day]').forEach(function (other) {
        other.classList.remove('is-on');
      });
      document.querySelectorAll('[data-pk-wake-day]').forEach(function (other) {
        other.classList.remove('is-on');
      });
      document.querySelectorAll('[data-pk-kept-day]').forEach(function (other) {
        other.classList.remove('is-on');
      });
      paintWakeNote(null);
      paintKeptNote(null);
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-week-day]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      actedFilter = btn.getAttribute('data-pk-week-day') || 'all';
      statusFilter = 'kept';
      wakeFilter = 'all';
      clearLagChips();
      document.querySelectorAll('[data-pk-week-day]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-week-day') === actedFilter);
      });
      pickChip('data-pk-status-filter', statusFilter);
      pickChip('data-pk-kept-day', actedFilter);
      pickChip('data-pk-wake-day', 'all');
      paintKeptNote(document.querySelector('#pk-kept [data-pk-kept-day="' + actedFilter + '"]'));
      applyFilters();
    });
  });

  function paintWakeNote(btn) {
    var note = document.getElementById('pk-wake-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-wake-note') || '') : '';
    }
  }

  function paintPlanNote(btn) {
    var note = document.getElementById('pk-plan-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-plan-note') || '') : '';
    }
  }

  document.querySelectorAll('#pk-plan [data-pk-plan-day]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      planFilter = btn.getAttribute('data-pk-plan-day') || 'all';
      statusFilter = 'open';
      wakeFilter = 'all';
      actedFilter = 'all';
      clearLagChips();
      document.querySelectorAll('#pk-plan [data-pk-plan-day]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-plan-day') === planFilter);
      });
      pickChip('data-pk-status-filter', statusFilter);
      pickChip('data-pk-wake-day', 'all');
      pickChip('data-pk-week-day', 'all');
      pickChip('data-pk-kept-day', 'all');
      paintPlanNote(btn);
      paintWakeNote(null);
      paintKeptNote(null);
      applyFilters();
    });
  });

  document.querySelectorAll('#pk-wake [data-pk-wake-day]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      wakeFilter = btn.getAttribute('data-pk-wake-day') || 'all';
      statusFilter = 'snoozed';
      actedFilter = 'all';
      planFilter = 'all';
      clearLagChips();
      document.querySelectorAll('[data-pk-wake-day]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-wake-day') === wakeFilter);
      });
      pickChip('data-pk-status-filter', statusFilter);
      pickChip('data-pk-week-day', 'all');
      pickChip('data-pk-kept-day', 'all');
      pickChip('data-pk-plan-day', 'all');
      paintWakeNote(btn);
      paintKeptNote(null);
      paintPlanNote(null);
      applyFilters();
    });
  });

  function paintKeptNote(btn) {
    var note = document.getElementById('pk-kept-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-kept-note') || '') : '';
    }
  }

  document.querySelectorAll('#pk-kept [data-pk-kept-day]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      actedFilter = btn.getAttribute('data-pk-kept-day') || 'all';
      statusFilter = 'kept';
      wakeFilter = 'all';
      clearLagChips();
      document.querySelectorAll('#pk-kept [data-pk-kept-day]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-kept-day') === actedFilter);
      });
      pickChip('data-pk-status-filter', statusFilter);
      pickChip('data-pk-week-day', actedFilter);
      pickChip('data-pk-wake-day', 'all');
      paintKeptNote(btn);
      applyFilters();
    });
  });

  function paintTopicNote(btn) {
    var note = document.getElementById('pk-topics-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-topic-note') || '') : '';
    }
  }

  document.querySelectorAll('#pk-topics [data-pk-topic]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var slug = btn.getAttribute('data-pk-topic') || 'all';
      topicFilter = topicFilter === slug ? 'all' : slug;
      document.querySelectorAll('#pk-topics [data-pk-topic]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-topic') === topicFilter);
      });
      paintTopicNote(topicFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  function paintWaitingNote(btn) {
    var note = document.getElementById('pk-waiting-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-waiting-note') || '') : '';
    }
  }

  document.querySelectorAll('#pk-waiting [data-pk-waiting-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-pk-waiting-id') || 'all';
      followFilter = followFilter === id ? 'all' : id;
      document.querySelectorAll('#pk-waiting [data-pk-waiting-id]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-waiting-id') === followFilter);
      });
      paintWaitingNote(followFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  function paintPlotNote(btn) {
    var note = document.getElementById('pk-plot-note');
    if (note) {
      note.textContent = btn ? (btn.getAttribute('data-pk-plot-note') || '') : '';
    }
  }

  document.querySelectorAll('#pk-lag [data-pk-lag-bar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-pk-lag-bar') || 'all';
      lagFilter = lagFilter === next ? 'all' : next;
      if ('all' !== lagFilter) {
        statusFilter = 'kept';
        actedFilter = 'all';
        wakeFilter = 'all';
        pickChip('data-pk-status-filter', statusFilter);
        pickChip('data-pk-week-day', 'all');
        pickChip('data-pk-kept-day', 'all');
        pickChip('data-pk-wake-day', 'all');
        paintKeptNote(null);
        paintWakeNote(null);
      }
      document.querySelectorAll('#pk-lag [data-pk-lag-bar]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-lag-bar') === lagFilter);
      });
      paintLagNote(lagFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  document.querySelectorAll('#pk-plot [data-pk-plot-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-pk-plot-id') || 'all';
      postFilter = postFilter === id ? 'all' : id;
      statusFilter = 'open';
      document.querySelectorAll('#pk-plot [data-pk-plot-id]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-plot-id') === postFilter);
      });
      pickChip('data-pk-status-filter', statusFilter);
      paintPlotNote(postFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-phrase-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      phraseFilter = btn.getAttribute('data-pk-phrase-filter') || 'all';
      document.querySelectorAll('[data-pk-phrase-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-type-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      typeFilter = btn.getAttribute('data-pk-type-filter') || 'all';
      document.querySelectorAll('[data-pk-type-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-year-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      yearFilter = btn.getAttribute('data-pk-year-filter') || 'all';
      document.querySelectorAll('[data-pk-year-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-month-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      monthFilter = btn.getAttribute('data-pk-month-filter') || 'all';
      document.querySelectorAll('[data-pk-month-filter]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pk-month-filter') === monthFilter);
      });
      applyFilters();
    });
  });

  var authorSelect = document.getElementById('pk-author');
  if (authorSelect) {
    authorSelect.addEventListener('change', function () {
      authorFilter = authorSelect.value || 'all';
      paintSpeedChips();
      paintSpeedNote(null);
      applyFilters();
    });
  }

  document.querySelectorAll('[data-pk-author-board]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      authorFilter = btn.getAttribute('data-pk-author-board') || 'all';
      if (authorSelect) {
        authorSelect.value = authorFilter;
      }
      paintSpeedChips();
      paintSpeedNote(null);
      applyFilters();
    });
  });

  document.querySelectorAll('#pk-who [data-pk-who-bar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-pk-who-bar') || 'all';
      if (whoFilter === next) {
        whoFilter = 'all';
      } else {
        whoFilter = next;
      }
      paintWhoChips();
      paintWhoNote(whoFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  document.querySelectorAll('[data-pk-who-select]').forEach(function (select) {
    select.addEventListener('change', function () {
      var row = select.closest('.pk-row');
      if (!row) {
        return;
      }
      var postId = parseInt(row.getAttribute('data-pk-post') || '0', 10);
      var hash = row.getAttribute('data-pk-hash') || '';
      var who = parseInt(select.value || '0', 10);
      var note = row.querySelector('[data-pk-who-note]');
      rest('/assign', { post_id: postId, hash: hash, who: who }).then(function (data) {
        row.setAttribute('data-pk-who', String(data.who || 0));
        if (note) {
          note.textContent = data.note || '';
        }
        applyFilters();
      }).catch(function (err) {
        if (note) {
          note.textContent = err.message;
        }
      });
    });
  });

  document.querySelectorAll('#pk-speed [data-pk-speed]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-pk-speed') || 'all';
      if (authorFilter === next && 'kept' === statusFilter) {
        authorFilter = 'all';
      } else {
        authorFilter = next;
        statusFilter = 'kept';
        actedFilter = 'all';
        wakeFilter = 'all';
        clearLagChips();
        pickChip('data-pk-status-filter', statusFilter);
        pickChip('data-pk-week-day', 'all');
        pickChip('data-pk-kept-day', 'all');
        pickChip('data-pk-wake-day', 'all');
        paintKeptNote(null);
        paintWakeNote(null);
      }
      if (authorSelect) {
        authorSelect.value = authorFilter;
      }
      paintSpeedChips();
      paintSpeedNote(authorFilter === 'all' ? null : btn);
      applyFilters();
    });
  });

  var searchInput = document.getElementById('pk-search');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      searchNeedle = (searchInput.value || '').trim();
      applyFilters();
    });
  }

  document.querySelectorAll('[data-pk-plan-go]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.pk-row');
      if (!row) {
        return;
      }
      var dayInput = row.querySelector('[data-pk-plan-on]');
      var day = dayInput ? (dayInput.value || '') : '';
      if (!day) {
        if (status) {
          status.textContent = strings.planNeed || '';
        }
        return;
      }
      rest('/schedule', {
        post_id: parseInt(row.getAttribute('data-pk-post'), 10),
        hash: row.getAttribute('data-pk-hash'),
        day: day
      }).then(function (data) {
        row.setAttribute('data-pk-follow', String(data.id || ''));
        row.setAttribute('data-pk-plan', data.when || day);
        var note = row.querySelector('[data-pk-follow-note]');
        if (note) {
          note.hidden = false;
          note.textContent = (strings.planDone || 'Follow-up scheduled.') + (data.when ? ' ' + data.when : '');
        }
        var old = row.querySelector('[data-pk-follow-up]');
        if (old && data.edit) {
          var link = document.createElement('a');
          link.className = 'pk-btn pk-btn-accent';
          link.setAttribute('data-pk-follow-link', '');
          link.setAttribute('href', data.edit || '');
          link.textContent = strings.followEdit || 'Edit follow-up';
          old.replaceWith(link);
        }
        if (status) {
          status.textContent = strings.planDone || '';
        }
      }).catch(function (err) {
        if (status) {
          status.textContent = err.message || strings.planFail || '';
        }
      });
    });
  });

  document.querySelectorAll('[data-pk-follow-up]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.pk-row');
      if (!row) {
        return;
      }
      rest('/follow-up', {
        post_id: parseInt(row.getAttribute('data-pk-post'), 10),
        hash: row.getAttribute('data-pk-hash')
      }).then(function (data) {
        var link = document.createElement('a');
        link.className = 'pk-btn pk-btn-accent';
        link.setAttribute('data-pk-follow-link', '');
        link.setAttribute('href', data.edit || '');
        link.textContent = strings.followEdit || 'Edit follow-up';
        btn.replaceWith(link);
        row.setAttribute('data-pk-follow', String(data.id || ''));
      }).catch(function (err) {
        if (status) {
          status.textContent = err.message || strings.followFail || '';
        }
      });
    });
  });

  document.querySelectorAll('[data-pk-do]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.pk-row');
      if (!row) {
        return;
      }
      var payload = {
        post_id: parseInt(row.getAttribute('data-pk-post'), 10),
        hash: row.getAttribute('data-pk-hash'),
        do: btn.getAttribute('data-pk-do')
      };
      if ('snooze' === payload.do) {
        var daysEl = row.querySelector('[data-pk-snooze-days]');
        var untilEl = row.querySelector('[data-pk-until]');
        payload.days = daysEl ? parseInt(daysEl.value, 10) || 7 : 7;
        if (untilEl && untilEl.value) {
          payload.until = untilEl.value;
        }
      }
      rest('/action', payload).then(function () {
        row.hidden = true;
      }).catch(function (err) {
        if (status) {
          status.textContent = err.message;
        }
      });
    });
  });

  function selectedRows() {
    var out = [];
    document.querySelectorAll('#pk-list .pk-row:not([hidden]) [data-pk-pick]:checked').forEach(function (box) {
      var row = box.closest('.pk-row');
      if (row) {
        out.push(row);
      }
    });
    return out;
  }

  function runBulk(action) {
    var rows = selectedRows();
    if (!rows.length) {
      if (status) {
        status.textContent = strings.none || '';
      }
      return;
    }
    var items = rows.map(function (row) {
      return {
        post_id: parseInt(row.getAttribute('data-pk-post'), 10),
        hash: row.getAttribute('data-pk-hash')
      };
    });
    rest('/bulk', { do: action, items: items }).then(function () {
      rows.forEach(function (row) {
        row.hidden = true;
        var box = row.querySelector('[data-pk-pick]');
        if (box) {
          box.checked = false;
        }
      });
    }).catch(function (err) {
      if (status) {
        status.textContent = err.message;
      }
    });
  }

  var bulkKept = document.getElementById('pk-bulk-kept');
  if (bulkKept) {
    bulkKept.addEventListener('click', function () {
      runBulk('kept');
    });
  }
  var bulkDismiss = document.getElementById('pk-bulk-dismiss');
  if (bulkDismiss) {
    bulkDismiss.addEventListener('click', function () {
      runBulk('dismiss');
    });
  }

  ageFilter = allowedValue(queryParam('pk_age'), ['all', 'fresh', 'aging', 'ancient'], 'all');
  typeFilter = allowedValue(queryParam('pk_type'), ['all', 'post', 'page'], 'all');
  statusFilter = allowedValue(queryParam('pk_status'), ['open', 'kept', 'dismissed', 'snoozed'], 'open');
  phraseFilter = queryParam('pk_phrase') || 'all';
  authorFilter = queryParam('pk_author') || 'all';
  yearFilter = queryParam('pk_year') || 'all';
  if (yearFilter !== 'all' && !/^\d{4}$/.test(yearFilter)) {
    yearFilter = 'all';
  }
  monthFilter = queryParam('pk_month') || 'all';
  if (monthFilter !== 'all' && !/^\d{4}-\d{2}$/.test(monthFilter)) {
    monthFilter = 'all';
  }
  actedFilter = queryParam('pk_acted') || 'all';
  if (actedFilter !== 'all' && !/^\d{4}-\d{2}-\d{2}$/.test(actedFilter)) {
    actedFilter = 'all';
  }
  if (actedFilter !== 'all') {
    statusFilter = 'kept';
  }
  wakeFilter = queryParam('pk_wake') || 'all';
  if (wakeFilter !== 'all' && !/^\d{4}-\d{2}-\d{2}$/.test(wakeFilter)) {
    wakeFilter = 'all';
  }
  if (wakeFilter !== 'all') {
    statusFilter = 'snoozed';
  }
  planFilter = queryParam('pk_plan') || 'all';
  if (planFilter !== 'all' && !/^\d{4}-\d{2}-\d{2}$/.test(planFilter)) {
    planFilter = 'all';
  }
  if (planFilter !== 'all') {
    statusFilter = 'open';
  }
  topicFilter = queryParam('pk_topic') || 'all';
  if (topicFilter !== 'all' && !/^[a-z0-9-]+$/.test(topicFilter)) {
    topicFilter = 'all';
  }
  followFilter = queryParam('pk_follow') || 'all';
  if (followFilter !== 'all' && !/^\d+$/.test(followFilter)) {
    followFilter = 'all';
  }
  postFilter = queryParam('pk_post') || 'all';
  if (postFilter !== 'all' && !/^\d+$/.test(postFilter)) {
    postFilter = 'all';
  }
  lagFilter = allowedValue(queryParam('pk_lag'), ['all', 'week', 'month', 'year', 'ancient'], 'all');
  if (lagFilter !== 'all') {
    statusFilter = 'kept';
  }
  whoFilter = queryParam('pk_who') || 'all';
  if (whoFilter !== 'all' && !/^\d+$/.test(whoFilter)) {
    whoFilter = 'all';
  }
  var speedQuery = queryParam('pk_speed') || '';
  if (speedQuery !== '' && /^\d+$/.test(speedQuery)) {
    authorFilter = speedQuery;
    statusFilter = 'kept';
  }
  pickChip('data-pk-age-filter', ageFilter);
  pickChip('data-pk-debt-bar', ageFilter);
  pickChip('data-pk-type-filter', typeFilter);
  pickChip('data-pk-status-filter', statusFilter);
  pickChip('data-pk-year-filter', yearFilter);
  pickChip('data-pk-month-filter', monthFilter);
  pickChip('data-pk-week-day', actedFilter);
  pickChip('data-pk-kept-day', actedFilter);
  pickChip('data-pk-wake-day', wakeFilter);
  pickChip('data-pk-plan-day', planFilter);
  pickChip('data-pk-topic', topicFilter);
  pickChip('data-pk-waiting-id', followFilter);
  pickChip('data-pk-plot-id', postFilter);
  pickChip('data-pk-lag-bar', lagFilter);
  if (topicFilter !== 'all') {
    paintTopicNote(document.querySelector('#pk-topics [data-pk-topic="' + topicFilter + '"]'));
  }
  if (followFilter !== 'all') {
    paintWaitingNote(document.querySelector('#pk-waiting [data-pk-waiting-id="' + followFilter + '"]'));
  }
  if (postFilter !== 'all') {
    paintPlotNote(document.querySelector('#pk-plot [data-pk-plot-id="' + postFilter + '"]'));
  }
  if (lagFilter !== 'all') {
    paintLagNote(document.querySelector('#pk-lag [data-pk-lag-bar="' + lagFilter + '"]'));
  }
  paintWhoChips();
  if (whoFilter !== 'all') {
    paintWhoNote(document.querySelector('#pk-who [data-pk-who-bar="' + whoFilter + '"]'));
  }
  if (actedFilter !== 'all') {
    paintKeptNote(document.querySelector('#pk-kept [data-pk-kept-day="' + actedFilter + '"]'));
  }
  if (wakeFilter !== 'all') {
    var wakeOn = document.querySelector('[data-pk-wake-day="' + wakeFilter + '"]');
    paintWakeNote(wakeOn);
  }
  if (planFilter !== 'all') {
    paintPlanNote(document.querySelector('#pk-plan [data-pk-plan-day="' + planFilter + '"]'));
  }
  if (phraseFilter !== 'all') {
    pickChip('data-pk-phrase-filter', phraseFilter);
  }
  if (authorSelect && authorFilter !== 'all') {
    authorSelect.value = authorFilter;
  }
  paintSpeedChips();
  if ('kept' === statusFilter && authorFilter !== 'all') {
    paintSpeedNote(document.querySelector('#pk-speed [data-pk-speed="' + authorFilter + '"]'));
  }

  var tabQuery = allowedValue(queryParam('pk_tab'), tabNames, '');
  if (!tabQuery) {
    if (queryParam('pk_wake') || queryParam('pk_plan')) {
      tabQuery = 'time';
    } else if (queryParam('pk_lag') || queryParam('pk_speed') || queryParam('pk_topic') || queryParam('pk_follow') || queryParam('pk_post') || queryParam('pk_who')) {
      tabQuery = 'people';
    } else {
      tabQuery = 'inbox';
    }
  }
  showTab(tabQuery);

  applyFilters();

  var fulfilPost = 0;
  var fulfilHash = '';
  var fulfilReady = false;

  function setText(el, text) {
    if (el) {
      el.textContent = text;
    }
  }

  function syncFulfilButtons() {
    var preview = document.getElementById('pk-fulfil-preview');
    var go = document.getElementById('pk-fulfil-go');
    var text = document.getElementById('pk-fulfil-text');
    var has = fulfilPost && fulfilHash && text && (text.value || '').trim();
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !fulfilReady;
    }
  }

  function markFulfilRow(hash) {
    document.querySelectorAll('#pk-fulfil-list [data-pk-fulfil-hash]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-fulfil-hash') === hash);
    });
  }

  function hideOpenRow(postId, hash) {
    document.querySelectorAll('#pk-list .pk-row').forEach(function (row) {
      if (row.getAttribute('data-pk-post') === String(postId) && row.getAttribute('data-pk-hash') === hash) {
        row.hidden = true;
      }
    });
    document.querySelectorAll('#pk-fulfil-list [data-pk-fulfil-hash="' + hash + '"]').forEach(function (btn) {
      var li = btn.closest('li');
      if (li) {
        li.hidden = true;
      }
    });
    document.querySelectorAll('#pk-point-open [data-pk-point-hash="' + hash + '"]').forEach(function (btn) {
      if (btn.getAttribute('data-pk-point-post') === String(postId)) {
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
      }
    });
    document.querySelectorAll('#pk-retire-list [data-pk-retire-hash="' + hash + '"]').forEach(function (btn) {
      if (btn.getAttribute('data-pk-retire-post') === String(postId)) {
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
      }
    });
    document.querySelectorAll('#pk-link-open [data-pk-link-hash="' + hash + '"]').forEach(function (btn) {
      if (btn.getAttribute('data-pk-link-post') === String(postId)) {
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
      }
    });
  }

  function addFulfilUndo(postId, hash, title) {
    var box = document.getElementById('pk-fulfil-done');
    if (!box) {
      return;
    }
    var li = document.createElement('li');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-score-btn';
    btn.setAttribute('data-pk-fulfil-undo', '');
    btn.setAttribute('data-pk-fulfil-post', String(postId));
    btn.setAttribute('data-pk-fulfil-hash', hash);
    btn.textContent = (strings.fulfilUndo || 'Undo public keep') + ' · ' + (title || '');
    li.appendChild(btn);
    box.appendChild(li);
  }

  document.querySelectorAll('#pk-fulfil-list [data-pk-fulfil-hash]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      fulfilPost = parseInt(btn.getAttribute('data-pk-fulfil-post') || '0', 10) || 0;
      fulfilHash = btn.getAttribute('data-pk-fulfil-hash') || '';
      fulfilReady = false;
      markFulfilRow(fulfilHash);
      syncFulfilButtons();
    });
  });

  var fulfilText = document.getElementById('pk-fulfil-text');
  if (fulfilText) {
    fulfilText.addEventListener('input', function () {
      fulfilReady = false;
      syncFulfilButtons();
    });
  }

  var fulfilPreview = document.getElementById('pk-fulfil-preview');
  if (fulfilPreview) {
    fulfilPreview.addEventListener('click', function () {
      var text = document.getElementById('pk-fulfil-text');
      var note = text ? (text.value || '').trim() : '';
      if (!fulfilPost || !fulfilHash || !note) {
        setText(document.getElementById('pk-fulfil-note'), strings.fulfilNeed || '');
        return;
      }
      setText(document.getElementById('pk-fulfil-note'), '…');
      rest('/fulfil-preview', { post_id: fulfilPost, hash: fulfilHash, note: note }).then(function (data) {
        setText(document.getElementById('pk-fulfil-note'), data.note || '');
        setText(document.getElementById('pk-fulfil-kicker'), data.kicker || '');
        setText(document.getElementById('pk-fulfil-copy'), data.text || '');
        var kicker = document.getElementById('pk-fulfil-kicker');
        var copy = document.getElementById('pk-fulfil-copy');
        if (kicker) {
          kicker.hidden = !(data.kicker || '');
        }
        if (copy) {
          copy.hidden = !(data.text || '');
        }
        fulfilReady = true;
        syncFulfilButtons();
      }).catch(function (err) {
        fulfilReady = false;
        setText(document.getElementById('pk-fulfil-note'), err.message);
        syncFulfilButtons();
      });
    });
  }

  var fulfilGo = document.getElementById('pk-fulfil-go');
  if (fulfilGo) {
    fulfilGo.addEventListener('click', function () {
      var text = document.getElementById('pk-fulfil-text');
      var note = text ? (text.value || '').trim() : '';
      if (!fulfilPost || !fulfilHash || !note || !fulfilReady) {
        setText(document.getElementById('pk-fulfil-note'), strings.fulfilNeed || '');
        return;
      }
      setText(document.getElementById('pk-fulfil-note'), '…');
      rest('/fulfil', { post_id: fulfilPost, hash: fulfilHash, note: note }).then(function (data) {
        setText(document.getElementById('pk-fulfil-note'), data.note || '');
        hideOpenRow(fulfilPost, fulfilHash);
        addFulfilUndo(fulfilPost, fulfilHash, data.title || '');
        fulfilReady = false;
        syncFulfilButtons();
      }).catch(function (err) {
        setText(document.getElementById('pk-fulfil-note'), err.message);
      });
    });
  }

  var fulfilDone = document.getElementById('pk-fulfil-done');
  if (fulfilDone) {
    fulfilDone.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pk-fulfil-undo]');
      if (!btn || !fulfilDone.contains(btn)) {
        return;
      }
      var postId = parseInt(btn.getAttribute('data-pk-fulfil-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-fulfil-hash') || '';
      if (!postId || !hash) {
        return;
      }
      setText(document.getElementById('pk-fulfil-note'), '…');
      rest('/fulfil-undo', { post_id: postId, hash: hash }).then(function (data) {
        setText(document.getElementById('pk-fulfil-note'), data.note || '');
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
        var kicker = document.getElementById('pk-fulfil-kicker');
        var copy = document.getElementById('pk-fulfil-copy');
        if (kicker) {
          kicker.hidden = true;
        }
        if (copy) {
          copy.hidden = true;
        }
      }).catch(function (err) {
        setText(document.getElementById('pk-fulfil-note'), err.message);
      });
    });
  }

  syncFulfilButtons();

  var pointPost = 0;
  var pointHash = '';
  var pointAnswer = 0;
  var pointReady = false;

  function syncPointButtons() {
    var preview = document.getElementById('pk-point-preview');
    var go = document.getElementById('pk-point-go');
    var has = pointPost && pointHash && pointAnswer;
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !pointReady;
    }
  }

  function markPointOpen(hash) {
    document.querySelectorAll('#pk-point-open [data-pk-point-hash]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-point-hash') === hash);
    });
  }

  function markPointAnswer(id) {
    document.querySelectorAll('#pk-point-posts [data-pk-point-answer]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-point-answer') === String(id));
    });
  }

  function addPointUndo(postId, hash, title) {
    var box = document.getElementById('pk-point-done');
    if (!box) {
      return;
    }
    var li = document.createElement('li');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-score-btn';
    btn.setAttribute('data-pk-point-undo', '');
    btn.setAttribute('data-pk-point-post', String(postId));
    btn.setAttribute('data-pk-point-hash', hash);
    btn.textContent = (strings.pointUndo || 'Undo pointer') + ' · ' + (title || '');
    li.appendChild(btn);
    box.appendChild(li);
  }

  document.querySelectorAll('#pk-point-open [data-pk-point-hash]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      pointPost = parseInt(btn.getAttribute('data-pk-point-post') || '0', 10) || 0;
      pointHash = btn.getAttribute('data-pk-point-hash') || '';
      pointReady = false;
      markPointOpen(pointHash);
      syncPointButtons();
    });
  });

  document.querySelectorAll('#pk-point-posts [data-pk-point-answer]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      pointAnswer = parseInt(btn.getAttribute('data-pk-point-answer') || '0', 10) || 0;
      pointReady = false;
      markPointAnswer(pointAnswer);
      syncPointButtons();
    });
  });

  var pointPreview = document.getElementById('pk-point-preview');
  if (pointPreview) {
    pointPreview.addEventListener('click', function () {
      if (!pointPost || !pointHash || !pointAnswer) {
        setText(document.getElementById('pk-point-note'), strings.pointNeed || '');
        return;
      }
      setText(document.getElementById('pk-point-note'), '…');
      rest('/point-preview', { post_id: pointPost, hash: pointHash, answer: pointAnswer }).then(function (data) {
        setText(document.getElementById('pk-point-note'), data.note || '');
        setText(document.getElementById('pk-point-kicker'), data.kicker || '');
        setText(document.getElementById('pk-point-copy'), data.answerTitle || '');
        var kicker = document.getElementById('pk-point-kicker');
        var copy = document.getElementById('pk-point-copy');
        if (kicker) {
          kicker.hidden = !(data.kicker || '');
        }
        if (copy) {
          copy.hidden = !(data.answerTitle || '');
        }
        pointReady = !data.same;
        syncPointButtons();
      }).catch(function (err) {
        pointReady = false;
        setText(document.getElementById('pk-point-note'), err.message);
        syncPointButtons();
      });
    });
  }

  var pointGo = document.getElementById('pk-point-go');
  if (pointGo) {
    pointGo.addEventListener('click', function () {
      if (!pointPost || !pointHash || !pointAnswer || !pointReady) {
        setText(document.getElementById('pk-point-note'), strings.pointNeed || '');
        return;
      }
      setText(document.getElementById('pk-point-note'), '…');
      rest('/point', { post_id: pointPost, hash: pointHash, answer: pointAnswer }).then(function (data) {
        setText(document.getElementById('pk-point-note'), data.note || '');
        hideOpenRow(pointPost, pointHash);
        addPointUndo(pointPost, pointHash, data.title || '');
        pointReady = false;
        syncPointButtons();
      }).catch(function (err) {
        setText(document.getElementById('pk-point-note'), err.message);
      });
    });
  }

  var pointDone = document.getElementById('pk-point-done');
  if (pointDone) {
    pointDone.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pk-point-undo]');
      if (!btn || !pointDone.contains(btn)) {
        return;
      }
      var postId = parseInt(btn.getAttribute('data-pk-point-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-point-hash') || '';
      if (!postId || !hash) {
        return;
      }
      setText(document.getElementById('pk-point-note'), '…');
      rest('/point-undo', { post_id: postId, hash: hash }).then(function (data) {
        setText(document.getElementById('pk-point-note'), data.note || '');
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
        var kicker = document.getElementById('pk-point-kicker');
        var copy = document.getElementById('pk-point-copy');
        if (kicker) {
          kicker.hidden = true;
        }
        if (copy) {
          copy.hidden = true;
        }
      }).catch(function (err) {
        setText(document.getElementById('pk-point-note'), err.message);
      });
    });
  }

  syncPointButtons();

  var retirePost = 0;
  var retireHash = '';
  var retireReady = false;

  function syncRetireButtons() {
    var preview = document.getElementById('pk-retire-preview');
    var go = document.getElementById('pk-retire-go');
    if (preview) {
      preview.disabled = !(retirePost && retireHash);
    }
    if (go) {
      go.disabled = !retireReady;
    }
  }

  function markRetireRow(hash) {
    document.querySelectorAll('#pk-retire-list [data-pk-retire-hash]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-retire-hash') === hash);
    });
  }

  function addRetireUndo(postId, hash, title) {
    var box = document.getElementById('pk-retire-done');
    if (!box) {
      return;
    }
    var li = document.createElement('li');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-score-btn';
    btn.setAttribute('data-pk-retire-undo', '');
    btn.setAttribute('data-pk-retire-post', String(postId));
    btn.setAttribute('data-pk-retire-hash', hash);
    btn.textContent = (strings.retireUndo || 'Undo retirement') + ' · ' + (title || '');
    li.appendChild(btn);
    box.appendChild(li);
  }

  document.querySelectorAll('#pk-retire-list [data-pk-retire-hash]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      retirePost = parseInt(btn.getAttribute('data-pk-retire-post') || '0', 10) || 0;
      retireHash = btn.getAttribute('data-pk-retire-hash') || '';
      retireReady = false;
      markRetireRow(retireHash);
      syncRetireButtons();
    });
  });

  var retireText = document.getElementById('pk-retire-text');
  if (retireText) {
    retireText.addEventListener('input', function () {
      retireReady = false;
      syncRetireButtons();
    });
  }

  var retirePreview = document.getElementById('pk-retire-preview');
  if (retirePreview) {
    retirePreview.addEventListener('click', function () {
      var text = document.getElementById('pk-retire-text');
      var note = text ? (text.value || '').trim() : '';
      if (!retirePost || !retireHash || !note) {
        setText(document.getElementById('pk-retire-note'), strings.retireNeed || '');
        return;
      }
      setText(document.getElementById('pk-retire-note'), '…');
      rest('/retire-preview', { post_id: retirePost, hash: retireHash, note: note }).then(function (data) {
        setText(document.getElementById('pk-retire-note'), data.note || '');
        setText(document.getElementById('pk-retire-kicker'), data.kicker || '');
        setText(document.getElementById('pk-retire-copy'), data.text || '');
        var kicker = document.getElementById('pk-retire-kicker');
        var copy = document.getElementById('pk-retire-copy');
        if (kicker) {
          kicker.hidden = !(data.kicker || '');
        }
        if (copy) {
          copy.hidden = !(data.text || '');
        }
        retireReady = !data.same;
        syncRetireButtons();
      }).catch(function (err) {
        retireReady = false;
        setText(document.getElementById('pk-retire-note'), err.message);
        syncRetireButtons();
      });
    });
  }

  var retireGo = document.getElementById('pk-retire-go');
  if (retireGo) {
    retireGo.addEventListener('click', function () {
      var text = document.getElementById('pk-retire-text');
      var note = text ? (text.value || '').trim() : '';
      if (!retirePost || !retireHash || !note || !retireReady) {
        setText(document.getElementById('pk-retire-note'), strings.retireNeed || '');
        return;
      }
      setText(document.getElementById('pk-retire-note'), '…');
      rest('/retire', { post_id: retirePost, hash: retireHash, note: note }).then(function (data) {
        setText(document.getElementById('pk-retire-note'), data.note || '');
        hideOpenRow(retirePost, retireHash);
        addRetireUndo(retirePost, retireHash, data.title || '');
        retireReady = false;
        syncRetireButtons();
      }).catch(function (err) {
        setText(document.getElementById('pk-retire-note'), err.message);
      });
    });
  }

  var retireDone = document.getElementById('pk-retire-done');
  if (retireDone) {
    retireDone.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pk-retire-undo]');
      if (!btn || !retireDone.contains(btn)) {
        return;
      }
      var postId = parseInt(btn.getAttribute('data-pk-retire-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-retire-hash') || '';
      if (!postId || !hash) {
        return;
      }
      setText(document.getElementById('pk-retire-note'), '…');
      rest('/retire-undo', { post_id: postId, hash: hash }).then(function (data) {
        setText(document.getElementById('pk-retire-note'), data.note || '');
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
        var kicker = document.getElementById('pk-retire-kicker');
        var copy = document.getElementById('pk-retire-copy');
        if (kicker) {
          kicker.hidden = true;
        }
        if (copy) {
          copy.hidden = true;
        }
      }).catch(function (err) {
        setText(document.getElementById('pk-retire-note'), err.message);
      });
    });
  }

  syncRetireButtons();

  var linkPost = 0;
  var linkHash = '';
  var linkAnswer = 0;
  var linkReady = false;

  function syncLinkButtons() {
    var preview = document.getElementById('pk-link-preview');
    var go = document.getElementById('pk-link-go');
    var has = linkPost && linkHash && linkAnswer;
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !linkReady;
    }
  }

  function markLinkOpen(hash) {
    document.querySelectorAll('#pk-link-open [data-pk-link-hash]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-link-hash') === hash);
    });
  }

  function markLinkAnswer(id) {
    document.querySelectorAll('#pk-link-posts [data-pk-link-answer]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pk-link-answer') === String(id));
    });
  }

  function addLinkUndo(postId, hash, title) {
    var box = document.getElementById('pk-link-done');
    if (!box) {
      return;
    }
    var li = document.createElement('li');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-score-btn';
    btn.setAttribute('data-pk-link-undo', '');
    btn.setAttribute('data-pk-link-post', String(postId));
    btn.setAttribute('data-pk-link-hash', hash);
    btn.textContent = (strings.linkUndo || 'Undo answer link') + ' · ' + (title || '');
    li.appendChild(btn);
    box.appendChild(li);
  }

  document.querySelectorAll('#pk-link-open [data-pk-link-hash]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      linkPost = parseInt(btn.getAttribute('data-pk-link-post') || '0', 10) || 0;
      linkHash = btn.getAttribute('data-pk-link-hash') || '';
      linkReady = false;
      markLinkOpen(linkHash);
      syncLinkButtons();
    });
  });

  document.querySelectorAll('#pk-link-posts [data-pk-link-answer]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      linkAnswer = parseInt(btn.getAttribute('data-pk-link-answer') || '0', 10) || 0;
      linkReady = false;
      markLinkAnswer(linkAnswer);
      syncLinkButtons();
    });
  });

  var linkPreview = document.getElementById('pk-link-preview');
  if (linkPreview) {
    linkPreview.addEventListener('click', function () {
      if (!linkPost || !linkHash || !linkAnswer) {
        setText(document.getElementById('pk-link-note'), strings.linkNeed || '');
        return;
      }
      setText(document.getElementById('pk-link-note'), '…');
      rest('/link-preview', { post_id: linkPost, hash: linkHash, answer: linkAnswer }).then(function (data) {
        setText(document.getElementById('pk-link-note'), data.note || '');
        setText(document.getElementById('pk-link-kicker'), data.kicker || '');
        setText(document.getElementById('pk-link-copy'), data.answerTitle || '');
        var kicker = document.getElementById('pk-link-kicker');
        var copy = document.getElementById('pk-link-copy');
        if (kicker) {
          kicker.hidden = !(data.kicker || '');
        }
        if (copy) {
          copy.hidden = !(data.answerTitle || '');
        }
        linkReady = !data.same;
        syncLinkButtons();
      }).catch(function (err) {
        linkReady = false;
        setText(document.getElementById('pk-link-note'), err.message);
        syncLinkButtons();
      });
    });
  }

  var linkGo = document.getElementById('pk-link-go');
  if (linkGo) {
    linkGo.addEventListener('click', function () {
      if (!linkPost || !linkHash || !linkAnswer || !linkReady) {
        setText(document.getElementById('pk-link-note'), strings.linkNeed || '');
        return;
      }
      setText(document.getElementById('pk-link-note'), '…');
      rest('/link', { post_id: linkPost, hash: linkHash, answer: linkAnswer }).then(function (data) {
        setText(document.getElementById('pk-link-note'), data.note || '');
        hideOpenRow(linkPost, linkHash);
        addLinkUndo(linkPost, linkHash, data.title || '');
        linkReady = false;
        syncLinkButtons();
      }).catch(function (err) {
        setText(document.getElementById('pk-link-note'), err.message);
      });
    });
  }

  var linkDone = document.getElementById('pk-link-done');
  if (linkDone) {
    linkDone.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pk-link-undo]');
      if (!btn || !linkDone.contains(btn)) {
        return;
      }
      var postId = parseInt(btn.getAttribute('data-pk-link-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-link-hash') || '';
      if (!postId || !hash) {
        return;
      }
      setText(document.getElementById('pk-link-note'), '…');
      rest('/link-undo', { post_id: postId, hash: hash }).then(function (data) {
        setText(document.getElementById('pk-link-note'), data.note || '');
        var li = btn.closest('li');
        if (li) {
          li.hidden = true;
        }
        var kicker = document.getElementById('pk-link-kicker');
        var copy = document.getElementById('pk-link-copy');
        if (kicker) {
          kicker.hidden = true;
        }
        if (copy) {
          copy.hidden = true;
        }
      }).catch(function (err) {
        setText(document.getElementById('pk-link-note'), err.message);
      });
    });
  }

  syncLinkButtons();

  var boardPost = 0;
  var boardHash = '';
  var boardFrom = '';
  var boardLane = '';
  var boardReady = false;
  var boardSaved = 0;

  function syncBoardButtons() {
    var has = boardPost > 0 && boardHash && boardLane && boardLane !== boardFrom;
    var preview = document.getElementById('pk-board-preview');
    var go = document.getElementById('pk-board-go');
    var undo = document.getElementById('pk-board-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !boardReady || !has;
    }
    if (undo) {
      undo.disabled = boardSaved <= 0;
    }
  }

  function markBoardCard() {
    document.querySelectorAll('#pk-board [data-pk-board-card]').forEach(function (btn) {
      var on = btn.getAttribute('data-pk-board-post') === String(boardPost) && btn.getAttribute('data-pk-board-hash') === boardHash;
      btn.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#pk-board [data-pk-board-lane]').forEach(function (lane) {
      lane.classList.toggle('is-drop', lane.getAttribute('data-pk-board-lane') === boardLane);
    });
  }

  function bindBoardCard(btn) {
    btn.addEventListener('click', function () {
      boardPost = parseInt(btn.getAttribute('data-pk-board-post') || '0', 10) || 0;
      boardHash = btn.getAttribute('data-pk-board-hash') || '';
      boardFrom = btn.getAttribute('data-pk-board-from') || '';
      boardReady = false;
      if (boardLane === boardFrom) {
        boardLane = '';
      }
      markBoardCard();
      syncBoardButtons();
    });
    btn.addEventListener('dragstart', function (ev) {
      boardPost = parseInt(btn.getAttribute('data-pk-board-post') || '0', 10) || 0;
      boardHash = btn.getAttribute('data-pk-board-hash') || '';
      boardFrom = btn.getAttribute('data-pk-board-from') || '';
      boardReady = false;
      if (ev.dataTransfer) {
        ev.dataTransfer.setData('text/plain', String(boardPost) + '\n' + boardHash);
        ev.dataTransfer.effectAllowed = 'move';
      }
      markBoardCard();
      syncBoardButtons();
    });
  }

  function bindBoardLane(lane) {
    lane.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-pk-board-card]')) {
        return;
      }
      var next = lane.getAttribute('data-pk-board-lane') || '';
      if (!next || next === boardFrom) {
        return;
      }
      boardLane = next;
      boardReady = false;
      markBoardCard();
      syncBoardButtons();
    });
    lane.addEventListener('dragover', function (ev) {
      ev.preventDefault();
      if (ev.dataTransfer) {
        ev.dataTransfer.dropEffect = 'move';
      }
    });
    lane.addEventListener('drop', function (ev) {
      ev.preventDefault();
      var next = lane.getAttribute('data-pk-board-lane') || '';
      if (!next || next === boardFrom) {
        return;
      }
      boardLane = next;
      boardReady = false;
      markBoardCard();
      syncBoardButtons();
    });
  }

  function renderBoard(data) {
    var box = document.getElementById('pk-board-lanes');
    if (!box) {
      return;
    }
    box.textContent = '';
    (data.lanes || []).forEach(function (lane) {
      var section = document.createElement('section');
      section.className = 'pk-board-lane';
      section.setAttribute('data-pk-board-lane', lane.key || '');
      var heading = document.createElement('h3');
      heading.textContent = lane.label || '';
      section.appendChild(heading);
      var stack = document.createElement('div');
      stack.className = 'pk-board-stack';
      (lane.items || []).forEach(function (item) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pk-board-card';
        btn.draggable = true;
        btn.setAttribute('data-pk-board-card', '');
        btn.setAttribute('data-pk-board-post', String(item.id || ''));
        btn.setAttribute('data-pk-board-hash', item.hash || '');
        btn.setAttribute('data-pk-board-from', item.lane || '');
        var name = document.createElement('strong');
        name.textContent = item.title || ('#' + String(item.id || ''));
        btn.appendChild(name);
        var age = document.createElement('span');
        age.textContent = item.age || '';
        btn.appendChild(age);
        bindBoardCard(btn);
        stack.appendChild(btn);
      });
      section.appendChild(stack);
      bindBoardLane(section);
      box.appendChild(section);
    });
    markBoardCard();
    syncBoardButtons();
  }

  document.querySelectorAll('#pk-board [data-pk-board-card]').forEach(bindBoardCard);
  document.querySelectorAll('#pk-board [data-pk-board-lane]').forEach(bindBoardLane);

  var boardScan = document.getElementById('pk-board-scan');
  if (boardScan) {
    boardScan.addEventListener('click', function () {
      setText(document.getElementById('pk-board-note'), '…');
      restGet('/board').then(function (data) {
        setText(document.getElementById('pk-board-note'), '');
        renderBoard(data);
      }).catch(function (err) {
        setText(document.getElementById('pk-board-note'), err.message);
      });
    });
  }

  var boardPreview = document.getElementById('pk-board-preview');
  if (boardPreview) {
    boardPreview.addEventListener('click', function () {
      if (!boardPost || !boardHash || !boardLane || boardLane === boardFrom) {
        setText(document.getElementById('pk-board-note'), strings.boardNeed || '');
        return;
      }
      setText(document.getElementById('pk-board-note'), '…');
      rest('/board-preview', { post_id: boardPost, hash: boardHash, lane: boardLane }).then(function (data) {
        setText(document.getElementById('pk-board-note'), data.note || '');
        var copy = document.getElementById('pk-board-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        boardReady = true;
        syncBoardButtons();
      }).catch(function (err) {
        boardReady = false;
        setText(document.getElementById('pk-board-note'), err.message);
        syncBoardButtons();
      });
    });
  }

  var boardGo = document.getElementById('pk-board-go');
  if (boardGo) {
    boardGo.addEventListener('click', function () {
      if (!boardPost || !boardHash || !boardLane || !boardReady || boardLane === boardFrom) {
        setText(document.getElementById('pk-board-note'), strings.boardNeed || '');
        return;
      }
      setText(document.getElementById('pk-board-note'), '…');
      rest('/board', { post_id: boardPost, hash: boardHash, lane: boardLane }).then(function (data) {
        setText(document.getElementById('pk-board-note'), data.note || '');
        var copy = document.getElementById('pk-board-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.title || '';
        }
        boardSaved = 1;
        boardReady = false;
        boardFrom = data.to || boardLane;
        boardLane = '';
        hideOpenRow(boardPost, boardHash);
        renderBoard({ lanes: data.lanes || [] });
      }).catch(function (err) {
        setText(document.getElementById('pk-board-note'), err.message);
      });
    });
  }

  var boardUndo = document.getElementById('pk-board-undo');
  if (boardUndo) {
    boardUndo.addEventListener('click', function () {
      if (boardSaved <= 0) {
        return;
      }
      setText(document.getElementById('pk-board-note'), '…');
      rest('/board-undo', { n: boardSaved }).then(function (data) {
        setText(document.getElementById('pk-board-note'), data.note || '');
        var copy = document.getElementById('pk-board-copy');
        if (copy) {
          copy.hidden = true;
        }
        boardSaved = 0;
        boardReady = false;
        boardPost = 0;
        boardHash = '';
        boardFrom = '';
        boardLane = '';
        renderBoard({ lanes: data.lanes || [] });
      }).catch(function (err) {
        setText(document.getElementById('pk-board-note'), err.message);
      });
    });
  }

  syncBoardButtons();

  var briefRun = [];
  var briefReady = false;
  var briefSaved = 0;

  function briefPicks() {
    return briefRun.map(function (item) {
      return { post_id: item.post, hash: item.hash };
    });
  }

  function syncBriefButtons() {
    var has = briefRun.length > 0;
    var preview = document.getElementById('pk-brief-preview');
    var go = document.getElementById('pk-brief-go');
    var undo = document.getElementById('pk-brief-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !briefReady || !has;
    }
    if (undo) {
      undo.disabled = briefSaved <= 0;
    }
  }

  function markBriefSelection() {
    var keys = {};
    briefRun.forEach(function (item) {
      keys[String(item.post) + ':' + item.hash] = true;
    });
    document.querySelectorAll('#pk-brief-pool [data-pk-brief-post]').forEach(function (btn) {
      var key = (btn.getAttribute('data-pk-brief-post') || '') + ':' + (btn.getAttribute('data-pk-brief-hash') || '');
      btn.classList.toggle('is-on', !!keys[key]);
    });
  }

  function renderBriefRun() {
    var box = document.getElementById('pk-brief-run');
    if (!box) {
      return;
    }
    box.textContent = '';
    briefRun.forEach(function (item, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pk-brief-ticket is-on';
      btn.setAttribute('data-pk-brief-post', String(item.post || 0));
      btn.setAttribute('data-pk-brief-hash', item.hash || '');
      var em = document.createElement('em');
      em.textContent = String(i + 1);
      btn.appendChild(em);
      var title = document.createElement('strong');
      title.textContent = item.title || ('#' + String(item.post || ''));
      btn.appendChild(title);
      var who = document.createElement('span');
      who.textContent = item.who || '';
      btn.appendChild(who);
      btn.addEventListener('click', function () {
        briefRun.splice(i, 1);
        briefReady = false;
        renderBriefRun();
        markBriefSelection();
        syncBriefButtons();
      });
      box.appendChild(btn);
    });
  }

  function addBriefPick(post, hash, title, who) {
    var at = -1;
    briefRun.forEach(function (item, i) {
      if (item.post === post && item.hash === hash) {
        at = i;
      }
    });
    if (at !== -1) {
      briefRun.splice(at, 1);
    } else if (briefRun.length < 8) {
      briefRun.push({ post: post, hash: hash, title: title, who: who });
    }
    briefReady = false;
    renderBriefRun();
    markBriefSelection();
    syncBriefButtons();
  }

  function bindBriefPool(btn) {
    btn.addEventListener('click', function () {
      var post = parseInt(btn.getAttribute('data-pk-brief-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-brief-hash') || '';
      if (!post || !hash) {
        return;
      }
      var title = '';
      var who = '';
      var strong = btn.querySelector('strong');
      var spans = btn.querySelectorAll('span');
      if (strong) {
        title = strong.textContent || '';
      }
      if (spans.length) {
        who = spans[0].textContent || '';
      }
      addBriefPick(post, hash, title, who);
    });
  }

  function renderBrief(data) {
    var pool = document.getElementById('pk-brief-pool');
    var story = document.getElementById('pk-brief-story');
    if (story) {
      story.textContent = (data && data.story) || '';
    }
    if (pool) {
      pool.textContent = '';
      ((data && data.pool) || []).forEach(function (item) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pk-brief-ticket';
        btn.setAttribute('data-pk-brief-post', String(item.id || 0));
        btn.setAttribute('data-pk-brief-hash', item.hash || '');
        var title = document.createElement('strong');
        title.textContent = item.title || ('#' + String(item.id || ''));
        btn.appendChild(title);
        var who = document.createElement('span');
        who.textContent = item.who || '';
        btn.appendChild(who);
        var age = document.createElement('span');
        age.textContent = item.age || '';
        btn.appendChild(age);
        bindBriefPool(btn);
        pool.appendChild(btn);
      });
    }
    briefRun = ((data && data.run) || []).map(function (item) {
      return {
        post: item.id || 0,
        hash: item.hash || '',
        title: item.title || '',
        who: item.who || ''
      };
    });
    if (data && data.undo) {
      briefSaved = 1;
    }
    renderBriefRun();
    markBriefSelection();
    syncBriefButtons();
  }

  document.querySelectorAll('#pk-brief-pool [data-pk-brief-post]').forEach(bindBriefPool);
  document.querySelectorAll('#pk-brief-run [data-pk-brief-post]').forEach(function (btn) {
    briefRun.push({
      post: parseInt(btn.getAttribute('data-pk-brief-post') || '0', 10) || 0,
      hash: btn.getAttribute('data-pk-brief-hash') || '',
      title: (btn.querySelector('strong') && btn.querySelector('strong').textContent) || '',
      who: (btn.querySelector('span') && btn.querySelector('span').textContent) || ''
    });
  });
  renderBriefRun();
  markBriefSelection();

  var briefScan = document.getElementById('pk-brief-scan');
  if (briefScan) {
    briefScan.addEventListener('click', function () {
      setText(document.getElementById('pk-brief-note'), '…');
      restGet('/brief').then(function (data) {
        setText(document.getElementById('pk-brief-note'), '');
        renderBrief(data);
      }).catch(function (err) {
        setText(document.getElementById('pk-brief-note'), err.message);
      });
    });
  }

  var briefPreview = document.getElementById('pk-brief-preview');
  if (briefPreview) {
    briefPreview.addEventListener('click', function () {
      if (!briefRun.length) {
        setText(document.getElementById('pk-brief-note'), strings.briefNeed || '');
        return;
      }
      setText(document.getElementById('pk-brief-note'), '…');
      rest('/brief-preview', { picks: briefPicks() }).then(function (data) {
        setText(document.getElementById('pk-brief-note'), data.note || '');
        var copy = document.getElementById('pk-brief-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        briefReady = true;
        syncBriefButtons();
      }).catch(function (err) {
        briefReady = false;
        setText(document.getElementById('pk-brief-note'), err.message);
        syncBriefButtons();
      });
    });
  }

  var briefGo = document.getElementById('pk-brief-go');
  if (briefGo) {
    briefGo.addEventListener('click', function () {
      if (!briefRun.length || !briefReady) {
        setText(document.getElementById('pk-brief-note'), strings.briefNeed || '');
        return;
      }
      setText(document.getElementById('pk-brief-note'), '…');
      rest('/brief', { picks: briefPicks() }).then(function (data) {
        setText(document.getElementById('pk-brief-note'), data.note || '');
        var copy = document.getElementById('pk-brief-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        briefSaved = 1;
        briefReady = false;
        if (data.story) {
          setText(document.getElementById('pk-brief-story'), data.story);
        }
        syncBriefButtons();
      }).catch(function (err) {
        setText(document.getElementById('pk-brief-note'), err.message);
      });
    });
  }

  var briefUndo = document.getElementById('pk-brief-undo');
  if (briefUndo) {
    briefUndo.addEventListener('click', function () {
      if (briefSaved <= 0) {
        return;
      }
      setText(document.getElementById('pk-brief-note'), '…');
      rest('/brief-undo', { n: briefSaved }).then(function (data) {
        setText(document.getElementById('pk-brief-note'), data.note || '');
        var copy = document.getElementById('pk-brief-copy');
        if (copy) {
          copy.hidden = true;
          copy.textContent = '';
        }
        briefSaved = data.undo ? 1 : 0;
        briefReady = false;
        renderBrief({
          pool: Array.prototype.slice.call(document.querySelectorAll('#pk-brief-pool [data-pk-brief-post]')).map(function (btn) {
            var spans = btn.querySelectorAll('span');
            return {
              id: parseInt(btn.getAttribute('data-pk-brief-post') || '0', 10) || 0,
              hash: btn.getAttribute('data-pk-brief-hash') || '',
              title: (btn.querySelector('strong') && btn.querySelector('strong').textContent) || '',
              who: spans[0] ? spans[0].textContent : '',
              age: spans[1] ? spans[1].textContent : ''
            };
          }),
          run: data.run || [],
          story: data.story || '',
          undo: data.undo
        });
      }).catch(function (err) {
        setText(document.getElementById('pk-brief-note'), err.message);
      });
    });
  }

  var briefCopyBtn = document.getElementById('pk-brief-copy-btn');
  if (briefCopyBtn) {
    briefCopyBtn.addEventListener('click', function () {
      var copy = document.getElementById('pk-brief-copy');
      var text = copy && copy.textContent ? copy.textContent : '';
      if (text && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text);
      }
      setText(document.getElementById('pk-brief-note'), strings.briefCopied || '');
    });
  }

  syncBriefButtons();

  var pressLead = 0;
  var pressHash = '';
  var pressReady = false;
  var pressSaved = false;

  function syncPressButtons() {
    var has = pressLead > 0 && pressHash !== '';
    var preview = document.getElementById('pk-press-preview');
    var go = document.getElementById('pk-press-go');
    var undo = document.getElementById('pk-press-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !pressReady || !has;
    }
    if (undo) {
      undo.disabled = !pressSaved;
    }
  }

  function markPressLead() {
    document.querySelectorAll('#pk-press-pool [data-pk-press-post]').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-pk-press-post') || '0', 10);
      var hash = btn.getAttribute('data-pk-press-hash') || '';
      if (id === pressLead && hash === pressHash) {
        btn.classList.add('is-on');
      } else {
        btn.classList.remove('is-on');
      }
    });
  }

  function pressCard(item, extra) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-press-ticket' + (extra || '');
    btn.setAttribute('data-pk-press-post', String(item.id || item.post || 0));
    btn.setAttribute('data-pk-press-hash', item.hash || '');
    var title = document.createElement('strong');
    title.textContent = item.title || '';
    btn.appendChild(title);
    var who = document.createElement('span');
    who.textContent = item.who || '';
    btn.appendChild(who);
    var age = document.createElement('span');
    age.textContent = item.age || '';
    btn.appendChild(age);
    return btn;
  }

  function renderPressLead(lead) {
    var slot = document.getElementById('pk-press-lead-slot');
    if (!slot) {
      return;
    }
    slot.textContent = '';
    if (!lead || !lead.id) {
      var empty = document.createElement('p');
      empty.className = 'pk-empty';
      empty.textContent = strings.pressNeed || 'Pick a front-page title first.';
      slot.appendChild(empty);
      return;
    }
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pk-press-lead is-on';
    btn.setAttribute('data-pk-press-post', String(lead.id || 0));
    btn.setAttribute('data-pk-press-hash', lead.hash || '');
    var em = document.createElement('em');
    em.textContent = strings.pressLead || 'Lead';
    var title = document.createElement('strong');
    title.textContent = lead.title || '';
    var meta = document.createElement('span');
    meta.textContent = (lead.who || '') + ' · ' + (lead.age || '');
    btn.appendChild(em);
    btn.appendChild(title);
    btn.appendChild(meta);
    slot.appendChild(btn);
  }

  function renderPressColumns(cols) {
    var box = document.getElementById('pk-press-cols-slot');
    if (!box) {
      return;
    }
    box.textContent = '';
    (cols || []).forEach(function (item) {
      var p = document.createElement('p');
      p.className = 'pk-press-col-card';
      p.setAttribute('data-pk-press-col', String(item.id || 0));
      var title = document.createElement('strong');
      title.textContent = item.title || '';
      var age = document.createElement('span');
      age.textContent = item.age || '';
      p.appendChild(title);
      p.appendChild(age);
      box.appendChild(p);
    });
  }

  function renderPressKept(kept) {
    var box = document.getElementById('pk-press-late-slot');
    if (!box) {
      return;
    }
    box.textContent = '';
    (kept || []).forEach(function (item) {
      var span = document.createElement('span');
      span.setAttribute('data-pk-press-kept', String(item.id || 0));
      span.textContent = item.title || '';
      box.appendChild(span);
    });
  }

  function bindPressPool(btn) {
    btn.addEventListener('click', function () {
      var id = parseInt(btn.getAttribute('data-pk-press-post') || '0', 10) || 0;
      var hash = btn.getAttribute('data-pk-press-hash') || '';
      if (!id || !hash) {
        return;
      }
      pressLead = id;
      pressHash = hash;
      pressReady = false;
      markPressLead();
      syncPressButtons();
    });
  }

  function renderPress(data) {
    var pool = document.getElementById('pk-press-pool');
    var story = document.getElementById('pk-press-story');
    if (story && data && data.story) {
      story.textContent = data.story;
    }
    var brand = document.getElementById('pk-press-brand');
    if (brand && data && data.masthead) {
      brand.textContent = data.masthead;
    }
    var date = document.getElementById('pk-press-date');
    if (date && data && data.date) {
      date.textContent = data.date;
    }
    renderPressLead(data && data.lead);
    renderPressColumns(data && data.columns);
    renderPressKept(data && data.kept);
    pressSaved = !!(data && data.undo);
    if (data && data.lead && data.lead.id) {
      pressLead = data.lead.id;
      pressHash = data.lead.hash || '';
    }
    if (!pool) {
      markPressLead();
      syncPressButtons();
      return;
    }
    pool.textContent = '';
    ((data && data.pool) || []).forEach(function (item) {
      var btn = pressCard(item);
      pool.appendChild(btn);
      bindPressPool(btn);
    });
    markPressLead();
    syncPressButtons();
  }

  document.querySelectorAll('#pk-press-pool [data-pk-press-post]').forEach(bindPressPool);
  var leadBtn = document.querySelector('#pk-press-lead-slot [data-pk-press-post]');
  if (leadBtn) {
    pressLead = parseInt(leadBtn.getAttribute('data-pk-press-post') || '0', 10) || 0;
    pressHash = leadBtn.getAttribute('data-pk-press-hash') || '';
    pressSaved = true;
  }
  var pressUndoBtn = document.getElementById('pk-press-undo');
  if (pressUndoBtn && !pressUndoBtn.disabled) {
    pressSaved = true;
  }

  var pressScan = document.getElementById('pk-press-scan');
  if (pressScan) {
    pressScan.addEventListener('click', function () {
      setText(document.getElementById('pk-press-note'), '…');
      restGet('/press').then(function (data) {
        setText(document.getElementById('pk-press-note'), '');
        pressReady = false;
        renderPress(data);
      }).catch(function (err) {
        setText(document.getElementById('pk-press-note'), err.message);
      });
    });
  }
  var pressPreview = document.getElementById('pk-press-preview');
  if (pressPreview) {
    pressPreview.addEventListener('click', function () {
      if (!pressLead || !pressHash) {
        setText(document.getElementById('pk-press-note'), strings.pressNeed || '');
        return;
      }
      setText(document.getElementById('pk-press-note'), '…');
      rest('/press-preview', { post: pressLead, hash: pressHash }).then(function (data) {
        setText(document.getElementById('pk-press-note'), data.note || '');
        var copy = document.getElementById('pk-press-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        pressReady = true;
        renderPressLead(data.lead);
        renderPressColumns(data.columns);
        renderPressKept(data.kept);
        if (data.story) {
          setText(document.getElementById('pk-press-story'), data.story);
        }
        syncPressButtons();
      }).catch(function (err) {
        pressReady = false;
        syncPressButtons();
        setText(document.getElementById('pk-press-note'), err.message);
      });
    });
  }
  var pressGo = document.getElementById('pk-press-go');
  if (pressGo) {
    pressGo.addEventListener('click', function () {
      if (!pressLead || !pressHash || !pressReady) {
        setText(document.getElementById('pk-press-note'), strings.pressNeed || '');
        return;
      }
      setText(document.getElementById('pk-press-note'), '…');
      rest('/press', { post: pressLead, hash: pressHash }).then(function (data) {
        setText(document.getElementById('pk-press-note'), data.note || '');
        var copy = document.getElementById('pk-press-copy');
        if (copy) {
          copy.hidden = true;
        }
        pressReady = false;
        pressSaved = true;
        restGet('/press').then(function (fresh) {
          renderPress(fresh);
          setText(document.getElementById('pk-press-note'), data.note || '');
        }).catch(function () {
          syncPressButtons();
        });
      }).catch(function (err) {
        setText(document.getElementById('pk-press-note'), err.message);
      });
    });
  }
  var pressUndo = document.getElementById('pk-press-undo');
  if (pressUndo) {
    pressUndo.addEventListener('click', function () {
      if (!pressSaved) {
        return;
      }
      setText(document.getElementById('pk-press-note'), '…');
      rest('/press-undo', { n: 1 }).then(function (data) {
        setText(document.getElementById('pk-press-note'), data.note || '');
        var copy = document.getElementById('pk-press-copy');
        if (copy) {
          copy.hidden = true;
        }
        pressReady = false;
        pressLead = 0;
        pressHash = '';
        restGet('/press').then(function (fresh) {
          renderPress(fresh);
        }).catch(function () {
          renderPress(data);
        });
      }).catch(function (err) {
        setText(document.getElementById('pk-press-note'), err.message);
      });
    });
  }
  var pressCopyBtn = document.getElementById('pk-press-copy-btn');
  if (pressCopyBtn) {
    pressCopyBtn.addEventListener('click', function () {
      var copy = document.getElementById('pk-press-copy');
      var text = copy && copy.textContent ? copy.textContent : '';
      if (text && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text);
      }
      setText(document.getElementById('pk-press-note'), strings.pressCopied || '');
    });
  }

  syncPressButtons();

  var hallCopy = document.getElementById('pk-hall-copy');
  if (hallCopy) {
    hallCopy.addEventListener('click', function () {
      var link = document.getElementById('pk-hall-link');
      var note = document.getElementById('pk-hall-note');
      var url = link ? (link.getAttribute('href') || '') : '';
      if (url && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url);
      }
      if (note) {
        note.textContent = strings.hallCopied || 'Copied the public link.';
      }
    });
  }
})();
