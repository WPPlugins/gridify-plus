/**
 * Gridify Plus album: opens a gallery in place when its cover is chosen.
 *
 * Covers are ordinary links (?gp_gallery=45) that PHP can answer on its own.
 * This script answers them without a full page load, and keeps the address
 * and the Back button in step.
 */
(function () {
  'use strict';

  if (!window.fetch) return;

  function openIdInAddress() {
    return new window.URLSearchParams(window.location.search).get('gp_gallery') || '';
  }

  // The gallery currently drawn ('' means the covers).
  var shownId = openIdInAddress();

  function setAddress(url) {
    try {
      window.history.pushState({ gridifyPlusAlbum: true }, '', url);
    } catch (e) {
      // Not allowed in some embedded previews; the album still works.
    }
    shownId = openIdInAddress();
  }

  // Mirrors gridifyplus_render_album_open_gallery() in PHP.
  function showGallery(block, covers, card, data) {
    var open = document.createElement('div');
    open.className = 'gridify-plus gridify-plus-album__open';

    var back = document.createElement('a');
    back.className = 'gridify-plus-album__back';
    back.textContent = block.getAttribute('data-gp-back') || 'All galleries';
    var backUrl = new window.URL(window.location.href);
    backUrl.searchParams.delete('gp_gallery');
    back.href = backUrl.toString();

    var heading = document.createElement('h3');
    heading.className = 'gridify-plus-album__heading';
    heading.setAttribute('tabindex', '-1');
    heading.textContent = data.title || '';

    var body = document.createElement('div');
    // Gallery markup from our own REST route, escaped by PHP.
    body.innerHTML = data.html || '';

    open.appendChild(back);
    open.appendChild(heading);
    while (body.firstChild) open.appendChild(body.firstChild);

    back.addEventListener('click', function (event) {
      event.preventDefault();
      open.remove();
      block.appendChild(covers);
      setAddress(back.href);
      card.focus();
    });

    covers.remove();
    block.appendChild(open);
    setAddress(card.href);
    heading.focus();

    // Sliders, filter bars and "load more" in the new gallery start themselves on this event.
    block.dispatchEvent(new window.CustomEvent('gridifyplus:content', { bubbles: true }));
  }

  document.addEventListener('click', function (event) {
    var card = event.target.closest && event.target.closest('a[data-gp-open]');
    if (!card) return;
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    var block = card.closest('[data-gp-album]');
    var covers = card.closest('.gridify-plus-album');
    var id = card.getAttribute('data-gp-open');
    if (!block || !covers || !/^\d+$/.test(id) || block.getAttribute('aria-busy') === 'true') return;

    event.preventDefault();
    block.setAttribute('aria-busy', 'true');

    window
      .fetch(block.getAttribute('data-gp-rest') + id, { credentials: 'same-origin' })
      .then(function (response) {
        if (!response.ok) throw new Error('Request failed');
        return response.json();
      })
      .then(function (data) {
        showGallery(block, covers, card, data);
      })
      .catch(function () {
        // Fall back to the plain link, which PHP answers.
        window.location.href = card.href;
      })
      .then(function () {
        block.removeAttribute('aria-busy');
      });
  });

  // Back and Forward: if the address now names a different gallery than the
  // one drawn, let PHP draw it. Other history changes (such as #links) are left alone.
  window.addEventListener('popstate', function () {
    if (document.querySelector('[data-gp-album]') && openIdInAddress() !== shownId) {
      window.location.reload();
    }
  });
})();
