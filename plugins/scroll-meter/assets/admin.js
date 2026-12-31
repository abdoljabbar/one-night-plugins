(function () {
  'use strict';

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
