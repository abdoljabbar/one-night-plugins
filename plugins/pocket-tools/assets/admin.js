(function () {
  'use strict';

  var cfg = window.pocketTools || {};
  var strings = cfg.strings || {};

  function $(id) {
    return document.getElementById(id);
  }

  function setText(el, text) {
    if (el) {
      el.textContent = text;
    }
  }

  function rest(path, body, method) {
    var opts = {
      method: method || (body ? 'POST' : 'GET'),
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce || ''
      }
    };
    if (body) {
      opts.body = JSON.stringify(body);
    }
    return fetch((cfg.rest || '').replace(/\/$/, '') + path, opts).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          var msg = (data && (data.message || data.code)) || strings.failed || 'Error';
          throw new Error(msg);
        }
        return data;
      });
    });
  }

  function pickImage(cb) {
    if (!window.wp || !wp.media) {
      return;
    }
    var frame = wp.media({
      title: strings.pick || 'Choose image',
      library: { type: 'image' },
      multiple: false
    });
    frame.on('select', function () {
      var file = frame.state().get('selection').first();
      if (file) {
        cb(file.get('id'), file.get('url') || '');
      }
    });
    frame.open();
  }

  var compressId = 0;
  var webpId = 0;
  var reshapeId = 0;
  var rotateId = 0;
  var rotateAngle = 90;
  var exifId = 0;
  var compressPick = $('pt-compress-pick');
  if (compressPick) {
    compressPick.addEventListener('click', function () {
      pickImage(function (id) {
        compressId = id;
        $('pt-compress-go').disabled = false;
        setText($('pt-compress-out'), '#' + id);
      });
    });
  }
  var compressGo = $('pt-compress-go');
  if (compressGo) {
    compressGo.addEventListener('click', function () {
      var quality = parseInt($('pt-compress-quality').value, 10) || 75;
      setText($('pt-compress-out'), '…');
      rest('/compress', { id: compressId, quality: quality }).then(function (data) {
        setText($('pt-compress-out'), (strings.done || 'Saved') + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-compress-out'), err.message);
      });
    });
  }

  function fieldNum(id) {
    var el = $(id);
    var n = parseInt(el && el.value ? el.value : '0', 10);
    return isNaN(n) ? 0 : n;
  }

  var reshapePick = $('pt-reshape-pick');
  if (reshapePick) {
    reshapePick.addEventListener('click', function () {
      pickImage(function (id) {
        reshapeId = id;
        if ($('pt-reshape-go')) {
          $('pt-reshape-go').disabled = false;
        }
        setText($('pt-reshape-out'), '#' + id);
      });
    });
  }
  var reshapeGo = $('pt-reshape-go');
  if (reshapeGo) {
    reshapeGo.addEventListener('click', function () {
      if (!reshapeId) {
        setText($('pt-reshape-out'), strings.reshapeNeed || '');
        return;
      }
      var width = fieldNum('pt-reshape-w');
      var height = fieldNum('pt-reshape-h');
      var cropW = fieldNum('pt-reshape-cw');
      var cropH = fieldNum('pt-reshape-ch');
      if (width < 1 && height < 1 && (cropW < 1 || cropH < 1)) {
        setText($('pt-reshape-out'), strings.reshapeNeed || '');
        return;
      }
      setText($('pt-reshape-out'), '…');
      rest('/reshape', {
        id: reshapeId,
        width: width,
        height: height,
        x: fieldNum('pt-reshape-x'),
        y: fieldNum('pt-reshape-y'),
        crop_w: cropW,
        crop_h: cropH
      }).then(function (data) {
        var size = String(data.width || '') + '×' + String(data.height || '');
        setText($('pt-reshape-out'), (strings.done || 'Saved') + ' · ' + size + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-reshape-out'), err.message);
      });
    });
  }

  var rotateChips = document.querySelectorAll('#pt-rotate [data-pt-angle]');
  rotateChips.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = parseInt(btn.getAttribute('data-pt-angle') || '0', 10) || 0;
      rotateAngle = (rotateAngle === next) ? 0 : next;
      rotateChips.forEach(function (other) {
        var on = rotateAngle > 0 && other.getAttribute('data-pt-angle') === String(rotateAngle);
        if (on) {
          other.classList.add('is-on');
        } else {
          other.classList.remove('is-on');
        }
      });
    });
  });
  var rotatePick = $('pt-rotate-pick');
  if (rotatePick) {
    rotatePick.addEventListener('click', function () {
      pickImage(function (id) {
        rotateId = id;
        if ($('pt-rotate-go')) {
          $('pt-rotate-go').disabled = false;
        }
        setText($('pt-rotate-out'), '#' + id);
      });
    });
  }
  var rotateGo = $('pt-rotate-go');
  if (rotateGo) {
    rotateGo.addEventListener('click', function () {
      if (!rotateId) {
        setText($('pt-rotate-out'), strings.rotateNeed || '');
        return;
      }
      var flip = '';
      if ($('pt-rotate-h') && $('pt-rotate-h').checked) {
        flip += 'h';
      }
      if ($('pt-rotate-v') && $('pt-rotate-v').checked) {
        flip += 'v';
      }
      if (!rotateAngle && !flip) {
        setText($('pt-rotate-out'), strings.rotateTurn || '');
        return;
      }
      setText($('pt-rotate-out'), '…');
      rest('/rotate', { id: rotateId, angle: rotateAngle, flip: flip }).then(function (data) {
        var size = String(data.width || '') + '×' + String(data.height || '');
        setText($('pt-rotate-out'), (strings.done || 'Saved') + ' · ' + size + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-rotate-out'), err.message);
      });
    });
  }

  var exifPick = $('pt-exif-pick');
  if (exifPick) {
    exifPick.addEventListener('click', function () {
      pickImage(function (id) {
        exifId = id;
        if ($('pt-exif-go')) {
          $('pt-exif-go').disabled = false;
        }
        setText($('pt-exif-out'), '#' + id);
      });
    });
  }
  var exifGo = $('pt-exif-go');
  if (exifGo) {
    exifGo.addEventListener('click', function () {
      if (!exifId) {
        setText($('pt-exif-out'), strings.exifNeed || '');
        return;
      }
      setText($('pt-exif-out'), '…');
      rest('/exif', { id: exifId }).then(function (data) {
        var note = data.had ? (strings.exifHad || '') : (strings.exifNone || '');
        setText($('pt-exif-out'), note + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-exif-out'), err.message);
      });
    });
  }

  var webpPick = $('pt-webp-pick');
  if (webpPick) {
    webpPick.addEventListener('click', function () {
      pickImage(function (id) {
        webpId = id;
        $('pt-webp-go').disabled = false;
        setText($('pt-webp-out'), '#' + id);
      });
    });
  }
  var webpGo = $('pt-webp-go');
  if (webpGo) {
    webpGo.addEventListener('click', function () {
      var quality = parseInt($('pt-webp-quality').value, 10) || 75;
      setText($('pt-webp-out'), '…');
      rest('/webp', { id: webpId, quality: quality }).then(function (data) {
        setText($('pt-webp-out'), (strings.done || 'Saved') + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-webp-out'), err.message);
      });
    });
  }

  var batchIds = [];

  function pickImages(cb) {
    if (!window.wp || !wp.media) {
      return;
    }
    var frame = wp.media({
      title: strings.batchPick || 'Choose images',
      library: { type: 'image' },
      multiple: true
    });
    frame.on('select', function () {
      var ids = [];
      frame.state().get('selection').each(function (file) {
        var id = file.get('id');
        if (id && ids.indexOf(id) === -1 && ids.length < 8) {
          ids.push(id);
        }
      });
      cb(ids);
    });
    frame.open();
  }

  function setBatchButtons(on) {
    ['pt-batch-compress', 'pt-batch-webp'].forEach(function (id) {
      var btn = $(id);
      if (btn) {
        btn.disabled = !on;
      }
    });
  }

  function renderBatch(data) {
    var box = $('pt-batch-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var ok = data.ok || [];
    var errors = data.errors || [];
    ok.forEach(function (item) {
      var li = document.createElement('li');
      li.setAttribute('data-pt-batch', 'ok');
      li.textContent = (strings.batchOk || 'Saved') + ' #' + String(item.source || '') + ' → ' + String(item.url || '') + ' · ' + String(item.bytes || 0);
      box.appendChild(li);
    });
    errors.forEach(function (item) {
      var li = document.createElement('li');
      li.setAttribute('data-pt-batch', 'error');
      li.textContent = (strings.batchFail || 'Failed') + ' #' + String(item.id || '') + ' · ' + String(item.message || '');
      box.appendChild(li);
    });
    var tpl = strings.batchCount || '%1$s saved, %2$s failed.';
    setText($('pt-batch-status'), tpl.replace('%1$s', String(ok.length)).replace('%2$s', String(errors.length)));
  }

  function runBatch(op) {
    if (!batchIds.length) {
      setText($('pt-batch-status'), strings.batchNone || '');
      return;
    }
    var quality = parseInt($('pt-batch-quality') ? $('pt-batch-quality').value : '75', 10) || 75;
    setText($('pt-batch-status'), '…');
    rest('/batch-images', { ids: batchIds, op: op, quality: quality }).then(function (data) {
      renderBatch(data);
    }).catch(function (err) {
      setText($('pt-batch-status'), err.message);
    });
  }

  var batchPick = $('pt-batch-pick');
  if (batchPick) {
    batchPick.addEventListener('click', function () {
      pickImages(function (ids) {
        batchIds = ids;
        setBatchButtons(batchIds.length > 0);
        setText($('pt-batch-status'), batchIds.length ? ('#' + batchIds.join(', #')) : '');
      });
    });
  }
  var batchCompress = $('pt-batch-compress');
  if (batchCompress) {
    batchCompress.addEventListener('click', function () {
      runBatch('compress');
    });
  }
  var batchWebp = $('pt-batch-webp');
  if (batchWebp) {
    batchWebp.addEventListener('click', function () {
      runBatch('webp');
    });
  }

  function renderDups(data) {
    var box = $('pt-dup-out');
    var status = $('pt-dup-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var groups = data.groups || [];
    if (!groups.length) {
      setText(status, strings.dupNone || '');
      return;
    }
    var tpl = strings.dupCount || '%1$s duplicate groups in the last %2$s images.';
    setText(status, tpl.replace('%1$s', String(groups.length)).replace('%2$s', String(data.scanned || 0)));
    groups.forEach(function (group) {
      var section = document.createElement('section');
      section.className = 'pt-dup-group';
      section.setAttribute('data-pt-dup', group.hash || '');
      var meta = document.createElement('p');
      meta.className = 'pt-dup-meta';
      var sizeTpl = strings.dupBytes || '%s each';
      meta.textContent = sizeTpl.replace('%s', String(group.bytes || 0) + ' B');
      section.appendChild(meta);
      var list = document.createElement('ul');
      (group.items || []).forEach(function (item) {
        var li = document.createElement('li');
        li.setAttribute('data-pt-dup-id', String(item.id || ''));
        if (item.thumb) {
          var img = document.createElement('img');
          img.setAttribute('src', item.thumb);
          img.setAttribute('alt', '');
          img.setAttribute('width', '48');
          img.setAttribute('height', '48');
          li.appendChild(img);
        }
        var name = document.createElement('strong');
        name.textContent = item.title || ('#' + String(item.id || ''));
        li.appendChild(name);
        if (item.edit) {
          var link = document.createElement('a');
          link.setAttribute('href', item.edit);
          link.textContent = strings.dupOpen || 'Open in Media';
          li.appendChild(link);
        }
        list.appendChild(li);
      });
      section.appendChild(list);
      box.appendChild(section);
    });
  }

  var dupScan = $('pt-dup-scan');
  if (dupScan) {
    dupScan.addEventListener('click', function () {
      setText($('pt-dup-status'), '…');
      rest('/duplicates').then(function (data) {
        renderDups(data);
      }).catch(function (err) {
        setText($('pt-dup-status'), err.message);
      });
    });
  }

  var twinsReady = false;
  var twinsSaved = 0;

  function selectedTwinIds() {
    var ids = [];
    document.querySelectorAll('#pt-twins-out [data-pt-twin-id].is-on').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-pt-twin-id') || '0', 10);
      if (id > 0 && ids.indexOf(id) === -1) {
        ids.push(id);
      }
    });
    return ids;
  }

  function syncTwinsButtons() {
    var has = selectedTwinIds().length > 0;
    var preview = $('pt-twins-preview');
    var go = $('pt-twins-go');
    var undo = $('pt-twins-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !twinsReady || !has;
    }
    if (undo) {
      undo.disabled = twinsSaved <= 0;
    }
  }

  function bindTwinShot(btn) {
    btn.addEventListener('click', function () {
      if (btn.disabled || !btn.getAttribute('data-pt-twin-id')) {
        return;
      }
      if (btn.classList.contains('is-on')) {
        btn.classList.remove('is-on');
      } else {
        btn.classList.add('is-on');
      }
      twinsReady = false;
      syncTwinsButtons();
    });
  }

  function renderTwins(data) {
    var box = $('pt-twins-out');
    var status = $('pt-twins-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var groups = data.groups || [];
    if (!groups.length) {
      setText(status, strings.twinsNone || '');
      twinsReady = false;
      syncTwinsButtons();
      return;
    }
    var tpl = strings.twinsCount || '%1$s twin sets in the last %2$s images.';
    setText(status, tpl.replace('%1$s', String(groups.length)).replace('%2$s', String(data.scanned || 0)));
    groups.forEach(function (group) {
      var section = document.createElement('section');
      section.className = 'pt-twins-set';
      section.setAttribute('data-pt-twins', group.hash || '');
      var meta = document.createElement('p');
      meta.className = 'pt-twins-meta';
      var metaTpl = strings.twinsMeta || '%1$s copies · %2$s each';
      meta.textContent = metaTpl.replace('%1$s', String(group.n || (group.items || []).length)).replace('%2$s', String(group.bytes || 0) + ' B');
      section.appendChild(meta);
      var stage = document.createElement('div');
      stage.className = 'pt-twins-stage';
      (group.items || []).forEach(function (item) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pt-twins-shot';
        if (item.used) {
          btn.classList.add('is-used');
          btn.disabled = true;
        } else if (item.canTrash) {
          btn.setAttribute('data-pt-twin-id', String(item.id || ''));
        } else {
          btn.disabled = true;
        }
        if (item.stage || item.thumb) {
          var img = document.createElement('img');
          img.setAttribute('src', item.stage || item.thumb);
          img.setAttribute('alt', '');
          img.setAttribute('width', '160');
          img.setAttribute('height', '160');
          btn.appendChild(img);
        }
        var name = document.createElement('strong');
        name.textContent = item.title || ('#' + String(item.id || ''));
        btn.appendChild(name);
        var mark = document.createElement('span');
        mark.className = 'pt-twins-mark';
        if (item.used) {
          mark.textContent = strings.twinsUsed || 'On the site';
        } else if (item.canTrash) {
          mark.textContent = strings.twinsExtra || 'Extra';
        } else {
          mark.textContent = strings.twinsKeep || 'Keep';
        }
        btn.appendChild(mark);
        var size = document.createElement('span');
        size.className = 'pt-twins-size';
        var sizeTpl = strings.twinsSize || '%1$s × %2$s · %3$s';
        size.textContent = sizeTpl.replace('%1$s', String(item.width || 0)).replace('%2$s', String(item.height || 0)).replace('%3$s', String(item.bytes || 0) + ' B');
        btn.appendChild(size);
        if (item.canTrash && !item.used) {
          bindTwinShot(btn);
        }
        stage.appendChild(btn);
      });
      section.appendChild(stage);
      box.appendChild(section);
    });
    twinsReady = false;
    syncTwinsButtons();
  }

  document.querySelectorAll('#pt-twins-out [data-pt-twin-id]').forEach(bindTwinShot);

  var twinsScan = $('pt-twins-scan');
  if (twinsScan) {
    twinsScan.addEventListener('click', function () {
      setText($('pt-twins-status'), '…');
      rest('/twins').then(function (data) {
        renderTwins(data);
      }).catch(function (err) {
        setText($('pt-twins-status'), err.message);
      });
    });
  }

  var twinsPreview = $('pt-twins-preview');
  if (twinsPreview) {
    twinsPreview.addEventListener('click', function () {
      var ids = selectedTwinIds();
      if (!ids.length) {
        setText($('pt-twins-note'), strings.twinsNeed || '');
        return;
      }
      setText($('pt-twins-note'), '…');
      rest('/twins-preview', { ids: ids }).then(function (data) {
        setText($('pt-twins-note'), data.note || '');
        var copy = $('pt-twins-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        twinsReady = true;
        syncTwinsButtons();
      }).catch(function (err) {
        setText($('pt-twins-note'), err.message);
        twinsReady = false;
        syncTwinsButtons();
      });
    });
  }

  var twinsGo = $('pt-twins-go');
  if (twinsGo) {
    twinsGo.addEventListener('click', function () {
      var ids = selectedTwinIds();
      if (!ids.length || !twinsReady) {
        setText($('pt-twins-note'), strings.twinsNeed || '');
        return;
      }
      setText($('pt-twins-note'), '…');
      rest('/twins', { ids: ids }).then(function (data) {
        setText($('pt-twins-note'), data.note || '');
        twinsSaved = (data.ids && data.ids.length) ? data.ids.length : 1;
        twinsReady = false;
        syncTwinsButtons();
        rest('/twins').then(function (fresh) {
          renderTwins(fresh);
          syncTwinsButtons();
        }).catch(function () {
          syncTwinsButtons();
        });
      }).catch(function (err) {
        setText($('pt-twins-note'), err.message);
      });
    });
  }

  var twinsUndo = $('pt-twins-undo');
  if (twinsUndo) {
    twinsUndo.addEventListener('click', function () {
      if (twinsSaved <= 0) {
        return;
      }
      setText($('pt-twins-note'), '…');
      rest('/twins-undo', { n: twinsSaved }).then(function (data) {
        setText($('pt-twins-note'), data.note || '');
        var copy = $('pt-twins-copy');
        if (copy) {
          copy.hidden = true;
        }
        twinsSaved = 0;
        twinsReady = false;
        rest('/twins').then(function (fresh) {
          renderTwins(fresh);
          syncTwinsButtons();
        }).catch(function () {
          syncTwinsButtons();
        });
      }).catch(function (err) {
        setText($('pt-twins-note'), err.message);
      });
    });
  }

  syncTwinsButtons();

  var auditPost = 0;
  var auditCodes = [];
  var auditReady = false;
  var auditSaved = 0;

  function selectedAuditCodes() {
    return auditCodes.slice();
  }

  function syncAuditButtons() {
    var has = auditPost > 0 && auditCodes.length > 0;
    var preview = $('pt-audit-preview');
    var go = $('pt-audit-go');
    var undo = $('pt-audit-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !auditReady || !has;
    }
    if (undo) {
      undo.disabled = auditSaved <= 0;
    }
  }

  function markAuditSelection() {
    document.querySelectorAll('#pt-audit-out [data-pt-audit-id]').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-pt-audit-id') || '0', 10);
      if (id === auditPost) {
        btn.classList.add('is-on');
      } else {
        btn.classList.remove('is-on');
      }
      btn.querySelectorAll('[data-pt-audit-code]').forEach(function (chip) {
        var code = chip.getAttribute('data-pt-audit-code') || '';
        if (id === auditPost && auditCodes.indexOf(code) !== -1) {
          chip.classList.add('is-on');
        } else {
          chip.classList.remove('is-on');
        }
      });
    });
  }

  function bindAuditPost(btn) {
    btn.addEventListener('click', function (e) {
      var id = parseInt(btn.getAttribute('data-pt-audit-id') || '0', 10);
      if (!id) {
        return;
      }
      var all = (btn.getAttribute('data-pt-audit-codes') || '').split(',').filter(Boolean);
      var chip = e.target.closest('[data-pt-audit-code]');
      var code = chip ? (chip.getAttribute('data-pt-audit-code') || '') : '';
      if (chip && id === auditPost && code) {
        var at = auditCodes.indexOf(code);
        if (at === -1) {
          auditCodes.push(code);
        } else {
          auditCodes.splice(at, 1);
        }
      } else {
        auditPost = id;
        auditCodes = all.slice();
      }
      auditReady = false;
      markAuditSelection();
      syncAuditButtons();
    });
  }

  function renderAudit(data) {
    var box = $('pt-audit-out');
    var status = $('pt-audit-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    var scanned = data && data.scanned ? data.scanned : 0;
    if (!items.length) {
      setText(status, strings.auditNone || '');
      markAuditSelection();
      syncAuditButtons();
      return;
    }
    setText(status, (strings.auditCount || '%1$s posts with issues in the last %2$s.')
      .replace('%1$s', String(items.length))
      .replace('%2$s', String(scanned)));
    items.forEach(function (item) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pt-audit-post';
      btn.setAttribute('data-pt-audit-id', String(item.id || 0));
      var codes = [];
      var issues = item.issues || [];
      issues.forEach(function (issue) {
        if (issue && issue.code) {
          codes.push(issue.code);
        }
      });
      btn.setAttribute('data-pt-audit-codes', codes.join(','));
      var title = document.createElement('strong');
      title.textContent = item.title || ('#' + item.id);
      btn.appendChild(title);
      var n = document.createElement('span');
      n.className = 'pt-audit-n';
      n.textContent = String(item.n || issues.length);
      btn.appendChild(n);
      var chips = document.createElement('span');
      chips.className = 'pt-audit-chips';
      issues.forEach(function (issue) {
        var chip = document.createElement('span');
        chip.className = 'pt-audit-chip';
        chip.setAttribute('data-pt-audit-code', issue.code || '');
        chip.textContent = issue.label || issue.code || '';
        chips.appendChild(chip);
      });
      btn.appendChild(chips);
      box.appendChild(btn);
      bindAuditPost(btn);
    });
    markAuditSelection();
    syncAuditButtons();
  }

  document.querySelectorAll('#pt-audit-out [data-pt-audit-id]').forEach(bindAuditPost);

  var auditScan = $('pt-audit-scan');
  if (auditScan) {
    auditScan.addEventListener('click', function () {
      setText($('pt-audit-status'), '…');
      rest('/audit-posts').then(function (data) {
        renderAudit(data);
      }).catch(function (err) {
        setText($('pt-audit-status'), err.message);
      });
    });
  }
  var auditPreview = $('pt-audit-preview');
  if (auditPreview) {
    auditPreview.addEventListener('click', function () {
      if (!auditPost || !auditCodes.length) {
        setText($('pt-audit-note'), strings.auditNeed || '');
        return;
      }
      setText($('pt-audit-note'), '…');
      rest('/audit-preview', { post: auditPost, codes: auditCodes }).then(function (data) {
        setText($('pt-audit-note'), data.note || '');
        var copy = $('pt-audit-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        auditReady = true;
        syncAuditButtons();
      }).catch(function (err) {
        auditReady = false;
        syncAuditButtons();
        setText($('pt-audit-note'), err.message);
      });
    });
  }
  var auditGo = $('pt-audit-go');
  if (auditGo) {
    auditGo.addEventListener('click', function () {
      if (!auditPost || !auditCodes.length || !auditReady) {
        setText($('pt-audit-note'), strings.auditNeed || '');
        return;
      }
      setText($('pt-audit-note'), '…');
      rest('/audit', { post: auditPost, codes: auditCodes }).then(function (data) {
        setText($('pt-audit-note'), data.note || '');
        var copy = $('pt-audit-copy');
        if (copy) {
          copy.hidden = true;
        }
        auditSaved = auditPost;
        auditReady = false;
        rest('/audit-posts').then(function (fresh) {
          renderAudit(fresh);
        }).catch(function () {
          syncAuditButtons();
        });
      }).catch(function (err) {
        setText($('pt-audit-note'), err.message);
      });
    });
  }
  var auditUndo = $('pt-audit-undo');
  if (auditUndo) {
    auditUndo.addEventListener('click', function () {
      if (auditSaved <= 0) {
        return;
      }
      setText($('pt-audit-note'), '…');
      rest('/audit-undo', { post: auditSaved }).then(function (data) {
        setText($('pt-audit-note'), data.note || '');
        var copy = $('pt-audit-copy');
        if (copy) {
          copy.hidden = true;
        }
        auditSaved = 0;
        auditReady = false;
        rest('/audit-posts').then(function (fresh) {
          renderAudit(fresh);
        }).catch(function () {
          syncAuditButtons();
        });
      }).catch(function (err) {
        setText($('pt-audit-note'), err.message);
      });
    });
  }

  syncAuditButtons();

  var outlinePost = 0;
  var outlineCodes = [];
  var outlineReady = false;
  var outlineSaved = 0;

  function syncOutlineButtons() {
    var has = outlinePost > 0 && outlineCodes.length > 0;
    var preview = $('pt-outline-preview');
    var go = $('pt-outline-go');
    var undo = $('pt-outline-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !outlineReady || !has;
    }
    if (undo) {
      undo.disabled = outlineSaved <= 0;
    }
  }

  function markOutlineSelection() {
    document.querySelectorAll('#pt-outline-out [data-pt-outline-id]').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-pt-outline-id') || '0', 10);
      if (id === outlinePost) {
        btn.classList.add('is-on');
      } else {
        btn.classList.remove('is-on');
      }
      btn.querySelectorAll('[data-pt-outline-code]').forEach(function (chip) {
        var code = chip.getAttribute('data-pt-outline-code') || '';
        if (id === outlinePost && outlineCodes.indexOf(code) !== -1) {
          chip.classList.add('is-on');
        } else {
          chip.classList.remove('is-on');
        }
      });
    });
  }

  function bindOutlinePost(btn) {
    btn.addEventListener('click', function (e) {
      var id = parseInt(btn.getAttribute('data-pt-outline-id') || '0', 10);
      if (!id) {
        return;
      }
      var all = (btn.getAttribute('data-pt-outline-codes') || '').split(',').filter(Boolean);
      var chip = e.target.closest('[data-pt-outline-code]');
      var code = chip ? (chip.getAttribute('data-pt-outline-code') || '') : '';
      if (chip && id === outlinePost && code) {
        var at = outlineCodes.indexOf(code);
        if (at === -1) {
          outlineCodes.push(code);
        } else {
          outlineCodes.splice(at, 1);
        }
      } else {
        outlinePost = id;
        outlineCodes = all.slice();
      }
      outlineReady = false;
      markOutlineSelection();
      syncOutlineButtons();
    });
  }

  function outlineHeadLabel(head) {
    if (head && head.text) {
      return head.text;
    }
    return strings.outlineHead || 'Heading';
  }

  function renderOutline(data) {
    var box = $('pt-outline-out');
    var status = $('pt-outline-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    var scanned = data && data.scanned ? data.scanned : 0;
    if (!items.length) {
      setText(status, strings.outlineNone || '');
      markOutlineSelection();
      syncOutlineButtons();
      return;
    }
    setText(status, (strings.outlineCount || '%1$s outlines in the last %2$s.')
      .replace('%1$s', String(items.length))
      .replace('%2$s', String(scanned)));
    items.forEach(function (item) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pt-outline-post';
      btn.setAttribute('data-pt-outline-id', String(item.id || 0));
      var codes = [];
      var issues = item.issues || [];
      issues.forEach(function (issue) {
        if (issue && issue.code) {
          codes.push(issue.code);
        }
      });
      btn.setAttribute('data-pt-outline-codes', codes.join(','));
      var title = document.createElement('strong');
      title.textContent = item.title || ('#' + item.id);
      btn.appendChild(title);
      var n = document.createElement('span');
      n.className = 'pt-outline-n';
      n.textContent = String(item.n || issues.length);
      btn.appendChild(n);
      var ladder = document.createElement('span');
      ladder.className = 'pt-outline-ladder';
      (item.heads || []).forEach(function (head) {
        var step = document.createElement('span');
        step.className = 'pt-outline-head';
        step.setAttribute('data-pt-outline-level', String(head.level || 0));
        var em = document.createElement('em');
        em.textContent = 'H' + String(head.level || 0);
        var label = document.createElement('span');
        label.textContent = outlineHeadLabel(head);
        step.appendChild(em);
        step.appendChild(label);
        ladder.appendChild(step);
      });
      btn.appendChild(ladder);
      var chips = document.createElement('span');
      chips.className = 'pt-outline-chips';
      issues.forEach(function (issue) {
        var chip = document.createElement('span');
        chip.className = 'pt-outline-chip';
        chip.setAttribute('data-pt-outline-code', issue.code || '');
        chip.textContent = issue.label || issue.code || '';
        chips.appendChild(chip);
      });
      btn.appendChild(chips);
      box.appendChild(btn);
      bindOutlinePost(btn);
    });
    markOutlineSelection();
    syncOutlineButtons();
  }

  document.querySelectorAll('#pt-outline-out [data-pt-outline-id]').forEach(bindOutlinePost);

  var outlineScan = $('pt-outline-scan');
  if (outlineScan) {
    outlineScan.addEventListener('click', function () {
      setText($('pt-outline-status'), '…');
      rest('/outline-posts').then(function (data) {
        renderOutline(data);
      }).catch(function (err) {
        setText($('pt-outline-status'), err.message);
      });
    });
  }
  var outlinePreview = $('pt-outline-preview');
  if (outlinePreview) {
    outlinePreview.addEventListener('click', function () {
      if (!outlinePost || !outlineCodes.length) {
        setText($('pt-outline-note'), strings.outlineNeed || '');
        return;
      }
      setText($('pt-outline-note'), '…');
      rest('/outline-preview', { post: outlinePost, codes: outlineCodes }).then(function (data) {
        setText($('pt-outline-note'), data.note || '');
        var copy = $('pt-outline-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        outlineReady = true;
        syncOutlineButtons();
      }).catch(function (err) {
        outlineReady = false;
        syncOutlineButtons();
        setText($('pt-outline-note'), err.message);
      });
    });
  }
  var outlineGo = $('pt-outline-go');
  if (outlineGo) {
    outlineGo.addEventListener('click', function () {
      if (!outlinePost || !outlineCodes.length || !outlineReady) {
        setText($('pt-outline-note'), strings.outlineNeed || '');
        return;
      }
      setText($('pt-outline-note'), '…');
      rest('/outline', { post: outlinePost, codes: outlineCodes }).then(function (data) {
        setText($('pt-outline-note'), data.note || '');
        var copy = $('pt-outline-copy');
        if (copy) {
          copy.hidden = true;
        }
        outlineSaved = outlinePost;
        outlineReady = false;
        rest('/outline-posts').then(function (fresh) {
          renderOutline(fresh);
        }).catch(function () {
          syncOutlineButtons();
        });
      }).catch(function (err) {
        setText($('pt-outline-note'), err.message);
      });
    });
  }
  var outlineUndo = $('pt-outline-undo');
  if (outlineUndo) {
    outlineUndo.addEventListener('click', function () {
      if (outlineSaved <= 0) {
        return;
      }
      setText($('pt-outline-note'), '…');
      rest('/outline-undo', { post: outlineSaved }).then(function (data) {
        setText($('pt-outline-note'), data.note || '');
        var copy = $('pt-outline-copy');
        if (copy) {
          copy.hidden = true;
        }
        outlineSaved = 0;
        outlineReady = false;
        rest('/outline-posts').then(function (fresh) {
          renderOutline(fresh);
        }).catch(function () {
          syncOutlineButtons();
        });
      }).catch(function (err) {
        setText($('pt-outline-note'), err.message);
      });
    });
  }

  syncOutlineButtons();

  var stitchHub = 0;
  var stitchOrphan = 0;
  var stitchReady = false;
  var stitchSaved = 0;

  function syncStitchButtons() {
    var pair = stitchHub > 0 && stitchOrphan > 0 && stitchHub !== stitchOrphan;
    var preview = $('pt-stitch-preview');
    var go = $('pt-stitch-go');
    var undo = $('pt-stitch-undo');
    if (preview) {
      preview.disabled = !pair;
    }
    if (go) {
      go.disabled = !stitchReady || !pair;
    }
    if (undo) {
      undo.disabled = stitchSaved <= 0;
    }
  }

  function markStitchSelection() {
    document.querySelectorAll('#pt-stitch [data-pt-stitch-id]').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-pt-stitch-id') || '0', 10);
      var role = btn.getAttribute('data-pt-stitch-role') || '';
      if ((role === 'hub' && id === stitchHub) || (role === 'orphan' && id === stitchOrphan)) {
        btn.classList.add('is-on');
      } else {
        btn.classList.remove('is-on');
      }
    });
  }

  function bindStitchCard(btn) {
    btn.addEventListener('click', function () {
      var id = parseInt(btn.getAttribute('data-pt-stitch-id') || '0', 10);
      var role = btn.getAttribute('data-pt-stitch-role') || '';
      if (!id) {
        return;
      }
      if (role === 'hub') {
        stitchHub = id;
      } else if (role === 'orphan') {
        stitchOrphan = id;
      } else {
        return;
      }
      stitchReady = false;
      markStitchSelection();
      syncStitchButtons();
    });
  }

  function stitchOutLabel(n) {
    return (strings.stitchOut || '%s outbound').replace('%s', String(n || 0));
  }

  function stitchCard(item, role) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pt-stitch-card';
    btn.setAttribute('data-pt-stitch-role', role);
    btn.setAttribute('data-pt-stitch-id', String(item.id || 0));
    var em = document.createElement('em');
    em.textContent = String(item.inbound || 0);
    var title = document.createElement('strong');
    title.textContent = item.title || ('#' + item.id);
    var meta = document.createElement('span');
    meta.textContent = stitchOutLabel(item.outbound);
    btn.appendChild(em);
    btn.appendChild(title);
    btn.appendChild(meta);
    bindStitchCard(btn);
    return btn;
  }

  function renderStitch(data) {
    var hubs = $('pt-stitch-hubs');
    var orphans = $('pt-stitch-orphans');
    var status = $('pt-stitch-status');
    if (!hubs || !orphans) {
      return;
    }
    hubs.textContent = '';
    orphans.textContent = '';
    var hubItems = (data && data.hubs) || [];
    var orphanItems = (data && data.orphans) || [];
    var scanned = data && data.scanned ? data.scanned : 0;
    if (!orphanItems.length) {
      setText(status, strings.stitchNone || '');
    } else {
      setText(status, (strings.stitchCount || '%1$s unlinked in the last %2$s.')
        .replace('%1$s', String(orphanItems.length))
        .replace('%2$s', String(scanned)));
    }
    hubItems.forEach(function (item) {
      hubs.appendChild(stitchCard(item, 'hub'));
    });
    orphanItems.forEach(function (item) {
      orphans.appendChild(stitchCard(item, 'orphan'));
    });
    markStitchSelection();
    syncStitchButtons();
  }

  document.querySelectorAll('#pt-stitch [data-pt-stitch-id]').forEach(bindStitchCard);

  var stitchScan = $('pt-stitch-scan');
  if (stitchScan) {
    stitchScan.addEventListener('click', function () {
      setText($('pt-stitch-status'), '…');
      rest('/stitch-posts').then(function (data) {
        renderStitch(data);
      }).catch(function (err) {
        setText($('pt-stitch-status'), err.message);
      });
    });
  }
  var stitchPreview = $('pt-stitch-preview');
  if (stitchPreview) {
    stitchPreview.addEventListener('click', function () {
      if (!stitchHub || !stitchOrphan || stitchHub === stitchOrphan) {
        setText($('pt-stitch-note'), strings.stitchNeed || '');
        return;
      }
      setText($('pt-stitch-note'), '…');
      rest('/stitch-preview', { hub: stitchHub, orphan: stitchOrphan }).then(function (data) {
        setText($('pt-stitch-note'), data.note || '');
        var copy = $('pt-stitch-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        stitchReady = true;
        syncStitchButtons();
      }).catch(function (err) {
        stitchReady = false;
        syncStitchButtons();
        setText($('pt-stitch-note'), err.message);
      });
    });
  }
  var stitchGo = $('pt-stitch-go');
  if (stitchGo) {
    stitchGo.addEventListener('click', function () {
      if (!stitchHub || !stitchOrphan || stitchHub === stitchOrphan || !stitchReady) {
        setText($('pt-stitch-note'), strings.stitchNeed || '');
        return;
      }
      setText($('pt-stitch-note'), '…');
      rest('/stitch', { hub: stitchHub, orphan: stitchOrphan }).then(function (data) {
        setText($('pt-stitch-note'), data.note || '');
        var copy = $('pt-stitch-copy');
        if (copy) {
          copy.hidden = true;
        }
        stitchSaved = stitchHub;
        stitchReady = false;
        rest('/stitch-posts').then(function (fresh) {
          renderStitch(fresh);
        }).catch(function () {
          syncStitchButtons();
        });
      }).catch(function (err) {
        setText($('pt-stitch-note'), err.message);
      });
    });
  }
  var stitchUndo = $('pt-stitch-undo');
  if (stitchUndo) {
    stitchUndo.addEventListener('click', function () {
      if (stitchSaved <= 0) {
        return;
      }
      setText($('pt-stitch-note'), '…');
      rest('/stitch-undo', { hub: stitchSaved }).then(function (data) {
        setText($('pt-stitch-note'), data.note || '');
        var copy = $('pt-stitch-copy');
        if (copy) {
          copy.hidden = true;
        }
        stitchSaved = 0;
        stitchReady = false;
        rest('/stitch-posts').then(function (fresh) {
          renderStitch(fresh);
        }).catch(function () {
          syncStitchButtons();
        });
      }).catch(function (err) {
        setText($('pt-stitch-note'), err.message);
      });
    });
  }

  syncStitchButtons();

  var pantryKeys = [];
  var pantryReady = false;
  var pantrySaved = 0;

  function syncPantryButtons() {
    var has = pantryKeys.length > 0;
    var preview = $('pt-pantry-preview');
    var go = $('pt-pantry-go');
    var undo = $('pt-pantry-undo');
    if (preview) {
      preview.disabled = !has;
    }
    if (go) {
      go.disabled = !pantryReady || !has;
    }
    if (undo) {
      undo.disabled = pantrySaved <= 0;
    }
  }

  function markPantrySelection() {
    document.querySelectorAll('#pt-pantry [data-pt-pantry-key]').forEach(function (btn) {
      var key = btn.getAttribute('data-pt-pantry-key') || '';
      if (pantryKeys.indexOf(key) !== -1) {
        btn.classList.add('is-on');
      } else {
        btn.classList.remove('is-on');
      }
    });
  }

  function bindPantryJar(btn) {
    btn.addEventListener('click', function () {
      var key = btn.getAttribute('data-pt-pantry-key') || '';
      var open = btn.getAttribute('data-pt-pantry-open') === '1';
      if (!key || !open) {
        return;
      }
      var at = pantryKeys.indexOf(key);
      if (at === -1) {
        pantryKeys.push(key);
      } else {
        pantryKeys.splice(at, 1);
      }
      pantryReady = false;
      markPantrySelection();
      syncPantryButtons();
    });
  }

  function pantryJar(item) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pt-pantry-jar' + (item.open ? '' : ' is-locked');
    btn.setAttribute('data-pt-pantry-key', item.key || '');
    btn.setAttribute('data-pt-pantry-open', item.open ? '1' : '0');
    var fill = document.createElement('span');
    fill.className = 'pt-pantry-fill';
    fill.style.height = Math.max(8, Math.min(100, parseInt(item.fill, 10) || 8)) + '%';
    var em = document.createElement('em');
    em.textContent = item.size || '';
    var title = document.createElement('strong');
    title.textContent = item.key || '';
    var meta = document.createElement('span');
    meta.textContent = item.ttl_label || '';
    btn.appendChild(fill);
    btn.appendChild(em);
    btn.appendChild(title);
    btn.appendChild(meta);
    bindPantryJar(btn);
    return btn;
  }

  function renderPantry(data) {
    var shelf = $('pt-pantry-shelf');
    var status = $('pt-pantry-status');
    if (!shelf) {
      return;
    }
    shelf.textContent = '';
    var jars = (data && data.jars) || [];
    var label = (data && data.bytes_label) || '';
    if (!jars.length) {
      setText(status, strings.pantryNone || '');
    } else {
      setText(status, (strings.pantryCount || '%1$s leftovers · %2$s.')
        .replace('%1$s', String(jars.length))
        .replace('%2$s', label));
    }
    jars.forEach(function (item) {
      shelf.appendChild(pantryJar(item));
    });
    pantryKeys = pantryKeys.filter(function (key) {
      return jars.some(function (item) {
        return item.key === key && item.open;
      });
    });
    markPantrySelection();
    syncPantryButtons();
  }

  document.querySelectorAll('#pt-pantry [data-pt-pantry-key]').forEach(bindPantryJar);

  var pantryScan = $('pt-pantry-scan');
  if (pantryScan) {
    pantryScan.addEventListener('click', function () {
      setText($('pt-pantry-status'), '…');
      rest('/pantry').then(function (data) {
        renderPantry(data);
      }).catch(function (err) {
        setText($('pt-pantry-status'), err.message);
      });
    });
  }
  var pantryPreview = $('pt-pantry-preview');
  if (pantryPreview) {
    pantryPreview.addEventListener('click', function () {
      if (!pantryKeys.length) {
        setText($('pt-pantry-note'), strings.pantryNeed || '');
        return;
      }
      setText($('pt-pantry-note'), '…');
      rest('/pantry-preview', { keys: pantryKeys }).then(function (data) {
        setText($('pt-pantry-note'), data.note || '');
        var copy = $('pt-pantry-copy');
        if (copy) {
          copy.hidden = false;
          copy.textContent = data.copy || '';
        }
        pantryReady = true;
        syncPantryButtons();
      }).catch(function (err) {
        pantryReady = false;
        syncPantryButtons();
        setText($('pt-pantry-note'), err.message);
      });
    });
  }
  var pantryGo = $('pt-pantry-go');
  if (pantryGo) {
    pantryGo.addEventListener('click', function () {
      if (!pantryKeys.length || !pantryReady) {
        setText($('pt-pantry-note'), strings.pantryNeed || '');
        return;
      }
      setText($('pt-pantry-note'), '…');
      rest('/pantry', { keys: pantryKeys }).then(function (data) {
        setText($('pt-pantry-note'), data.note || '');
        var copy = $('pt-pantry-copy');
        if (copy) {
          copy.hidden = true;
        }
        pantrySaved = pantryKeys.length;
        pantryReady = false;
        pantryKeys = [];
        rest('/pantry').then(function (fresh) {
          renderPantry(fresh);
        }).catch(function () {
          syncPantryButtons();
        });
      }).catch(function (err) {
        setText($('pt-pantry-note'), err.message);
      });
    });
  }
  var pantryUndo = $('pt-pantry-undo');
  if (pantryUndo) {
    pantryUndo.addEventListener('click', function () {
      if (pantrySaved <= 0) {
        return;
      }
      setText($('pt-pantry-note'), '…');
      rest('/pantry-undo', { n: pantrySaved }).then(function (data) {
        setText($('pt-pantry-note'), data.note || '');
        var copy = $('pt-pantry-copy');
        if (copy) {
          copy.hidden = true;
        }
        pantrySaved = 0;
        pantryReady = false;
        rest('/pantry').then(function (fresh) {
          renderPantry(fresh);
        }).catch(function () {
          syncPantryButtons();
        });
      }).catch(function (err) {
        setText($('pt-pantry-note'), err.message);
      });
    });
  }

  syncPantryButtons();

  function bindUnusedTrash(btn) {
    btn.addEventListener('click', function () {
      var id = parseInt(btn.getAttribute('data-pt-unused-trash') || '0', 10);
      if (!id) {
        return;
      }
      btn.disabled = true;
      rest('/unused-trash', { id: id }).then(function () {
        var row = btn.closest('[data-pt-unused-id]');
        if (row) {
          row.setAttribute('data-pt-unused-gone', '1');
        }
        btn.textContent = strings.unusedGone || 'In the trash';
      }).catch(function (err) {
        btn.disabled = false;
        setText($('pt-unused-status'), err.message);
      });
    });
  }

  function renderUnused(data) {
    var box = $('pt-unused-out');
    var status = $('pt-unused-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.unusedNone || '');
      return;
    }
    var tpl = strings.unusedCount || '%1$s unused images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      li.setAttribute('data-pt-unused-id', String(item.id || ''));
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var name = document.createElement('strong');
      name.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(name);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.unusedOpen || 'Open in Media';
        li.appendChild(link);
      }
      if (item.canTrash) {
        var trash = document.createElement('button');
        trash.type = 'button';
        trash.className = 'pt-btn';
        trash.setAttribute('data-pt-unused-trash', String(item.id || ''));
        trash.textContent = strings.unusedTrash || 'Move to trash';
        bindUnusedTrash(trash);
        li.appendChild(trash);
      }
      box.appendChild(li);
    });
  }

  document.querySelectorAll('[data-pt-unused-trash]').forEach(bindUnusedTrash);

  var unusedScan = $('pt-unused-scan');
  if (unusedScan) {
    unusedScan.addEventListener('click', function () {
      setText($('pt-unused-status'), '…');
      rest('/unused').then(function (data) {
        renderUnused(data);
      }).catch(function (err) {
        setText($('pt-unused-status'), err.message);
      });
    });
  }

  function paintMissingNote(btn) {
    var note = $('pt-missing-note');
    if (!note || !btn) {
      return;
    }
    document.querySelectorAll('#pt-missing [data-pt-missing-id]').forEach(function (other) {
      other.classList.toggle('is-on', other === btn);
    });
    setText(note, btn.getAttribute('data-pt-missing-note') || '');
  }

  function renderMissing(data) {
    var box = $('pt-missing-out');
    var status = $('pt-missing-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.missingNone || '');
      setText($('pt-missing-note'), '');
      return;
    }
    var tpl = strings.missingCount || '%1$s missing originals in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-missing-id', String(item.id || ''));
      btn.setAttribute('data-pt-missing-note', item.note || '');
      var name = document.createElement('strong');
      name.textContent = item.title || ('#' + String(item.id || ''));
      btn.appendChild(name);
      var file = document.createElement('span');
      file.textContent = item.name || '';
      btn.appendChild(file);
      btn.addEventListener('click', function () {
        paintMissingNote(btn);
      });
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.missingOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
    setText($('pt-missing-note'), '');
  }

  document.querySelectorAll('#pt-missing [data-pt-missing-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      paintMissingNote(btn);
    });
  });

  var missingScan = $('pt-missing-scan');
  if (missingScan) {
    missingScan.addEventListener('click', function () {
      setText($('pt-missing-status'), '…');
      rest('/missing').then(function (data) {
        renderMissing(data);
      }).catch(function (err) {
        setText($('pt-missing-status'), err.message);
      });
    });
  }

  function paintWeightNote(btn) {
    var note = $('pt-weight-note');
    if (!note || !btn) {
      return;
    }
    note.textContent = btn.getAttribute('data-pt-weight-note') || '';
    document.querySelectorAll('#pt-weight-out [data-pt-weight-id]').forEach(function (other) {
      other.classList.toggle('is-on', other === btn);
    });
  }

  function renderWeight(data) {
    var box = $('pt-weight-out');
    var status = $('pt-weight-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.weightNone || '');
      return;
    }
    var tpl = strings.weightCount || '%1$s heaviest files in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-weight-id', String(item.id || ''));
      btn.setAttribute('data-pt-weight-note', item.note || '');
      btn.setAttribute('data-pt-weight-wide', item.wide ? '1' : '0');
      var name = document.createElement('strong');
      name.textContent = item.title || ('#' + String(item.id || ''));
      btn.appendChild(name);
      var size = document.createElement('span');
      size.textContent = item.size || '';
      btn.appendChild(size);
      var bar = document.createElement('span');
      bar.className = 'pt-weight-bar';
      bar.style.width = String(parseInt(item.share, 10) || 0) + '%';
      btn.appendChild(bar);
      btn.addEventListener('click', function () {
        paintWeightNote(btn);
      });
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.weightOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  document.querySelectorAll('#pt-weight-out [data-pt-weight-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      paintWeightNote(btn);
    });
  });

  var weightScan = $('pt-weight-scan');
  if (weightScan) {
    weightScan.addEventListener('click', function () {
      setText($('pt-weight-status'), '…');
      rest('/weight').then(function (data) {
        renderWeight(data);
      }).catch(function (err) {
        setText($('pt-weight-status'), err.message);
      });
    });
  }

  var swatchId = 0;

  function safeHex(value) {
    var hex = String(value || '').toLowerCase();
    if (!/^#[0-9a-f]{6}$/.test(hex)) {
      return '';
    }
    return hex;
  }

  function markSwatchRow(id) {
    var box = $('pt-swatch-out');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-swatch-id]').forEach(function (other) {
      if (other.getAttribute('data-pt-swatch-id') === String(id)) {
        other.classList.add('is-on');
      } else {
        other.classList.remove('is-on');
      }
    });
  }

  function paintSwatchNote(hex) {
    var note = $('pt-swatch-note');
    if (!note) {
      return;
    }
    var clean = safeHex(hex);
    if (clean) {
      note.textContent = clean;
    }
    document.querySelectorAll('#pt-swatch-chips [data-pt-hex]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-hex') === clean);
    });
  }

  function paintSwatchChips(data) {
    var box = $('pt-swatch-chips');
    var note = $('pt-swatch-note');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.swatches || [];
    if (!items.length) {
      setText(note, strings.swatchEmpty || '');
      return;
    }
    if (note) {
      note.textContent = data.note || '';
    }
    items.forEach(function (item) {
      var hex = safeHex(item.hex);
      if (!hex) {
        return;
      }
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-hex', hex);
      var chip = document.createElement('span');
      chip.className = 'pt-swatch-chip';
      chip.style.backgroundColor = hex;
      btn.appendChild(chip);
      var code = document.createElement('strong');
      code.textContent = hex;
      btn.appendChild(code);
      var share = document.createElement('span');
      share.textContent = String(parseInt(item.share, 10) || 0) + '%';
      btn.appendChild(share);
      btn.addEventListener('click', function () {
        paintSwatchNote(hex);
      });
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  function loadSwatch(id) {
    if (!id) {
      setText($('pt-swatch-status'), strings.swatchNeed || '');
      return;
    }
    swatchId = id;
    if ($('pt-swatch-go')) {
      $('pt-swatch-go').disabled = false;
    }
    markSwatchRow(id);
    setText($('pt-swatch-note'), '…');
    rest('/swatches', { id: id }).then(function (data) {
      paintSwatchChips(data);
    }).catch(function (err) {
      setText($('pt-swatch-note'), err.message);
    });
  }

  function renderSwatchList(data) {
    var box = $('pt-swatch-out');
    var status = $('pt-swatch-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.swatchNone || '');
      return;
    }
    var tpl = strings.swatchCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-swatch-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.swatchOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var swatchOut = $('pt-swatch-out');
  if (swatchOut) {
    swatchOut.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-swatch-id]');
      if (!btn || !swatchOut.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-swatch-id') || '0', 10);
      loadSwatch(id);
    });
  }

  var swatchPick = $('pt-swatch-pick');
  if (swatchPick) {
    swatchPick.addEventListener('click', function () {
      pickImage(function (id) {
        swatchId = id;
        if ($('pt-swatch-go')) {
          $('pt-swatch-go').disabled = false;
        }
        setText($('pt-swatch-status'), '#' + id);
      });
    });
  }

  var swatchGo = $('pt-swatch-go');
  if (swatchGo) {
    swatchGo.addEventListener('click', function () {
      if (!swatchId) {
        setText($('pt-swatch-status'), strings.swatchNeed || '');
        return;
      }
      loadSwatch(swatchId);
    });
  }

  var swatchScan = $('pt-swatch-scan');
  if (swatchScan) {
    swatchScan.addEventListener('click', function () {
      setText($('pt-swatch-status'), '…');
      rest('/swatch-list').then(function (data) {
        renderSwatchList(data);
      }).catch(function (err) {
        setText($('pt-swatch-status'), err.message);
      });
    });
  }

  var sizesId = 0;

  function markSizesRow(id) {
    var box = $('pt-sizes-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-sizes-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-sizes-id') === String(id));
    });
  }

  function paintSizeNote(btn) {
    var note = $('pt-sizes-note');
    if (!note || !btn) {
      return;
    }
    document.querySelectorAll('#pt-sizes-out [data-pt-size]').forEach(function (other) {
      other.classList.toggle('is-on', other === btn);
    });
    setText(note, btn.getAttribute('data-pt-size-note') || '');
  }

  function paintSizeRows(data) {
    var box = $('pt-sizes-out');
    var note = $('pt-sizes-note');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.sizes || [];
    if (!items.length) {
      setText(note, strings.sizesEmpty || '');
      return;
    }
    if (note) {
      note.textContent = data.note || '';
    }
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-size', String(item.key || ''));
      btn.setAttribute('data-pt-size-note', item.note || '');
      var name = document.createElement('strong');
      name.textContent = item.label || item.key || '';
      btn.appendChild(name);
      var dim = document.createElement('span');
      dim.textContent = String(item.width || 0) + ' × ' + String(item.height || 0);
      btn.appendChild(dim);
      btn.addEventListener('click', function () {
        paintSizeNote(btn);
      });
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  function loadSizes(id) {
    if (!id) {
      setText($('pt-sizes-status'), strings.sizesNeed || '');
      return;
    }
    sizesId = id;
    if ($('pt-sizes-go')) {
      $('pt-sizes-go').disabled = false;
    }
    markSizesRow(id);
    setText($('pt-sizes-note'), '…');
    rest('/sizes', { id: id }).then(function (data) {
      paintSizeRows(data);
    }).catch(function (err) {
      setText($('pt-sizes-note'), err.message);
    });
  }

  function renderSizeList(data) {
    var box = $('pt-sizes-list');
    var status = $('pt-sizes-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.sizesNone || '');
      return;
    }
    var tpl = strings.sizesCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-sizes-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.sizesOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var sizesList = $('pt-sizes-list');
  if (sizesList) {
    sizesList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-sizes-id]');
      if (!btn || !sizesList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-sizes-id') || '0', 10);
      loadSizes(id);
    });
  }

  var sizesPick = $('pt-sizes-pick');
  if (sizesPick) {
    sizesPick.addEventListener('click', function () {
      pickImage(function (id) {
        sizesId = id;
        if ($('pt-sizes-go')) {
          $('pt-sizes-go').disabled = false;
        }
        setText($('pt-sizes-status'), '#' + id);
      });
    });
  }

  var sizesGo = $('pt-sizes-go');
  if (sizesGo) {
    sizesGo.addEventListener('click', function () {
      if (!sizesId) {
        setText($('pt-sizes-status'), strings.sizesNeed || '');
        return;
      }
      loadSizes(sizesId);
    });
  }

  var sizesScan = $('pt-sizes-scan');
  if (sizesScan) {
    sizesScan.addEventListener('click', function () {
      setText($('pt-sizes-status'), '…');
      rest('/size-list').then(function (data) {
        renderSizeList(data);
      }).catch(function (err) {
        setText($('pt-sizes-status'), err.message);
      });
    });
  }

  var rebuildId = 0;

  function markRebuildRow(id) {
    var box = $('pt-rebuild-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-rebuild-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-rebuild-id') === String(id));
    });
  }

  function runRebuild(id) {
    if (!id) {
      setText($('pt-rebuild-status'), strings.rebuildNeed || '');
      return;
    }
    rebuildId = id;
    if ($('pt-rebuild-go')) {
      $('pt-rebuild-go').disabled = false;
    }
    markRebuildRow(id);
    setText($('pt-rebuild-note'), '…');
    rest('/rebuild', { id: id }).then(function (data) {
      setText($('pt-rebuild-note'), data.note || '');
    }).catch(function (err) {
      setText($('pt-rebuild-note'), err.message);
    });
  }

  function renderRebuildList(data) {
    var box = $('pt-rebuild-list');
    var status = $('pt-rebuild-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.rebuildNone || '');
      return;
    }
    var tpl = strings.rebuildCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-rebuild-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.rebuildOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var rebuildList = $('pt-rebuild-list');
  if (rebuildList) {
    rebuildList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-rebuild-id]');
      if (!btn || !rebuildList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-rebuild-id') || '0', 10);
      rebuildId = id;
      if ($('pt-rebuild-go')) {
        $('pt-rebuild-go').disabled = false;
      }
      markRebuildRow(id);
      setText($('pt-rebuild-status'), '#' + id);
    });
  }

  var rebuildPick = $('pt-rebuild-pick');
  if (rebuildPick) {
    rebuildPick.addEventListener('click', function () {
      pickImage(function (id) {
        rebuildId = id;
        if ($('pt-rebuild-go')) {
          $('pt-rebuild-go').disabled = false;
        }
        setText($('pt-rebuild-status'), '#' + id);
      });
    });
  }

  var rebuildGo = $('pt-rebuild-go');
  if (rebuildGo) {
    rebuildGo.addEventListener('click', function () {
      runRebuild(rebuildId);
    });
  }

  var rebuildScan = $('pt-rebuild-scan');
  if (rebuildScan) {
    rebuildScan.addEventListener('click', function () {
      setText($('pt-rebuild-status'), '…');
      rest('/rebuild-list').then(function (data) {
        renderRebuildList(data);
      }).catch(function (err) {
        setText($('pt-rebuild-status'), err.message);
      });
    });
  }

  var ladderId = 0;

  function markLadderRow(id) {
    var box = $('pt-ladder-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-ladder-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-ladder-id') === String(id));
    });
  }

  function paintLadder(data) {
    setText($('pt-ladder-note'), data.note || '');
    var box = $('pt-ladder-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var rungs = data.rungs || [];
    if (!rungs.length) {
      setText($('pt-ladder-note'), (data.note || '') || (strings.ladderEmpty || ''));
      return;
    }
    rungs.forEach(function (rung) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-ladder-q', String(rung.quality || ''));
      btn.setAttribute('data-pt-ladder-note', rung.note || '');
      var q = document.createElement('span');
      q.textContent = 'JPEG ' + String(rung.quality || '');
      btn.appendChild(q);
      var label = document.createElement('span');
      label.textContent = rung.label || '';
      btn.appendChild(label);
      var bar = document.createElement('span');
      bar.className = 'pt-ladder-bar';
      var pct = parseInt(rung.pct, 10);
      if (!pct || pct < 8) {
        pct = 8;
      }
      if (pct > 100) {
        pct = 100;
      }
      bar.style.width = pct + '%';
      btn.appendChild(bar);
      box.appendChild(btn);
    });
  }

  function runLadder(id) {
    if (!id) {
      setText($('pt-ladder-status'), strings.ladderNeed || '');
      return;
    }
    ladderId = id;
    if ($('pt-ladder-go')) {
      $('pt-ladder-go').disabled = false;
    }
    markLadderRow(id);
    setText($('pt-ladder-note'), '…');
    rest('/ladder', { id: id }).then(function (data) {
      paintLadder(data);
    }).catch(function (err) {
      setText($('pt-ladder-note'), err.message);
    });
  }

  function renderLadderList(data) {
    var box = $('pt-ladder-list');
    var status = $('pt-ladder-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.ladderNone || '');
      return;
    }
    var tpl = strings.ladderCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-ladder-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.ladderOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var ladderList = $('pt-ladder-list');
  if (ladderList) {
    ladderList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-ladder-id]');
      if (!btn || !ladderList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-ladder-id') || '0', 10);
      runLadder(id);
    });
  }

  var ladderOut = $('pt-ladder-out');
  if (ladderOut) {
    ladderOut.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-ladder-q]');
      if (!btn || !ladderOut.contains(btn)) {
        return;
      }
      ladderOut.querySelectorAll('[data-pt-ladder-q]').forEach(function (other) {
        other.classList.toggle('is-on', other === btn);
      });
      setText($('pt-ladder-note'), btn.getAttribute('data-pt-ladder-note') || '');
    });
  }

  var ladderPick = $('pt-ladder-pick');
  if (ladderPick) {
    ladderPick.addEventListener('click', function () {
      pickImage(function (id) {
        ladderId = id;
        if ($('pt-ladder-go')) {
          $('pt-ladder-go').disabled = false;
        }
        setText($('pt-ladder-status'), '#' + id);
      });
    });
  }

  var ladderGo = $('pt-ladder-go');
  if (ladderGo) {
    ladderGo.addEventListener('click', function () {
      runLadder(ladderId);
    });
  }

  var ladderScan = $('pt-ladder-scan');
  if (ladderScan) {
    ladderScan.addEventListener('click', function () {
      setText($('pt-ladder-status'), '…');
      rest('/ladder-list').then(function (data) {
        renderLadderList(data);
      }).catch(function (err) {
        setText($('pt-ladder-status'), err.message);
      });
    });
  }

  var jpegId = 0;
  var jpegQuality = 82;

  function markJpegRow(id) {
    var box = $('pt-jpeg-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-jpeg-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-jpeg-id') === String(id));
    });
  }

  function runJpeg(id) {
    if (!id) {
      setText($('pt-jpeg-status'), strings.jpegNeed || '');
      return;
    }
    jpegId = id;
    if ($('pt-jpeg-go')) {
      $('pt-jpeg-go').disabled = false;
    }
    markJpegRow(id);
    setText($('pt-jpeg-note'), '…');
    rest('/jpeg', { id: id, quality: jpegQuality }).then(function (data) {
      setText($('pt-jpeg-note'), data.note || '');
    }).catch(function (err) {
      setText($('pt-jpeg-note'), err.message);
    });
  }

  function renderJpegList(data) {
    var box = $('pt-jpeg-list');
    var status = $('pt-jpeg-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.jpegNone || '');
      return;
    }
    var tpl = strings.jpegCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-jpeg-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.jpegOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  document.querySelectorAll('#pt-jpeg [data-pt-jpeg-q]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = parseInt(btn.getAttribute('data-pt-jpeg-q') || '0', 10) || 0;
      jpegQuality = next;
      document.querySelectorAll('#pt-jpeg [data-pt-jpeg-q]').forEach(function (other) {
        other.classList.toggle('is-on', other.getAttribute('data-pt-jpeg-q') === String(jpegQuality));
      });
    });
  });

  var jpegList = $('pt-jpeg-list');
  if (jpegList) {
    jpegList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-jpeg-id]');
      if (!btn || !jpegList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-jpeg-id') || '0', 10);
      jpegId = id;
      if ($('pt-jpeg-go')) {
        $('pt-jpeg-go').disabled = false;
      }
      markJpegRow(id);
      setText($('pt-jpeg-status'), '#' + id);
    });
  }

  var jpegPick = $('pt-jpeg-pick');
  if (jpegPick) {
    jpegPick.addEventListener('click', function () {
      pickImage(function (id) {
        jpegId = id;
        if ($('pt-jpeg-go')) {
          $('pt-jpeg-go').disabled = false;
        }
        setText($('pt-jpeg-status'), '#' + id);
      });
    });
  }

  var jpegGo = $('pt-jpeg-go');
  if (jpegGo) {
    jpegGo.addEventListener('click', function () {
      runJpeg(jpegId);
    });
  }

  var jpegScan = $('pt-jpeg-scan');
  if (jpegScan) {
    jpegScan.addEventListener('click', function () {
      setText($('pt-jpeg-status'), '…');
      rest('/jpeg-list').then(function (data) {
        renderJpegList(data);
      }).catch(function (err) {
        setText($('pt-jpeg-status'), err.message);
      });
    });
  }

  var grayId = 0;

  function markGrayRow(id) {
    var box = $('pt-gray-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-gray-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-gray-id') === String(id));
    });
  }

  function runGray(id) {
    if (!id) {
      setText($('pt-gray-status'), strings.grayNeed || '');
      return;
    }
    grayId = id;
    if ($('pt-gray-go')) {
      $('pt-gray-go').disabled = false;
    }
    markGrayRow(id);
    setText($('pt-gray-note'), '…');
    rest('/gray', { id: id }).then(function (data) {
      setText($('pt-gray-note'), data.note || '');
    }).catch(function (err) {
      setText($('pt-gray-note'), err.message);
    });
  }

  function renderGrayList(data) {
    var box = $('pt-gray-list');
    var status = $('pt-gray-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.grayNone || '');
      return;
    }
    var tpl = strings.grayCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-gray-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.grayOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var grayList = $('pt-gray-list');
  if (grayList) {
    grayList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-gray-id]');
      if (!btn || !grayList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-gray-id') || '0', 10);
      grayId = id;
      if ($('pt-gray-go')) {
        $('pt-gray-go').disabled = false;
      }
      markGrayRow(id);
      setText($('pt-gray-status'), '#' + id);
    });
  }

  var grayPick = $('pt-gray-pick');
  if (grayPick) {
    grayPick.addEventListener('click', function () {
      pickImage(function (id) {
        grayId = id;
        if ($('pt-gray-go')) {
          $('pt-gray-go').disabled = false;
        }
        setText($('pt-gray-status'), '#' + id);
      });
    });
  }

  var grayGo = $('pt-gray-go');
  if (grayGo) {
    grayGo.addEventListener('click', function () {
      runGray(grayId);
    });
  }

  var grayScan = $('pt-gray-scan');
  if (grayScan) {
    grayScan.addEventListener('click', function () {
      setText($('pt-gray-status'), '…');
      rest('/gray-list').then(function (data) {
        renderGrayList(data);
      }).catch(function (err) {
        setText($('pt-gray-status'), err.message);
      });
    });
  }

  var whereId = 0;

  function whereKindLabel(kind) {
    if (kind === 'parent') {
      return strings.whereParent || 'Parent';
    }
    if (kind === 'featured') {
      return strings.whereFeatured || 'Featured';
    }
    if (kind === 'content') {
      return strings.whereContent || 'Content';
    }
    return kind;
  }

  function paintWhereHits(data) {
    var box = $('pt-where-hits');
    var note = $('pt-where-note');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(note, strings.whereNone || '');
      return;
    }
    var tpl = strings.whereCount || '%1$s places on the site.';
    setText(note, tpl.replace('%1$s', String(items.length)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      li.setAttribute('data-pt-where-hit', String(item.id || ''));
      var name = document.createElement('strong');
      name.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(name);
      (item.kinds || []).forEach(function (kind) {
        var chip = document.createElement('span');
        chip.setAttribute('data-pt-where-kind', String(kind));
        chip.textContent = whereKindLabel(kind);
        li.appendChild(chip);
      });
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.whereEdit || 'Edit';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function markWhereRow(id) {
    var box = $('pt-where-out');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-where-id]').forEach(function (other) {
      if (other.getAttribute('data-pt-where-id') === String(id)) {
        other.classList.add('is-on');
      } else {
        other.classList.remove('is-on');
      }
    });
  }

  function loadWhere(id) {
    if (!id) {
      setText($('pt-where-status'), strings.whereNeed || '');
      return;
    }
    whereId = id;
    if ($('pt-where-go')) {
      $('pt-where-go').disabled = false;
    }
    markWhereRow(id);
    setText($('pt-where-note'), '…');
    rest('/where', { id: id }).then(function (data) {
      paintWhereHits(data);
    }).catch(function (err) {
      setText($('pt-where-note'), err.message);
    });
  }

  function renderWhereList(data) {
    var box = $('pt-where-out');
    var status = $('pt-where-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.whereEmpty || '');
      return;
    }
    var tpl = strings.whereList || '%1$s used images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-where-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.whereOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  var whereOut = $('pt-where-out');
  if (whereOut) {
    whereOut.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-where-id]');
      if (!btn || !whereOut.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-where-id') || '0', 10);
      loadWhere(id);
    });
  }

  var wherePick = $('pt-where-pick');
  if (wherePick) {
    wherePick.addEventListener('click', function () {
      pickImage(function (id) {
        whereId = id;
        if ($('pt-where-go')) {
          $('pt-where-go').disabled = false;
        }
        setText($('pt-where-status'), '#' + id);
      });
    });
  }

  var whereGo = $('pt-where-go');
  if (whereGo) {
    whereGo.addEventListener('click', function () {
      if (!whereId) {
        setText($('pt-where-status'), strings.whereNeed || '');
        return;
      }
      loadWhere(whereId);
    });
  }

  var whereScan = $('pt-where-scan');
  if (whereScan) {
    whereScan.addEventListener('click', function () {
      setText($('pt-where-status'), '…');
      rest('/where-list').then(function (data) {
        renderWhereList(data);
      }).catch(function (err) {
        setText($('pt-where-status'), err.message);
      });
    });
  }

  function restFile(path, file, fields) {
    var body = new FormData();
    body.append('file', file, file.name || 'paste.png');
    if (fields) {
      Object.keys(fields).forEach(function (key) {
        body.append(key, fields[key]);
      });
    }
    return fetch((cfg.rest || '').replace(/\/$/, '') + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'X-WP-Nonce': cfg.nonce || ''
      },
      body: body
    }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          var msg = (data && (data.message || data.code)) || strings.failed || 'Error';
          throw new Error(msg);
        }
        return data;
      });
    });
  }

  function sendPaste(file) {
    if (!file) {
      setText($('pt-paste-out'), strings.pasteNeed || '');
      return;
    }
    setText($('pt-paste-out'), '…');
    restFile('/paste', file).then(function (data) {
      var note = data.note || strings.pasteOk || 'Saved';
      setText($('pt-paste-out'), note + (data.url ? ' · ' + data.url : ''));
    }).catch(function (err) {
      setText($('pt-paste-out'), err.message);
    });
  }

  var pasteFile = $('pt-paste-file');
  if (pasteFile) {
    pasteFile.addEventListener('change', function () {
      var files = pasteFile.files;
      sendPaste(files && files[0] ? files[0] : null);
      pasteFile.value = '';
    });
  }

  var pasteDrop = $('pt-paste-drop');
  if (pasteDrop) {
    pasteDrop.addEventListener('dragover', function (ev) {
      ev.preventDefault();
      pasteDrop.classList.add('is-on');
    });
    pasteDrop.addEventListener('dragleave', function () {
      pasteDrop.classList.remove('is-on');
    });
    pasteDrop.addEventListener('drop', function (ev) {
      ev.preventDefault();
      pasteDrop.classList.remove('is-on');
      var files = ev.dataTransfer ? ev.dataTransfer.files : null;
      sendPaste(files && files[0] ? files[0] : null);
    });
  }

  var pasteCard = $('pt-paste');
  if (pasteCard) {
    pasteCard.addEventListener('paste', function (ev) {
      var clip = ev.clipboardData ? ev.clipboardData.files : null;
      if (!clip || !clip[0]) {
        return;
      }
      ev.preventDefault();
      sendPaste(clip[0]);
    });
  }

  var replaceId = 0;

  function markReplaceRow(id) {
    var box = $('pt-replace-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-replace-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-replace-id') === String(id));
    });
  }

  function renderReplaceList(data) {
    var box = $('pt-replace-list');
    var status = $('pt-replace-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.replaceNone || '');
      return;
    }
    var tpl = strings.replaceCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-replace-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.replaceOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function runReplace() {
    var input = $('pt-replace-file');
    var file = input && input.files && input.files[0] ? input.files[0] : null;
    if (!replaceId || !file) {
      setText($('pt-replace-note'), strings.replaceNeed || '');
      return;
    }
    setText($('pt-replace-note'), '…');
    restFile('/replace', file, { id: String(replaceId) }).then(function (data) {
      setText($('pt-replace-note'), data.note || '');
      if (input) {
        input.value = '';
      }
    }).catch(function (err) {
      setText($('pt-replace-note'), err.message);
    });
  }

  var replaceList = $('pt-replace-list');
  if (replaceList) {
    replaceList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-replace-id]');
      if (!btn || !replaceList.contains(btn)) {
        return;
      }
      replaceId = parseInt(btn.getAttribute('data-pt-replace-id'), 10) || 0;
      if ($('pt-replace-go')) {
        $('pt-replace-go').disabled = replaceId <= 0;
      }
      markReplaceRow(replaceId);
    });
  }

  var replacePick = $('pt-replace-pick');
  if (replacePick) {
    replacePick.addEventListener('click', function () {
      pickImage(function (id) {
        replaceId = id;
        if ($('pt-replace-go')) {
          $('pt-replace-go').disabled = false;
        }
        markReplaceRow(id);
      });
    });
  }

  var replaceScan = $('pt-replace-scan');
  if (replaceScan) {
    replaceScan.addEventListener('click', function () {
      setText($('pt-replace-status'), '…');
      rest('/replace-list').then(function (data) {
        renderReplaceList(data);
      }).catch(function (err) {
        setText($('pt-replace-status'), err.message);
      });
    });
  }

  var replaceFile = $('pt-replace-file');
  if (replaceFile) {
    replaceFile.addEventListener('change', function () {
      if (replaceId) {
        runReplace();
      }
    });
  }

  var replaceGo = $('pt-replace-go');
  if (replaceGo) {
    replaceGo.addEventListener('click', function () {
      runReplace();
    });
  }

  var recipeId = 0;
  var recipeReady = false;
  var recipeSaved = 0;

  function recipeStepList() {
    var out = [];
    document.querySelectorAll('#pt-recipe-steps [data-pt-recipe-step].is-on').forEach(function (btn) {
      var key = btn.getAttribute('data-pt-recipe-step') || '';
      if (key) {
        out.push(key);
      }
    });
    return out;
  }

  function syncRecipeButtons() {
    var steps = recipeStepList();
    if ($('pt-recipe-preview')) {
      $('pt-recipe-preview').disabled = !(recipeId && steps.length);
    }
    if ($('pt-recipe-go')) {
      $('pt-recipe-go').disabled = !recipeReady;
    }
    if ($('pt-recipe-undo')) {
      $('pt-recipe-undo').disabled = recipeSaved <= 0;
    }
  }

  function showRecipeThumb(uri) {
    var img = $('pt-recipe-thumb');
    if (!img) {
      return;
    }
    if (uri && 0 === uri.indexOf('data:image/')) {
      img.setAttribute('src', uri);
      img.hidden = false;
      return;
    }
    img.removeAttribute('src');
    img.hidden = true;
  }

  function markRecipeRow(id) {
    var box = $('pt-recipe-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-recipe-id]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-recipe-id') === String(id));
    });
  }

  function pickRecipeImage(id) {
    recipeId = id;
    recipeReady = false;
    recipeSaved = 0;
    markRecipeRow(id);
    showRecipeThumb('');
    setText($('pt-recipe-status'), '#' + id);
    syncRecipeButtons();
  }

  function renderRecipeList(data) {
    var box = $('pt-recipe-list');
    var status = $('pt-recipe-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.recipeNone || '');
      return;
    }
    var tpl = strings.recipeCount || '%1$s recent images in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      if (item.thumb) {
        var img = document.createElement('img');
        img.setAttribute('src', item.thumb);
        img.setAttribute('alt', '');
        img.setAttribute('width', '48');
        img.setAttribute('height', '48');
        li.appendChild(img);
      }
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-recipe-id', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.recipeOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  document.querySelectorAll('#pt-recipe-steps [data-pt-recipe-step]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.classList.toggle('is-on');
      recipeReady = false;
      recipeSaved = 0;
      syncRecipeButtons();
    });
  });

  var recipeList = $('pt-recipe-list');
  if (recipeList) {
    recipeList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-recipe-id]');
      if (!btn || !recipeList.contains(btn)) {
        return;
      }
      pickRecipeImage(parseInt(btn.getAttribute('data-pt-recipe-id') || '0', 10));
    });
  }

  var recipePick = $('pt-recipe-pick');
  if (recipePick) {
    recipePick.addEventListener('click', function () {
      pickImage(function (id) {
        pickRecipeImage(id);
      });
    });
  }

  var recipeScan = $('pt-recipe-scan');
  if (recipeScan) {
    recipeScan.addEventListener('click', function () {
      setText($('pt-recipe-status'), '…');
      rest('/recipe-list').then(function (data) {
        renderRecipeList(data);
      }).catch(function (err) {
        setText($('pt-recipe-status'), err.message);
      });
    });
  }

  var recipePreview = $('pt-recipe-preview');
  if (recipePreview) {
    recipePreview.addEventListener('click', function () {
      var steps = recipeStepList();
      if (!recipeId || !steps.length) {
        setText($('pt-recipe-note'), strings.recipeNeed || '');
        return;
      }
      setText($('pt-recipe-note'), '…');
      rest('/recipe-preview', { id: recipeId, steps: steps }).then(function (data) {
        setText($('pt-recipe-note'), data.note || '');
        showRecipeThumb(data.preview || '');
        recipeReady = true;
        syncRecipeButtons();
      }).catch(function (err) {
        recipeReady = false;
        showRecipeThumb('');
        setText($('pt-recipe-note'), err.message);
        syncRecipeButtons();
      });
    });
  }

  var recipeGo = $('pt-recipe-go');
  if (recipeGo) {
    recipeGo.addEventListener('click', function () {
      var steps = recipeStepList();
      if (!recipeId || !steps.length || !recipeReady) {
        setText($('pt-recipe-note'), strings.recipeNeed || '');
        return;
      }
      setText($('pt-recipe-note'), '…');
      rest('/recipe', { id: recipeId, steps: steps }).then(function (data) {
        setText($('pt-recipe-note'), data.note || '');
        showRecipeThumb(data.preview || '');
        recipeSaved = parseInt(data.id, 10) || 0;
        recipeReady = false;
        syncRecipeButtons();
      }).catch(function (err) {
        setText($('pt-recipe-note'), err.message);
      });
    });
  }

  var recipeUndo = $('pt-recipe-undo');
  if (recipeUndo) {
    recipeUndo.addEventListener('click', function () {
      if (recipeSaved <= 0) {
        return;
      }
      setText($('pt-recipe-note'), '…');
      rest('/recipe-undo', { id: recipeSaved }).then(function (data) {
        setText($('pt-recipe-note'), data.note || '');
        showRecipeThumb('');
        recipeSaved = 0;
        recipeReady = false;
        syncRecipeButtons();
      }).catch(function (err) {
        setText($('pt-recipe-note'), err.message);
      });
    });
  }

  syncRecipeButtons();

  var pinImage = 0;
  var pinPost = 0;
  var pinReady = false;
  var pinSaved = 0;

  function syncPinButtons() {
    if ($('pt-pin-preview')) {
      $('pt-pin-preview').disabled = !(pinImage && pinPost);
    }
    if ($('pt-pin-go')) {
      $('pt-pin-go').disabled = !pinReady;
    }
    if ($('pt-pin-undo')) {
      $('pt-pin-undo').disabled = pinSaved <= 0;
    }
  }

  function markPinImage(id) {
    var box = $('pt-pin-images');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-pin-image]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-pin-image') === String(id));
    });
  }

  function markPinPost(id) {
    var box = $('pt-pin-posts');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-pin-post]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-pin-post') === String(id));
    });
  }

  function pickPinImage(id) {
    pinImage = id;
    pinReady = false;
    pinSaved = 0;
    markPinImage(id);
    syncPinButtons();
  }

  function pickPinPost(id) {
    pinPost = id;
    pinReady = false;
    pinSaved = 0;
    markPinPost(id);
    syncPinButtons();
  }

  function renderPinImages(data) {
    var box = $('pt-pin-images');
    var status = $('pt-pin-status');
    if (!box) {
      return;
    }
    var items = (data && data.items) || [];
    if (!items.length) {
      setText(status, strings.pinNone || '');
    } else {
      var tpl = strings.pinImages || '%1$s recent images in the last %2$s.';
      setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || items.length)));
    }
    box.textContent = '';
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-pin-image', String(item.id || ''));
      btn.textContent = item.title || ('#' + item.id);
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.href = item.edit;
        link.textContent = strings.pinOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function renderPinPosts(data) {
    var box = $('pt-pin-posts');
    if (!box) {
      return;
    }
    var items = (data && data.items) || [];
    box.textContent = '';
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-pin-post', String(item.id || ''));
      btn.textContent = item.title || ('#' + item.id);
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  var pinImages = $('pt-pin-images');
  if (pinImages) {
    pinImages.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-pin-image]');
      if (!btn || !pinImages.contains(btn)) {
        return;
      }
      pickPinImage(parseInt(btn.getAttribute('data-pt-pin-image') || '0', 10));
    });
  }

  var pinPosts = $('pt-pin-posts');
  if (pinPosts) {
    pinPosts.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-pin-post]');
      if (!btn || !pinPosts.contains(btn)) {
        return;
      }
      pickPinPost(parseInt(btn.getAttribute('data-pt-pin-post') || '0', 10));
    });
  }

  var pinPick = $('pt-pin-pick');
  if (pinPick) {
    pinPick.addEventListener('click', function () {
      pickImage(function (id) {
        pickPinImage(id);
      });
    });
  }

  var pinScan = $('pt-pin-scan');
  if (pinScan) {
    pinScan.addEventListener('click', function () {
      setText($('pt-pin-status'), '…');
      Promise.all([rest('/pin-images'), rest('/pin-posts')]).then(function (rows) {
        renderPinImages(rows[0]);
        renderPinPosts(rows[1]);
        pinImage = 0;
        pinPost = 0;
        pinReady = false;
        pinSaved = 0;
        syncPinButtons();
      }).catch(function (err) {
        setText($('pt-pin-status'), err.message);
      });
    });
  }

  var pinPreview = $('pt-pin-preview');
  if (pinPreview) {
    pinPreview.addEventListener('click', function () {
      if (!pinImage || !pinPost) {
        setText($('pt-pin-note'), strings.pinNeed || '');
        return;
      }
      setText($('pt-pin-note'), '…');
      rest('/pin-preview', { image: pinImage, post: pinPost }).then(function (data) {
        setText($('pt-pin-note'), data.note || '');
        pinReady = !data.same;
        syncPinButtons();
      }).catch(function (err) {
        pinReady = false;
        setText($('pt-pin-note'), err.message);
        syncPinButtons();
      });
    });
  }

  var pinGo = $('pt-pin-go');
  if (pinGo) {
    pinGo.addEventListener('click', function () {
      if (!pinImage || !pinPost || !pinReady) {
        setText($('pt-pin-note'), strings.pinNeed || '');
        return;
      }
      setText($('pt-pin-note'), '…');
      rest('/pin', { image: pinImage, post: pinPost }).then(function (data) {
        setText($('pt-pin-note'), data.note || '');
        pinSaved = parseInt(data.post, 10) || 0;
        pinReady = false;
        syncPinButtons();
      }).catch(function (err) {
        setText($('pt-pin-note'), err.message);
      });
    });
  }

  var pinUndo = $('pt-pin-undo');
  if (pinUndo) {
    pinUndo.addEventListener('click', function () {
      if (pinSaved <= 0) {
        return;
      }
      setText($('pt-pin-note'), '…');
      rest('/pin-undo', { post: pinSaved }).then(function (data) {
        setText($('pt-pin-note'), data.note || '');
        pinSaved = 0;
        pinReady = false;
        syncPinButtons();
      }).catch(function (err) {
        setText($('pt-pin-note'), err.message);
      });
    });
  }

  syncPinButtons();

  var placeImage = 0;
  var placePost = 0;
  var placeReady = false;
  var placeSaved = 0;

  function syncPlaceButtons() {
    if ($('pt-place-preview')) {
      $('pt-place-preview').disabled = !(placeImage && placePost);
    }
    if ($('pt-place-go')) {
      $('pt-place-go').disabled = !placeReady;
    }
    if ($('pt-place-undo')) {
      $('pt-place-undo').disabled = placeSaved <= 0;
    }
  }

  function markPlaceImage(id) {
    var box = $('pt-place-images');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-place-image]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-place-image') === String(id));
    });
  }

  function markPlacePost(id) {
    var box = $('pt-place-posts');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-place-post]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-place-post') === String(id));
    });
  }

  function pickPlaceImage(id) {
    placeImage = id;
    placeReady = false;
    placeSaved = 0;
    markPlaceImage(id);
    syncPlaceButtons();
  }

  function pickPlacePost(id) {
    placePost = id;
    placeReady = false;
    placeSaved = 0;
    markPlacePost(id);
    syncPlaceButtons();
  }

  function renderPlaceImages(data) {
    var box = $('pt-place-images');
    var status = $('pt-place-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    if (!items.length) {
      setText(status, strings.placeNone || '');
    } else {
      var tpl = strings.placeImages || '%1$s recent images in the last %2$s.';
      setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || items.length)));
    }
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-place-image', String(item.id || ''));
      btn.textContent = item.title || '';
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.href = item.edit;
        link.textContent = strings.placeOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function renderPlacePosts(data) {
    var box = $('pt-place-posts');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-place-post', String(item.id || ''));
      btn.textContent = item.title || '';
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  var placeImages = $('pt-place-images');
  if (placeImages) {
    placeImages.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-place-image]');
      if (!btn || !placeImages.contains(btn)) {
        return;
      }
      pickPlaceImage(parseInt(btn.getAttribute('data-pt-place-image') || '0', 10));
    });
  }

  var placePosts = $('pt-place-posts');
  if (placePosts) {
    placePosts.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-place-post]');
      if (!btn || !placePosts.contains(btn)) {
        return;
      }
      pickPlacePost(parseInt(btn.getAttribute('data-pt-place-post') || '0', 10));
    });
  }

  var placePick = $('pt-place-pick');
  if (placePick) {
    placePick.addEventListener('click', function () {
      pickImage(function (id) {
        pickPlaceImage(id);
      });
    });
  }

  var placeScan = $('pt-place-scan');
  if (placeScan) {
    placeScan.addEventListener('click', function () {
      setText($('pt-place-status'), '…');
      Promise.all([rest('/place-images'), rest('/place-posts')]).then(function (rows) {
        renderPlaceImages(rows[0]);
        renderPlacePosts(rows[1]);
        placeImage = 0;
        placePost = 0;
        placeReady = false;
        placeSaved = 0;
        syncPlaceButtons();
      }).catch(function (err) {
        setText($('pt-place-status'), err.message);
      });
    });
  }

  var placePreview = $('pt-place-preview');
  if (placePreview) {
    placePreview.addEventListener('click', function () {
      if (!placeImage || !placePost) {
        setText($('pt-place-note'), strings.placeNeed || '');
        return;
      }
      setText($('pt-place-note'), '…');
      rest('/place-preview', { image: placeImage, post: placePost }).then(function (data) {
        setText($('pt-place-note'), data.note || '');
        setText($('pt-place-copy'), data.copy || '');
        var copy = $('pt-place-copy');
        if (copy) {
          copy.hidden = !(data.copy || '');
        }
        placeReady = !data.same;
        syncPlaceButtons();
      }).catch(function (err) {
        placeReady = false;
        setText($('pt-place-note'), err.message);
        syncPlaceButtons();
      });
    });
  }

  var placeGo = $('pt-place-go');
  if (placeGo) {
    placeGo.addEventListener('click', function () {
      if (!placeImage || !placePost || !placeReady) {
        setText($('pt-place-note'), strings.placeNeed || '');
        return;
      }
      setText($('pt-place-note'), '…');
      rest('/place', { image: placeImage, post: placePost }).then(function (data) {
        setText($('pt-place-note'), data.note || '');
        setText($('pt-place-copy'), data.copy || '');
        placeSaved = parseInt(data.post, 10) || 0;
        placeReady = false;
        syncPlaceButtons();
      }).catch(function (err) {
        setText($('pt-place-note'), err.message);
      });
    });
  }

  var placeUndo = $('pt-place-undo');
  if (placeUndo) {
    placeUndo.addEventListener('click', function () {
      if (placeSaved <= 0) {
        return;
      }
      setText($('pt-place-note'), '…');
      rest('/place-undo', { post: placeSaved }).then(function (data) {
        setText($('pt-place-note'), data.note || '');
        var copy = $('pt-place-copy');
        if (copy) {
          copy.hidden = true;
        }
        placeSaved = 0;
        placeReady = false;
        syncPlaceButtons();
      }).catch(function (err) {
        setText($('pt-place-note'), err.message);
      });
    });
  }

  syncPlaceButtons();

  var swapImage = 0;
  var swapPost = 0;
  var swapReady = false;
  var swapSaved = 0;

  function syncSwapButtons() {
    if ($('pt-swap-preview')) {
      $('pt-swap-preview').disabled = !(swapImage && swapPost);
    }
    if ($('pt-swap-go')) {
      $('pt-swap-go').disabled = !swapReady;
    }
    if ($('pt-swap-undo')) {
      $('pt-swap-undo').disabled = swapSaved <= 0;
    }
  }

  function markSwapImage(id) {
    var box = $('pt-swap-images');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-swap-image]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-swap-image') === String(id));
    });
  }

  function markSwapPost(id) {
    var box = $('pt-swap-posts');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-swap-post]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-swap-post') === String(id));
    });
  }

  function pickSwapImage(id) {
    swapImage = id;
    swapReady = false;
    swapSaved = 0;
    markSwapImage(id);
    syncSwapButtons();
  }

  function pickSwapPost(id) {
    swapPost = id;
    swapReady = false;
    swapSaved = 0;
    markSwapPost(id);
    syncSwapButtons();
  }

  function renderSwapImages(data) {
    var box = $('pt-swap-images');
    var status = $('pt-swap-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    if (!items.length) {
      setText(status, strings.swapNone || '');
    } else {
      var tpl = strings.swapImages || '%1$s recent images in the last %2$s.';
      setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || items.length)));
    }
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-swap-image', String(item.id || ''));
      btn.textContent = item.title || '';
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.href = item.edit;
        link.textContent = strings.swapOpen || 'Open in Media';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function renderSwapPosts(data) {
    var box = $('pt-swap-posts');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = (data && data.items) || [];
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-swap-post', String(item.id || ''));
      btn.textContent = item.title || '';
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  var swapImages = $('pt-swap-images');
  if (swapImages) {
    swapImages.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-swap-image]');
      if (!btn || !swapImages.contains(btn)) {
        return;
      }
      pickSwapImage(parseInt(btn.getAttribute('data-pt-swap-image') || '0', 10));
    });
  }

  var swapPosts = $('pt-swap-posts');
  if (swapPosts) {
    swapPosts.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-swap-post]');
      if (!btn || !swapPosts.contains(btn)) {
        return;
      }
      pickSwapPost(parseInt(btn.getAttribute('data-pt-swap-post') || '0', 10));
    });
  }

  var swapPick = $('pt-swap-pick');
  if (swapPick) {
    swapPick.addEventListener('click', function () {
      pickImage(function (id) {
        pickSwapImage(id);
      });
    });
  }

  var swapScan = $('pt-swap-scan');
  if (swapScan) {
    swapScan.addEventListener('click', function () {
      setText($('pt-swap-status'), '…');
      Promise.all([rest('/swap-images'), rest('/swap-posts')]).then(function (rows) {
        renderSwapImages(rows[0]);
        renderSwapPosts(rows[1]);
        swapImage = 0;
        swapPost = 0;
        swapReady = false;
        swapSaved = 0;
        syncSwapButtons();
      }).catch(function (err) {
        setText($('pt-swap-status'), err.message);
      });
    });
  }

  var swapPreview = $('pt-swap-preview');
  if (swapPreview) {
    swapPreview.addEventListener('click', function () {
      if (!swapImage || !swapPost) {
        setText($('pt-swap-note'), strings.swapNeed || '');
        return;
      }
      setText($('pt-swap-note'), '…');
      rest('/swap-preview', { image: swapImage, post: swapPost }).then(function (data) {
        setText($('pt-swap-note'), data.note || '');
        setText($('pt-swap-copy'), data.copy || '');
        var copy = $('pt-swap-copy');
        if (copy) {
          copy.hidden = !(data.copy || '');
        }
        swapReady = !data.same;
        syncSwapButtons();
      }).catch(function (err) {
        swapReady = false;
        setText($('pt-swap-note'), err.message);
        syncSwapButtons();
      });
    });
  }

  var swapGo = $('pt-swap-go');
  if (swapGo) {
    swapGo.addEventListener('click', function () {
      if (!swapImage || !swapPost || !swapReady) {
        setText($('pt-swap-note'), strings.swapNeed || '');
        return;
      }
      setText($('pt-swap-note'), '…');
      rest('/swap', { image: swapImage, post: swapPost }).then(function (data) {
        setText($('pt-swap-note'), data.note || '');
        setText($('pt-swap-copy'), data.copy || '');
        swapSaved = parseInt(data.post, 10) || 0;
        swapReady = false;
        syncSwapButtons();
      }).catch(function (err) {
        setText($('pt-swap-note'), err.message);
      });
    });
  }

  var swapUndo = $('pt-swap-undo');
  if (swapUndo) {
    swapUndo.addEventListener('click', function () {
      if (swapSaved <= 0) {
        return;
      }
      setText($('pt-swap-note'), '…');
      rest('/swap-undo', { post: swapSaved }).then(function (data) {
        setText($('pt-swap-note'), data.note || '');
        var copy = $('pt-swap-copy');
        if (copy) {
          copy.hidden = true;
        }
        swapSaved = 0;
        swapReady = false;
        syncSwapButtons();
      }).catch(function (err) {
        setText($('pt-swap-note'), err.message);
      });
    });
  }

  syncSwapButtons();

  var sideloadGo = $('pt-sideload-go');
  if (sideloadGo) {
    sideloadGo.addEventListener('click', function () {
      var url = $('pt-sideload-url').value;
      setText($('pt-sideload-out'), '…');
      rest('/sideload', { url: url }).then(function (data) {
        setText($('pt-sideload-out'), (strings.done || 'Saved') + ' · ' + (data.url || ''));
      }).catch(function (err) {
        setText($('pt-sideload-out'), err.message);
      });
    });
  }

  function drawQr(modules) {
    var host = $('pt-qr-out');
    if (!host) {
      return;
    }
    host.textContent = '';
    var size = modules.length;
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 ' + size + ' ' + size);
    svg.setAttribute('width', '220');
    svg.setAttribute('height', '220');
    svg.setAttribute('role', 'img');
    var bg = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
    bg.setAttribute('width', String(size));
    bg.setAttribute('height', String(size));
    bg.setAttribute('fill', '#fff');
    svg.appendChild(bg);
    for (var y = 0; y < size; y++) {
      for (var x = 0; x < size; x++) {
        if (!modules[y][x]) {
          continue;
        }
        var cell = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        cell.setAttribute('x', String(x));
        cell.setAttribute('y', String(y));
        cell.setAttribute('width', '1');
        cell.setAttribute('height', '1');
        cell.setAttribute('fill', '#111');
        svg.appendChild(cell);
      }
    }
    host.appendChild(svg);
  }

  var qrGo = $('pt-qr-go');
  if (qrGo) {
    qrGo.addEventListener('click', function () {
      var text = $('pt-qr-text').value;
      if (!text) {
        setText($('pt-qr-out'), strings.emptyQr || '');
        return;
      }
      rest('/qr', { text: text }).then(function (data) {
        if (data.modules) {
          drawQr(data.modules);
        }
      }).catch(function (err) {
        setText($('pt-qr-out'), err.message);
      });
    });
  }

  var lastSvg = '';

  function parseCsv(text) {
    var lines = text.replace(/\r/g, '').split('\n').filter(function (line) {
      return line.trim() !== '';
    });
    return lines.map(function (line) {
      return line.split(',').map(function (cell) {
        return cell.trim();
      });
    });
  }

  function drawChart(rows) {
    var host = $('pt-chart-out');
    if (!host || rows.length < 2) {
      return;
    }
    host.textContent = '';
    var labels = [];
    var values = [];
    for (var i = 1; i < rows.length; i++) {
      labels.push(rows[i][0] || '');
      values.push(Number(rows[i][1]) || 0);
    }
    var max = Math.max.apply(null, values.concat([1]));
    var w = 640;
    var h = 220;
    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    svg.setAttribute('id', 'pt-chart-svg-el');
    var slot = w / values.length;
    var bar = slot * 0.58;
    for (var n = 0; n < values.length; n++) {
      var bh = (values[n] / max) * 160;
      var rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
      rect.setAttribute('x', String(n * slot + (slot - bar) / 2));
      rect.setAttribute('y', String(180 - bh));
      rect.setAttribute('width', String(bar));
      rect.setAttribute('height', String(Math.max(bh, 0)));
      rect.setAttribute('rx', '6');
      rect.setAttribute('fill', n % 2 ? '#7c5cff' : '#f5a623');
      svg.appendChild(rect);
      var label = document.createElementNS('http://www.w3.org/2000/svg', 'text');
      label.setAttribute('x', String(n * slot + slot / 2));
      label.setAttribute('y', '208');
      label.setAttribute('text-anchor', 'middle');
      label.setAttribute('fill', '#d8cce8');
      label.setAttribute('font-size', '12');
      label.textContent = labels[n];
      svg.appendChild(label);
    }
    host.appendChild(svg);
    lastSvg = new XMLSerializer().serializeToString(svg);
  }

  var chartGo = $('pt-chart-go');
  if (chartGo) {
    chartGo.addEventListener('click', function () {
      drawChart(parseCsv($('pt-chart-csv').value));
    });
  }
  var chartSvg = $('pt-chart-svg');
  if (chartSvg) {
    chartSvg.addEventListener('click', function () {
      if (!lastSvg) {
        drawChart(parseCsv($('pt-chart-csv').value));
      }
      var blob = new Blob([lastSvg], { type: 'image/svg+xml' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'pocket-chart.svg';
      a.click();
    });
  }
  var chartPng = $('pt-chart-png');
  if (chartPng) {
    chartPng.addEventListener('click', function () {
      if (!lastSvg) {
        drawChart(parseCsv($('pt-chart-csv').value));
      }
      var img = new Image();
      img.onload = function () {
        var canvas = document.createElement('canvas');
        canvas.width = 1280;
        canvas.height = 440;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#120e1c';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
          var a = document.createElement('a');
          a.href = URL.createObjectURL(blob);
          a.download = 'pocket-chart.png';
          a.click();
        });
      };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(lastSvg);
    });
  }

  function parseColor(raw) {
    var t = raw.trim();
    var hex = t.match(/^#?([0-9a-f]{6})$/i);
    if (hex) {
      var n = parseInt(hex[1], 16);
      return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
    }
    var rgb = t.match(/^rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)$/i);
    if (rgb) {
      return { r: +rgb[1], g: +rgb[2], b: +rgb[3] };
    }
    return null;
  }

  function toHsl(c) {
    var r = c.r / 255;
    var g = c.g / 255;
    var b = c.b / 255;
    var max = Math.max(r, g, b);
    var min = Math.min(r, g, b);
    var h = 0;
    var s = 0;
    var l = (max + min) / 2;
    var d = max - min;
    if (d) {
      s = d / (1 - Math.abs(2 * l - 1));
      switch (max) {
        case r:
          h = ((g - b) / d) % 6;
          break;
        case g:
          h = (b - r) / d + 2;
          break;
        default:
          h = (r - g) / d + 4;
      }
      h *= 60;
      if (h < 0) {
        h += 360;
      }
    }
    return { h: Math.round(h), s: Math.round(s * 100), l: Math.round(l * 100) };
  }

  function updateColor() {
    var c = parseColor($('pt-color-in').value);
    if (!c) {
      setText($('pt-color-out'), strings.failed || '');
      return;
    }
    var hsl = toHsl(c);
    var hex = '#' + [c.r, c.g, c.b].map(function (v) {
      return ('0' + v.toString(16)).slice(-2);
    }).join('');
    $('pt-color-swatch').style.background = hex;
    setText($('pt-color-out'), hex + '\nrgb(' + c.r + ', ' + c.g + ', ' + c.b + ')\nhsl(' + hsl.h + ', ' + hsl.s + '%, ' + hsl.l + '%)');
  }
  var colorIn = $('pt-color-in');
  if (colorIn) {
    colorIn.addEventListener('input', updateColor);
    updateColor();
  }

  var slugTimer = 0;
  var slugIn = $('pt-slug-in');
  if (slugIn) {
    slugIn.addEventListener('input', function () {
      window.clearTimeout(slugTimer);
      slugTimer = window.setTimeout(function () {
        rest('/slug', { text: slugIn.value }).then(function (data) {
          setText($('pt-slug-out'), data.slug || '');
        }).catch(function (err) {
          setText($('pt-slug-out'), err.message);
        });
      }, 200);
    });
  }

  function updateRegex() {
    var pattern = $('pt-regex-pattern').value;
    var sample = $('pt-regex-sample').value;
    try {
      var re = new RegExp(pattern, 'g');
      var found = sample.match(re);
      setText($('pt-regex-out'), found ? found.join(', ') : '(no match)');
    } catch (err) {
      setText($('pt-regex-out'), err.message);
    }
  }
  ['pt-regex-pattern', 'pt-regex-sample'].forEach(function (id) {
    var el = $(id);
    if (el) {
      el.addEventListener('input', updateRegex);
    }
  });
  updateRegex();

  function b64encode(text) {
    return btoa(unescape(encodeURIComponent(text)));
  }
  function b64decode(text) {
    return decodeURIComponent(escape(atob(text)));
  }
  var b64enc = $('pt-b64-enc');
  if (b64enc) {
    b64enc.addEventListener('click', function () {
      try {
        setText($('pt-b64-out'), b64encode($('pt-b64-in').value));
      } catch (err) {
        setText($('pt-b64-out'), err.message);
      }
    });
  }
  var b64dec = $('pt-b64-dec');
  if (b64dec) {
    b64dec.addEventListener('click', function () {
      try {
        setText($('pt-b64-out'), b64decode($('pt-b64-in').value));
      } catch (err) {
        setText($('pt-b64-out'), err.message);
      }
    });
  }

  function updateHash() {
    var text = $('pt-hash-in').value || '';
    if (!window.crypto || !crypto.subtle) {
      setText($('pt-hash-out'), strings.failed || '');
      return;
    }
    crypto.subtle.digest('SHA-256', new TextEncoder().encode(text)).then(function (buf) {
      var hex = Array.from(new Uint8Array(buf)).map(function (b) {
        return ('0' + b.toString(16)).slice(-2);
      }).join('');
      setText($('pt-hash-out'), hex);
    });
  }
  var hashIn = $('pt-hash-in');
  if (hashIn) {
    hashIn.addEventListener('input', updateHash);
  }

  var jsonGo = $('pt-json-go');
  if (jsonGo) {
    jsonGo.addEventListener('click', function () {
      try {
        var parsed = JSON.parse($('pt-json-in').value);
        setText($('pt-json-out'), JSON.stringify(parsed, null, 2));
      } catch (err) {
        setText($('pt-json-out'), err.message);
      }
    });
  }

  function formatDiffStats(added, removed, same) {
    var tpl = strings.diffStats || '%1$s added, %2$s removed, %3$s unchanged.';
    return tpl.replace('%1$s', String(added)).replace('%2$s', String(removed)).replace('%3$s', String(same));
  }

  function renderDiff(data) {
    var list = $('pt-diff-out');
    if (!list) {
      return;
    }
    list.textContent = '';
    var stats = formatDiffStats(data.added || 0, data.removed || 0, data.same || 0);
    if (data.truncated) {
      stats += ' ' + (strings.diffTrunc || '');
    }
    setText($('pt-diff-stats'), stats);
    var rows = data.rows || [];
    rows.forEach(function (row) {
      var li = document.createElement('li');
      var op = row.op || 'same';
      li.className = 'pt-diff-' + op;
      li.setAttribute('data-pt-diff', op);
      var mark = document.createElement('span');
      mark.className = 'pt-diff-mark';
      mark.textContent = 'add' === op ? '+' : ( 'del' === op ? '-' : '·' );
      var text = document.createElement('span');
      text.className = 'pt-diff-text';
      text.textContent = row.text || '';
      li.appendChild(mark);
      li.appendChild(text);
      list.appendChild(li);
    });
  }

  var diffGo = $('pt-diff-go');
  if (diffGo) {
    diffGo.addEventListener('click', function () {
      var left = $('pt-diff-left') ? $('pt-diff-left').value : '';
      var right = $('pt-diff-right') ? $('pt-diff-right').value : '';
      var trim = $('pt-diff-trim') ? $('pt-diff-trim').checked : false;
      setText($('pt-diff-stats'), '…');
      rest('/diff', { left: left, right: right, trim: trim }).then(renderDiff).catch(function (err) {
        setText($('pt-diff-stats'), err.message);
      });
    });
  }

  var revLeft = 0;
  var revRight = 0;

  function markRevPost(id) {
    var box = $('pt-rev-posts');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-rev-post]').forEach(function (other) {
      other.classList.toggle('is-on', other.getAttribute('data-pt-rev-post') === String(id));
    });
  }

  function markRevPick() {
    var box = $('pt-rev-list');
    if (!box) {
      return;
    }
    box.querySelectorAll('[data-pt-rev]').forEach(function (other) {
      var id = other.getAttribute('data-pt-rev');
      other.classList.toggle('is-on', id === String(revLeft) || id === String(revRight));
    });
    if ($('pt-rev-go')) {
      $('pt-rev-go').disabled = ! (revLeft && revRight && revLeft !== revRight);
    }
  }

  function renderRevPosts(data) {
    var box = $('pt-rev-posts');
    var status = $('pt-rev-status');
    if (!box) {
      return;
    }
    box.textContent = '';
    var items = data.items || [];
    if (!items.length) {
      setText(status, strings.revNone || '');
      return;
    }
    var tpl = strings.revCount || '%1$s posts with revisions in the last %2$s.';
    setText(status, tpl.replace('%1$s', String(items.length)).replace('%2$s', String(data.scanned || 0)));
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-rev-post', String(item.id || ''));
      btn.textContent = item.title || ('#' + String(item.id || ''));
      li.appendChild(btn);
      if (item.edit) {
        var link = document.createElement('a');
        link.setAttribute('href', item.edit);
        link.textContent = strings.revOpen || 'Edit';
        li.appendChild(link);
      }
      box.appendChild(li);
    });
  }

  function renderRevVersions(data) {
    var box = $('pt-rev-list');
    if (!box) {
      return;
    }
    box.textContent = '';
    revLeft = 0;
    revRight = 0;
    markRevPick();
    var items = data.items || [];
    items.forEach(function (item) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-pt-rev', String(item.id || ''));
      btn.textContent = item.note || ('#' + String(item.id || ''));
      li.appendChild(btn);
      box.appendChild(li);
    });
  }

  function renderRevDiff(data) {
    var list = $('pt-rev-out');
    if (!list) {
      return;
    }
    list.textContent = '';
    setText($('pt-rev-note'), data.note || formatDiffStats(data.added || 0, data.removed || 0, data.same || 0));
    var rows = data.rows || [];
    rows.forEach(function (row) {
      var li = document.createElement('li');
      var op = row.op || 'same';
      li.className = 'pt-diff-' + op;
      li.setAttribute('data-pt-diff', op);
      var mark = document.createElement('span');
      mark.className = 'pt-diff-mark';
      mark.textContent = 'add' === op ? '+' : ( 'del' === op ? '-' : '·' );
      var text = document.createElement('span');
      text.className = 'pt-diff-text';
      text.textContent = row.text || '';
      li.appendChild(mark);
      li.appendChild(text);
      list.appendChild(li);
    });
  }

  var revPosts = $('pt-rev-posts');
  if (revPosts) {
    revPosts.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-rev-post]');
      if (!btn || !revPosts.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-rev-post') || '0', 10);
      markRevPost(id);
      setText($('pt-rev-note'), '…');
      rest('/revisions', { id: id }).then(function (data) {
        renderRevVersions(data);
        setText($('pt-rev-note'), data.title || '');
      }).catch(function (err) {
        setText($('pt-rev-note'), err.message);
      });
    });
  }

  var revList = $('pt-rev-list');
  if (revList) {
    revList.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-pt-rev]');
      if (!btn || !revList.contains(btn)) {
        return;
      }
      var id = parseInt(btn.getAttribute('data-pt-rev') || '0', 10);
      if (!id) {
        return;
      }
      if (revLeft === id) {
        revLeft = 0;
      } else if (revRight === id) {
        revRight = 0;
      } else if (!revLeft) {
        revLeft = id;
      } else if (!revRight) {
        revRight = id;
      } else {
        revLeft = id;
        revRight = 0;
      }
      markRevPick();
    });
  }

  var revScan = $('pt-rev-scan');
  if (revScan) {
    revScan.addEventListener('click', function () {
      setText($('pt-rev-status'), '…');
      rest('/revision-list').then(renderRevPosts).catch(function (err) {
        setText($('pt-rev-status'), err.message);
      });
    });
  }

  var revGo = $('pt-rev-go');
  if (revGo) {
    revGo.addEventListener('click', function () {
      if (!revLeft || !revRight || revLeft === revRight) {
        setText($('pt-rev-note'), strings.revNeed || '');
        return;
      }
      setText($('pt-rev-note'), '…');
      rest('/revision-diff', { left: revLeft, right: revRight }).then(renderRevDiff).catch(function (err) {
        setText($('pt-rev-note'), err.message);
      });
    });
  }

  function renderClock(data) {
    var box = $('pt-clock-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var labels = {
      unix: strings.clockUnix || 'Unix',
      local: strings.clockLocal || 'Site time',
      utc: strings.clockUtc || 'UTC',
      rfc3339: strings.clockRfc || 'RFC 3339',
      relative: strings.clockRel || 'Relative',
      tz: strings.clockTz || 'Timezone'
    };
    ['unix', 'local', 'utc', 'rfc3339', 'relative', 'tz'].forEach(function (key) {
      if (!Object.prototype.hasOwnProperty.call(data, key)) {
        return;
      }
      var dt = document.createElement('dt');
      dt.textContent = labels[key] || key;
      var dd = document.createElement('dd');
      dd.setAttribute('data-pt-clock', key);
      dd.textContent = String(data[key]);
      box.appendChild(dt);
      box.appendChild(dd);
    });
  }

  function runClock(value) {
    setText($('pt-clock-status'), '…');
    rest('/clock', { value: value || '' }).then(function (data) {
      setText($('pt-clock-status'), '');
      renderClock(data);
    }).catch(function (err) {
      setText($('pt-clock-status'), err.message);
    });
  }

  var clockGo = $('pt-clock-go');
  if (clockGo) {
    clockGo.addEventListener('click', function () {
      runClock($('pt-clock-in') ? $('pt-clock-in').value : '');
    });
  }
  var clockNow = $('pt-clock-now');
  if (clockNow) {
    clockNow.addEventListener('click', function () {
      if ($('pt-clock-in')) {
        $('pt-clock-in').value = '';
      }
      runClock('');
    });
  }

  function renderUrl(data) {
    var box = $('pt-url-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var labels = {
      scheme: strings.urlScheme || 'Scheme',
      host: strings.urlHost || 'Host',
      port: strings.urlPort || 'Port',
      path: strings.urlPath || 'Path',
      query: strings.urlQuery || 'Query',
      fragment: strings.urlFrag || 'Fragment'
    };
    ['scheme', 'host', 'port', 'path', 'query', 'fragment'].forEach(function (key) {
      if (!Object.prototype.hasOwnProperty.call(data, key) || '' === String(data[key] || '')) {
        return;
      }
      var dt = document.createElement('dt');
      dt.textContent = labels[key] || key;
      var dd = document.createElement('dd');
      dd.setAttribute('data-pt-url', key);
      dd.textContent = String(data[key]);
      box.appendChild(dt);
      box.appendChild(dd);
    });
    var pairs = data.pairs || [];
    if (pairs.length) {
      var dtPairs = document.createElement('dt');
      dtPairs.textContent = strings.urlPairs || 'Pairs';
      var ddPairs = document.createElement('dd');
      ddPairs.setAttribute('data-pt-url', 'pairs');
      var list = document.createElement('ul');
      list.className = 'pt-url-pairs';
      pairs.forEach(function (pair) {
        var li = document.createElement('li');
        li.textContent = String(pair.key || '') + '=' + String(pair.value || '');
        list.appendChild(li);
      });
      ddPairs.appendChild(list);
      box.appendChild(dtPairs);
      box.appendChild(ddPairs);
    }
  }

  var urlGo = $('pt-url-go');
  if (urlGo) {
    urlGo.addEventListener('click', function () {
      setText($('pt-url-status'), '…');
      rest('/url', { value: $('pt-url-in') ? $('pt-url-in').value : '' }).then(function (data) {
        setText($('pt-url-status'), '');
        renderUrl(data);
      }).catch(function (err) {
        setText($('pt-url-status'), err.message);
      });
    });
  }

  function renderRewrite(data) {
    var box = $('pt-rewrite-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var rows = [
      { key: 'path', label: strings.rewPath || 'Path', value: data.path || '' },
      { key: 'query', label: strings.rewQuery || 'Query', value: data.query || '' },
      { key: 'rule', label: strings.rewRule || 'Rule', value: data.rule || '' },
      { key: 'rewrite', label: strings.rewMatch || 'Rewrite', value: data.rewrite || '' }
    ];
    rows.forEach(function (row) {
      if (!row.value) {
        return;
      }
      var dt = document.createElement('dt');
      dt.textContent = row.label;
      var dd = document.createElement('dd');
      dd.setAttribute('data-pt-rewrite', row.key);
      dd.textContent = String(row.value);
      box.appendChild(dt);
      box.appendChild(dd);
    });
    var dtPost = document.createElement('dt');
    dtPost.textContent = strings.rewPost || 'Post';
    var ddPost = document.createElement('dd');
    ddPost.setAttribute('data-pt-rewrite', 'post');
    if (data.post && data.post.id) {
      ddPost.textContent = '#' + String(data.post.id) + ' · ' + String(data.post.title || data.post.slug || '');
    } else {
      ddPost.textContent = strings.rewNone || '';
    }
    box.appendChild(dtPost);
    box.appendChild(ddPost);
    var vars = data.vars || [];
    if (vars.length) {
      var dtVars = document.createElement('dt');
      dtVars.textContent = strings.rewVars || 'Vars';
      var ddVars = document.createElement('dd');
      ddVars.setAttribute('data-pt-rewrite', 'vars');
      var list = document.createElement('ul');
      list.className = 'pt-url-pairs';
      vars.forEach(function (pair) {
        var li = document.createElement('li');
        li.textContent = String(pair.key || '') + '=' + String(pair.value || '');
        list.appendChild(li);
      });
      ddVars.appendChild(list);
      box.appendChild(dtVars);
      box.appendChild(ddVars);
    }
  }

  var rewriteGo = $('pt-rewrite-go');
  if (rewriteGo) {
    rewriteGo.addEventListener('click', function () {
      setText($('pt-rewrite-status'), '…');
      rest('/rewrite', { value: $('pt-rewrite-in') ? $('pt-rewrite-in').value : '' }).then(function (data) {
        setText($('pt-rewrite-status'), '');
        renderRewrite(data);
      }).catch(function (err) {
        setText($('pt-rewrite-status'), err.message);
      });
    });
  }

  function renderKses(data) {
    var box = $('pt-kses-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var dtKept = document.createElement('dt');
    dtKept.textContent = strings.ksesKept || 'Kept';
    var ddKept = document.createElement('dd');
    ddKept.setAttribute('data-pt-kses', 'kept');
    ddKept.textContent = String(data.kept || '');
    box.appendChild(dtKept);
    box.appendChild(ddKept);
    var dtBytes = document.createElement('dt');
    dtBytes.textContent = strings.ksesBytes || 'Bytes';
    var ddBytes = document.createElement('dd');
    ddBytes.setAttribute('data-pt-kses', 'bytes');
    ddBytes.textContent = String(data.in || 0) + ' → ' + String(data.out || 0);
    box.appendChild(dtBytes);
    box.appendChild(ddBytes);
    var tags = data.tags || [];
    if (tags.length) {
      var dtTags = document.createElement('dt');
      dtTags.textContent = strings.ksesTags || 'Tags';
      var ddTags = document.createElement('dd');
      ddTags.setAttribute('data-pt-kses', 'tags');
      ddTags.textContent = tags.join(', ');
      box.appendChild(dtTags);
      box.appendChild(ddTags);
    }
    var dtDrop = document.createElement('dt');
    dtDrop.textContent = strings.ksesDrop || 'Dropped';
    var ddDrop = document.createElement('dd');
    ddDrop.setAttribute('data-pt-kses', 'dropped');
    var dropped = data.dropped || [];
    ddDrop.textContent = dropped.length ? dropped.join(', ') : (strings.ksesNone || '');
    box.appendChild(dtDrop);
    box.appendChild(ddDrop);
  }

  var ksesGo = $('pt-kses-go');
  if (ksesGo) {
    ksesGo.addEventListener('click', function () {
      setText($('pt-kses-status'), '…');
      rest('/kses', { value: $('pt-kses-in') ? $('pt-kses-in').value : '' }).then(function (data) {
        setText($('pt-kses-status'), '');
        renderKses(data);
      }).catch(function (err) {
        setText($('pt-kses-status'), err.message);
      });
    });
  }

  function renderEmail(data) {
    var box = $('pt-email-out');
    if (!box) {
      return;
    }
    box.textContent = '';
    var dtValid = document.createElement('dt');
    dtValid.textContent = data.valid ? (strings.emailOk || 'Valid') : (strings.emailNo || 'Not an email');
    var ddValid = document.createElement('dd');
    ddValid.setAttribute('data-pt-email', 'valid');
    ddValid.textContent = data.valid ? '1' : '0';
    box.appendChild(dtValid);
    box.appendChild(ddValid);
    var dtSan = document.createElement('dt');
    dtSan.textContent = strings.emailSan || 'Sanitized';
    var ddSan = document.createElement('dd');
    ddSan.setAttribute('data-pt-email', 'sanitized');
    ddSan.textContent = String(data.sanitized || '');
    box.appendChild(dtSan);
    box.appendChild(ddSan);
    if (data.local) {
      var dtLocal = document.createElement('dt');
      dtLocal.textContent = strings.emailLocal || 'Local';
      var ddLocal = document.createElement('dd');
      ddLocal.setAttribute('data-pt-email', 'local');
      ddLocal.textContent = String(data.local);
      box.appendChild(dtLocal);
      box.appendChild(ddLocal);
    }
    if (data.host) {
      var dtHost = document.createElement('dt');
      dtHost.textContent = strings.emailHost || 'Host';
      var ddHost = document.createElement('dd');
      ddHost.setAttribute('data-pt-email', 'host');
      ddHost.textContent = String(data.host);
      box.appendChild(dtHost);
      box.appendChild(ddHost);
    }
    var dtSpam = document.createElement('dt');
    dtSpam.textContent = strings.emailSpam || 'antispambot';
    var ddSpam = document.createElement('dd');
    ddSpam.setAttribute('data-pt-email', 'spam');
    ddSpam.textContent = String(data.spam || '');
    box.appendChild(dtSpam);
    box.appendChild(ddSpam);
  }

  var emailGo = $('pt-email-go');
  if (emailGo) {
    emailGo.addEventListener('click', function () {
      setText($('pt-email-status'), '…');
      rest('/email', { value: $('pt-email-in') ? $('pt-email-in').value : '' }).then(function (data) {
        setText($('pt-email-status'), '');
        renderEmail(data);
      }).catch(function (err) {
        setText($('pt-email-status'), err.message);
      });
    });
  }

  function formatAltCount(missing, scanned) {
    var tpl = strings.altCount || '%1$s of the last %2$s images are missing alternative text.';
    return tpl.replace('%1$s', String(missing)).replace('%2$s', String(scanned));
  }

  function bindAltRow(row) {
    var btn = row.querySelector('[data-pt-alt-save]');
    if (!btn || btn.getAttribute('data-pt-bound') === '1') {
      return;
    }
    btn.setAttribute('data-pt-bound', '1');
    btn.addEventListener('click', function () {
      var id = parseInt(row.getAttribute('data-pt-alt'), 10) || 0;
      var input = row.querySelector('[data-pt-alt-input]');
      var alt = input ? String(input.value || '').trim() : '';
      if (!alt) {
        setText($('pt-alt-count'), strings.altNeed || '');
        return;
      }
      rest('/alt', { id: id, alt: alt }).then(function () {
        loadAlts();
      }).catch(function (err) {
        setText($('pt-alt-count'), err.message);
      });
    });
  }

  function renderAlts(data) {
    var list = $('pt-alt-list');
    if (!list) {
      return;
    }
    var missing = data && data.missing ? data.missing : 0;
    var scanned = data && data.scanned ? data.scanned : 0;
    setText($('pt-alt-count'), formatAltCount(missing, scanned));
    list.textContent = '';
    var items = (data && data.items) || [];
    if (!items.length) {
      var empty = document.createElement('p');
      empty.id = 'pt-alt-empty';
      empty.className = 'pt-out';
      empty.textContent = strings.noAlt || '';
      list.appendChild(empty);
      return;
    }
    items.forEach(function (item) {
      var row = document.createElement('div');
      row.className = 'pt-alt-row';
      row.setAttribute('data-pt-alt', String(item.id));
      if (item.thumb) {
        var img = document.createElement('img');
        img.src = item.thumb;
        img.alt = '';
        img.width = 48;
        img.height = 48;
        row.appendChild(img);
      }
      var meta = document.createElement('div');
      meta.className = 'pt-alt-meta';
      var title = document.createElement('strong');
      title.textContent = item.title || ('#' + item.id);
      meta.appendChild(title);
      if (item.edit) {
        var link = document.createElement('a');
        link.href = item.edit;
        link.textContent = strings.openMedia || '';
        meta.appendChild(link);
      }
      row.appendChild(meta);
      var label = document.createElement('label');
      var input = document.createElement('input');
      input.type = 'text';
      input.setAttribute('data-pt-alt-input', '1');
      input.autocomplete = 'off';
      label.appendChild(input);
      row.appendChild(label);
      var save = document.createElement('button');
      save.type = 'button';
      save.className = 'pt-btn pt-btn-accent';
      save.setAttribute('data-pt-alt-save', '1');
      save.textContent = strings.saveAlt || '';
      row.appendChild(save);
      list.appendChild(row);
      bindAltRow(row);
    });
  }

  function loadAlts() {
    if (!$('pt-alt-list')) {
      return;
    }
    rest('/alts').then(renderAlts).catch(function (err) {
      setText($('pt-alt-count'), err.message);
    });
  }

  document.querySelectorAll('.pt-alt-row').forEach(bindAltRow);

  var tools = cfg.tools || [];
  var favs = Array.isArray(cfg.favorites) ? cfg.favorites.slice() : [];

  function isFav(slug) {
    return favs.indexOf(slug) !== -1;
  }

  function tabNames() {
    var names = [];
    document.querySelectorAll('#pt-tabs [data-pt-filter]').forEach(function (btn) {
      names.push(btn.getAttribute('data-pt-filter'));
    });
    return names;
  }

  function queryParam(name) {
    return new URL(window.location.href).searchParams.get(name) || '';
  }

  function allowedValue(value, list, fallback) {
    return list.indexOf(value) >= 0 ? value : fallback;
  }

  function currentFilter() {
    var on = document.querySelector('#pt-tabs [data-pt-filter].is-on');
    return on ? on.getAttribute('data-pt-filter') : 'media';
  }

  function applyFilter() {
    var group = currentFilter();
    var shown = 0;
    document.querySelectorAll('[data-pt-tool]').forEach(function (card) {
      var match = 'all' === group
        || ('fav' === group && '1' === card.getAttribute('data-pt-fav'))
        || card.getAttribute('data-pt-group') === group;
      card.hidden = !match;
      if (match) {
        shown += 1;
      }
    });
    document.querySelectorAll('[data-pt-desk]').forEach(function (desk) {
      var any = false;
      desk.querySelectorAll('[data-pt-tool]').forEach(function (card) {
        if (!card.hidden) {
          any = true;
        }
      });
      desk.hidden = !any;
    });
    var empty = document.getElementById('pt-empty');
    if (empty) {
      empty.hidden = shown > 0;
      if ('fav' === group) {
        empty.textContent = strings.emptyFav || '';
      } else {
        empty.textContent = strings.emptyShelf || '';
      }
    }
    document.querySelectorAll('#pt-shelves [data-pt-shelf]').forEach(function (btn) {
      btn.classList.toggle('is-on', btn.getAttribute('data-pt-shelf') === group);
    });
  }

  function writeTabQuery() {
    var url = new URL(window.location.href);
    var tab = currentFilter();
    if ('media' === tab) {
      url.searchParams.delete('pt_tab');
    } else {
      url.searchParams.set('pt_tab', tab);
    }
    window.history.replaceState({}, '', url.toString());
  }

  function showTab(name) {
    var next = allowedValue(name, tabNames(), 'media');
    document.querySelectorAll('#pt-tabs [data-pt-filter]').forEach(function (btn) {
      var on = btn.getAttribute('data-pt-filter') === next;
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-selected', on ? 'true' : 'false');
      btn.tabIndex = on ? 0 : -1;
    });
    applyFilter();
  }

  function paintFavs() {
    document.querySelectorAll('[data-pt-tool]').forEach(function (card) {
      var slug = card.getAttribute('data-pt-tool');
      card.setAttribute('data-pt-fav', isFav(slug) ? '1' : '0');
      var star = card.querySelector('[data-pt-star]');
      if (star) {
        star.classList.toggle('is-on', isFav(slug));
        star.setAttribute('aria-pressed', isFav(slug) ? 'true' : 'false');
      }
    });
    applyFilter();
  }

  document.querySelectorAll('[data-pt-tool]').forEach(function (card) {
    var slug = card.getAttribute('data-pt-tool');
    if (card.querySelector('[data-pt-star]')) {
      return;
    }
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pt-star';
    btn.setAttribute('data-pt-star', slug);
    btn.setAttribute('aria-pressed', 'false');
    btn.setAttribute('aria-label', strings.star || 'Favorite');
    btn.textContent = '★';
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var next = favs.slice();
      var i = next.indexOf(slug);
      if (i === -1) {
        next.push(slug);
      } else {
        next.splice(i, 1);
      }
      rest('/favorites', { tools: next }).then(function (data) {
        favs = Array.isArray(data.tools) ? data.tools : next;
        paintFavs();
      });
    });
    card.insertBefore(btn, card.firstChild);
  });
  paintFavs();

  document.querySelectorAll('#pt-tabs [data-pt-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showTab(btn.getAttribute('data-pt-filter') || 'media');
      writeTabQuery();
    });
  });

  document.querySelectorAll('#pt-shelves [data-pt-shelf]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showTab(btn.getAttribute('data-pt-shelf') || 'media');
      writeTabQuery();
    });
  });

  var tabList = document.getElementById('pt-tabs');
  if (tabList) {
    tabList.addEventListener('keydown', function (ev) {
      if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') {
        return;
      }
      var names = tabNames();
      var rtl = 'rtl' === document.documentElement.getAttribute('dir');
      var goNext = ('ArrowRight' === ev.key) !== rtl;
      var at = names.indexOf(currentFilter());
      if (at < 0) {
        at = 0;
      }
      var next = goNext ? at + 1 : at - 1;
      if (next < 0) {
        next = names.length - 1;
      }
      if (next >= names.length) {
        next = 0;
      }
      showTab(names[next]);
      writeTabQuery();
      var focus = document.querySelector('#pt-tabs [data-pt-filter="' + names[next] + '"]');
      if (focus) {
        focus.focus();
      }
      ev.preventDefault();
    });
  }

  showTab(allowedValue(queryParam('pt_tab'), tabNames(), 'media'));

  var palette = $('pt-palette');
  var paletteQ = $('pt-palette-q');
  var paletteList = $('pt-palette-list');
  var paletteOpen = $('pt-palette-open');
  var palettePick = 0;

  function paletteItems() {
    var needle = paletteQ && paletteQ.value ? paletteQ.value.toLowerCase() : '';
    var rows = tools.slice().sort(function (a, b) {
      var af = isFav(a.id) ? 0 : 1;
      var bf = isFav(b.id) ? 0 : 1;
      if (af !== bf) {
        return af - bf;
      }
      return String(a.label).localeCompare(String(b.label));
    });
    if (!needle) {
      return rows;
    }
    return rows.filter(function (item) {
      return (item.label || '').toLowerCase().indexOf(needle) !== -1
        || (item.id || '').toLowerCase().indexOf(needle) !== -1;
    });
  }

  function renderPalette() {
    if (!paletteList) {
      return;
    }
    var rows = paletteItems();
    paletteList.textContent = '';
    if (palettePick >= rows.length) {
      palettePick = Math.max(0, rows.length - 1);
    }
    if (!rows.length) {
      var empty = document.createElement('li');
      empty.textContent = strings.paletteEmpty || '';
      paletteList.appendChild(empty);
      return;
    }
    rows.forEach(function (item, i) {
      var li = document.createElement('li');
      var jump = document.createElement('button');
      jump.type = 'button';
      jump.setAttribute('data-pt-jump', item.id);
      if (i === palettePick) {
        jump.className = 'is-on';
      }
      var label = document.createElement('span');
      label.textContent = item.label || item.id;
      jump.appendChild(label);
      if (isFav(item.id)) {
        var mark = document.createElement('span');
        mark.className = 'pt-palette-star';
        mark.textContent = '★';
        jump.appendChild(mark);
      }
      jump.addEventListener('click', function () {
        jumpTo(item.id);
      });
      li.appendChild(jump);
      paletteList.appendChild(li);
    });
  }

  function openPalette() {
    if (!palette) {
      return;
    }
    palette.hidden = false;
    palettePick = 0;
    renderPalette();
    if (paletteQ) {
      paletteQ.focus();
      paletteQ.select();
    }
  }

  function closePalette() {
    if (palette) {
      palette.hidden = true;
    }
  }

  function jumpTo(slug) {
    var group = 'media';
    tools.forEach(function (row) {
      if (row.id === slug && row.group) {
        group = row.group;
      }
    });
    showTab(group);
    writeTabQuery();
    var card = document.querySelector('[data-pt-tool="' + slug + '"]');
    if (card) {
      card.hidden = false;
      var desk = card.closest('[data-pt-desk]');
      if (desk) {
        desk.hidden = false;
      }
      if (card.scrollIntoView) {
        card.scrollIntoView({ block: 'center' });
      }
      card.classList.add('is-jump');
      setTimeout(function () {
        card.classList.remove('is-jump');
      }, 1200);
    }
    closePalette();
  }

  document.querySelectorAll('#pt-start a[href^="#"]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var id = (link.getAttribute('href') || '').replace('#', '');
      var target = document.getElementById(id);
      if (!target) {
        return;
      }
      e.preventDefault();
      var group = target.getAttribute('data-pt-group') || 'media';
      showTab(group);
      writeTabQuery();
      target.hidden = false;
      if (target.scrollIntoView) {
        target.scrollIntoView({ block: 'start' });
      }
    });
  });

  if (paletteOpen) {
    paletteOpen.addEventListener('click', openPalette);
  }
  var heroJump = document.querySelector('.pt-hero-side');
  if (heroJump) {
    heroJump.addEventListener('click', openPalette);
  }
  if (palette) {
    palette.addEventListener('click', function (e) {
      if (e.target === palette) {
        closePalette();
      }
    });
  }
  if (paletteQ) {
    paletteQ.addEventListener('input', function () {
      palettePick = 0;
      renderPalette();
    });
    paletteQ.addEventListener('keydown', function (e) {
      var rows = paletteItems();
      if ('ArrowDown' === e.key) {
        e.preventDefault();
        palettePick = Math.min(rows.length - 1, palettePick + 1);
        renderPalette();
      } else if ('ArrowUp' === e.key) {
        e.preventDefault();
        palettePick = Math.max(0, palettePick - 1);
        renderPalette();
      } else if ('Enter' === e.key) {
        e.preventDefault();
        if (rows[palettePick]) {
          jumpTo(rows[palettePick].id);
        }
      } else if ('Escape' === e.key) {
        e.preventDefault();
        closePalette();
      }
    });
  }
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && ('k' === e.key || 'K' === e.key)) {
      e.preventDefault();
      if (palette && !palette.hidden) {
        closePalette();
      } else {
        openPalette();
      }
    } else if ('Escape' === e.key && palette && !palette.hidden) {
      closePalette();
    }
  });
})();
