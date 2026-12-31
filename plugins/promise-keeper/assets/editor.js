(function (wp) {
  'use strict';

  if (!wp || !wp.plugins || !wp.editPost || !wp.element || !wp.data) {
    return;
  }

  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var registerPlugin = wp.plugins.registerPlugin;
  var PluginSidebar = wp.editPost.PluginSidebar;
  var PluginSidebarMoreMenuItem = wp.editPost.PluginSidebarMoreMenuItem;
  var useSelect = wp.data.useSelect;
  var cfg = window.promiseKeeperEditor || {};
  var strings = cfg.strings || {};

  function hitsIn(text) {
    var plain = String(text || '').replace(/<[^>]+>/g, ' ');
    var found = [];
    var phrases = cfg.phrases || [];
    for (var i = 0; i < phrases.length; i++) {
      var phrase = phrases[i];
      if (!phrase) {
        continue;
      }
      if (plain.toLowerCase().indexOf(String(phrase).toLowerCase()) !== -1) {
        found.push(phrase);
      }
    }
    return found;
  }

  function Panel() {
    var content = useSelect(function (select) {
      var editor = select('core/editor');
      if (!editor || !editor.getEditedPostContent) {
        return '';
      }
      return editor.getEditedPostContent() || '';
    }, []);
    var hits = hitsIn(content);
    if (!hits.length) {
      return el('p', { className: 'pk-lede' }, strings.ok || '');
    }
    return el(
      Fragment,
      null,
      el('p', { className: 'pk-age' }, strings.warn || ''),
      el(
        'ul',
        { className: 'pk-box' },
        hits.map(function (phrase) {
          return el('li', { key: phrase }, phrase);
        })
      )
    );
  }

  registerPlugin('promise-keeper', {
    icon: 'flag',
    render: function () {
      return el(
        Fragment,
        null,
        el(
          PluginSidebarMoreMenuItem,
          { target: 'promise-keeper' },
          strings.title || 'Promise Keeper'
        ),
        el(
          PluginSidebar,
          { name: 'promise-keeper', title: strings.title || 'Promise Keeper' },
          el('div', { id: 'promise-keeper-sidebar', className: 'pk-box', style: { padding: '12px' } }, el(Panel))
        )
      );
    }
  });
})(window.wp);
