/**
 * Gridify Plus slider: adds arrows, dots and autoplay to a scroll-snap track.
 * Without this script the track is still a swipeable, scrollable row.
 */
(function () {
  'use strict';

  var i18n = (window.gridifyPlusSlider && window.gridifyPlusSlider.i18n) || {};
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');

  var ICONS = {
    prev: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg>',
    next: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg>',
    pause: '<svg viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2 1h3v10H2zM7 1h3v10H7z"/></svg>',
    play: '<svg viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2 1l9 5-9 5z"/></svg>',
  };

  function button(className, label, html) {
    var el = document.createElement('button');
    el.type = 'button';
    el.className = className;
    el.setAttribute('aria-label', label);
    el.innerHTML = html || '';
    return el;
  }

  function readOptions(track) {
    try {
      return JSON.parse(track.getAttribute('data-gp-slider')) || {};
    } catch (e) {
      return {};
    }
  }

  function init(track) {
    if (track.gpSliderReady) return;
    track.gpSliderReady = true;

    var options = readOptions(track);
    var rtl = window.getComputedStyle(track).direction === 'rtl';
    var timer = null;
    var userPaused = false;
    var frame = 0;

    // The wrapper gives arrows and dots something to be positioned against.
    var wrapper = document.createElement('div');
    wrapper.className = 'gridify-plus gridify-plus-slider' + (rtl ? ' is-rtl' : '') + (options.dots || options.autoplay ? ' gridify-plus-slider--dots' : '');
    track.parentNode.insertBefore(wrapper, track);
    wrapper.appendChild(track);

    track.setAttribute('tabindex', '0');
    track.setAttribute('role', 'region');
    track.setAttribute('aria-roledescription', 'carousel');
    track.setAttribute('aria-label', i18n.label || 'Slider');

    function gap() {
      return parseFloat(window.getComputedStyle(track).columnGap) || 0;
    }

    function pageSize() {
      return track.clientWidth + gap();
    }

    function maxScroll() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    // scrollLeft is negative in right-to-left tracks; work with a positive distance.
    function position() {
      return Math.abs(track.scrollLeft);
    }

    function pageCount() {
      return maxScroll() < 1 ? 1 : Math.ceil(maxScroll() / pageSize() - 0.01) + 1;
    }

    function currentPage() {
      if (position() >= maxScroll() - 1) return pageCount() - 1;
      return Math.round(position() / pageSize());
    }

    function goTo(page) {
      var count = pageCount();
      if (page < 0) page = options.loop ? count - 1 : 0;
      if (page > count - 1) page = options.loop ? 0 : count - 1;

      var left = Math.min(page * pageSize(), maxScroll());
      track.scrollTo({
        left: rtl ? -left : left,
        behavior: reducedMotion && reducedMotion.matches ? 'auto' : 'smooth',
      });
    }

    function next() {
      goTo(currentPage() + 1);
    }

    function prev() {
      goTo(currentPage() - 1);
    }

    var prevButton = null;
    var nextButton = null;
    if (options.arrows) {
      prevButton = button('gridify-plus-slider__arrow gridify-plus-slider__arrow--prev', i18n.prev || 'Previous', ICONS.prev);
      nextButton = button('gridify-plus-slider__arrow gridify-plus-slider__arrow--next', i18n.next || 'Next', ICONS.next);
      prevButton.addEventListener('click', prev);
      nextButton.addEventListener('click', next);
      wrapper.appendChild(prevButton);
      wrapper.appendChild(nextButton);
    }

    var nav = null;
    var toggle = null;
    var dots = [];
    if (options.dots || options.autoplay) {
      nav = document.createElement('div');
      nav.className = 'gridify-plus-slider__nav';
      wrapper.appendChild(nav);
    }

    function buildDots() {
      if (!options.dots) return;
      var count = pageCount();
      if (count === dots.length) return;

      dots.forEach(function (dot) {
        dot.remove();
      });
      dots = [];
      for (var i = 0; i < count; i++) {
        var label = (i18n.goTo || 'Go to slide %d').replace('%d', String(i + 1));
        var dot = button('gridify-plus-slider__dot', label);
        dot.addEventListener('click', goTo.bind(null, i));
        nav.insertBefore(dot, toggle);
        dots.push(dot);
      }
    }

    function update() {
      var page = currentPage();
      var single = pageCount() < 2;

      dots.forEach(function (dot, index) {
        dot.setAttribute('aria-current', index === page ? 'true' : 'false');
        dot.hidden = single;
      });
      if (prevButton) {
        prevButton.hidden = nextButton.hidden = single;
        prevButton.disabled = !options.loop && page === 0;
        nextButton.disabled = !options.loop && page === pageCount() - 1;
      }
    }

    function refresh() {
      buildDots();
      update();
    }

    track.addEventListener('scroll', function () {
      window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(update);
    });

    track.addEventListener('keydown', function (event) {
      if (event.target !== track) return;
      if (event.key === 'ArrowRight') {
        event.preventDefault();
        rtl ? prev() : next();
      } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        rtl ? next() : prev();
      }
    });

    // Autoplay. Never starts when the visitor asked for reduced motion.
    function stop() {
      window.clearInterval(timer);
      timer = null;
    }

    function start() {
      stop();
      if (userPaused || document.hidden || pageCount() < 2) return;
      // An image open in the lightbox covers the slider: moving on behind it would
      // leave the visitor somewhere else when they close it.
      if (document.documentElement.classList.contains('gridify-plus-lightbox-open')) return;
      timer = window.setInterval(function () {
        if (!options.loop && currentPage() === pageCount() - 1) {
          stop();
          return;
        }
        next();
      }, Math.max(2, options.delay || 4) * 1000);
    }

    if (options.autoplay && !(reducedMotion && reducedMotion.matches)) {
      toggle = button('gridify-plus-slider__toggle', i18n.pause || 'Pause', ICONS.pause);
      toggle.addEventListener('click', function () {
        userPaused = !userPaused;
        toggle.innerHTML = userPaused ? ICONS.play : ICONS.pause;
        toggle.setAttribute('aria-label', userPaused ? i18n.play || 'Play' : i18n.pause || 'Pause');
        userPaused ? stop() : start();
      });
      nav.appendChild(toggle);

      var hovered = false;
      if (options.pause) {
        wrapper.addEventListener('mouseenter', function () {
          hovered = true;
          stop();
        });
        wrapper.addEventListener('mouseleave', function () {
          hovered = false;
          start();
        });
      }
      wrapper.addEventListener('focusin', stop);
      wrapper.addEventListener('focusout', start);
      // Coming back to the tab with the pointer still over the slider keeps it paused.
      document.addEventListener('visibilitychange', function () {
        if (hovered) stop();
        else start();
      });
      start();
    }

    // Keep dots right when the width changes or more items are loaded.
    if (window.ResizeObserver) {
      new window.ResizeObserver(refresh).observe(track);
    } else {
      window.addEventListener('resize', refresh);
    }
    if (window.MutationObserver) {
      new window.MutationObserver(refresh).observe(track, { childList: true });
    }

    // The filter bar changed which items are visible.
    track.addEventListener('gridifyplus:filter', function () {
      track.scrollTo({ left: 0, behavior: 'auto' });
      refresh();
    });

    refresh();
  }

  function scan(root) {
    var tracks = (root || document).querySelectorAll('[data-gp-slider]');
    for (var i = 0; i < tracks.length; i++) init(tracks[i]);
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
