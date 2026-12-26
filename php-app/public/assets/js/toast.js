(function (global) {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var MAX_TOASTS = 5;
  var DEFAULT_DURATIONS = {
    success: 3500,
    info: 3500,
    warning: 4500,
    error: 0,
  };
  var LEAVE_MS = 180;

  var ICON_PATHS = {
    success: [
      { tag: 'circle', attrs: { cx: '12', cy: '12', r: '9' } },
      { tag: 'path', attrs: { d: 'm9 12 2 2 4-4' } },
    ],
    error: [
      { tag: 'circle', attrs: { cx: '12', cy: '12', r: '9' } },
      { tag: 'path', attrs: { d: 'M12 8v4' } },
      { tag: 'path', attrs: { d: 'M12 16h.01' } },
    ],
    warning: [
      { tag: 'path', attrs: { d: 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z' } },
      { tag: 'path', attrs: { d: 'M12 9v4' } },
      { tag: 'path', attrs: { d: 'M12 17h.01' } },
    ],
    info: [
      { tag: 'circle', attrs: { cx: '12', cy: '12', r: '9' } },
      { tag: 'path', attrs: { d: 'M12 16v-4' } },
      { tag: 'path', attrs: { d: 'M12 8h.01' } },
    ],
  };

  var containerEl = null;
  var items = [];
  var seq = 0;

  function normalizeType(type) {
    var t = String(type || 'info').toLowerCase();
    if (t === 'success' || t === 'error' || t === 'warning' || t === 'info') return t;
    return 'info';
  }

  function resolveDuration(type, customDuration) {
    if (typeof customDuration === 'number' && isFinite(customDuration) && customDuration >= 0) {
      return customDuration;
    }
    return DEFAULT_DURATIONS[type];
  }

  function isReducedMotion() {
    return Boolean(
      typeof global.matchMedia === 'function' &&
      global.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
  }

  function updateContainerOffset() {
    if (!containerEl || !global.document) return;
    var header = global.document.querySelector('header.topbar, header.g, header');
    var topPx = 16;
    if (header && typeof header.getBoundingClientRect === 'function') {
      var rect = header.getBoundingClientRect();
      if (rect.bottom > 0) {
        topPx = Math.max(12, Math.round(rect.bottom + 10));
      }
    }
    containerEl.style.setProperty('--dp-toast-top', topPx + 'px');
  }

  function ensureContainer() {
    var doc = global.document;
    if (!doc || !doc.body) return null;
    if (containerEl && containerEl.parentNode) {
      updateContainerOffset();
      return containerEl;
    }
    var existing = doc.getElementById('dp-toast-container');
    if (existing) {
      containerEl = existing;
      updateContainerOffset();
      return containerEl;
    }
    containerEl = doc.createElement('div');
    containerEl.id = 'dp-toast-container';
    containerEl.className = 'dp-toast-container';
    containerEl.setAttribute('aria-live', 'polite');
    containerEl.setAttribute('aria-relevant', 'additions text');
    doc.body.appendChild(containerEl);
    updateContainerOffset();
    if (typeof global.addEventListener === 'function') {
      global.addEventListener('resize', updateContainerOffset, { passive: true });
    }
    return containerEl;
  }

  function createSvg(className, specs) {
    var doc = global.document;
    var svg = doc.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('class', className);
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    specs.forEach(function (spec) {
      var node = doc.createElementNS(SVG_NS, spec.tag);
      Object.keys(spec.attrs).forEach(function (k) {
        node.setAttribute(k, spec.attrs[k]);
      });
      svg.appendChild(node);
    });
    return svg;
  }

  function clearTimer(entry) {
    if (entry.timer) {
      global.clearTimeout(entry.timer);
      entry.timer = null;
    }
  }

  function scheduleDismiss(entry, durationMs) {
    clearTimer(entry);
    if (!durationMs || durationMs <= 0) return;
    entry.remainingMs = durationMs;
    entry.startedAt = Date.now();
    entry.timer = global.setTimeout(function () {
      dismissEntry(entry);
    }, durationMs);
  }

  function pauseEntry(entry) {
    if (!entry.timer) return;
    var elapsed = Date.now() - entry.startedAt;
    entry.remainingMs = Math.max(800, entry.remainingMs - elapsed);
    clearTimer(entry);
  }

  function resumeEntry(entry) {
    if (entry.leaving || !entry.durationMs || entry.durationMs <= 0) return;
    scheduleDismiss(entry, entry.remainingMs || entry.durationMs);
  }

  function removeEntryDom(entry) {
    if (entry.el && entry.el.parentNode) {
      entry.el.parentNode.removeChild(entry.el);
    }
    items = items.filter(function (it) { return it.id !== entry.id; });
  }

  function dismissEntry(entry) {
    if (!entry || entry.leaving) return;
    entry.leaving = true;
    clearTimer(entry);
    entry.el.classList.remove('is-open');
    entry.el.classList.add('is-leaving');
    if (isReducedMotion()) {
      removeEntryDom(entry);
      return;
    }
    global.setTimeout(function () {
      removeEntryDom(entry);
    }, LEAVE_MS);
  }

  function evictOverflow() {
    while (items.length >= MAX_TOASTS) {
      var candidate = items.find(function (it) { return !it.leaving && it.type !== 'error'; }) ||
        items.find(function (it) { return !it.leaving; });
      if (!candidate) break;
      removeEntryDom(candidate);
    }
  }

  function show(message, options) {
    var text = String(message || '').trim();
    if (!text) return null;

    var opts = typeof options === 'string' ? { type: options } : (options || {});
    var type = normalizeType(opts.type);
    var durationMs = resolveDuration(type, opts.duration);
    var host = ensureContainer();
    if (!host) return null;

    // Deduplicate identical active message of the same type to avoid noisy stacking.
    var dup = items.find(function (it) {
      return !it.leaving && it.type === type && it.message === text;
    });
    if (dup) {
      dup.durationMs = durationMs;
      scheduleDismiss(dup, durationMs);
      return dup.id;
    }

    evictOverflow();

    var doc = global.document;
    var id = 'dp-toast-' + (++seq);
    var toastEl = doc.createElement('div');
    toastEl.id = id;
    toastEl.className = 'dp-toast dp-toast-' + type;
    toastEl.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toastEl.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');

    var iconEl = createSvg('dp-toast-icon', ICON_PATHS[type]);
    var bodyEl = doc.createElement('div');
    bodyEl.className = 'dp-toast-body';
    bodyEl.textContent = text;

    var closeBtn = doc.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'dp-toast-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.appendChild(createSvg('', [{ tag: 'path', attrs: { d: 'M18 6 6 18M6 6l12 12' } }]));

    toastEl.appendChild(iconEl);
    toastEl.appendChild(bodyEl);
    toastEl.appendChild(closeBtn);
    host.appendChild(toastEl);

    var entry = {
      id: id,
      type: type,
      message: text,
      el: toastEl,
      durationMs: durationMs,
      remainingMs: durationMs,
      startedAt: 0,
      timer: null,
      leaving: false,
    };
    items.push(entry);

    closeBtn.addEventListener('click', function () {
      dismissEntry(entry);
    });
    toastEl.addEventListener('mouseenter', function () {
      pauseEntry(entry);
    });
    toastEl.addEventListener('mouseleave', function () {
      resumeEntry(entry);
    });
    toastEl.addEventListener('focusin', function () {
      pauseEntry(entry);
    });
    toastEl.addEventListener('focusout', function () {
      resumeEntry(entry);
    });

    if (typeof global.requestAnimationFrame === 'function' && !isReducedMotion()) {
      global.requestAnimationFrame(function () {
        if (!entry.leaving) toastEl.classList.add('is-open');
      });
    } else {
      toastEl.classList.add('is-open');
    }

    scheduleDismiss(entry, durationMs);
    return id;
  }

  function dismiss(id) {
    var entry = items.find(function (it) { return it.id === id; });
    if (entry) dismissEntry(entry);
  }

  function dismissByType(type) {
    var target = normalizeType(type);
    items.slice().forEach(function (it) {
      if (it.type === target) dismissEntry(it);
    });
  }

  function clear() {
    items.slice().forEach(function (it) {
      dismissEntry(it);
    });
  }

  global.DapurToast = {
    show: show,
    success: function (msg, opts) {
      return show(msg, Object.assign({}, typeof opts === 'object' ? opts : {}, { type: 'success' }));
    },
    error: function (msg, opts) {
      return show(msg, Object.assign({}, typeof opts === 'object' ? opts : {}, { type: 'error' }));
    },
    info: function (msg, opts) {
      return show(msg, Object.assign({}, typeof opts === 'object' ? opts : {}, { type: 'info' }));
    },
    warning: function (msg, opts) {
      return show(msg, Object.assign({}, typeof opts === 'object' ? opts : {}, { type: 'warning' }));
    },
    dismiss: dismiss,
    dismissByType: dismissByType,
    clear: clear,
    _internal: {
      MAX_TOASTS: MAX_TOASTS,
      DEFAULT_DURATIONS: DEFAULT_DURATIONS,
      normalizeType: normalizeType,
      resolveDuration: resolveDuration,
      getItems: function () { return items.slice(); },
    },
  };
})(window);
