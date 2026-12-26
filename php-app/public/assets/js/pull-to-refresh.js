(function (global) {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var DEFAULTS = {
    activationPx: 10,
    thresholdPx: 58,
    maxPullPx: 84,
    damping: 0.45,
    minLoadingMs: 350,
    errorHoldMs: 1600,
    baseOffsetPx: 14,
  };

  var INTERACTIVE_SELECTOR = [
    'input',
    'textarea',
    'select',
    'option',
    '[contenteditable="true"]',
    '[role="dialog"]',
    '[role="menu"]',
    '[role="listbox"]',
    '.drawer',
    '.modal',
    '.confirm-dialog',
    '.np-popover',
    '.sidebar.is-open',
    '.chips',
    '.table-wrap',
    '.no-ptr',
  ].join(',');

  var OPEN_OVERLAY_SELECTOR = [
    '.drawer:not([hidden])',
    '.modal:not([hidden])',
    '.confirm-dialog:not([hidden])',
    '.np-popover:not([hidden])',
    '.sidebar.is-open',
  ].join(',');

  var instance = null;

  function computePullDistance(deltaY, opts) {
    var cfg = opts || DEFAULTS;
    if (deltaY <= cfg.activationPx) return 0;
    var raw = (deltaY - cfg.activationPx) * cfg.damping;
    return Math.min(cfg.maxPullPx, Math.max(0, raw));
  }

  function nextPullPhase(deltaX, deltaY, opts) {
    var cfg = opts || DEFAULTS;
    if (deltaY <= 0) return 'cancel';
    if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > cfg.activationPx) {
      return 'cancel';
    }
    var dist = computePullDistance(deltaY, cfg);
    if (dist <= 0) return 'pending';
    return dist >= cfg.thresholdPx ? 'ready' : 'pulling';
  }

  function isTargetBlocked(target, win) {
    if (!target || typeof target.closest !== 'function') return false;
    if (target.closest(INTERACTIVE_SELECTOR)) return true;
    var el = target;
    while (el && el !== global.document.body && el !== global.document.documentElement) {
      if (el.nodeType === 1 && el.scrollTop > 0 && typeof win.getComputedStyle === 'function') {
        var st = win.getComputedStyle(el);
        var ovY = st ? st.overflowY : '';
        if (ovY === 'auto' || ovY === 'scroll') return true;
      }
      el = el.parentElement;
    }
    return false;
  }

  function isAtWindowTop(win, doc) {
    var sy = typeof win.scrollY === 'number' ? win.scrollY : 0;
    var docTop = doc.documentElement ? (doc.documentElement.scrollTop || 0) : 0;
    var bodyTop = doc.body ? (doc.body.scrollTop || 0) : 0;
    return sy <= 0 && docTop <= 0 && bodyTop <= 0;
  }

  function hasOpenOverlay(doc) {
    return Boolean(doc.querySelector(OPEN_OVERLAY_SELECTOR));
  }

  function isReducedMotion(win) {
    return Boolean(
      win &&
      typeof win.matchMedia === 'function' &&
      win.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
  }

  function isTouchEnvironment(win) {
    if (!win) return false;
    var coarse = typeof win.matchMedia === 'function' && win.matchMedia('(pointer: coarse)').matches;
    var hasTouch = ('ontouchstart' in win) || (win.navigator && win.navigator.maxTouchPoints > 0);
    return Boolean(coarse || hasTouch);
  }

  function measureHeaderBottom(doc) {
    var header = doc.querySelector('header.topbar, header.g, header');
    if (!header || typeof header.getBoundingClientRect !== 'function') return DEFAULTS.baseOffsetPx;
    var rect = header.getBoundingClientRect();
    return Math.max(DEFAULTS.baseOffsetPx, Math.round(rect.bottom + 8));
  }

  function buildSvgIcon(doc) {
    var svg = doc.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('class', 'dp-ptr-icon');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    return svg;
  }

  function setIconArrow(svg, doc) {
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var p1 = doc.createElementNS(SVG_NS, 'path');
    p1.setAttribute('d', 'M12 5v14');
    var p2 = doc.createElementNS(SVG_NS, 'path');
    p2.setAttribute('d', 'M19 12l-7 7-7-7');
    svg.appendChild(p1);
    svg.appendChild(p2);
  }

  function setIconSpinner(svg, doc) {
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var p = doc.createElementNS(SVG_NS, 'path');
    p.setAttribute('d', 'M21 12a9 9 0 1 1-6.219-8.56');
    svg.appendChild(p);
  }

  function setIconAlert(svg, doc) {
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var c = doc.createElementNS(SVG_NS, 'circle');
    c.setAttribute('cx', '12');
    c.setAttribute('cy', '12');
    c.setAttribute('r', '9');
    var l1 = doc.createElementNS(SVG_NS, 'path');
    l1.setAttribute('d', 'M12 8v4');
    var l2 = doc.createElementNS(SVG_NS, 'path');
    l2.setAttribute('d', 'M12 16h.01');
    svg.appendChild(c);
    svg.appendChild(l1);
    svg.appendChild(l2);
  }

  function init(options) {
    var opts = options || {};
    if (typeof opts.onRefresh !== 'function') return null;

    if (instance && typeof instance.destroy === 'function') {
      instance.destroy();
    }

    var doc = global.document;
    var win = global;
    if (!doc || !doc.body) return null;

    var cfg = {
      activationPx: Number(opts.activationPx || DEFAULTS.activationPx),
      thresholdPx: Number(opts.thresholdPx || DEFAULTS.thresholdPx),
      maxPullPx: Number(opts.maxPullPx || DEFAULTS.maxPullPx),
      damping: Number(opts.damping || DEFAULTS.damping),
      minLoadingMs: Number(opts.minLoadingMs || DEFAULTS.minLoadingMs),
      errorHoldMs: Number(opts.errorHoldMs || DEFAULTS.errorHoldMs),
      onRefresh: opts.onRefresh,
      isBusy: typeof opts.isBusy === 'function' ? opts.isBusy : function () { return false; },
      canStart: typeof opts.canStart === 'function' ? opts.canStart : function () { return true; },
    };

    var indicator = doc.createElement('div');
    indicator.className = 'dp-ptr-indicator';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-live', 'polite');
    indicator.setAttribute('aria-hidden', 'true');

    var icon = buildSvgIcon(doc);
    setIconArrow(icon, doc);
    var label = doc.createElement('span');
    label.className = 'dp-ptr-label';
    label.textContent = 'Tarik untuk memperbarui';

    indicator.appendChild(icon);
    indicator.appendChild(label);
    doc.body.appendChild(indicator);

    var state = {
      armed: false,
      activePull: false,
      startX: 0,
      startY: 0,
      pullDist: 0,
      phase: 'idle',
      refreshing: false,
      hideTimer: null,
      restY: 68,
    };

    function clearHideTimer() {
      if (state.hideTimer) {
        win.clearTimeout(state.hideTimer);
        state.hideTimer = null;
      }
    }

    function setVisualIdle() {
      clearHideTimer();
      state.phase = 'idle';
      state.pullDist = 0;
      indicator.classList.remove('is-dragging', 'is-visible', 'is-ready', 'is-loading', 'is-error');
      indicator.style.transform = '';
      indicator.style.opacity = '';
      indicator.setAttribute('aria-hidden', 'true');
      setIconArrow(icon, doc);
    }

    function updateDraggingVisual(dist, ready) {
      var reduced = isReducedMotion(win);
      var ratio = Math.min(1, dist / cfg.thresholdPx);
      var y = reduced ? state.restY : Math.round(state.restY - 52 + dist * 0.72);
      indicator.style.setProperty('--dp-ptr-rest-y', state.restY + 'px');
      indicator.classList.add('is-dragging', 'is-visible');
      indicator.classList.remove('is-loading', 'is-error');
      indicator.classList.toggle('is-ready', ready);
      indicator.setAttribute('aria-hidden', 'false');
      indicator.style.transform = 'translate3d(-50%, ' + y + 'px, 0)';
      indicator.style.opacity = String(Math.min(1, 0.25 + ratio * 0.75));
      label.textContent = ready ? 'Lepas untuk memperbarui' : 'Tarik untuk memperbarui';
    }

    function showLoading() {
      clearHideTimer();
      state.phase = 'loading';
      indicator.style.setProperty('--dp-ptr-rest-y', state.restY + 'px');
      indicator.classList.remove('is-dragging', 'is-ready', 'is-error');
      indicator.classList.add('is-visible', 'is-loading');
      indicator.style.transform = '';
      indicator.style.opacity = '';
      indicator.setAttribute('aria-hidden', 'false');
      setIconSpinner(icon, doc);
      label.textContent = 'Memperbarui...';
    }

    function showError() {
      clearHideTimer();
      state.phase = 'error';
      indicator.style.setProperty('--dp-ptr-rest-y', state.restY + 'px');
      indicator.classList.remove('is-dragging', 'is-ready', 'is-loading');
      indicator.classList.add('is-visible', 'is-error');
      indicator.style.transform = '';
      indicator.style.opacity = '';
      indicator.setAttribute('aria-hidden', 'false');
      setIconAlert(icon, doc);
      label.textContent = 'Gagal memperbarui';
      state.hideTimer = win.setTimeout(function () {
        if (state.phase === 'error') setVisualIdle();
      }, cfg.errorHoldMs);
    }

    function runRefresh() {
      if (state.refreshing || cfg.isBusy()) {
        setVisualIdle();
        return Promise.resolve(false);
      }

      state.refreshing = true;
      state.restY = measureHeaderBottom(doc);
      showLoading();
      var startedAt = Date.now();
      var hadError = false;

      var resultPromise;
      try {
        resultPromise = Promise.resolve(cfg.onRefresh());
      } catch (syncErr) {
        resultPromise = Promise.reject(syncErr);
      }

      return resultPromise
        .then(function (result) {
          if (result === false) hadError = true;
        })
        .catch(function () {
          hadError = true;
        })
        .finally(function () {
          var elapsed = Date.now() - startedAt;
          var waitMs = Math.max(0, cfg.minLoadingMs - elapsed);
          win.setTimeout(function () {
            state.refreshing = false;
            if (hadError) {
              showError();
            } else {
              setVisualIdle();
            }
          }, waitMs);
        });
    }

    function onTouchStart(ev) {
      state.armed = false;
      state.activePull = false;
      state.pullDist = 0;

      if (!isTouchEnvironment(win)) return;
      if (state.refreshing || cfg.isBusy()) return;
      if (!ev.touches || ev.touches.length !== 1) return;
      if (!isAtWindowTop(win, doc)) return;
      if (hasOpenOverlay(doc)) return;
      if (!cfg.canStart(ev)) return;
      if (isTargetBlocked(ev.target, win)) return;

      var t = ev.touches[0];
      state.armed = true;
      state.startX = t.clientX;
      state.startY = t.clientY;
      state.restY = measureHeaderBottom(doc);
    }

    function onTouchMove(ev) {
      if (!state.armed) return;
      if (state.refreshing || !ev.touches || ev.touches.length !== 1) {
        state.armed = false;
        state.activePull = false;
        setVisualIdle();
        return;
      }

      if (!isAtWindowTop(win, doc)) {
        state.armed = false;
        if (state.activePull) {
          state.activePull = false;
          setVisualIdle();
        }
        return;
      }

      var t = ev.touches[0];
      var dx = t.clientX - state.startX;
      var dy = t.clientY - state.startY;
      var phase = nextPullPhase(dx, dy, cfg);

      if (phase === 'cancel') {
        state.armed = false;
        if (state.activePull) {
          state.activePull = false;
          setVisualIdle();
        }
        return;
      }

      if (phase === 'pending') return;

      state.activePull = true;
      state.phase = phase;
      state.pullDist = computePullDistance(dy, cfg);

      if (ev.cancelable) {
        ev.preventDefault();
      }
      updateDraggingVisual(state.pullDist, phase === 'ready');
    }

    function finishTouch() {
      if (!state.armed && !state.activePull) return;
      var shouldTrigger = state.activePull && state.phase === 'ready' && !state.refreshing;
      state.armed = false;
      state.activePull = false;

      if (shouldTrigger) {
        runRefresh();
      } else if (!state.refreshing) {
        setVisualIdle();
      }
    }

    doc.addEventListener('touchstart', onTouchStart, { passive: true });
    doc.addEventListener('touchmove', onTouchMove, { passive: false });
    doc.addEventListener('touchend', finishTouch, { passive: true });
    doc.addEventListener('touchcancel', finishTouch, { passive: true });

    instance = {
      trigger: runRefresh,
      destroy: function () {
        clearHideTimer();
        doc.removeEventListener('touchstart', onTouchStart);
        doc.removeEventListener('touchmove', onTouchMove);
        doc.removeEventListener('touchend', finishTouch);
        doc.removeEventListener('touchcancel', finishTouch);
        if (indicator.parentNode) indicator.parentNode.removeChild(indicator);
        instance = null;
      },
    };

    return instance;
  }

  global.DapurPullToRefresh = {
    init: init,
    _internal: {
      DEFAULTS: DEFAULTS,
      computePullDistance: computePullDistance,
      nextPullPhase: nextPullPhase,
    },
  };
})(window);
