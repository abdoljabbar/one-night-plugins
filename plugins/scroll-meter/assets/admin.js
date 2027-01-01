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
    [25, 50, 75, 100].forEach(function (step) {
      var rate = parseInt(row.getAttribute('data-sm-heat-' + step) || '0', 10);
      if (isNaN(rate)) {
        rate = 0;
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

  var filter = document.getElementById('scroll-meter-filter');
  var board = document.querySelector('#scroll-meter-board .sm-board');
  var empty = document.getElementById('scroll-meter-board-empty');
  if (!filter || !board) {
    return;
  }

  filter.addEventListener('input', function () {
    var needle = filter.value.toLowerCase();
    var rows = board.querySelectorAll('.sm-row');
    var shown = 0;
    rows.forEach(function (row) {
      var title = row.textContent ? row.textContent.toLowerCase() : '';
      var match = '' === needle || title.indexOf(needle) !== -1;
      row.hidden = !match;
      if (match) {
        shown += 1;
      }
    });
    if (empty) {
      empty.hidden = shown !== 0;
    }
  });
})();
