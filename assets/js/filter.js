/**
 * Gridify Plus filter bar: shows only the items in the chosen group.
 *
 * The bar is printed by PHP (gridifyplus_render_filter_bar). This script
 * handles the clicks, and rebuilds the bar when more items are loaded.
 */
(function () {
  'use strict';

  var i18n = (window.gridifyPlusFilter && window.gridifyPlusFilter.i18n) || {};

  function readJson(node, attribute) {
    try {
      return JSON.parse(node.getAttribute(attribute)) || {};
    } catch (e) {
      return {};
    }
  }

  function init(bar) {
    if (bar.gpFilterReady) return;

    // The items live in a sibling container (possibly wrapped by the slider).
    var container = bar.parentNode.querySelector('[data-gp-filterable]');
    if (!container) return;
    bar.gpFilterReady = true;

    var options = readJson(bar, 'data-gp-filter');
    var status = bar.querySelector('.gridify-plus-filter__status');
    var active = {}; // Slug => true.

    function items() {
      return Array.prototype.filter.call(container.children, function (child) {
        return child.hasAttribute('data-gp-tags');
      });
    }

    function activeSlugs() {
      return Object.keys(active);
    }

    function label(name, count) {
      return options.counts ? name + ' (' + count + ')' : name;
    }

    // Mirrors the PHP markup.
    function render() {
      var all = items();
      var terms = {};
      all.forEach(function (item) {
        var tags = readJson(item, 'data-gp-tags');
        Object.keys(tags).forEach(function (slug) {
          if (!terms[slug]) terms[slug] = { name: tags[slug], count: 0 };
          terms[slug].count++;
        });
      });

      var slugs = Object.keys(terms).sort(function (a, b) {
        return terms[a].name.localeCompare(terms[b].name, undefined, { numeric: true, sensitivity: 'base' });
      });

      // Forget choices whose group no longer exists.
      activeSlugs().forEach(function (slug) {
        if (!terms[slug]) delete active[slug];
      });

      bar.hidden = slugs.length < 2;

      var select = bar.querySelector('.gridify-plus-filter__select');
      var list = bar.querySelector('.gridify-plus-filter__list');

      if (select) {
        select.textContent = '';
        [''].concat(slugs).forEach(function (slug) {
          var option = document.createElement('option');
          option.value = slug;
          option.textContent = slug ? label(terms[slug].name, terms[slug].count) : label(options.all || 'All', all.length);
          select.appendChild(option);
        });
        select.value = activeSlugs()[0] || '';
      }

      if (list) {
        list.textContent = '';
        [''].concat(slugs).forEach(function (slug) {
          var button = document.createElement('button');
          button.type = 'button';
          button.className = 'gridify-plus-filter__button';
          button.setAttribute('data-gp-tag', slug);
          button.textContent = slug ? terms[slug].name : options.all || 'All';
          if (options.counts) {
            var count = document.createElement('span');
            count.className = 'gridify-plus-filter__count';
            count.textContent = String(slug ? terms[slug].count : all.length);
            button.appendChild(document.createTextNode(' '));
            button.appendChild(count);
          }
          list.appendChild(button);
        });
      }
    }

    function apply(announce) {
      var chosen = activeSlugs();
      var shown = 0;

      items().forEach(function (item) {
        var tags = readJson(item, 'data-gp-tags');
        var match =
          !chosen.length ||
          chosen.some(function (slug) {
            return Object.prototype.hasOwnProperty.call(tags, slug);
          });
        item.hidden = !match;
        if (match) shown++;
      });

      var buttons = bar.querySelectorAll('.gridify-plus-filter__button');
      for (var i = 0; i < buttons.length; i++) {
        var slug = buttons[i].getAttribute('data-gp-tag');
        var pressed = slug ? !!active[slug] : !chosen.length;
        buttons[i].setAttribute('aria-pressed', pressed ? 'true' : 'false');
      }

      if (announce && status) {
        status.textContent = (i18n.showing || 'Showing %d items').replace('%d', String(shown));
      }

      // Lets layouts such as the slider adjust to the new set of items.
      container.dispatchEvent(new window.CustomEvent('gridifyplus:filter', { bubbles: true }));
    }

    function choose(slug) {
      if (!slug) {
        active = {};
      } else if (options.multi) {
        if (active[slug]) delete active[slug];
        else active[slug] = true;
      } else {
        var wasActive = !!active[slug];
        active = {};
        if (!wasActive) active[slug] = true;
      }
      apply(true);
    }

    bar.addEventListener('click', function (event) {
      var button = event.target.closest('.gridify-plus-filter__button');
      if (button) choose(button.getAttribute('data-gp-tag'));
    });

    bar.addEventListener('change', function (event) {
      if (!event.target.classList.contains('gridify-plus-filter__select')) return;
      active = {};
      if (event.target.value) active[event.target.value] = true;
      apply(true);
    });

    // More items were loaded: bring the bar and the visible set up to date.
    if (window.MutationObserver) {
      new window.MutationObserver(function (mutations) {
        var added = mutations.some(function (mutation) {
          return mutation.addedNodes.length > 0;
        });
        if (!added) return;
        render();
        apply(false);
      }).observe(container, { childList: true });
    }
  }

  function scan(root) {
    var bars = (root || document).querySelectorAll('[data-gp-filter]');
    for (var i = 0; i < bars.length; i++) init(bars[i]);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      scan();
    });
  } else {
    scan();
  }

  // Content added later (an album opening a gallery) starts itself on this event.
  document.addEventListener('gridifyplus:content', function (event) {
    scan(event.target);
  });

  // Elementor editor: widgets are re-rendered after every change.
  if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', function () {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/widget', function ($scope) {
        scan($scope[0]);
      });
    });
  }
})();
