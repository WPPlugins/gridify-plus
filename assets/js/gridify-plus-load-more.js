/**
 * AJAX load more for the Gridify Plus Post Grid and Product Grid.
 *
 * Runs on a click of the button, or by itself when the button scrolls into
 * view on grids marked data-gridify-auto ("Load as you scroll").
 */
(function () {
  var AUTO_MARGIN = 300; // Start loading this many pixels before the button is reached.

  function qs(el, sel) {
    return el.querySelector(sel);
  }

  function setBusy(btn, busy) {
    if (!btn) return;
    btn.disabled = !!busy;
    btn.setAttribute('aria-busy', busy ? 'true' : 'false');
    if (!window.gridifyPlusAjax || !window.gridifyPlusAjax.i18n) return;
    if (busy) {
      // Kept from the first click, so a "try again" message is never taken for the label.
      if (!btn.dataset.originalText) btn.dataset.originalText = btn.textContent;
      btn.textContent = window.gridifyPlusAjax.i18n.loading || 'Loading…';
    } else if (btn.dataset.originalText) {
      btn.textContent = btn.dataset.originalText;
    }
  }

  function nearViewport(el) {
    var rect = el.getBoundingClientRect();
    return rect.width > 0 && rect.top < window.innerHeight + AUTO_MARGIN && rect.bottom > -AUTO_MARGIN;
  }

  function loadMore(btn) {
    if (btn.disabled) return;

    var root = btn.closest('.gridify-plus[data-gridify-load-more]');
    if (!root || !window.gridifyPlusAjax) return;

    var grid = qs(root, '.product-grid') || qs(root, '.post-grid');
    if (!grid) return;

    var nextPage = parseInt(root.getAttribute('data-next-page'), 10);
    var maxPages = parseInt(root.getAttribute('data-max-pages'), 10);
    var gridType = root.getAttribute('data-grid-type') || 'product';
    var settings = root.getAttribute('data-settings') || '';

    if (!nextPage || nextPage > maxPages) return;

    var fd = new FormData();
    fd.append('action', window.gridifyPlusAjax.action || 'gridifyplus_more');
    fd.append('nonce', window.gridifyPlusAjax.nonce || '');
    fd.append('grid_type', gridType);
    fd.append('page', String(nextPage));
    fd.append('settings', settings);

    var failed = false;
    setBusy(btn, true);

    fetch(window.gridifyPlusAjax.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: fd,
    })
      .then(function (res) {
        if (!res.ok) throw new Error('Request failed');
        return res.json();
      })
      .then(function (payload) {
        if (!payload || !payload.success || !payload.data) {
          throw new Error('Invalid response');
        }
        var html = payload.data.html || '';
        if (html) {
          grid.insertAdjacentHTML('beforeend', html);
        }
        var np = parseInt(payload.data.next_page, 10);
        var mp = parseInt(payload.data.max_pages, 10);
        root.setAttribute('data-next-page', String(np));
        root.setAttribute('data-max-pages', String(mp));

        if (!payload.data.has_more) {
          btn.style.display = 'none';
        }
      })
      .catch(function () {
        failed = true;
      })
      .finally(function () {
        setBusy(btn, false);
        // The button stays, now saying what happened; the next click tries again.
        if (failed) btn.textContent = (window.gridifyPlusAjax.i18n || {}).failed || 'Could not load more. Try again';
        // A short batch can leave the button on screen, where no new scroll
        // event would trigger it. Not after a failure, to avoid a retry loop.
        if (!failed && root.hasAttribute('data-gridify-auto') && nearViewport(btn)) {
          loadMore(btn);
        }
      });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.gridify-plus-load-more-button');
    if (!btn) return;
    if (!btn.closest('.gridify-plus[data-gridify-load-more]')) return;

    loadMore(btn);
    e.preventDefault();
  });

  function watch(root) {
    if (!window.IntersectionObserver) return; // The button still works.

    var buttons = (root || document).querySelectorAll('.gridify-plus[data-gridify-auto] .gridify-plus-load-more-button');
    for (var i = 0; i < buttons.length; i++) {
      if (buttons[i].gridifyWatched) continue;
      buttons[i].gridifyWatched = true;
      observer.observe(buttons[i]);
    }
  }

  var observer = window.IntersectionObserver
    ? new window.IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) loadMore(entry.target);
          });
        },
        { rootMargin: AUTO_MARGIN + 'px 0px' }
      )
    : null;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      watch();
    });
  } else {
    watch();
  }
})();
