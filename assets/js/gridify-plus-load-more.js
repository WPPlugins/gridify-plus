/**
 * AJAX load more for Gridify Plus grids (parity with premium Elementor WooCommerce addons).
 */
(function () {
  function qs(el, sel) {
    return el.querySelector(sel);
  }

  function setBusy(btn, busy) {
    if (!btn) return;
    btn.disabled = !!busy;
    btn.setAttribute('aria-busy', busy ? 'true' : 'false');
    if (!window.gridifyPlusAjax || !window.gridifyPlusAjax.i18n) return;
    if (busy) {
      btn.dataset.originalText = btn.textContent;
      btn.textContent = window.gridifyPlusAjax.i18n.loading || 'Loading…';
    } else if (btn.dataset.originalText) {
      btn.textContent = btn.dataset.originalText;
    }
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.gridify-plus-load-more-button');
    if (!btn) return;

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

    setBusy(btn, true);

    fetch(window.gridifyPlusAjax.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: fd,
    })
      .then(function (res) {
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
        /* Silent fail keeps UX stable; optionally extend with toast UI */
      })
      .finally(function () {
        setBusy(btn, false);
      });

    e.preventDefault();
  });
})();
