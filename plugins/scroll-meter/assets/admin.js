(function () {
  'use strict';

  var shareSvg = document.getElementById('scroll-meter-share-svg');
  var svgBtn = document.getElementById('scroll-meter-share-svg-dl');
  var pngBtn = document.getElementById('scroll-meter-share-png');

  function bakedShare() {
    if (!shareSvg) {
      return null;
    }
    var clone = shareSvg.cloneNode(true);
    var run = clone.querySelector('.sm-share-run');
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
        'scroll-meter.svg'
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
        ctx.fillStyle = '#10182a';
        ctx.fillRect(0, 0, 1200, 630);
        ctx.drawImage(img, 0, 0, 1200, 630);
        canvas.toBlob(function (blob) {
          if (blob) {
            downloadBlob(blob, 'scroll-meter.png');
          }
        });
      };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(xml);
    });
  }

  var tabNames = ['overview', 'brief', 'time', 'posts', 'share'];
  var currentTab = 'overview';

  function queryParam(name) {
    return new URL(window.location.href).searchParams.get(name) || '';
  }

  function allowedValue(value, list, fallback) {
    return list.indexOf(value) >= 0 ? value : fallback;
  }

  function showTab(name) {
    currentTab = allowedValue(name, tabNames, 'overview');
    document.querySelectorAll('#scroll-meter-tabs [data-sm-tab]').forEach(function (btn) {
      var on = btn.getAttribute('data-sm-tab') === currentTab;
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-selected', on ? 'true' : 'false');
      btn.tabIndex = on ? 0 : -1;
    });
    document.querySelectorAll('[data-sm-pane]').forEach(function (pane) {
      pane.hidden = pane.getAttribute('data-sm-pane') !== currentTab;
    });
  }

  function writeTabQuery() {
    var url = new URL(window.location.href);
    if ('overview' === currentTab) {
      url.searchParams.delete('sm_tab');
    } else {
      url.searchParams.set('sm_tab', currentTab);
    }
    window.history.replaceState({}, '', url.toString());
  }

  document.querySelectorAll('#scroll-meter-tabs [data-sm-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showTab(btn.getAttribute('data-sm-tab') || 'overview');
      writeTabQuery();
    });
  });

  var tabList = document.getElementById('scroll-meter-tabs');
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
      writeTabQuery();
      var focus = document.querySelector('#scroll-meter-tabs [data-sm-tab="' + currentTab + '"]');
      if (focus) {
        focus.focus();
      }
      ev.preventDefault();
    });
  }

  showTab(allowedValue(queryParam('sm_tab'), tabNames, 'overview'));

  function heatColor(rate) {
    if (rate >= 80) {
      return '#ff6b4a';
    }
    if (rate >= 60) {
      return '#fbb020';
    }
    if (rate >= 40) {
      return '#2ee6c8';
    }
    if (rate >= 20) {
      return '#1a6b78';
    }
    return '#1c2a44';
  }

  function paintHeat(row) {
    var title = document.getElementById('scroll-meter-heat-title');
    var story = document.getElementById('scroll-meter-heat-story');
    var card = document.getElementById('scroll-meter-heat');
    if (title) {
      title.textContent = row.getAttribute('data-sm-heat-title') || '';
    }
    if (story) {
      story.textContent = row.getAttribute('data-sm-heat-story') || '';
    }
    if (card) {
      card.setAttribute('data-sm-heat-post', row.getAttribute('data-sm-post') || '');
    }
    var hottest = 0;
    [25, 50, 75, 100].forEach(function (step) {
      var rate = parseInt(row.getAttribute('data-sm-heat-' + step) || '0', 10);
      if (isNaN(rate)) {
        rate = 0;
      }
      if (rate > hottest) {
        hottest = rate;
      }
      var band = document.querySelector('#scroll-meter-heat [data-sm-heat-band="' + step + '"]');
      if (band) {
        band.setAttribute('fill', heatColor(rate));
      }
      var num = document.querySelector('#scroll-meter-heat [data-sm-heat-rate="' + step + '"]');
      if (num) {
        num.textContent = String(rate);
      }
    });
    var strip = document.getElementById('scroll-meter-heat-strip');
    if (strip) {
      strip.classList.toggle('is-cold', hottest < 1);
    }
    document.querySelectorAll('#scroll-meter-board .sm-row[data-sm-heat]').forEach(function (other) {
      other.classList.toggle('is-on', other === row);
    });
  }

  document.querySelectorAll('#scroll-meter-board .sm-row[data-sm-heat]').forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (e.target && e.target.closest && e.target.closest('a')) {
        return;
      }
      paintHeat(row);
    });
  });
  var firstHeat = document.querySelector('#scroll-meter-board .sm-row[data-sm-heat]');
  if (firstHeat) {
    firstHeat.classList.add('is-on');
  }

  var journeyNote = document.getElementById('scroll-meter-journey-note');
  document.querySelectorAll('#scroll-meter-journey-svg [data-sm-journey-stop]').forEach(function (pin) {
    pin.addEventListener('click', function () {
      if (journeyNote) {
        journeyNote.textContent = pin.getAttribute('data-sm-journey-note') || '';
      }
      document.querySelectorAll('#scroll-meter-journey-svg [data-sm-journey-stop]').forEach(function (other) {
        other.classList.toggle('is-on', other === pin);
      });
    });
  });

  var calNote = document.getElementById('scroll-meter-cal-note');
  document.querySelectorAll('#scroll-meter-cal [data-sm-cal-day]').forEach(function (cell) {
    cell.addEventListener('click', function () {
      if (calNote) {
        calNote.textContent = cell.getAttribute('data-sm-cal-note') || '';
      }
      document.querySelectorAll('#scroll-meter-cal [data-sm-cal-day]').forEach(function (other) {
        other.classList.toggle('is-on', other === cell);
      });
    });
  });

  var yearNote = document.getElementById('scroll-meter-year-note');
  document.querySelectorAll('#scroll-meter-year [data-sm-year-month]').forEach(function (bar) {
    bar.addEventListener('click', function () {
      if (yearNote) {
        yearNote.textContent = bar.getAttribute('data-sm-year-note') || '';
      }
      document.querySelectorAll('#scroll-meter-year [data-sm-year-month]').forEach(function (other) {
        other.classList.toggle('is-on', other === bar);
      });
    });
  });

  var topicFilter = 'all';
  var writtenFilter = 'all';
  var plotFilter = 'all';
  var funnelFilter = 'all';
  var filter = document.getElementById('scroll-meter-filter');
  var board = document.querySelector('#scroll-meter-board .sm-board');
  var empty = document.getElementById('scroll-meter-board-empty');
  var topicNote = document.getElementById('scroll-meter-topics-note');
  var writtenNote = document.getElementById('scroll-meter-written-note');
  var plotNote = document.getElementById('scroll-meter-plot-note');
  var silentNote = document.getElementById('scroll-meter-silent-note');
  var stickNote = document.getElementById('scroll-meter-stick-note');
  var denseNote = document.getElementById('scroll-meter-dense-note');
  var funnelNote = document.getElementById('scroll-meter-funnel-note');
  var labNote = document.getElementById('scroll-meter-lab-note');
  var lineNote = document.getElementById('scroll-meter-line-note');
  var rideNote = document.getElementById('scroll-meter-ride-note');
  var skyNote = document.getElementById('scroll-meter-sky-note');
  var harbourNote = document.getElementById('scroll-meter-harbour-note');
  var ferryNote = document.getElementById('scroll-meter-ferry-note');
  var ferryBoardNote = document.getElementById('scroll-meter-ferry-board-note');
  var briefNote = document.getElementById('scroll-meter-brief-note');
  var briefEdit = document.getElementById('scroll-meter-brief-edit');
  var deskNote = document.getElementById('scroll-meter-desk-note');
  var deskEdit = document.getElementById('scroll-meter-desk-edit');
  var workNote = document.getElementById('scroll-meter-work-note');
  var workEdit = document.getElementById('scroll-meter-work-edit');

  function hideEditLink(link) {
    if (!link) {
      return;
    }
    link.hidden = true;
    link.removeAttribute('href');
  }

  function showEditLink(link, href) {
    if (!link) {
      return;
    }
    if (!href) {
      hideEditLink(link);
      return;
    }
    link.hidden = false;
    link.setAttribute('href', href);
  }

  function applyBoardFilters() {
    if (!board) {
      return;
    }
    var needle = filter && filter.value ? filter.value.toLowerCase() : '';
    var rows = board.querySelectorAll('.sm-row');
    var shown = 0;
    rows.forEach(function (row) {
      var title = row.textContent ? row.textContent.toLowerCase() : '';
      var topics = (row.getAttribute('data-sm-topics') || '').split(',');
      var topicOk = 'all' === topicFilter || topics.indexOf(topicFilter) !== -1;
      var writtenOk = 'all' === writtenFilter || row.getAttribute('data-sm-written') === writtenFilter;
      var plotOk = 'all' === plotFilter || row.getAttribute('data-sm-post') === plotFilter;
      var depths = ' ' + (row.getAttribute('data-sm-depths') || '') + ' ';
      var funnelOk = 'all' === funnelFilter || depths.indexOf(' ' + funnelFilter + ' ') !== -1;
      var match = topicOk && writtenOk && plotOk && funnelOk && ('' === needle || title.indexOf(needle) !== -1);
      row.hidden = !match;
      if (match) {
        shown += 1;
      }
    });
    if (empty) {
      empty.hidden = shown !== 0;
    }
  }

  document.querySelectorAll('#scroll-meter-topics [data-sm-topic]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-topic') || 'all';
      topicFilter = (topicFilter === next) ? 'all' : next;
      document.querySelectorAll('#scroll-meter-topics [data-sm-topic]').forEach(function (other) {
        var on = 'all' !== topicFilter && other.getAttribute('data-sm-topic') === topicFilter;
        other.classList.toggle('is-on', on);
      });
      if (topicNote) {
        topicNote.textContent = ( 'all' === topicFilter ) ? '' : (btn.getAttribute('data-sm-topic-note') || '');
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-written [data-sm-written]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-written') || 'all';
      writtenFilter = (writtenFilter === next) ? 'all' : next;
      document.querySelectorAll('#scroll-meter-written [data-sm-written]').forEach(function (other) {
        var on = 'all' !== writtenFilter && other.getAttribute('data-sm-written') === writtenFilter;
        other.classList.toggle('is-on', on);
      });
      if (writtenNote) {
        writtenNote.textContent = ( 'all' === writtenFilter ) ? '' : (btn.getAttribute('data-sm-written-note') || '');
      }
      applyBoardFilters();
    });
  });

  function paintPlotChips() {
    document.querySelectorAll('#scroll-meter-plot [data-sm-plot]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-plot') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-silent [data-sm-silent]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-silent') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-stick [data-sm-stick]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-stick') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-dense [data-sm-dense]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-dense') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-lab [data-sm-lab]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-lab') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-line [data-sm-line]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-line') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-ride-board [data-sm-ride]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-ride') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-sky-svg [data-sm-sky-star]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-sky-star') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-harbour-svg [data-sm-harbour-dock]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-harbour-dock') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-ferry-board [data-sm-ferry]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-ferry') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-ferry-svg [data-sm-ferry-stop]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-ferry-stop') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-brief [data-sm-brief]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-brief') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-desk [data-sm-desk]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-desk') === plotFilter;
      other.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#scroll-meter-work [data-sm-work]').forEach(function (other) {
      var on = 'all' !== plotFilter && other.getAttribute('data-sm-work') === plotFilter;
      other.classList.toggle('is-on', on);
    });
  }

  document.querySelectorAll('#scroll-meter-plot [data-sm-plot]').forEach(function (dot) {
    dot.addEventListener('click', function () {
      var next = dot.getAttribute('data-sm-plot') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (plotNote) {
        plotNote.textContent = ( 'all' === plotFilter ) ? '' : (dot.getAttribute('data-sm-plot-note') || '');
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-silent [data-sm-silent]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-silent') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (silentNote) {
        silentNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-silent-note') || '');
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-stick [data-sm-stick]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-stick') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (stickNote) {
        stickNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-stick-note') || '');
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-dense [data-sm-dense]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-dense') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (denseNote) {
        denseNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-dense-note') || '');
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-lab [data-sm-lab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-lab') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (labNote) {
        labNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-lab-note') || '');
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-line [data-sm-line]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-line') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (lineNote) {
        lineNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-line-note') || '');
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (rideNote) {
        rideNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-ride-board [data-sm-ride]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-ride') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (rideNote) {
        rideNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-ride-note') || '');
      }
      if (skyNote) {
        skyNote.textContent = '';
      }
      if (harbourNote) {
        harbourNote.textContent = '';
      }
      if (ferryNote) {
        ferryNote.textContent = '';
      }
      if (ferryBoardNote) {
        ferryBoardNote.textContent = '';
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-sky-svg [data-sm-sky-star]').forEach(function (star) {
    star.addEventListener('click', function () {
      var next = star.getAttribute('data-sm-sky-star') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (skyNote) {
        skyNote.textContent = ( 'all' === plotFilter ) ? '' : (star.getAttribute('data-sm-sky-note') || '');
      }
      if (harbourNote) {
        harbourNote.textContent = '';
      }
      if (ferryNote) {
        ferryNote.textContent = '';
      }
      if (ferryBoardNote) {
        ferryBoardNote.textContent = '';
      }
      if (rideNote) {
        rideNote.textContent = '';
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-harbour-svg [data-sm-harbour-dock]').forEach(function (dock) {
    dock.addEventListener('click', function () {
      var next = dock.getAttribute('data-sm-harbour-dock') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (harbourNote) {
        harbourNote.textContent = ( 'all' === plotFilter ) ? '' : (dock.getAttribute('data-sm-harbour-note') || '');
      }
      if (skyNote) {
        skyNote.textContent = '';
      }
      if (rideNote) {
        rideNote.textContent = '';
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      if (ferryNote) {
        ferryNote.textContent = '';
      }
      if (ferryBoardNote) {
        ferryBoardNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-ferry-board [data-sm-ferry]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-ferry') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (ferryBoardNote) {
        ferryBoardNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-ferry-note') || '');
      }
      if (ferryNote) {
        ferryNote.textContent = '';
      }
      if (harbourNote) {
        harbourNote.textContent = '';
      }
      if (skyNote) {
        skyNote.textContent = '';
      }
      if (rideNote) {
        rideNote.textContent = '';
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-ferry-svg [data-sm-ferry-stop]').forEach(function (stop) {
    stop.addEventListener('click', function () {
      var next = stop.getAttribute('data-sm-ferry-stop') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (ferryNote) {
        ferryNote.textContent = ( 'all' === plotFilter ) ? '' : (stop.getAttribute('data-sm-ferry-note') || '');
      }
      if (ferryBoardNote) {
        ferryBoardNote.textContent = '';
      }
      if (harbourNote) {
        harbourNote.textContent = '';
      }
      if (skyNote) {
        skyNote.textContent = '';
      }
      if (rideNote) {
        rideNote.textContent = '';
      }
      if (plotNote) {
        plotNote.textContent = '';
      }
      if (silentNote) {
        silentNote.textContent = '';
      }
      if (stickNote) {
        stickNote.textContent = '';
      }
      if (denseNote) {
        denseNote.textContent = '';
      }
      if (labNote) {
        labNote.textContent = '';
      }
      if (lineNote) {
        lineNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-brief [data-sm-brief]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-brief') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (briefNote) {
        briefNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-brief-note') || '');
      }
      showEditLink(briefEdit, 'all' === plotFilter ? '' : (btn.getAttribute('data-sm-brief-edit') || ''));
      if (deskNote) {
        deskNote.textContent = '';
      }
      hideEditLink(deskEdit);
      if (workNote) {
        workNote.textContent = '';
      }
      hideEditLink(workEdit);
      if (plotNote) {
        plotNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-desk [data-sm-desk]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-desk') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (deskNote) {
        deskNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-desk-note') || '');
      }
      showEditLink(deskEdit, 'all' === plotFilter ? '' : (btn.getAttribute('data-sm-desk-edit') || ''));
      if (briefNote) {
        briefNote.textContent = '';
      }
      hideEditLink(briefEdit);
      if (workNote) {
        workNote.textContent = '';
      }
      hideEditLink(workEdit);
      if (plotNote) {
        plotNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('#scroll-meter-work [data-sm-work]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-work') || 'all';
      plotFilter = (plotFilter === next) ? 'all' : next;
      paintPlotChips();
      if (workNote) {
        workNote.textContent = ( 'all' === plotFilter ) ? '' : (btn.getAttribute('data-sm-work-note') || '');
      }
      showEditLink(workEdit, 'all' === plotFilter ? '' : (btn.getAttribute('data-sm-work-edit') || ''));
      if (briefNote) {
        briefNote.textContent = '';
      }
      hideEditLink(briefEdit);
      if (deskNote) {
        deskNote.textContent = '';
      }
      hideEditLink(deskEdit);
      if (plotNote) {
        plotNote.textContent = '';
      }
      applyBoardFilters();
    });
  });

  document.querySelectorAll('[data-sm-open-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showTab(btn.getAttribute('data-sm-open-tab') || 'overview');
      writeTabQuery();
    });
  });

  document.querySelectorAll('#scroll-meter-funnel [data-sm-funnel]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = btn.getAttribute('data-sm-funnel') || 'all';
      funnelFilter = (funnelFilter === next) ? 'all' : next;
      document.querySelectorAll('#scroll-meter-funnel [data-sm-funnel]').forEach(function (other) {
        var on = 'all' !== funnelFilter && other.getAttribute('data-sm-funnel') === funnelFilter;
        other.classList.toggle('is-on', on);
      });
      if (funnelNote) {
        funnelNote.textContent = ( 'all' === funnelFilter ) ? '' : (btn.getAttribute('data-sm-funnel-note') || '');
      }
      applyBoardFilters();
    });
  });

  if (filter) {
    filter.addEventListener('input', applyBoardFilters);
  }
})();
