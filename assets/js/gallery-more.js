/**
 * Gridify Plus gallery batches: every image is already in the page, and all
 * but the first batch wait hidden (their files are not downloaded until
 * shown). This script reveals the next batch on a button click, or by itself
 * when the button scrolls into view.
 */
(function () {
  'use strict';

  var QUEUED = 'gridify-plus-is-queued';
  var AUTO_MARGIN = 300;
  var i18n = (window.gridifyPlusMore && window.gridifyPlusMore.i18n) || {};

  function init(wrap) {
    if (wrap.gpMoreReady) return;

    var container = wrap.parentNode.querySelector('[data-gp-filterable]');
    var button = wrap.querySelector('button');
    var status = wrap.querySelector('[role="status"]');
    if (!container || !button) return;
    wrap.gpMoreReady = true;

    var options = {};
    try {
      options = JSON.parse(wrap.getAttribute('data-gp-more')) || {};
    } catch (e) {
      options = {};
    }
    var batch = Math.max(1, parseInt(options.per, 10) || 12);

    // Queued items that the filter bar (if any) currently lets through.
    function waiting() {
      return Array.prototype.filter.call(container.children, function (item) {
        return item.classList.contains(QUEUED) && !item.hidden;
      });
    }

    function shownCount() {
      return Array.prototype.filter.call(container.children, function (item) {
        return !item.classList.contains(QUEUED) && !item.hidden && item.nodeType === 1;
      }).length;
    }

    function nearViewport() {
      var rect = wrap.getBoundingClientRect();
      return rect.width > 0 && rect.top < window.innerHeight + AUTO_MARGIN && rect.bottom > -AUTO_MARGIN;
    }

    function reveal(count, announce) {
      var next = waiting().slice(0, count);
      next.forEach(function (item) {
        item.classList.remove(QUEUED);
      });

      var done = waiting().length === 0;
      if (announce && next.length) {
        if (status) status.textContent = (i18n.loaded || '%d more images shown').replace('%d', String(next.length));

        // The button is about to vanish; keep keyboard users in place.
        if (done && document.activeElement === button) {
          var target = next[0].querySelector('a, button') || next[0];
          if (target === next[0]) target.setAttribute('tabindex', '-1');
          target.focus();
        }
      }
      wrap.hidden = done;

      return next.length;
    }

    button.addEventListener('click', function () {
      reveal(batch, true);
    });

    // After filtering, top the view up to one batch so a group whose images
    // are all still queued does not look empty.
    container.addEventListener('gridifyplus:filter', function () {
      var missing = batch - shownCount();
      reveal(missing > 0 ? missing : 0, false);
    });

    if (options.mode === 'scroll' && window.IntersectionObserver) {
      new window.IntersectionObserver(
        function (entries) {
          if (!entries[0].isIntersecting) return;
          // Keep going while the button is still close: a short batch may not move it.
          var guard = 0;
          while (nearViewport() && reveal(batch, true) && guard++ < 50) {
            // Loop body intentionally empty.
          }
        },
        { rootMargin: AUTO_MARGIN + 'px 0px' }
      ).observe(wrap);
    }
  }

  function scan(root) {
    var wraps = (root || document).querySelectorAll('[data-gp-more]');
    for (var i = 0; i < wraps.length; i++) init(wraps[i]);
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
