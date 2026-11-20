/**
 * Gridify Plus lightbox. Built on the native <dialog> element, which keeps
 * keyboard focus inside the viewer, closes on Esc and returns focus to the
 * image that was clicked.
 */
(function () {
  'use strict';

  if (!window.HTMLDialogElement) return; // Links simply open the image file.

  var i18n = (window.gridifyPlusLightbox && window.gridifyPlusLightbox.i18n) || {};
  var SLIDESHOW_MS = 4000;
  var SWIPE_PX = 50;

  var ICONS = {
    close: '<path d="M6 6l12 12M18 6L6 18"/>',
    prev: '<path d="M15 5l-7 7 7 7"/>',
    next: '<path d="M9 5l7 7-7 7"/>',
    link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    play: '<path d="M8 5l11 7-11 7z"/>',
    pause: '<path d="M8 5v14M16 5v14"/>',
    share: '<path d="M12 15V4M8 8l4-4 4 4M5 13v6h14v-6"/>',
  };

  // Plain links: no third-party script is loaded to share.
  var NETWORKS = {
    facebook: { label: 'Facebook', url: 'https://www.facebook.com/sharer/sharer.php?u={url}' },
    x: { label: 'X', url: 'https://twitter.com/intent/tweet?url={url}&text={title}' },
    pinterest: { label: 'Pinterest', url: 'https://pinterest.com/pin/create/button/?url={url}&media={media}&description={title}' },
    whatsapp: { label: 'WhatsApp', url: 'https://api.whatsapp.com/send?text={title}%20{url}' },
    email: { label: '', url: 'mailto:?subject={title}&body={url}' },
  };

  var ui = null; // Built on first use.
  var state = { gallery: null, items: [], index: 0, options: {}, timer: null, pointerX: null, swiped: false };

  function t(key, fallback) {
    return i18n[key] || fallback;
  }

  function icon(name) {
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICONS[name] + '</svg>';
  }

  function el(tag, className, parent) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (parent) parent.appendChild(node);
    return node;
  }

  function button(className, label, iconName, parent, onClick) {
    var node = el('button', 'gridify-plus-lightbox__button ' + className, parent);
    node.type = 'button';
    node.setAttribute('aria-label', label);
    node.innerHTML = icon(iconName);
    node.addEventListener('click', onClick);
    return node;
  }

  function build() {
    var dialog = el('dialog', 'gridify-plus-lightbox', document.body);
    dialog.setAttribute('aria-label', t('label', 'Image viewer'));

    var toolbar = el('div', 'gridify-plus-lightbox__toolbar', dialog);
    var counter = el('div', 'gridify-plus-lightbox__counter', toolbar);
    counter.setAttribute('aria-live', 'polite');
    var status = el('span', 'gridify-plus-lightbox__status', toolbar);
    status.setAttribute('role', 'status');
    var play = button('gridify-plus-lightbox__play', t('play', 'Play slideshow'), 'play', toolbar, toggleSlideshow);
    var share = button('gridify-plus-lightbox__share', t('share', 'Share'), 'share', toolbar, toggleShare);
    share.setAttribute('aria-expanded', 'false');
    var shareMenu = el('div', 'gridify-plus-lightbox__share-menu', toolbar);
    shareMenu.hidden = true;
    var copy = button('gridify-plus-lightbox__copy', t('copy', 'Copy link to this image'), 'link', toolbar, copyLink);
    var close = button('gridify-plus-lightbox__close', t('close', 'Close'), 'close', toolbar, closeViewer);

    var stage = el('div', 'gridify-plus-lightbox__stage', dialog);
    var prev = button('gridify-plus-lightbox__prev', t('prev', 'Previous image'), 'prev', stage, function () {
      step(-1);
    });
    var figure = el('figure', 'gridify-plus-lightbox__figure', stage);
    var image = el('img', 'gridify-plus-lightbox__image', figure);
    image.decoding = 'async';
    var caption = el('figcaption', 'gridify-plus-lightbox__caption', figure);
    var next = button('gridify-plus-lightbox__next', t('next', 'Next image'), 'next', stage, function () {
      step(1);
    });

    var thumbs = el('div', 'gridify-plus-lightbox__thumbs', dialog);

    // A click on the dark area around the image closes the viewer.
    dialog.addEventListener('click', function (event) {
      // The click that ends a swipe must not close the viewer.
      if (state.swiped) {
        state.swiped = false;
        return;
      }
      if (event.target === dialog || event.target === stage || event.target === figure) closeViewer();
    });
    // Also covers the dialog being closed by the browser itself.
    dialog.addEventListener('close', cleanUp);
    dialog.addEventListener('keydown', onKeydown);
    // The browser turns Esc into "cancel" as well. When that Esc only closed the
    // share menu (see onKeydown), the viewer stays open.
    dialog.addEventListener('cancel', function (event) {
      if (state.menuClosedByEsc) {
        state.menuClosedByEsc = false;
        event.preventDefault();
      }
    });

    stage.addEventListener('pointerdown', function (event) {
      state.pointerX = event.clientX;
    });
    stage.addEventListener('pointerup', function (event) {
      if (state.pointerX === null) return;
      var distance = event.clientX - state.pointerX;
      state.pointerX = null;
      if (Math.abs(distance) < SWIPE_PX) return;
      state.swiped = true;
      window.setTimeout(function () {
        state.swiped = false;
      }, 0);
      // Dragging the image to the left reveals the next one, in either text direction.
      step(distance < 0 ? 1 : -1);
    });

    image.addEventListener('load', function () {
      dialog.classList.remove('is-loading');
    });
    image.addEventListener('error', function () {
      dialog.classList.remove('is-loading');
    });

    ui = {
      dialog: dialog,
      counter: counter,
      status: status,
      play: play,
      share: share,
      shareMenu: shareMenu,
      player: null,
      figure: figure,
      copy: copy,
      close: close,
      prev: prev,
      next: next,
      image: image,
      caption: caption,
      thumbs: thumbs,
    };
  }

  function readOptions(gallery) {
    try {
      return JSON.parse(gallery.getAttribute('data-gp-lightbox-options')) || {};
    } catch (e) {
      return {};
    }
  }

  function isRtl() {
    return window.getComputedStyle(ui.dialog).direction === 'rtl';
  }

  function hashFor(link) {
    return '#gp-' + state.gallery.getAttribute('data-gp-gallery') + '-' + link.getAttribute('data-gp-id');
  }

  function setHash(hash) {
    if (!state.options.deeplink || !window.history.replaceState) return;
    // Not allowed in every document: the editor preview is an about:srcdoc frame.
    try {
      window.history.replaceState(null, '', hash || window.location.pathname + window.location.search);
    } catch (e) {}
  }

  function buildThumbs() {
    ui.thumbs.innerHTML = '';
    ui.thumbs.hidden = !state.options.thumbs || state.items.length < 2;
    if (ui.thumbs.hidden) return;

    state.items.forEach(function (link, index) {
      var source = link.querySelector('img');
      var thumb = el('button', 'gridify-plus-lightbox__thumb', ui.thumbs);
      thumb.type = 'button';
      thumb.setAttribute('aria-label', t('goTo', 'Show image %d').replace('%d', String(index + 1)));
      var img = el('img', '', thumb);
      img.alt = '';
      img.loading = 'lazy';
      img.src = source ? source.currentSrc || source.src : link.href;
      thumb.addEventListener('click', function () {
        show(index);
      });
    });
  }

  function show(index) {
    var count = state.items.length;
    state.index = (index + count) % count;
    var link = state.items[state.index];

    var title = link.getAttribute('data-gp-title') || '';
    var text = link.getAttribute('data-gp-text') || '';

    removePlayer();
    closeShare();
    ui.image.removeAttribute('srcset');

    var isVideo = showPlayer(link, title);
    ui.image.hidden = isVideo;
    if (isVideo) {
      // A slideshow would cut the video off.
      stopSlideshow();
      ui.image.removeAttribute('src');
      ui.dialog.classList.remove('is-loading');
    } else {
      ui.dialog.classList.add('is-loading');
      ui.image.width = parseInt(link.getAttribute('data-gp-w'), 10) || 0;
      ui.image.height = parseInt(link.getAttribute('data-gp-h'), 10) || 0;
      ui.image.sizes = '100vw';
      ui.image.alt = link.getAttribute('data-gp-alt') || '';
      ui.image.src = link.href;
      if (link.getAttribute('data-gp-srcset')) ui.image.srcset = link.getAttribute('data-gp-srcset');
      if (ui.image.complete) ui.dialog.classList.remove('is-loading');
    }

    ui.caption.textContent = '';
    ui.caption.hidden = !state.options.captions || (!title && !text);
    if (!ui.caption.hidden) {
      if (title) el('strong', '', ui.caption).textContent = title;
      if (text) el('span', '', ui.caption).textContent = text;
    }

    ui.counter.hidden = !state.options.counter || count < 2;
    ui.counter.textContent = t('counter', '%1$d / %2$d')
      .replace('%1$d', String(state.index + 1))
      .replace('%2$d', String(count));

    ui.prev.hidden = ui.next.hidden = count < 2;

    var thumbs = ui.thumbs.children;
    for (var i = 0; i < thumbs.length; i++) {
      var current = i === state.index;
      thumbs[i].setAttribute('aria-current', current ? 'true' : 'false');
      if (current && thumbs[i].scrollIntoView) {
        thumbs[i].scrollIntoView({ block: 'nearest', inline: 'center' });
      }
    }

    setHash(hashFor(link));
    updateShare(link, title);

    // Fetch the next image early so moving forward feels instant.
    var upcoming = state.items[(state.index + 1) % count];
    if (count > 1 && !upcoming.getAttribute('data-gp-video-type')) {
      var preload = new window.Image();
      if (upcoming.getAttribute('data-gp-srcset')) {
        preload.sizes = '100vw';
        preload.srcset = upcoming.getAttribute('data-gp-srcset');
      }
      preload.src = upcoming.href;
    }
  }

  // Video. The player is created only when its slide is shown, so nothing is
  // requested from YouTube or Vimeo until a visitor opens that video.
  function videoSource(type, value) {
    if (type === 'youtube' && /^[A-Za-z0-9_-]{6,20}$/.test(value)) {
      return 'https://www.youtube-nocookie.com/embed/' + value + '?autoplay=1&rel=0';
    }
    if (type === 'vimeo' && /^\d+$/.test(value)) {
      return 'https://player.vimeo.com/video/' + value + '?autoplay=1&dnt=1';
    }
    if (type === 'file' && /^https?:\/\//i.test(value)) {
      return value;
    }
    return '';
  }

  function showPlayer(link, title) {
    var type = link.getAttribute('data-gp-video-type');
    var source = type ? videoSource(type, link.getAttribute('data-gp-video') || '') : '';
    if (!source) return false;

    var player = el('div', 'gridify-plus-lightbox__player');
    var media;
    if (type === 'file') {
      media = el('video', '', player);
      media.controls = true;
      media.autoplay = true;
      media.playsInline = true;
      media.poster = link.href;
      media.src = source;
    } else {
      media = el('iframe', '', player);
      media.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
      media.setAttribute('allowfullscreen', '');
      media.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
      media.src = source;
    }
    media.title = title || t('video', 'Video');

    ui.figure.insertBefore(player, ui.caption);
    ui.player = player;
    return true;
  }

  // Removing the element is what stops playback.
  function removePlayer() {
    if (ui.player) ui.player.remove();
    ui.player = null;
  }

  // Share menu.
  function closeShare() {
    ui.shareMenu.hidden = true;
    ui.share.setAttribute('aria-expanded', 'false');
  }

  function toggleShare() {
    ui.shareMenu.hidden = !ui.shareMenu.hidden;
    ui.share.setAttribute('aria-expanded', ui.shareMenu.hidden ? 'false' : 'true');
    if (!ui.shareMenu.hidden && ui.shareMenu.firstChild) ui.shareMenu.firstChild.focus();
  }

  function updateShare(link, title) {
    var networks = Array.isArray(state.options.share) ? state.options.share : [];
    ui.share.hidden = networks.length === 0;
    ui.shareMenu.textContent = '';
    if (ui.share.hidden) return;

    // With "Link to each image" on, the shared address opens this very image.
    var pageUrl = window.location.href.split('#')[0] + (state.options.deeplink ? hashFor(link) : '');
    var values = {
      url: encodeURIComponent(pageUrl),
      title: encodeURIComponent(title || document.title),
      media: encodeURIComponent(link.href),
    };

    networks.forEach(function (id) {
      var network = NETWORKS[id];
      if (!network) return;
      var anchor = el('a', 'gridify-plus-lightbox__share-link', ui.shareMenu);
      anchor.textContent = network.label || t('email', 'Email');
      anchor.href = network.url.replace(/\{(url|title|media)\}/g, function (match, key) {
        return values[key];
      });
      if (id !== 'email') {
        anchor.target = '_blank';
        anchor.rel = 'noopener noreferrer';
      }
    });
  }

  function step(direction) {
    show(state.index + direction);
  }

  function stopSlideshow() {
    window.clearInterval(state.timer);
    state.timer = null;
    if (!ui) return;
    ui.play.innerHTML = icon('play');
    ui.play.setAttribute('aria-label', t('play', 'Play slideshow'));
  }

  function toggleSlideshow() {
    if (state.timer) {
      stopSlideshow();
      return;
    }
    state.timer = window.setInterval(function () {
      step(1);
    }, SLIDESHOW_MS);
    ui.play.innerHTML = icon('pause');
    ui.play.setAttribute('aria-label', t('pause', 'Pause slideshow'));
  }

  function announce(message) {
    ui.status.textContent = message;
    window.setTimeout(function () {
      ui.status.textContent = '';
    }, 2000);
  }

  function copyLink() {
    var url = window.location.href.split('#')[0] + hashFor(state.items[state.index]);

    if (window.navigator.clipboard && window.navigator.clipboard.writeText) {
      window.navigator.clipboard.writeText(url).then(
        function () {
          announce(t('copied', 'Link copied'));
        },
        function () {
          announce(url);
        }
      );
    } else {
      announce(url);
    }
  }

  function onKeydown(event) {
    var forward = isRtl() ? 'ArrowLeft' : 'ArrowRight';
    var back = isRtl() ? 'ArrowRight' : 'ArrowLeft';

    if (event.key === 'Escape' && !ui.shareMenu.hidden) {
      // Like any menu, Esc closes the share menu first and goes back to its button.
      closeShare();
      ui.share.focus();
      state.menuClosedByEsc = true;
      window.setTimeout(function () {
        state.menuClosedByEsc = false;
      }, 0);
    } else if (event.key === 'Escape') closeViewer();
    else if (event.key === forward) step(1);
    else if (event.key === back) step(-1);
    else if (event.key === 'Home') show(0);
    else if (event.key === 'End') show(state.items.length - 1);
    else return;

    event.preventDefault();
  }

  // Safe to call more than once.
  function cleanUp() {
    if (!state.gallery) return;
    stopSlideshow();
    removePlayer();
    closeShare();
    document.documentElement.classList.remove('gridify-plus-lightbox-open');
    ui.image.removeAttribute('srcset');
    ui.image.removeAttribute('src');
    setHash('');
    state.gallery = null;
  }

  function closeViewer() {
    // The dialog must close even if tidying up fails.
    try {
      cleanUp();
    } finally {
      if (ui.dialog.open) ui.dialog.close();
    }
  }

  function open(gallery, link) {
    if (!ui) build();

    state.gallery = gallery;
    // Images hidden by the filter bar are left out.
    state.items = Array.prototype.filter.call(gallery.querySelectorAll('a[data-gp-lightbox]'), function (item) {
      return !item.closest('[hidden]');
    });
    state.options = readOptions(gallery);

    var index = state.items.indexOf(link);
    if (index < 0) return;

    ui.dialog.setAttribute('data-gp-theme', state.options.theme === 'light' ? 'light' : 'dark');
    ui.play.hidden = !state.options.slideshow || state.items.length < 2;
    ui.copy.hidden = !state.options.deeplink;

    buildThumbs();
    document.documentElement.classList.add('gridify-plus-lightbox-open');
    if (!ui.dialog.open) ui.dialog.showModal();
    ui.dialog.classList.toggle('is-rtl', isRtl());
    show(index);
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest && event.target.closest('a[data-gp-lightbox]');
    if (!link) return;
    // Let the browser handle "open in new tab" and similar.
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    var gallery = link.closest('[data-gp-gallery]');
    if (!gallery) return;

    event.preventDefault();
    open(gallery, link);
  });

  // A shared link such as page/#gp-abc123-45 opens that image straight away.
  function openFromHash() {
    var match = /^#gp-([A-Za-z0-9]+)-(\d+)$/.exec(window.location.hash);
    if (!match) return;

    var gallery = document.querySelector('[data-gp-gallery="' + match[1] + '"]');
    var link = gallery && gallery.querySelector('a[data-gp-lightbox][data-gp-id="' + match[2] + '"]');
    if (link) open(gallery, link);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', openFromHash);
  } else {
    openFromHash();
  }
})();
