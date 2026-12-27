(function () {
  'use strict';

  var ACTIVE_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap'];
  var ALL_STATUSES = ['Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai'];

  var NEXT_ACTION_LABELS = {
    Menunggu: 'Terima Pesanan',
    Diterima: 'Mulai Proses',
    Diproses: 'Tandai Siap',
    Siap: 'Selesaikan',
  };

  var TAB_TITLES = {
    queue: 'Antrean Dapur',
    history: 'Riwayat Pesanan',
    stock: 'Stok Menu',
    notifications: 'Notifikasi Dapur',
  };

  var VIEW_SCOPES = ['queue', 'history'];

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var ICONS = {
    clock: 'M12 6v6l4 2M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0',
    arrow: 'M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0M12 16l4-4-4-4M8 12h8',
    eye: 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0M9 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0',
    check: 'M20 6 9 17l-5-5',
    alert: 'M10 2L14 2M12 14L15 11M4 14a8 8 0 1 0 16 0a8 8 0 1 0 -16 0',
  };

  var state = {
    activeTab: 'queue',
    statusFilter: '',
    queueSearch: '',
    historySearch: '',
    summary: { total_active: 0, menunggu: 0, diterima: 0, diproses: 0, siap: 0 },
    queueOrders: [],
    historyOrders: [],
    notifications: [],
    hasLoadedQueue: false,
    hasLoadedHistory: false,
    hasLoadedNotifs: false,
    lastFetchedAt: {},
    reqSeq: { queue: 0, history: 0, notifications: 0 },
    inFlight: { queue: null, history: null, notifications: null },
    bgFetchCount: 0,
    inFlightOrders: new Set(),
    inFlightNotifs: new Set(),
    markingAll: false,
    isRefreshing: false,
    isLoggingOut: false,
    toastTimer: null,
    openDetailId: null,
    openDetailOrder: null,
    lastUpdatedText: '',
    redirecting: false,
    sidebarCollapsed: false,
    notifPopoverOpen: false,
    viewModes: {
      queue: 'card',
      history: 'card',
    },
  };

  // Elements
  var bodyEl = document.body;
  var sidebarEl = document.getElementById('sidebar');
  var navScrimEl = document.getElementById('nav-scrim');
  var openNavBtn = document.getElementById('open-nav-btn');
  var closeNavBtn = document.getElementById('close-nav-btn');
  var collapseNavBtn = document.getElementById('collapse-nav-btn');
  var collapseNavLabelEl = document.getElementById('collapse-nav-label');
  var pageTitleEl = document.getElementById('page-title');
  var lastUpdatedEl = document.getElementById('last-updated');
  var bellBtn = document.getElementById('bell-btn');
  var notifPopoverEl = document.getElementById('notif-popover');
  var npListEl = document.getElementById('np-list');
  var npMarkAllBtn = document.getElementById('np-mark-all-btn');
  var npViewAllBtn = document.getElementById('np-view-all-btn');
  var themeBtn = document.getElementById('theme-btn');
  var logoutBtn = document.getElementById('logout-btn');
  var logoutLabelEl = document.getElementById('logout-label');

  var navQueueBadge = document.getElementById('nav-queue-badge');
  var navNotifBadge = document.getElementById('nav-notif-badge');
  var headerNotifBadge = document.getElementById('header-notif-badge');

  var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-tab]'));
  var viewToggleBtns = Array.prototype.slice.call(document.querySelectorAll('[data-view-scope]'));
  var panelQueue = document.getElementById('panel-queue');
  var panelHistory = document.getElementById('panel-history');
  var panelStock = document.getElementById('panel-stock');
  var panelNotifs = document.getElementById('panel-notifications');

  var statTotalEl = document.getElementById('stat-total');
  var statMenungguEl = document.getElementById('stat-menunggu');
  var statDiterimaEl = document.getElementById('stat-diterima');
  var statDiprosesEl = document.getElementById('stat-diproses');
  var statSiapEl = document.getElementById('stat-siap');
  var statButtons = Array.prototype.slice.call(document.querySelectorAll('[data-status-filter]'));
  var chipButtons = Array.prototype.slice.call(document.querySelectorAll('[data-chip-filter]'));

  var queueSearchInput = document.getElementById('queue-search');
  var queueLoadingEl = document.getElementById('queue-loading');
  var queueEmptyEl = document.getElementById('queue-empty');
  var queueEmptyTitleEl = document.getElementById('queue-empty-title');
  var queueEmptyDescEl = document.getElementById('queue-empty-desc');
  var queueGroupsEl = document.getElementById('queue-groups');

  var historySearchInput = document.getElementById('history-search');
  var historyLoadingEl = document.getElementById('history-loading');
  var historyEmptyEl = document.getElementById('history-empty');
  var historyGridEl = document.getElementById('history-grid');

  var markAllReadBtn = document.getElementById('mark-all-read-btn');
  var notifLoadingEl = document.getElementById('notif-loading');
  var notifEmptyEl = document.getElementById('notif-empty');
  var notifListEl = document.getElementById('notif-list');

  var detailScrimEl = document.getElementById('detail-scrim');
  var detailDrawerEl = document.getElementById('detail-drawer');
  var detailTitleEl = document.getElementById('detail-title');
  var detailSubtitleEl = document.getElementById('detail-subtitle');
  var detailCloseBtn = document.getElementById('detail-close-btn');
  var detailLoadingEl = document.getElementById('detail-loading');
  var detailContentEl = document.getElementById('detail-content');
  var detailFooterEl = document.getElementById('detail-footer');
  var detailNoteInput = document.getElementById('detail-note-input');
  var detailAdvanceBtn = document.getElementById('detail-advance-btn');
  var detailCancelToggleBtn = document.getElementById('detail-cancel-toggle-btn');
  var detailCancelBox = document.getElementById('detail-cancel-box');
  var detailCancelReasonInput = document.getElementById('detail-cancel-reason');
  var detailCancelErrorEl = document.getElementById('detail-cancel-error');
  var detailCancelBackBtn = document.getElementById('detail-cancel-back-btn');
  var detailCancelConfirmBtn = document.getElementById('detail-cancel-confirm-btn');

  // Helper DOM builders (tanpa innerHTML)
  function createEl(tag, className, text) {
    var el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined && text !== null) el.textContent = String(text);
    return el;
  }

  function createIcon(pathData, extraClass) {
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', extraClass ? 'icon ' + extraClass : 'icon');
    var path = document.createElementNS(SVG_NS, 'path');
    path.setAttribute('d', pathData);
    svg.appendChild(path);
    return svg;
  }

  function clearNode(node) {
    while (node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  var TAB_FRESH_MS = 5000;
  var reconcileInitialized = new WeakSet();

  function isCacheFresh(key, ttlMs) {
    var ts = Number(state.lastFetchedAt[key] || 0);
    if (!ts) return false;
    return (Date.now() - ts) < (ttlMs || TAB_FRESH_MS);
  }

  function setTopbarIndicator(delta) {
    state.bgFetchCount = Math.max(0, state.bgFetchCount + delta);
  }

  function attachEnterCleanup(node, enterClass) {
    if (!node || !enterClass || !node.classList) return;
    node.classList.add(enterClass);
    var cleanup = function () {
      node.classList.remove(enterClass);
    };
    if (typeof node.addEventListener === 'function') {
      node.addEventListener('animationend', cleanup, { once: true });
    }
  }

  function reconcileKeyedList(container, items, opts) {
    if (!container) return;
    var list = Array.isArray(items) ? items : [];
    var keyFn = opts.keyFn;
    var sigFn = opts.sigFn;
    var buildFn = opts.buildFn;
    var updateFn = opts.updateFn || null;
    var enterClass = opts.skipEnter ? '' : (opts.enterClass || 'is-entering');
    var isInitial = !reconcileInitialized.has(container);

    var existingByKey = new Map();
    var child = container.firstChild;
    while (child) {
      var nextSibling = child.nextSibling;
      if (child.nodeType === 1 && child.getAttribute('data-key') !== null) {
        var existingKey = child.getAttribute('data-key');
        if (existingByKey.has(existingKey)) {
          container.removeChild(child);
        } else {
          existingByKey.set(existingKey, child);
        }
      } else {
        container.removeChild(child);
      }
      child = nextSibling;
    }

    var desiredNodes = [];
    var seenKeys = new Set();
    for (var i = 0; i < list.length; i++) {
      var item = list[i];
      var key = String(keyFn(item, i));
      var sig = String(sigFn(item, i));
      seenKeys.add(key);

      var node = existingByKey.get(key);
      if (node) {
        if (node.getAttribute('data-sig') !== sig) {
          if (updateFn && updateFn(node, item, i) === true) {
            node.setAttribute('data-sig', sig);
          } else {
            var replaced = buildFn(item, i);
            replaced.setAttribute('data-key', key);
            replaced.setAttribute('data-sig', sig);
            if (node.parentNode === container) {
              container.replaceChild(replaced, node);
            }
            node = replaced;
          }
        }
      } else {
        node = buildFn(item, i);
        node.setAttribute('data-key', key);
        node.setAttribute('data-sig', sig);
        if (!isInitial && enterClass) {
          attachEnterCleanup(node, enterClass);
        }
      }
      desiredNodes.push(node);
    }

    existingByKey.forEach(function (oldNode, oldKey) {
      if (!seenKeys.has(oldKey) && oldNode.parentNode === container) {
        container.removeChild(oldNode);
      }
    });

    var cursor = container.firstChild;
    for (var j = 0; j < desiredNodes.length; j++) {
      var target = desiredNodes[j];
      if (target === cursor) {
        cursor = cursor.nextSibling;
      } else {
        container.insertBefore(target, cursor);
      }
    }

    if (list.length > 0) {
      reconcileInitialized.add(container);
    }
  }

  function formatClock(isoString) {
    if (window.RestoApi && typeof window.RestoApi.formatTime === 'function') {
      return window.RestoApi.formatTime(isoString) || '-';
    }
    return '-';
  }

  function formatDateTime(isoString) {
    if (!isoString) return '-';
    var d = new Date(isoString);
    if (Number.isNaN(d.getTime())) return '-';
    return d.toLocaleString('id-ID', {
      day: '2-digit',
      month: 'short',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function nowClock() {
    return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  }

  function tableDisplay(order) {
    var code = String(order.table_code || '').trim();
    var label = String(order.table_label || '').trim();
    if (code && label && label.toLowerCase() !== ('meja ' + code).toLowerCase()) {
      return 'Meja ' + code + ' (' + label + ')';
    }
    if (code) return 'Meja ' + code;
    if (label) return label;
    return 'Meja -';
  }

  function statusSlug(status) {
    return String(status || '').toLowerCase();
  }

  function redirectToLogin() {
    if (state.redirecting) return;
    state.redirecting = true;
    window.location.replace('/login');
  }

  function showError(message) {
    var text = String(message || 'Terjadi kesalahan. Silakan coba lagi.');
    if (window.DapurToast) window.DapurToast.error(text);
  }

  function hideError() {
    if (window.DapurToast) window.DapurToast.dismissByType('error');
  }

  function showToast(message, type) {
    var text = String(message || '');
    if (!text) return;
    if (window.DapurToast) window.DapurToast.show(text, { type: type || 'success' });
  }

  function handleApiFailure(res, fallbackMsg) {
    if (res && res.status === 401) {
      redirectToLogin();
      return true;
    }
    var msg = (res && res.error) ? res.error : fallbackMsg;
    showError(msg);
    return false;
  }

  function updateSyncTimestamp() {
    state.lastUpdatedText = 'Diperbarui ' + nowClock();
    if (lastUpdatedEl) {
      lastUpdatedEl.textContent = state.lastUpdatedText;
    }
  }

  // Theme
  function initTheme() {
    var saved = 'dark';
    try {
      saved = window.localStorage.getItem('dapur_theme') === 'light' ? 'light' : 'dark';
    } catch (_e) {
      saved = 'dark';
    }
    applyTheme(saved);
  }

  function applyTheme(theme) {
    var mode = theme === 'dark' ? 'dark' : 'light';
    bodyEl.setAttribute('data-theme', mode);
    if (themeBtn) {
      themeBtn.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
      themeBtn.setAttribute('aria-label', mode === 'dark' ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
      themeBtn.setAttribute('title', mode === 'dark' ? 'Tema gelap · Ganti ke tema terang' : 'Tema terang · Ganti ke tema gelap');
    }
    try {
      window.localStorage.setItem('dapur_theme', mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // Sidebar collapse (desktop)
  function initSidebarCollapse() {
    var saved = false;
    try {
      saved = window.localStorage.getItem('dapur_sidebar_collapsed') === '1';
    } catch (_e) {
      saved = false;
    }
    tabButtons.forEach(function (btn) {
      var labelEl = btn.querySelector('.nav-label');
      if (labelEl && !btn.getAttribute('data-tip')) {
        btn.setAttribute('data-tip', (labelEl.textContent || '').trim());
      }
    });
    if (logoutBtn && !logoutBtn.getAttribute('data-tip')) {
      logoutBtn.setAttribute('data-tip', 'Keluar');
    }
    applySidebarCollapse(saved);
  }

  function applySidebarCollapse(collapsed) {
    state.sidebarCollapsed = Boolean(collapsed);
    bodyEl.classList.toggle('sidebar-collapsed', state.sidebarCollapsed);
    if (collapseNavBtn) {
      var tip = state.sidebarCollapsed ? 'Perluas menu' : 'Perkecil menu';
      collapseNavBtn.setAttribute('aria-expanded', state.sidebarCollapsed ? 'false' : 'true');
      collapseNavBtn.setAttribute('aria-label', tip);
      collapseNavBtn.setAttribute('data-tip', tip);
      if (collapseNavLabelEl) collapseNavLabelEl.textContent = tip;
    }
    try {
      window.localStorage.setItem('dapur_sidebar_collapsed', state.sidebarCollapsed ? '1' : '0');
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // Sidebar mobile drawer
  function openNavDrawer() {
    if (sidebarEl) sidebarEl.classList.add('is-open');
    if (navScrimEl) navScrimEl.hidden = false;
    if (openNavBtn) openNavBtn.setAttribute('aria-expanded', 'true');
  }

  function closeNavDrawer() {
    if (sidebarEl) sidebarEl.classList.remove('is-open');
    if (navScrimEl) navScrimEl.hidden = true;
    if (openNavBtn) openNavBtn.setAttribute('aria-expanded', 'false');
  }

  function closeNotifPopover() {
    if (!notifPopoverEl) return;
    state.notifPopoverOpen = false;
    notifPopoverEl.hidden = true;
    if (bellBtn) bellBtn.setAttribute('aria-expanded', 'false');
  }

  // View Mode (Kartu / Daftar — terpisah dari Kasir & Admin)
  function normalizeViewMode(raw) {
    return raw === 'list' ? 'list' : 'card';
  }

  function applyQueueViewMode() {
    if (!queueGroupsEl) return;
    var isList = state.viewModes.queue === 'list';
    var grids = queueGroupsEl.querySelectorAll('.orders-grid');
    for (var i = 0; i < grids.length; i++) {
      grids[i].classList.toggle('is-list', isList);
    }
  }

  function applyViewModeButtons() {
    viewToggleBtns.forEach(function (btn) {
      var scope = btn.getAttribute('data-view-scope');
      var mode = btn.getAttribute('data-view-mode');
      var active = state.viewModes[scope] === mode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  function applyAllViewModes() {
    applyQueueViewMode();
    if (historyGridEl) {
      historyGridEl.classList.toggle('is-list', state.viewModes.history === 'list');
    }
    applyViewModeButtons();
  }

  function initViewModes() {
    VIEW_SCOPES.forEach(function (scope) {
      try {
        var saved = window.localStorage.getItem('dapur_view_' + scope);
        if (saved === 'card' || saved === 'list') {
          state.viewModes[scope] = normalizeViewMode(saved);
        }
      } catch (_e) {
        // Abaikan jika penyimpanan browser diblokir.
      }
    });
    applyAllViewModes();
  }

  function setViewMode(scope, mode) {
    if (VIEW_SCOPES.indexOf(scope) === -1 || (mode !== 'card' && mode !== 'list')) return;
    if (state.viewModes[scope] === mode) return;
    state.viewModes[scope] = mode;
    try {
      window.localStorage.setItem('dapur_view_' + scope, mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
    applyAllViewModes();
  }

  function toggleNotifPopover() {
    if (!notifPopoverEl) {
      switchTab('notifications');
      return;
    }
    state.notifPopoverOpen = !state.notifPopoverOpen;
    notifPopoverEl.hidden = !state.notifPopoverOpen;
    if (bellBtn) bellBtn.setAttribute('aria-expanded', state.notifPopoverOpen ? 'true' : 'false');
    if (state.notifPopoverOpen) {
      renderNotifPopover();
      fetchNotifications(true, false);
    }
  }

  function readTabFromHash() {
    var raw = String(window.location.hash || '').replace(/^#/, '');
    return TAB_TITLES[raw] ? raw : 'queue';
  }

  function syncTabHash(tab) {
    var nextHash = '#' + tab;
    if (window.location.hash === nextHash) return;
    try {
      window.history.replaceState(null, '', window.location.pathname + window.location.search + nextHash);
    } catch (_e) {
      // Abaikan jika browser membatasi history API.
    }
  }

  // Tabs
  function switchTab(tab, opts) {
    if (!TAB_TITLES[tab]) return;
    var options = opts || {};
    state.activeTab = tab;
    closeNavDrawer();
    closeNotifPopover();

    tabButtons.forEach(function (btn) {
      var active = btn.getAttribute('data-tab') === tab;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    panelQueue.hidden = tab !== 'queue';
    panelHistory.hidden = tab !== 'history';
    if (panelStock) panelStock.hidden = tab !== 'stock';
    panelNotifs.hidden = tab !== 'notifications';
    if (pageTitleEl) pageTitleEl.textContent = TAB_TITLES[tab];
    if (!options.skipHash) syncTabHash(tab);

    if (!options.skipFetch) {
      if (tab === 'queue') {
        fetchQueue(true, false);
      } else if (tab === 'history') {
        fetchHistory(true, false);
      } else if (tab === 'stock' && window.MenuStockPanel) {
        window.MenuStockPanel.load(false);
      } else if (tab === 'notifications') {
        fetchNotifications(true, false);
      }
    }
  }

  // Filters
  function setStatusFilter(status) {
    state.statusFilter = status;
    statButtons.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-status-filter') === status);
    });
    chipButtons.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-chip-filter') === status);
    });
    renderQueue();
  }

  // API Fetching
  function fetchQueue(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.queue) return state.inFlight.queue;
    if (!force && state.hasLoadedQueue && isCacheFresh('queue', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.queue += 1);
    var showFullLoading = !state.hasLoadedQueue;
    if (showFullLoading && !silent) {
      queueLoadingEl.hidden = false;
      queueEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'queue') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/kitchen/queue');
        if (seq !== state.reqSeq.queue) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat antrean pesanan.')) {
            queueLoadingEl.hidden = true;
          }
          return;
        }

        var payload = res.data || {};
        state.summary = payload.summary || { total_active: 0, menunggu: 0, diterima: 0, diproses: 0, siap: 0 };
        state.queueOrders = Array.isArray(payload.orders) ? payload.orders : [];
        state.hasLoadedQueue = true;
        state.lastFetchedAt.queue = Date.now();
        queueLoadingEl.hidden = true;
        hideError();
        renderSummary();
        renderQueue();
        updateSyncTimestamp();
      } catch (_err) {
        if (seq !== state.reqSeq.queue) return;
        queueLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedQueue) {
          showError('Tidak dapat terhubung ke server. Periksa koneksi jaringan lalu coba lagi.');
        }
      } finally {
        if (state.inFlight.queue === p) state.inFlight.queue = null;
        if (!showFullLoading && silent && state.activeTab === 'queue') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.queue = p;
    return p;
  }

  function fetchHistory(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.history) return state.inFlight.history;
    if (!force && state.hasLoadedHistory && isCacheFresh('history', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.history += 1);
    var showFullLoading = !state.hasLoadedHistory;
    if (showFullLoading && !silent) {
      historyLoadingEl.hidden = false;
      historyEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'history') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/kitchen/history?limit=50');
        if (seq !== state.reqSeq.history) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat riwayat pesanan.')) {
            historyLoadingEl.hidden = true;
          }
          return;
        }

        state.historyOrders = Array.isArray(res.data) ? res.data : [];
        state.hasLoadedHistory = true;
        state.lastFetchedAt.history = Date.now();
        historyLoadingEl.hidden = true;
        hideError();
        renderHistory();
        updateSyncTimestamp();
      } catch (_err) {
        if (seq !== state.reqSeq.history) return;
        historyLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedHistory) {
          showError('Tidak dapat memuat riwayat pesanan karena gangguan jaringan.');
        }
      } finally {
        if (state.inFlight.history === p) state.inFlight.history = null;
        if (!showFullLoading && silent && state.activeTab === 'history') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.history = p;
    return p;
  }

  function fetchNotifications(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.notifications) return state.inFlight.notifications;
    if (!force && state.hasLoadedNotifs && isCacheFresh('notifications', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.notifications += 1);
    var showFullLoading = !state.hasLoadedNotifs;
    if (showFullLoading && !silent) {
      notifLoadingEl.hidden = false;
      notifEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'notifications') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/kitchen/notifications?limit=50');
        if (seq !== state.reqSeq.notifications) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat notifikasi dapur.')) {
            notifLoadingEl.hidden = true;
          }
          return;
        }

        state.notifications = Array.isArray(res.data) ? res.data : [];
        state.hasLoadedNotifs = true;
        state.lastFetchedAt.notifications = Date.now();
        notifLoadingEl.hidden = true;
        renderNotifications();
        renderNotifPopover();
        renderNotifBadges();
        if (state.activeTab === 'notifications') {
          updateSyncTimestamp();
        }
      } catch (_err) {
        if (seq !== state.reqSeq.notifications) return;
        notifLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedNotifs) {
          showError('Tidak dapat memuat notifikasi karena gangguan jaringan.');
        }
      } finally {
        if (state.inFlight.notifications === p) state.inFlight.notifications = null;
        if (!showFullLoading && silent && state.activeTab === 'notifications') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.notifications = p;
    return p;
  }

  async function refreshActiveData(silent, force) {
    if (state.isRefreshing || state.redirecting) return true;
    state.isRefreshing = true;
    var doForce = force !== false;
    var activeKey = state.activeTab || 'queue';
    var beforeTs = Number(state.lastFetchedAt[activeKey] || 0);

    try {
      var tasks = [fetchNotifications(silent, doForce)];
      if (state.activeTab === 'queue') {
        tasks.push(fetchQueue(silent, doForce));
      } else if (state.activeTab === 'history') {
        tasks.push(fetchHistory(silent, doForce));
        // Perbarui badge antrean aktif secara diam-diam.
        tasks.push(fetchQueue(true, doForce));
      } else if (state.activeTab === 'stock' && window.MenuStockPanel) {
        tasks.push(window.MenuStockPanel.load(silent));
        tasks.push(fetchQueue(true, doForce));
      } else {
        tasks.push(fetchQueue(true, doForce));
      }
      await Promise.all(tasks);
      if (state.activeTab === 'stock') return true;
      var afterTs = Number(state.lastFetchedAt[activeKey] || 0);
      return afterTs > beforeTs;
    } catch (_err) {
      return false;
    } finally {
      state.isRefreshing = false;
    }
  }

  // Rendering helpers
  function renderSummary() {
    var s = state.summary;
    var total = Number(s.total_active || 0);
    if (statTotalEl) statTotalEl.textContent = String(total);
    if (statMenungguEl) statMenungguEl.textContent = String(Number(s.menunggu || 0));
    if (statDiterimaEl) statDiterimaEl.textContent = String(Number(s.diterima || 0));
    if (statDiprosesEl) statDiprosesEl.textContent = String(Number(s.diproses || 0));
    if (statSiapEl) statSiapEl.textContent = String(Number(s.siap || 0));
    if (navQueueBadge) navQueueBadge.textContent = String(total);
  }

  function renderNotifBadges() {
    var unreadCount = state.notifications.reduce(function (acc, n) {
      return acc + (n && !n.is_read ? 1 : 0);
    }, 0);
    var headerText = unreadCount > 9 ? '9+' : String(unreadCount);

    if (navNotifBadge) {
      navNotifBadge.textContent = String(unreadCount);
      navNotifBadge.hidden = unreadCount === 0;
    }
    if (headerNotifBadge) {
      headerNotifBadge.textContent = headerText;
      headerNotifBadge.hidden = unreadCount === 0;
    }
    if (bellBtn) {
      bellBtn.setAttribute('aria-label', unreadCount > 0 ? 'Buka notifikasi (' + headerText + ' belum dibaca)' : 'Buka notifikasi');
    }

    if (markAllReadBtn) {
      markAllReadBtn.disabled = unreadCount === 0 || state.markingAll;
    }
    if (npMarkAllBtn) {
      npMarkAllBtn.disabled = unreadCount === 0 || state.markingAll;
    }
  }

  function renderNotifPopover() {
    if (!npListEl) return;
    var items = state.notifications.slice(0, 8);
    if (items.length === 0) {
      if (!npListEl.querySelector('.np-empty')) {
        clearNode(npListEl);
        npListEl.appendChild(createEl('div', 'np-empty', 'Belum ada notifikasi.'));
      }
      return;
    }
    reconcileKeyedList(npListEl, items, {
      skipEnter: true,
      keyFn: function (notif) { return String(Number(notif.id || 0)); },
      sigFn: function (notif) {
        var id = Number(notif.id || 0);
        return JSON.stringify([
          id,
          Boolean(notif.is_read),
          state.inFlightNotifs.has(id),
          notif.category || '',
          notif.created_at || '',
          notif.message || '',
        ]);
      },
      buildFn: function (notif) {
        var id = Number(notif.id || 0);
        var isRead = Boolean(notif.is_read);
        var isBusy = state.inFlightNotifs.has(id);
        var row = createEl('div', isRead ? 'np-item' : 'np-item is-unread');
        row.appendChild(createEl('div', 'np-item-meta', (notif.category || 'Info') + ' · ' + formatDateTime(notif.created_at)));
        row.appendChild(createEl('div', 'np-item-msg', notif.message || ''));

        var checkBtn = createEl('button', 'np-item-btn');
        checkBtn.type = 'button';
        checkBtn.disabled = isRead || isBusy;
        checkBtn.setAttribute('aria-label', isRead ? 'Sudah dibaca' : 'Tandai dibaca');
        checkBtn.setAttribute('title', isRead ? 'Sudah dibaca' : 'Tandai dibaca');
        checkBtn.appendChild(createIcon(ICONS.check, 'icon-sm'));
        checkBtn.addEventListener('click', function () {
          markNotificationRead(id);
        });
        row.appendChild(checkBtn);
        return row;
      },
    });
  }

  function matchesSearch(order, rawQuery) {
    var q = String(rawQuery || '').trim().toLowerCase();
    if (!q) return true;

    var parts = [
      order.order_no,
      order.customer_name,
      order.table_code,
      order.table_label,
      order.status,
    ];
    if (Array.isArray(order.items)) {
      order.items.forEach(function (item) {
        parts.push(item.menu_name_snapshot);
        parts.push(item.spice_name_snapshot);
        parts.push(item.note);
        if (Array.isArray(item.addons)) {
          item.addons.forEach(function (a) {
            parts.push(a.addon_name_snapshot);
          });
        }
      });
    }

    return parts.join(' ').toLowerCase().indexOf(q) !== -1;
  }

  function buildItemElement(item) {
    var li = createEl('li', 'item-row');
    var main = createEl('div', 'item-main');
    main.appendChild(createEl('span', 'item-qty', String(item.qty || 0) + '×'));
    main.appendChild(createEl('span', 'item-name', item.menu_name_snapshot || 'Menu'));
    li.appendChild(main);

    var spice = item.spice_name_snapshot ? String(item.spice_name_snapshot).trim() : '';
    var addons = Array.isArray(item.addons) ? item.addons : [];
    if (spice || addons.length > 0) {
      var details = createEl('div', 'item-details');
      if (spice) {
        details.appendChild(createEl('span', 'item-tag item-tag-spice', spice));
      }
      addons.forEach(function (addon) {
        var name = addon && addon.addon_name_snapshot ? String(addon.addon_name_snapshot).trim() : '';
        if (name) {
          details.appendChild(createEl('span', 'item-tag item-tag-addon', '+ ' + name));
        }
      });
      li.appendChild(details);
    }

    var note = item.note ? String(item.note).trim() : '';
    if (note) {
      li.appendChild(createEl('p', 'item-note', 'Catatan: ' + note));
    }

    return li;
  }

  function buildOrderCard(order, options) {
    var opts = options || {};
    var orderId = Number(order.id || 0);
    var status = String(order.status || 'Menunggu');
    var slug = statusSlug(status);
    var nextStatus = order.next_status || null;
    var isProcessing = state.inFlightOrders.has(orderId);
    var hasAdvance = Boolean(opts.showAdvance && nextStatus);

    var card = createEl('article', 'order-card status-' + slug);

    // Top row: status pill + time pill
    var topRow = createEl('div', 'order-top-row');
    topRow.appendChild(createEl('span', 'status-pill pill-' + slug, status));
    topRow.appendChild(createEl('span', 'order-time-pill', formatClock(order.created_at)));
    card.appendChild(topRow);

    // Order ID & table
    var idWrap = createEl('div', 'order-id-wrap');
    idWrap.appendChild(createEl('strong', 'order-no', order.order_no || ('#' + orderId)));
    idWrap.appendChild(createEl('span', 'order-table-text', tableDisplay(order)));
    if (order.customer_name) {
      idWrap.appendChild(createEl('span', 'order-customer-text', 'Customer: ' + String(order.customer_name)));
    }
    card.appendChild(idWrap);

    if (opts.isOldestWaiting) {
      card.appendChild(createEl('span', 'oldest-badge', 'Paling lama menunggu'));
    }

    // Items panel
    var list = createEl('ul', 'items-list order-items-panel');
    var items = Array.isArray(order.items) ? order.items : [];
    if (items.length === 0) {
      list.appendChild(createEl('li', 'order-panel-empty', 'Detail item belum tersedia.'));
    } else {
      items.forEach(function (item) {
        list.appendChild(buildItemElement(item));
      });
    }
    card.appendChild(list);

    if (status === 'Dibatalkan' && order.cancelled_reason) {
      card.appendChild(createEl('p', 'cancel-reason-note', 'Alasan batal: ' + order.cancelled_reason));
    }

    card.appendChild(createEl('hr', 'card-divider'));

    // Actions
    var actions = createEl('div', hasAdvance ? 'order-actions has-advance' : 'order-actions');

    var detailBtn = createEl('button', hasAdvance ? 'btn btn-outline-subtle btn-detail' : 'btn btn-outline-cyan btn-block btn-detail');
    detailBtn.type = 'button';
    detailBtn.appendChild(createEl('span', '', 'Detail'));
    detailBtn.setAttribute('aria-label', 'Lihat rincian pesanan ' + (order.order_no || orderId));
    detailBtn.addEventListener('click', function () {
      openOrderDetail(orderId);
    });
    actions.appendChild(detailBtn);

    if (hasAdvance) {
      var advBtn = createEl('button', 'btn btn-primary btn-advance');
      advBtn.type = 'button';
      advBtn.disabled = isProcessing;
      advBtn.setAttribute('aria-busy', isProcessing ? 'true' : 'false');
      if (isProcessing) {
        advBtn.appendChild(createEl('span', 'spinner spinner-navy'));
        advBtn.appendChild(createEl('span', '', 'Memproses...'));
      } else {
        advBtn.appendChild(createEl('span', '', NEXT_ACTION_LABELS[status] || ('Jadikan ' + nextStatus)));
      }
      advBtn.addEventListener('click', function () {
        advanceOrder(orderId, nextStatus, '', advBtn);
      });
      actions.appendChild(advBtn);
    }

    card.appendChild(actions);
    return card;
  }

  function orderCardSignature(order, opts) {
    var orderId = Number(order.id || 0);
    return JSON.stringify([
      orderId,
      state.inFlightOrders.has(orderId),
      Boolean(opts && opts.showAdvance),
      Boolean(opts && opts.isOldestWaiting),
      order.status || 'Menunggu',
      order.next_status || '',
      order.order_no || '',
      order.customer_name || '',
      order.table_code || '',
      order.table_label || '',
      order.created_at || '',
      order.cancelled_reason || '',
      order.items || [],
    ]);
  }

  function renderQueue() {
    if (!state.hasLoadedQueue) return;

    var filtered = state.queueOrders.filter(function (order) {
      if (state.statusFilter && order.status !== state.statusFilter) return false;
      return matchesSearch(order, state.queueSearch);
    });

    if (filtered.length === 0) {
      queueEmptyEl.hidden = false;
      if (state.queueOrders.length === 0) {
        queueEmptyTitleEl.textContent = 'Belum ada pesanan aktif';
        queueEmptyDescEl.textContent = 'Pesanan baru dari pelanggan akan muncul otomatis di sini.';
      } else {
        queueEmptyTitleEl.textContent = 'Tidak ada pesanan yang cocok';
        queueEmptyDescEl.textContent = 'Coba ubah filter status atau kata kunci pencarian.';
      }
      reconcileKeyedList(queueGroupsEl, [], {
        skipEnter: true,
        keyFn: function (g) { return g.status; },
        sigFn: function (g) { return g.status; },
        buildFn: function () { return createEl('section', 'group-section'); },
      });
      return;
    }

    queueEmptyEl.hidden = true;

    // Cari ID pesanan paling lama yang masih berstatus Menunggu
    var oldestWaitingId = null;
    for (var i = 0; i < state.queueOrders.length; i++) {
      if (state.queueOrders[i].status === 'Menunggu') {
        oldestWaitingId = Number(state.queueOrders[i].id || 0);
        break;
      }
    }

    var statusesToRender = state.statusFilter ? [state.statusFilter] : ACTIVE_STATUSES;
    var groups = [];
    statusesToRender.forEach(function (status) {
      var groupOrders = filtered.filter(function (o) {
        return o.status === status;
      });
      if (groupOrders.length > 0) {
        groups.push({ status: status, orders: groupOrders });
      }
    });

    reconcileKeyedList(queueGroupsEl, groups, {
      skipEnter: true,
      keyFn: function (g) { return g.status; },
      sigFn: function (g) { return g.status + '|' + g.orders.length; },
      buildFn: function (g) {
        var section = createEl('section', 'group-section');
        var header = createEl('div', 'group-header');
        header.appendChild(createEl('h2', 'group-title', g.status));
        header.appendChild(createEl('span', 'group-count', String(g.orders.length)));
        section.appendChild(header);
        section.appendChild(createEl('div', 'orders-grid order-grid'));
        return section;
      },
      updateFn: function (section, g) {
        var countEl = section.querySelector('.group-count');
        if (!countEl) return false;
        countEl.textContent = String(g.orders.length);
        return true;
      },
    });

    groups.forEach(function (g) {
      var section = null;
      var node = queueGroupsEl.firstChild;
      while (node) {
        if (node.nodeType === 1 && node.getAttribute('data-key') === g.status) {
          section = node;
          break;
        }
        node = node.nextSibling;
      }
      if (!section) return;
      var grid = section.querySelector('.orders-grid');
      if (!grid) return;
      grid.classList.toggle('is-list', state.viewModes.queue === 'list');
      reconcileKeyedList(grid, g.orders, {
        enterClass: 'is-entering',
        keyFn: function (order) { return String(Number(order.id || 0)); },
        sigFn: function (order) {
          var isOldest = g.status === 'Menunggu' && Number(order.id || 0) === oldestWaitingId;
          return orderCardSignature(order, { showAdvance: true, isOldestWaiting: isOldest });
        },
        buildFn: function (order) {
          var isOldest = g.status === 'Menunggu' && Number(order.id || 0) === oldestWaitingId;
          return buildOrderCard(order, { showAdvance: true, isOldestWaiting: isOldest });
        },
      });
    });
  }

  function renderHistory() {
    if (!state.hasLoadedHistory) return;

    var filtered = state.historyOrders.filter(function (order) {
      return matchesSearch(order, state.historySearch);
    });

    historyEmptyEl.hidden = filtered.length !== 0;

    reconcileKeyedList(historyGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (order) { return String(Number(order.id || 0)); },
      sigFn: function (order) {
        return orderCardSignature(order, { showAdvance: false, isOldestWaiting: false });
      },
      buildFn: function (order) {
        return buildOrderCard(order, { showAdvance: false, isOldestWaiting: false });
      },
    });
  }

  function renderNotifications() {
    if (!state.hasLoadedNotifs) return;

    notifEmptyEl.hidden = state.notifications.length !== 0;

    reconcileKeyedList(notifListEl, state.notifications, {
      enterClass: 'is-entering',
      keyFn: function (notif) { return String(Number(notif.id || 0)); },
      sigFn: function (notif) {
        var id = Number(notif.id || 0);
        return JSON.stringify([
          id,
          Boolean(notif.is_read),
          state.inFlightNotifs.has(id),
          notif.category || '',
          notif.created_at || '',
          notif.message || '',
        ]);
      },
      buildFn: function (notif) {
        var id = Number(notif.id || 0);
        var isRead = Boolean(notif.is_read);
        var isBusy = state.inFlightNotifs.has(id);

        var card = createEl('article', isRead ? 'notif-card' : 'notif-card is-unread');
        var body = createEl('div', 'notif-body');
        var meta = createEl('div', 'notif-meta');
        meta.appendChild(createEl('span', 'notif-cat', notif.category || 'Notifikasi'));
        meta.appendChild(createEl('span', '', formatDateTime(notif.created_at)));
        body.appendChild(meta);
        body.appendChild(createEl('div', 'notif-msg', notif.message || ''));

        var btn = createEl('button', isRead ? 'btn btn-secondary' : 'btn btn-primary');
        btn.type = 'button';
        btn.disabled = isRead || isBusy;
        if (isRead) {
          btn.appendChild(createIcon(ICONS.check, 'icon-sm'));
          btn.appendChild(createEl('span', '', 'Sudah dibaca'));
        } else if (isBusy) {
          btn.appendChild(createEl('span', 'spinner'));
          btn.appendChild(createEl('span', '', 'Memproses...'));
        } else {
          btn.appendChild(createIcon(ICONS.check, 'icon-sm'));
          btn.appendChild(createEl('span', '', 'Tandai dibaca'));
        }

        btn.addEventListener('click', function () {
          markNotificationRead(id);
        });

        card.appendChild(body);
        card.appendChild(btn);
        return card;
      },
    });
  }

  // Actions
  async function advanceOrder(orderId, targetStatus, note, buttonEl) {
    if (!orderId || !targetStatus || state.inFlightOrders.has(orderId)) {
      return;
    }

    state.inFlightOrders.add(orderId);
    if (buttonEl) {
      buttonEl.disabled = true;
    }
    renderQueue();
    updateDetailFooterState();

    try {
      var res = await window.RestoApi.post('/api/kitchen/orders/' + orderId + '/status', {
        status: targetStatus,
        note: String(note || '').trim(),
      });

      if (!res.ok) {
        if (res.status === 401) {
          redirectToLogin();
          return;
        }
        showError(res.error || 'Gagal memperbarui status pesanan.');
        if (res.status === 409) {
          await fetchQueue(true, true);
        }
        return;
      }

      var updated = res.data || {};
      showToast((updated.order_no || ('Pesanan #' + orderId)) + ' diperbarui ke ' + targetStatus + '.');
      hideError();

      if (state.openDetailId === orderId) {
        state.openDetailOrder = updated;
        if (detailNoteInput) detailNoteInput.value = '';
        renderDetailContent(updated);
      }

      await refreshActiveData(true, true);
    } catch (_err) {
      showError('Tidak dapat terhubung ke server saat memperbarui status pesanan.');
    } finally {
      state.inFlightOrders.delete(orderId);
      renderQueue();
      updateDetailFooterState();
    }
  }

  async function submitCancelOrder(orderId) {
    if (!orderId || state.inFlightOrders.has(orderId)) return;

    var reason = detailCancelReasonInput ? String(detailCancelReasonInput.value || '').trim() : '';
    if (reason.length < 3) {
      if (detailCancelErrorEl) {
        detailCancelErrorEl.textContent = 'Alasan pembatalan wajib diisi (minimal 3 karakter).';
        detailCancelErrorEl.hidden = false;
      }
      if (detailCancelReasonInput) detailCancelReasonInput.focus();
      return;
    }

    if (detailCancelErrorEl) {
      detailCancelErrorEl.hidden = true;
      detailCancelErrorEl.textContent = '';
    }

    state.inFlightOrders.add(orderId);
    renderQueue();
    updateDetailFooterState();

    try {
      var res = await window.RestoApi.post('/api/kitchen/orders/' + orderId + '/cancel', {
        reason: reason,
      });

      if (!res.ok) {
        if (res.status === 401) {
          redirectToLogin();
          return;
        }
        var errMsg = res.error || 'Gagal membatalkan pesanan.';
        if (detailCancelErrorEl) {
          detailCancelErrorEl.textContent = errMsg;
          detailCancelErrorEl.hidden = false;
        } else {
          showError(errMsg);
        }
        if (res.status === 409) {
          await fetchQueue(true, true);
        }
        return;
      }

      var cancelled = res.data || {};
      showToast((cancelled.order_no || ('Pesanan #' + orderId)) + ' dibatalkan dan tidak masuk tagihan.');
      hideError();

      if (state.openDetailId === orderId) {
        state.openDetailOrder = cancelled;
        hideCancelBox();
        renderDetailContent(cancelled);
      }

      await refreshActiveData(true, true);
    } catch (_err) {
      if (detailCancelErrorEl) {
        detailCancelErrorEl.textContent = 'Tidak dapat terhubung ke server saat membatalkan pesanan.';
        detailCancelErrorEl.hidden = false;
      } else {
        showError('Tidak dapat terhubung ke server saat membatalkan pesanan.');
      }
    } finally {
      state.inFlightOrders.delete(orderId);
      renderQueue();
      updateDetailFooterState();
    }
  }

  async function markNotificationRead(id) {
    if (!id || state.inFlightNotifs.has(id)) return;
    state.inFlightNotifs.add(id);
    renderNotifications();
    renderNotifPopover();

    try {
      var res = await window.RestoApi.post('/api/kitchen/notifications/' + id + '/read', {});
      if (!res.ok) {
        handleApiFailure(res, 'Gagal menandai notifikasi sebagai dibaca.');
        return;
      }

      state.notifications = state.notifications.map(function (n) {
        return Number(n.id) === id ? Object.assign({}, n, { is_read: true }) : n;
      });
      renderNotifications();
      renderNotifPopover();
      renderNotifBadges();
    } catch (_err) {
      showError('Gangguan jaringan saat menandai notifikasi.');
    } finally {
      state.inFlightNotifs.delete(id);
      renderNotifications();
      renderNotifPopover();
    }
  }

  async function markAllNotificationsRead() {
    var unreadIds = state.notifications
      .filter(function (n) { return n && !n.is_read; })
      .map(function (n) { return Number(n.id); });

    if (unreadIds.length === 0 || state.markingAll) return;
    state.markingAll = true;
    renderNotifBadges();

    try {
      for (var i = 0; i < unreadIds.length; i++) {
        var res = await window.RestoApi.post('/api/kitchen/notifications/' + unreadIds[i] + '/read', {});
        if (!res.ok) {
          if (res.status === 401) {
            redirectToLogin();
            return;
          }
          showError(res.error || 'Sebagian notifikasi gagal ditandai dibaca.');
          break;
        }
        state.notifications = state.notifications.map(function (n) {
          return Number(n.id) === unreadIds[i] ? Object.assign({}, n, { is_read: true }) : n;
        });
      }
      renderNotifications();
      renderNotifPopover();
      renderNotifBadges();
      showToast('Notifikasi berhasil ditandai dibaca.');
    } catch (_err) {
      showError('Gangguan jaringan saat menandai semua notifikasi.');
    } finally {
      state.markingAll = false;
      renderNotifBadges();
    }
  }

  // Detail Drawer
  async function openOrderDetail(orderId) {
    state.openDetailId = orderId;
    state.openDetailOrder = null;
    if (detailNoteInput) detailNoteInput.value = '';
    detailTitleEl.textContent = '#' + orderId;
    detailSubtitleEl.textContent = 'Rincian Pesanan';
    detailLoadingEl.hidden = false;
    detailContentEl.hidden = true;
    detailFooterEl.hidden = true;
    detailScrimEl.hidden = false;
    detailDrawerEl.hidden = false;
    detailCloseBtn.focus();

    try {
      var res = await window.RestoApi.get('/api/kitchen/orders/' + orderId);
      if (!res.ok) {
        if (res.status === 401) {
          redirectToLogin();
          return;
        }
        showError(res.error || 'Gagal memuat rincian pesanan.');
        closeOrderDetail();
        return;
      }

      if (state.openDetailId !== orderId) return;
      state.openDetailOrder = res.data || null;
      detailLoadingEl.hidden = true;
      renderDetailContent(state.openDetailOrder);
    } catch (_err) {
      showError('Tidak dapat memuat rincian pesanan karena gangguan jaringan.');
      closeOrderDetail();
    }
  }

  function hideCancelBox() {
    if (detailCancelBox) detailCancelBox.hidden = true;
    if (detailCancelReasonInput) detailCancelReasonInput.value = '';
    if (detailCancelErrorEl) {
      detailCancelErrorEl.hidden = true;
      detailCancelErrorEl.textContent = '';
    }
  }

  function closeOrderDetail() {
    state.openDetailId = null;
    state.openDetailOrder = null;
    hideCancelBox();
    detailScrimEl.hidden = true;
    detailDrawerEl.hidden = true;
  }

  function updateDetailFooterState() {
    var order = state.openDetailOrder;
    if (!order || detailFooterEl.hidden) return;
    var orderId = Number(order.id || 0);
    var status = String(order.status || '');
    var busy = state.inFlightOrders.has(orderId);
    var canCancel = Boolean(order.can_cancel);

    if (order.next_status) {
      detailAdvanceBtn.hidden = false;
      detailAdvanceBtn.disabled = busy;
      clearNode(detailAdvanceBtn);
      if (busy) {
        detailAdvanceBtn.appendChild(createEl('span', 'spinner'));
        detailAdvanceBtn.appendChild(createEl('span', '', 'Memproses...'));
      } else {
        detailAdvanceBtn.appendChild(createIcon(ICONS.arrow, 'icon-sm'));
        detailAdvanceBtn.appendChild(createEl('span', '', NEXT_ACTION_LABELS[status] || ('Jadikan ' + order.next_status)));
      }
    } else {
      detailAdvanceBtn.hidden = true;
    }

    if (detailCancelToggleBtn) {
      detailCancelToggleBtn.hidden = !canCancel;
      detailCancelToggleBtn.disabled = busy;
    }
    if (detailCancelConfirmBtn) {
      detailCancelConfirmBtn.disabled = busy;
      detailCancelConfirmBtn.textContent = busy ? 'Memproses...' : 'Konfirmasi Batalkan';
    }
    if (detailCancelBackBtn) {
      detailCancelBackBtn.disabled = busy;
    }
    if (detailCancelReasonInput) {
      detailCancelReasonInput.disabled = busy;
    }
    if (!canCancel && detailCancelBox) {
      hideCancelBox();
    }
  }

  function renderDetailContent(order) {
    if (!order) return;
    clearNode(detailContentEl);

    var orderStatus = String(order.status || 'Menunggu');
    var isCancelled = orderStatus === 'Dibatalkan';

    detailTitleEl.textContent = order.order_no || ('#' + order.id);
    detailSubtitleEl.textContent = tableDisplay(order);

    // Step indicator (sembunyikan langkah maju jika pesanan dibatalkan)
    if (isCancelled) {
      detailContentEl.appendChild(createEl(
        'p',
        'cancel-reason-note',
        'Pesanan dibatalkan' + (order.cancelled_reason ? ': ' + order.cancelled_reason : '.') + ' Tidak masuk tagihan kasir.'
      ));
    } else {
      var currentIdx = ALL_STATUSES.indexOf(orderStatus);
      var stepsBar = createEl('div', 'steps-bar');
      ALL_STATUSES.forEach(function (label, idx) {
        stepsBar.appendChild(createEl('span', idx <= currentIdx ? 'step-seg is-done' : 'step-seg', label));
      });
      detailContentEl.appendChild(stepsBar);
    }

    // Metadata
    var kv = createEl('dl', 'detail-kv');
    var pairs = [
      ['Status', orderStatus],
      ['Nama Customer', order.customer_name || '-'],
      ['Meja', tableDisplay(order)],
      ['Waktu masuk', formatDateTime(order.created_at)],
      ['Diperbarui', formatDateTime(order.updated_at)],
    ];
    if (isCancelled && order.cancelled_at) {
      pairs.push(['Dibatalkan', formatDateTime(order.cancelled_at)]);
    }
    pairs.forEach(function (pair) {
      kv.appendChild(createEl('dt', '', pair[0]));
      kv.appendChild(createEl('dd', '', pair[1]));
    });
    detailContentEl.appendChild(kv);

    // Items
    detailContentEl.appendChild(createEl('h3', 'detail-section-title', 'Daftar Pesanan'));
    var itemsList = createEl('ul', 'items-list');
    var items = Array.isArray(order.items) ? order.items : [];
    items.forEach(function (item) {
      itemsList.appendChild(buildItemElement(item));
    });
    detailContentEl.appendChild(itemsList);

    // Logs
    if (Array.isArray(order.logs) && order.logs.length > 0) {
      detailContentEl.appendChild(createEl('h3', 'detail-section-title', 'Riwayat Status'));
      var logsList = createEl('ul', 'logs-list');
      order.logs.forEach(function (log) {
        var li = createEl('li', 'log-item');
        var logHead = createEl('div', 'log-head');
        var transition = (log.from_status ? log.from_status + ' → ' : '') + (log.to_status || '-');
        logHead.appendChild(createEl('span', '', transition));
        logHead.appendChild(createEl('span', '', formatClock(log.created_at)));
        li.appendChild(logHead);
        if (log.note) {
          li.appendChild(createEl('span', 'log-note', log.note));
        }
        logsList.appendChild(li);
      });
      detailContentEl.appendChild(logsList);
    }

    detailContentEl.hidden = false;

    if (order.next_status || order.can_cancel) {
      detailFooterEl.hidden = false;
      updateDetailFooterState();
    } else {
      detailFooterEl.hidden = true;
      hideCancelBox();
    }
  }

  // Logout
  async function handleLogout() {
    if (state.isLoggingOut || !window.RestoApi) return;
    state.isLoggingOut = true;
    logoutBtn.disabled = true;
    if (logoutLabelEl) logoutLabelEl.textContent = 'Memproses...';

    try {
      var res = await window.RestoApi.post('/api/auth/logout', {});
      if (!res.ok && res.status !== 401) {
        showError(res.error || 'Gagal keluar dari sistem. Silakan coba lagi.');
        state.isLoggingOut = false;
        logoutBtn.disabled = false;
        if (logoutLabelEl) logoutLabelEl.textContent = 'Keluar';
        return;
      }
      redirectToLogin();
    } catch (_err) {
      showError('Tidak dapat terhubung ke server saat keluar.');
      state.isLoggingOut = false;
      logoutBtn.disabled = false;
      if (logoutLabelEl) logoutLabelEl.textContent = 'Keluar';
    }
  }

  // Event bindings
  if (openNavBtn) openNavBtn.addEventListener('click', openNavDrawer);
  if (closeNavBtn) closeNavBtn.addEventListener('click', closeNavDrawer);
  if (navScrimEl) navScrimEl.addEventListener('click', closeNavDrawer);

  tabButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-tab'));
    });
  });

  viewToggleBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setViewMode(btn.getAttribute('data-view-scope'), btn.getAttribute('data-view-mode'));
    });
  });

  statButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setStatusFilter(btn.getAttribute('data-status-filter') || '');
    });
  });

  chipButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setStatusFilter(btn.getAttribute('data-chip-filter') || '');
    });
  });

  if (queueSearchInput) {
    queueSearchInput.addEventListener('input', function () {
      state.queueSearch = queueSearchInput.value || '';
      renderQueue();
    });
  }

  if (historySearchInput) {
    historySearchInput.addEventListener('input', function () {
      state.historySearch = historySearchInput.value || '';
      renderHistory();
    });
  }

  window.addEventListener('hashchange', function () {
    var nextTab = readTabFromHash();
    if (nextTab !== state.activeTab) {
      switchTab(nextTab, { skipHash: true });
    }
  });

  if (collapseNavBtn) {
    collapseNavBtn.addEventListener('click', function () {
      applySidebarCollapse(!state.sidebarCollapsed);
    });
  }

  if (bellBtn) {
    bellBtn.addEventListener('click', function (event) {
      event.stopPropagation();
      toggleNotifPopover();
    });
  }

  if (npMarkAllBtn) {
    npMarkAllBtn.addEventListener('click', markAllNotificationsRead);
  }

  if (npViewAllBtn) {
    npViewAllBtn.addEventListener('click', function () {
      switchTab('notifications');
    });
  }

  document.addEventListener('click', function (event) {
    if (!state.notifPopoverOpen || !notifPopoverEl) return;
    if (notifPopoverEl.contains(event.target) || (bellBtn && bellBtn.contains(event.target))) return;
    closeNotifPopover();
  });

  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var next = bodyEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
    });
  }

  if (logoutBtn) logoutBtn.addEventListener('click', handleLogout);
  if (markAllReadBtn) markAllReadBtn.addEventListener('click', markAllNotificationsRead);

  if (detailCloseBtn) detailCloseBtn.addEventListener('click', closeOrderDetail);
  if (detailScrimEl) detailScrimEl.addEventListener('click', closeOrderDetail);
  if (detailAdvanceBtn) {
    detailAdvanceBtn.addEventListener('click', function () {
      var order = state.openDetailOrder;
      if (!order || !order.next_status) return;
      advanceOrder(Number(order.id || 0), order.next_status, detailNoteInput ? detailNoteInput.value : '', detailAdvanceBtn);
    });
  }
  if (detailCancelToggleBtn) {
    detailCancelToggleBtn.addEventListener('click', function () {
      var order = state.openDetailOrder;
      if (!order || !order.can_cancel || !detailCancelBox) return;
      detailCancelBox.hidden = false;
      if (detailCancelErrorEl) {
        detailCancelErrorEl.hidden = true;
        detailCancelErrorEl.textContent = '';
      }
      if (detailCancelReasonInput) detailCancelReasonInput.focus();
    });
  }
  if (detailCancelBackBtn) {
    detailCancelBackBtn.addEventListener('click', hideCancelBox);
  }
  if (detailCancelConfirmBtn) {
    detailCancelConfirmBtn.addEventListener('click', function () {
      var order = state.openDetailOrder;
      if (!order || !order.can_cancel) return;
      submitCancelOrder(Number(order.id || 0));
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      if (!detailDrawerEl.hidden) {
        closeOrderDetail();
      } else if (state.notifPopoverOpen) {
        closeNotifPopover();
      } else if (sidebarEl.classList.contains('is-open')) {
        closeNavDrawer();
      }
    }
  });

  if (window.DapurPullToRefresh && typeof window.DapurPullToRefresh.init === 'function') {
    window.DapurPullToRefresh.init({
      onRefresh: function () {
        return refreshActiveData(true, true);
      },
      isBusy: function () {
        return Boolean(state.isRefreshing || state.redirecting);
      },
    });
  }

  // Init
  initTheme();
  initSidebarCollapse();
  initViewModes();
  switchTab(readTabFromHash(), { skipFetch: true, skipHash: true });
  refreshActiveData(false, true);
})();
