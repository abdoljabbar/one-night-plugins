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
