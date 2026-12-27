(function () {
  'use strict';

  var TAB_TITLES = {
    bills: 'Tagihan Belum Dibayar',
    orders: 'Status Pesanan',
    transactions: 'Riwayat Transaksi',
    stock: 'Stok Menu',
    notifications: 'Notifikasi Kasir',
  };

  var POLL_INTERVAL_MS = 10000;
  var VIEW_SCOPES = ['bills', 'orders', 'transactions'];

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var ICONS = {
    pay: 'M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-16a2 2 0 0 1 -2 -2v-8a2 2 0 0 1 2 -2zM10 12a2 2 0 1 0 4 0a2 2 0 1 0 -4 0',
    receipt: 'M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1ZM8 8h8M8 12h8M8 16h5',
    check: 'M20 6 9 17l-5-5',
    clock: 'M12 6v6l4 2M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0',
  };

  var state = {
    activeTab: 'bills',
    billsSearch: '',
    ordersSearch: '',
    ordersStatusFilter: '',
    trxSearch: '',
    trxMethodFilter: '',
    billsSummary: { belum_count: 0, lunas_count: 0 },
    ordersSummary: {
      total_count: 0,
      active_count: 0,
      baru_count: 0,
      dimasak_count: 0,
      siap_count: 0,
      diantar_count: 0,
      dibatalkan_count: 0,
      unpaid_count: 0,
      paid_count: 0,
    },
    bills: [],
    orders: [],
    transactions: [],
    notifications: [],
    hasLoadedBills: false,
    hasLoadedOrders: false,
    hasLoadedTrx: false,
    hasLoadedNotifs: false,
    lastFetchedAt: {},
    reqSeq: { bills: 0, orders: 0, transactions: 0, notifications: 0 },
    inFlight: { bills: null, orders: null, transactions: null, notifications: null },
    bgFetchCount: 0,
    inFlightOrders: new Set(),
    inFlightNotifs: new Set(),
    markingAll: false,
    isRefreshing: false,
    isLoggingOut: false,
    toastTimer: null,
    pollTimer: null,
    lastUpdatedText: '',
    redirecting: false,
    selectedBill: null,
    selectedMethod: 'Tunai',
    activeReceiptOrderId: null,
    sidebarCollapsed: false,
    notifPopoverOpen: false,
    viewModes: {
      bills: 'card',
      orders: 'card',
      transactions: 'card',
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

  var navBillsBadge = document.getElementById('nav-bills-badge');
  var navOrdersBadge = document.getElementById('nav-orders-badge');
  var navNotifBadge = document.getElementById('nav-notif-badge');
  var headerNotifBadge = document.getElementById('header-notif-badge');

  var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-tab]'));
  var viewToggleBtns = Array.prototype.slice.call(document.querySelectorAll('[data-view-scope]'));
  var panelBills = document.getElementById('panel-bills');
  var panelOrders = document.getElementById('panel-orders');
  var panelTransactions = document.getElementById('panel-transactions');
  var panelStock = document.getElementById('panel-stock');
  var panelNotifs = document.getElementById('panel-notifications');

  var statUnpaidEl = document.getElementById('stat-unpaid');
  var statPaidEl = document.getElementById('stat-paid');
  var statTunaiEl = document.getElementById('stat-tunai');
  var statQrisEl = document.getElementById('stat-qris');
  var statEdcEl = document.getElementById('stat-edc');

  var statOrdBaruEl = document.getElementById('stat-ord-baru');
  var statOrdDimasakEl = document.getElementById('stat-ord-dimasak');
  var statOrdSiapEl = document.getElementById('stat-ord-siap');
  var statOrdDiantarEl = document.getElementById('stat-ord-diantar');
  var statOrdUnpaidEl = document.getElementById('stat-ord-unpaid');

  var billsSearchInput = document.getElementById('bills-search');
  var billsLoadingEl = document.getElementById('bills-loading');
  var billsEmptyEl = document.getElementById('bills-empty');
  var billsEmptyTitleEl = document.getElementById('bills-empty-title');
  var billsEmptyDescEl = document.getElementById('bills-empty-desc');
  var billsGridEl = document.getElementById('bills-grid');

  var ordersSearchInput = document.getElementById('orders-search');
  var orderStatusFilterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-order-status-filter]'));
  var ordersLoadingEl = document.getElementById('orders-loading');
  var ordersEmptyEl = document.getElementById('orders-empty');
  var ordersEmptyTitleEl = document.getElementById('orders-empty-title');
  var ordersEmptyDescEl = document.getElementById('orders-empty-desc');
  var ordersGridEl = document.getElementById('orders-grid');

  var trxSearchInput = document.getElementById('trx-search');
  var methodFilterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-method-filter]'));
  var trxLoadingEl = document.getElementById('trx-loading');
  var trxEmptyEl = document.getElementById('trx-empty');
  var trxGridEl = document.getElementById('trx-grid');

  var markAllReadBtn = document.getElementById('mark-all-read-btn');
  var notifLoadingEl = document.getElementById('notif-loading');
  var notifEmptyEl = document.getElementById('notif-empty');
  var notifListEl = document.getElementById('notif-list');

  var drawerScrimEl = document.getElementById('drawer-scrim');

  var paymentDrawerEl = document.getElementById('payment-drawer');
  var paySubtitleEl = document.getElementById('pay-subtitle');
  var payTitleEl = document.getElementById('pay-title');
  var payCloseBtn = document.getElementById('pay-close-btn');
  var payAlertEl = document.getElementById('pay-alert');
  var payAlertTextEl = document.getElementById('pay-alert-text');
  var paySummaryEl = document.getElementById('pay-summary');
  var payItemsEl = document.getElementById('pay-items');
  var payTotalDisplayEl = document.getElementById('pay-total-display');
  var payMethodBtns = Array.prototype.slice.call(document.querySelectorAll('[data-pay-method]'));
  var payCashPanel = document.getElementById('pay-cash-panel');
  var cashInput = document.getElementById('cash-input');
  var quickCashBtns = Array.prototype.slice.call(document.querySelectorAll('[data-quick-cash]'));
  var cashChangeBox = document.getElementById('cash-change-box');
  var cashChangeValue = document.getElementById('cash-change-value');
  var payManualPanel = document.getElementById('pay-manual-panel');
  var manualWarningTitle = document.getElementById('manual-warning-title');
  var manualWarningDesc = document.getElementById('manual-warning-desc');
  var manualVerifyCheckbox = document.getElementById('manual-verify-checkbox');
  var manualVerifyLabel = document.getElementById('manual-verify-label');
  var payConfirmBtn = document.getElementById('pay-confirm-btn');
  var payConfirmSpinner = document.getElementById('pay-confirm-spinner');
  var payConfirmLabel = document.getElementById('pay-confirm-label');

  var receiptDrawerEl = document.getElementById('receipt-drawer');
  var receiptHeadingEl = document.getElementById('receipt-heading');
  var receiptCloseBtn = document.getElementById('receipt-close-btn');
  var receiptBannerEl = document.getElementById('receipt-banner');
  var receiptLoadingEl = document.getElementById('receipt-loading');
  var receiptSheetEl = document.getElementById('receipt-sheet');
  var receiptPrintBtn = document.getElementById('receipt-print-btn');
  var receiptDoneBtn = document.getElementById('receipt-done-btn');

  // Helper DOM builders (aman menggunakan textContent)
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
    if (!node) return;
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
          var replaced = buildFn(item, i);
          replaced.setAttribute('data-key', key);
          replaced.setAttribute('data-sig', sig);
          if (node.parentNode === container) {
            container.replaceChild(replaced, node);
          }
          node = replaced;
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

  function formatRupiah(value) {
    if (window.RestoApi && typeof window.RestoApi.formatRupiah === 'function') {
      return window.RestoApi.formatRupiah(value);
    }
    var n = Math.trunc(Number(value) || 0);
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function formatCardRupiah(value) {
    var n = Math.trunc(Number(value) || 0);
    return 'Rp' + n.toLocaleString('id-ID');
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
      year: 'numeric',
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

  function isSafeImageUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== 'string') return false;
    var trimmed = rawUrl.trim();
    if (trimmed === '') return false;
    return /^\/(?!\/)/.test(trimmed) || /^https?:\/\//i.test(trimmed);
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

  function showPayError(message) {
    if (!payAlertEl || !payAlertTextEl) return;
    payAlertTextEl.textContent = String(message || 'Gagal memproses pembayaran.');
    payAlertEl.hidden = false;
  }

  function hidePayError() {
    if (!payAlertEl || !payAlertTextEl) return;
    payAlertEl.hidden = true;
    payAlertTextEl.textContent = '';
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
    showError((res && res.error) ? res.error : fallbackMsg);
    return false;
  }

  function updateSyncTimestamp() {
    state.lastUpdatedText = 'Diperbarui ' + nowClock();
    if (lastUpdatedEl) {
      lastUpdatedEl.textContent = state.lastUpdatedText;
    }
  }

  function syncDrawerScrim() {
    var anyOpen = (!paymentDrawerEl.hidden) || (!receiptDrawerEl.hidden);
    drawerScrimEl.hidden = !anyOpen;
  }

  // Theme
  function initTheme() {
    var saved = 'dark';
    try {
      saved = window.localStorage.getItem('kasir_theme') === 'light' ? 'light' : 'dark';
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
      window.localStorage.setItem('kasir_theme', mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // Sidebar collapse (desktop)
  function initSidebarCollapse() {
    var saved = false;
    try {
      saved = window.localStorage.getItem('kasir_sidebar_collapsed') === '1';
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
      window.localStorage.setItem('kasir_sidebar_collapsed', state.sidebarCollapsed ? '1' : '0');
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // View Mode (Kartu / Daftar — terpisah dari Dapur & Admin)
  function normalizeViewMode(raw) {
    return raw === 'list' ? 'list' : 'card';
  }

  function applyGridViewMode(gridEl, scope) {
    if (!gridEl) return;
    gridEl.classList.toggle('is-list', state.viewModes[scope] === 'list');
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
    applyGridViewMode(billsGridEl, 'bills');
    applyGridViewMode(ordersGridEl, 'orders');
    applyGridViewMode(trxGridEl, 'transactions');
    applyViewModeButtons();
  }

  function initViewModes() {
    VIEW_SCOPES.forEach(function (scope) {
      try {
        var saved = window.localStorage.getItem('kasir_view_' + scope);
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
      window.localStorage.setItem('kasir_view_' + scope, mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
    applyAllViewModes();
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
    return TAB_TITLES[raw] ? raw : 'bills';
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

    panelBills.hidden = tab !== 'bills';
    if (panelOrders) panelOrders.hidden = tab !== 'orders';
    panelTransactions.hidden = tab !== 'transactions';
    if (panelStock) panelStock.hidden = tab !== 'stock';
    panelNotifs.hidden = tab !== 'notifications';
    if (pageTitleEl) pageTitleEl.textContent = TAB_TITLES[tab];
    if (!options.skipHash) syncTabHash(tab);

    if (!options.skipFetch) {
      if (tab === 'bills') {
        fetchBills(true, false);
      } else if (tab === 'orders') {
        fetchOrders(true, false);
      } else if (tab === 'transactions') {
        fetchTransactions(true, false);
      } else if (tab === 'stock' && window.MenuStockPanel) {
        window.MenuStockPanel.load(false);
      } else if (tab === 'notifications') {
        fetchNotifications(true, false);
      }
    }
  }

  // API Fetching
  function fetchBills(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.bills) return state.inFlight.bills;
    if (!force && state.hasLoadedBills && isCacheFresh('bills', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.bills += 1);
    var showFullLoading = !state.hasLoadedBills;
    if (showFullLoading && !silent) {
      billsLoadingEl.hidden = false;
      billsEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'bills') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/cashier/bills?payment_status=Belum&limit=100');
        if (seq !== state.reqSeq.bills) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat daftar tagihan.')) {
            billsLoadingEl.hidden = true;
          }
          return;
        }

        var payload = res.data || {};
        state.billsSummary = payload.summary || { belum_count: 0, lunas_count: 0 };
        state.bills = Array.isArray(payload.bills) ? payload.bills : [];
        state.hasLoadedBills = true;
        state.lastFetchedAt.bills = Date.now();
        billsLoadingEl.hidden = true;
        hideError();
        renderStats();
        renderBills();
        updateSyncTimestamp();
      } catch (_err) {
        if (seq !== state.reqSeq.bills) return;
        billsLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedBills) {
          showError('Tidak dapat terhubung ke server. Periksa koneksi jaringan lalu coba lagi.');
        }
      } finally {
        if (state.inFlight.bills === p) state.inFlight.bills = null;
        if (!showFullLoading && silent && state.activeTab === 'bills') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.bills = p;
    return p;
  }

  function fetchOrders(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.orders) return state.inFlight.orders;
    if (!force && state.hasLoadedOrders && isCacheFresh('orders', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.orders += 1);
    var showFullLoading = !state.hasLoadedOrders;
    if (showFullLoading && !silent && ordersLoadingEl && ordersEmptyEl) {
      ordersLoadingEl.hidden = false;
      ordersEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'orders') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/cashier/orders?limit=150');
        if (seq !== state.reqSeq.orders) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat status pesanan.')) {
            if (ordersLoadingEl) ordersLoadingEl.hidden = true;
          }
          return;
        }

        var payload = res.data || {};
        state.ordersSummary = payload.summary || state.ordersSummary;
        state.orders = Array.isArray(payload.orders) ? payload.orders : [];
        state.hasLoadedOrders = true;
        state.lastFetchedAt.orders = Date.now();
        if (ordersLoadingEl) ordersLoadingEl.hidden = true;
        if (state.activeTab === 'orders') {
          hideError();
        }
        renderOrderStats();
        renderOrders();
        if (state.activeTab === 'orders') {
          updateSyncTimestamp();
        }
      } catch (_err) {
        if (seq !== state.reqSeq.orders) return;
        if (ordersLoadingEl) ordersLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedOrders) {
          showError('Tidak dapat memuat status pesanan karena gangguan jaringan.');
        }
      } finally {
        if (state.inFlight.orders === p) state.inFlight.orders = null;
        if (!showFullLoading && silent && state.activeTab === 'orders') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.orders = p;
    return p;
  }

  function fetchTransactions(silent, force) {
    if (!window.RestoApi) return Promise.resolve();
    if (!force && state.inFlight.transactions) return state.inFlight.transactions;
    if (!force && state.hasLoadedTrx && isCacheFresh('transactions', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.transactions += 1);
    var showFullLoading = !state.hasLoadedTrx;
    if (showFullLoading && !silent) {
      trxLoadingEl.hidden = false;
      trxEmptyEl.hidden = true;
    } else if (silent && state.activeTab === 'transactions') {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/cashier/transactions?limit=100');
        if (seq !== state.reqSeq.transactions) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat riwayat transaksi.')) {
            trxLoadingEl.hidden = true;
          }
          return;
        }

        state.transactions = Array.isArray(res.data) ? res.data : [];
        state.hasLoadedTrx = true;
        state.lastFetchedAt.transactions = Date.now();
        trxLoadingEl.hidden = true;
        renderStats();
        renderTransactions();
        if (state.activeTab === 'transactions') {
          updateSyncTimestamp();
        }
      } catch (_err) {
        if (seq !== state.reqSeq.transactions) return;
        trxLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedTrx) {
          showError('Tidak dapat memuat riwayat transaksi karena gangguan jaringan.');
        }
      } finally {
        if (state.inFlight.transactions === p) state.inFlight.transactions = null;
        if (!showFullLoading && silent && state.activeTab === 'transactions') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.transactions = p;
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
        var res = await window.RestoApi.get('/api/cashier/notifications?limit=50');
        if (seq !== state.reqSeq.notifications) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat notifikasi kasir.')) {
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
    var activeKey = state.activeTab || 'bills';
    var beforeTs = Number(state.lastFetchedAt[activeKey] || 0);

    try {
      var tasks = [
        fetchBills(silent || state.activeTab !== 'bills', doForce),
        fetchOrders(silent || state.activeTab !== 'orders', doForce),
        fetchTransactions(silent || state.activeTab !== 'transactions', doForce),
        fetchNotifications(silent || state.activeTab !== 'notifications', doForce),
      ];
      if (state.activeTab === 'stock' && window.MenuStockPanel) {
        tasks.push(window.MenuStockPanel.load(silent));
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

  function pollActiveTab() {
    if (document.hidden || state.redirecting || state.isRefreshing) return;
    if (state.activeTab === 'orders') {
      fetchOrders(true, true);
    } else if (state.activeTab === 'bills') {
      fetchBills(true, true);
    } else if (state.activeTab === 'stock' && window.MenuStockPanel) {
      window.MenuStockPanel.refresh();
    } else if (state.activeTab === 'notifications') {
      fetchNotifications(true, true);
    }
    if (state.notifPopoverOpen && state.activeTab !== 'notifications') {
      fetchNotifications(true, true);
    }
  }

  function startStatusPolling() {
    if (state.pollTimer) return;
    state.pollTimer = window.setInterval(pollActiveTab, POLL_INTERVAL_MS);
  }

  function stopStatusPolling() {
    if (!state.pollTimer) return;
    window.clearInterval(state.pollTimer);
    state.pollTimer = null;
  }

  // Rendering helpers
  function renderStats() {
    var unpaidCount = state.hasLoadedBills ? state.bills.length : Number(state.billsSummary.belum_count || 0);
    var paidCount = state.hasLoadedTrx ? state.transactions.length : Number(state.billsSummary.lunas_count || 0);
    var totalTunai = 0;
    var totalQris = 0;
    var totalEdc = 0;

    state.transactions.forEach(function (entry) {
      var pay = entry && entry.payment ? entry.payment : null;
      if (!pay) return;
      var amount = Number(pay.total_int || 0);
      if (pay.method === 'Tunai') totalTunai += amount;
      else if (pay.method === 'QRIS') totalQris += amount;
      else if (pay.method === 'EDC') totalEdc += amount;
    });

    if (statUnpaidEl) statUnpaidEl.textContent = String(unpaidCount);
    if (statPaidEl) statPaidEl.textContent = String(paidCount);
    if (statTunaiEl) statTunaiEl.textContent = formatRupiah(totalTunai);
    if (statQrisEl) statQrisEl.textContent = formatRupiah(totalQris);
    if (statEdcEl) statEdcEl.textContent = formatRupiah(totalEdc);
    if (navBillsBadge) navBillsBadge.textContent = String(unpaidCount);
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

  function matchesOrderSearch(order, payment, rawQuery) {
    var q = String(rawQuery || '').trim().toLowerCase();
    if (!q) return true;

    var parts = [
      order.order_no,
      order.trx_no,
      order.customer_name,
      order.table_code,
      order.table_label,
      order.status,
      payment ? payment.method : '',
      payment ? payment.confirmed_by_name : '',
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

  function kitchenPillClass(status) {
    if (status === 'Selesai' || status === 'Siap') return 'pill pill-ok';
    if (status === 'Diproses') return 'pill pill-cyan';
    if (status === 'Diterima') return 'pill pill-info';
    if (status === 'Dibatalkan') return 'pill pill-err';
    return 'pill pill-warn';
  }

  function buildBillItemElement(item) {
    var li = createEl('li', 'bill-item-row');
    var main = createEl('div', 'bill-item-main');
    main.appendChild(createEl('span', 'bill-item-qty', String(item.qty || 0) + '×'));
    main.appendChild(createEl('span', 'bill-item-name', item.menu_name_snapshot || 'Menu'));
    li.appendChild(main);

    var spice = item.spice_name_snapshot ? String(item.spice_name_snapshot).trim() : '';
    var addons = Array.isArray(item.addons) ? item.addons : [];
    if (spice || addons.length > 0) {
      var details = createEl('div', 'bill-item-details');
      if (spice) {
        details.appendChild(createEl('span', 'bill-item-tag bill-item-spice', spice));
      }
      addons.forEach(function (a) {
        var addonName = a && a.addon_name_snapshot ? String(a.addon_name_snapshot).trim() : '';
        if (addonName) {
          details.appendChild(createEl('span', 'bill-item-tag bill-item-addon', '+ ' + addonName));
        }
      });
      li.appendChild(details);
    }

    var note = item.note ? String(item.note).trim() : '';
    if (note) {
      li.appendChild(createEl('p', 'bill-item-note', 'Catatan: ' + note));
    }

    return li;
  }

  function buildBillCard(order) {
    var orderId = Number(order.id || 0);
    var isProcessing = state.inFlightOrders.has(orderId);
    var isCancelled = String(order.status || '') === 'Dibatalkan';
    var card = createEl('article', isCancelled ? 'bill-card is-cancelled' : 'bill-card');

    var topRow = createEl('div', 'card-top-row');
    topRow.appendChild(createEl(
      'span',
      isCancelled ? 'pill pill-err pill-dot' : 'pill pill-warn pill-dot',
      isCancelled ? 'Dibatalkan' : 'Belum dibayar'
    ));
    topRow.appendChild(createEl('span', 'card-time-pill', formatClock(order.created_at)));
    card.appendChild(topRow);

    var idWrap = createEl('div', 'card-id-wrap');
    idWrap.appendChild(createEl('strong', 'card-order-no', order.order_no || ('#' + orderId)));
    idWrap.appendChild(createEl('span', 'card-sub', order.trx_no || '-'));
    if (order.customer_name) {
      idWrap.appendChild(createEl('span', 'card-customer', 'Customer: ' + String(order.customer_name)));
    }
    card.appendChild(idWrap);

    var pills = createEl('div', 'pill-row card-meta-pills');
    pills.appendChild(createEl('span', 'pill pill-table', tableDisplay(order)));
    pills.appendChild(createEl('span', kitchenPillClass(String(order.status || 'Menunggu')), 'Dapur: ' + String(order.status || 'Menunggu')));
    card.appendChild(pills);

    var preview = createEl('ul', 'bill-items-preview card-items-panel');
    var items = Array.isArray(order.items) ? order.items : [];
    if (items.length === 0) {
      preview.appendChild(createEl('li', 'card-panel-empty', 'Rincian item belum tersedia.'));
    } else {
      items.forEach(function (item) {
        preview.appendChild(buildBillItemElement(item));
      });
    }
    card.appendChild(preview);

    card.appendChild(createEl('hr', 'card-divider'));

    var totalRow = createEl('div', 'bill-total-row');
    totalRow.appendChild(createEl('span', 'bill-total-label', 'Total Tagihan'));
    totalRow.appendChild(createEl('strong', 'bill-total-value', formatCardRupiah(order.total_int)));
    card.appendChild(totalRow);

    var payBtn = createEl('button', 'btn btn-primary btn-block card-action-btn');
    payBtn.type = 'button';
    payBtn.disabled = isProcessing;
    if (isProcessing) {
      payBtn.appendChild(createEl('span', 'spinner spinner-navy'));
      payBtn.appendChild(createEl('span', '', 'Memproses...'));
    } else {
      payBtn.appendChild(createEl('span', '', 'Proses Bayar'));
    }
    payBtn.addEventListener('click', function () {
      openPaymentDrawer(order);
    });
    card.appendChild(payBtn);

    return card;
  }

  function billSignature(order) {
    var orderId = Number(order.id || 0);
    return JSON.stringify([
      orderId,
      state.inFlightOrders.has(orderId),
      order.status || '',
      order.order_no || '',
      order.trx_no || '',
      order.customer_name || '',
      order.table_code || '',
      order.table_label || '',
      order.created_at || '',
      Number(order.total_int || 0),
      order.items || [],
    ]);
  }

  function renderBills() {
    if (!state.hasLoadedBills) return;

    var filtered = state.bills.filter(function (order) {
      return matchesOrderSearch(order, null, state.billsSearch);
    });

    if (filtered.length === 0) {
      billsEmptyEl.hidden = false;
      if (state.bills.length === 0) {
        billsEmptyTitleEl.textContent = 'Semua tagihan sudah lunas';
        billsEmptyDescEl.textContent = 'Tagihan baru akan muncul otomatis saat pelanggan memesan.';
      } else {
        billsEmptyTitleEl.textContent = 'Tidak ada tagihan yang cocok';
        billsEmptyDescEl.textContent = 'Coba ubah kata kunci pencarian.';
      }
    } else {
      billsEmptyEl.hidden = true;
    }

    reconcileKeyedList(billsGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (order) { return String(Number(order.id || 0)); },
      sigFn: billSignature,
      buildFn: buildBillCard,
    });
  }

  // ---- Pemantauan Status Pesanan (Read-Only terhadap alur Dapur) ----
  function mapOrderStatusGroup(rawStatus) {
    var st = String(rawStatus || '');
    if (st === 'Diproses') return 'dimasak';
    if (st === 'Siap') return 'siap';
    if (st === 'Selesai') return 'diantar';
    if (st === 'Dibatalkan') return 'dibatalkan';
    return 'baru';
  }

  function mapOrderStatusLabel(rawStatus) {
    var group = mapOrderStatusGroup(rawStatus);
    if (group === 'dimasak') return 'Sedang Dimasak';
    if (group === 'siap') return 'Siap Diantar';
    if (group === 'diantar') return 'Sudah Diantar';
    if (group === 'dibatalkan') return 'Dibatalkan';
    return 'Pesanan Baru';
  }

  function orderStatusCardClass(rawStatus) {
    var group = mapOrderStatusGroup(rawStatus);
    if (group === 'dibatalkan') return 'bill-card is-cancelled';
    return 'bill-card is-status-' + group;
  }

  function orderStatusPillClass(rawStatus) {
    var group = mapOrderStatusGroup(rawStatus);
    if (group === 'dimasak') return 'pill pill-cyan pill-dot';
    if (group === 'siap') return 'pill pill-ok pill-dot';
    if (group === 'diantar') return 'pill pill-info pill-dot';
    if (group === 'dibatalkan') return 'pill pill-err pill-dot';
    return 'pill pill-warn pill-dot';
  }

  function computeOrderItemCount(order) {
    if (order && typeof order.item_count === 'number' && Number.isFinite(order.item_count)) {
      return Math.max(0, Math.trunc(order.item_count));
    }
    var items = order && Array.isArray(order.items) ? order.items : [];
    return items.reduce(function (sum, item) {
      return sum + Math.max(0, Math.trunc(Number(item && item.qty ? item.qty : 0)));
    }, 0);
  }

  function matchesOrderMonitorFilter(order, statusFilter, rawQuery) {
    var filter = String(statusFilter || '').trim().toLowerCase();
    if (filter && mapOrderStatusGroup(order.status) !== filter) {
      return false;
    }

    var q = String(rawQuery || '').trim().toLowerCase();
    if (!q) return true;

    var parts = [
      order.order_no,
      order.trx_no,
      order.customer_name,
      order.table_code,
      order.table_label,
      order.status,
      order.status_label || mapOrderStatusLabel(order.status),
      order.payment_status === 'Lunas' ? 'lunas' : 'belum dibayar',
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

  function sortOrdersNewestFirst(list) {
    return (Array.isArray(list) ? list.slice() : []).sort(function (a, b) {
      var tsA = a && a.created_at ? Date.parse(a.created_at) : 0;
      var tsB = b && b.created_at ? Date.parse(b.created_at) : 0;
      if (Number.isNaN(tsA)) tsA = 0;
      if (Number.isNaN(tsB)) tsB = 0;
      if (tsA !== tsB) return tsB - tsA;
      return Number(b && b.id ? b.id : 0) - Number(a && a.id ? a.id : 0);
    });
  }

  function renderOrderStats() {
    var summary = state.ordersSummary || {};
    var baruCount = Number(summary.baru_count || 0);
    var dimasakCount = Number(summary.dimasak_count || 0);
    var siapCount = Number(summary.siap_count || 0);
    var diantarCount = Number(summary.diantar_count || 0);
    var unpaidCount = Number(summary.unpaid_count || 0);
    var activeCount = Number(summary.active_count !== undefined ? summary.active_count : (baruCount + dimasakCount + siapCount));

    if (statOrdBaruEl) statOrdBaruEl.textContent = String(baruCount);
    if (statOrdDimasakEl) statOrdDimasakEl.textContent = String(dimasakCount);
    if (statOrdSiapEl) statOrdSiapEl.textContent = String(siapCount);
    if (statOrdDiantarEl) statOrdDiantarEl.textContent = String(diantarCount);
    if (statOrdUnpaidEl) statOrdUnpaidEl.textContent = String(unpaidCount);

    if (navOrdersBadge) {
      navOrdersBadge.textContent = String(activeCount);
      navOrdersBadge.hidden = activeCount === 0;
    }

    if (state.hasLoadedOrders && state.activeTab === 'orders' && navBillsBadge) {
      navBillsBadge.textContent = String(unpaidCount);
    }
  }

  function buildOrderMonitorCard(order) {
    var orderId = Number(order.id || 0);
    var rawStatus = String(order.status || 'Menunggu');
    var statusLabel = order.status_label || mapOrderStatusLabel(rawStatus);
    var isCancelled = rawStatus === 'Dibatalkan';
    var isPaid = String(order.payment_status || 'Belum') === 'Lunas';
    var isProcessing = state.inFlightOrders.has(orderId);
    var itemCount = computeOrderItemCount(order);

    var card = createEl('article', orderStatusCardClass(rawStatus));

    var topRow = createEl('div', 'card-top-row');
    topRow.appendChild(createEl('span', orderStatusPillClass(rawStatus), statusLabel));
    topRow.appendChild(createEl('span', 'card-time-pill', formatClock(order.created_at)));
    card.appendChild(topRow);

    var idWrap = createEl('div', 'card-id-wrap');
    idWrap.appendChild(createEl('strong', 'card-order-no', order.order_no || ('#' + orderId)));
    idWrap.appendChild(createEl('span', 'card-customer', 'Customer: ' + (order.customer_name ? String(order.customer_name) : '-')));
    var subText = formatDateTime(order.created_at);
    if (rawStatus === 'Menunggu' || rawStatus === 'Diterima') {
      subText += ' · Dapur: ' + rawStatus;
    }
    idWrap.appendChild(createEl('span', 'card-sub', subText));
    card.appendChild(idWrap);

    var pills = createEl('div', 'pill-row card-meta-pills');
    pills.appendChild(createEl('span', 'pill pill-table', tableDisplay(order)));
    if (!isCancelled) {
      pills.appendChild(createEl(
        'span',
        isPaid ? 'pill pill-ok pill-dot' : 'pill pill-warn pill-dot',
        isPaid ? 'Lunas' : 'Belum Dibayar'
      ));
    }
    card.appendChild(pills);

    var preview = createEl('ul', 'bill-items-preview card-items-panel');
    var items = Array.isArray(order.items) ? order.items : [];
    if (items.length === 0) {
      preview.appendChild(createEl('li', 'card-panel-empty', 'Rincian item belum tersedia.'));
    } else {
      items.forEach(function (item) {
        preview.appendChild(buildBillItemElement(item));
      });
    }
    var countRow = createEl('li', 'order-card-summary-row');
    countRow.appendChild(createEl('span', '', 'Jumlah item'));
    countRow.appendChild(createEl('strong', '', String(itemCount) + ' item'));
    preview.appendChild(countRow);
    card.appendChild(preview);

    card.appendChild(createEl('hr', 'card-divider'));

    var totalRow = createEl('div', 'bill-total-row');
    totalRow.appendChild(createEl('span', 'bill-total-label', 'Total Harga'));
    totalRow.appendChild(createEl('strong', 'bill-total-value', formatCardRupiah(order.total_int)));
    card.appendChild(totalRow);

    if (isCancelled) {
      card.appendChild(createEl('p', 'order-readonly-note', 'Pesanan dibatalkan oleh Dapur · Tidak ditagih'));
    } else if (isPaid) {
      var receiptBtn = createEl('button', 'btn btn-outline-cyan btn-block card-action-btn');
      receiptBtn.type = 'button';
      receiptBtn.appendChild(createEl('span', '', 'Lihat Struk'));
      receiptBtn.addEventListener('click', function () {
        openReceiptByOrderId(orderId, '');
      });
      card.appendChild(receiptBtn);
    } else {
      var payBtn = createEl('button', 'btn btn-primary btn-block card-action-btn');
      payBtn.type = 'button';
      payBtn.disabled = isProcessing;
      if (isProcessing) {
        payBtn.appendChild(createEl('span', 'spinner spinner-navy'));
        payBtn.appendChild(createEl('span', '', 'Memproses...'));
      } else {
        payBtn.appendChild(createEl('span', '', 'Proses Bayar'));
      }
      payBtn.addEventListener('click', function () {
        openPaymentDrawer(order);
      });
      card.appendChild(payBtn);
      card.appendChild(createEl('p', 'order-readonly-note', 'Status pesanan dikelola oleh Dapur'));
    }

    return card;
  }

  function orderMonitorSignature(order) {
    var orderId = Number(order.id || 0);
    return JSON.stringify([
      orderId,
      state.inFlightOrders.has(orderId),
      order.status || '',
      order.status_label || '',
      order.payment_status || '',
      order.order_no || '',
      order.trx_no || '',
      order.customer_name || '',
      order.table_code || '',
      order.table_label || '',
      order.created_at || '',
      Number(order.total_int || 0),
      computeOrderItemCount(order),
      order.items || [],
    ]);
  }

  function renderOrders() {
    if (!state.hasLoadedOrders || !ordersGridEl) return;

    var sorted = sortOrdersNewestFirst(state.orders);
    var filtered = sorted.filter(function (order) {
      return matchesOrderMonitorFilter(order, state.ordersStatusFilter, state.ordersSearch);
    });

    if (ordersEmptyEl) {
      if (filtered.length === 0) {
        ordersEmptyEl.hidden = false;
        if (ordersEmptyTitleEl && ordersEmptyDescEl) {
          if (state.orders.length === 0) {
            ordersEmptyTitleEl.textContent = 'Belum ada pesanan';
            ordersEmptyDescEl.textContent = 'Pesanan pelanggan akan muncul otomatis di sini dan diperbarui berkala.';
          } else {
            ordersEmptyTitleEl.textContent = 'Tidak ada pesanan yang cocok';
            ordersEmptyDescEl.textContent = 'Coba ubah filter status atau kata kunci pencarian.';
          }
        }
      } else {
        ordersEmptyEl.hidden = true;
      }
    }

    reconcileKeyedList(ordersGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (order) { return String(Number(order.id || 0)); },
      sigFn: orderMonitorSignature,
      buildFn: buildOrderMonitorCard,
    });
  }

  function buildTransactionCard(entry) {
    var order = entry && entry.order ? entry.order : {};
    var payment = entry && entry.payment ? entry.payment : {};
    var orderId = Number(order.id || payment.order_id || 0);

    var card = createEl('article', 'bill-card is-paid');

    var topRow = createEl('div', 'card-top-row');
    topRow.appendChild(createEl('span', 'pill pill-ok pill-dot', 'Lunas'));
    topRow.appendChild(createEl('span', 'card-time-pill', formatDateTime(payment.confirmed_at)));
    card.appendChild(topRow);

    var idWrap = createEl('div', 'card-id-wrap');
    idWrap.appendChild(createEl('strong', 'card-order-no', order.trx_no || ('TRX #' + payment.id)));
    idWrap.appendChild(createEl('span', 'card-sub', order.order_no || ('#' + orderId)));
    card.appendChild(idWrap);

    var pills = createEl('div', 'pill-row card-meta-pills');
    pills.appendChild(createEl('span', 'pill pill-table', tableDisplay(order)));
    var methodPillClass = payment.method === 'Tunai' ? 'pill pill-cyan' : (payment.method === 'QRIS' ? 'pill pill-info' : 'pill pill-ok');
    pills.appendChild(createEl('span', methodPillClass, String(payment.method || '-')));
    if (order.status) {
      pills.appendChild(createEl('span', kitchenPillClass(String(order.status)), 'Dapur: ' + String(order.status)));
    }
    card.appendChild(pills);

    var metaBox = createEl('div', 'trx-meta-box card-items-panel');
    if (order.customer_name) {
      var customerRow = createEl('div', 'trx-meta-row');
      customerRow.appendChild(createEl('span', '', 'Customer'));
      customerRow.appendChild(createEl('strong', '', String(order.customer_name)));
      metaBox.appendChild(customerRow);
    }
    var cashierRow = createEl('div', 'trx-meta-row');
    cashierRow.appendChild(createEl('span', '', 'Kasir'));
    cashierRow.appendChild(createEl('strong', '', String(payment.confirmed_by_name || '-')));
    metaBox.appendChild(cashierRow);

    if (payment.method === 'Tunai' && payment.cash_received_int !== null) {
      var receivedRow = createEl('div', 'trx-meta-row');
      receivedRow.appendChild(createEl('span', '', 'Diterima'));
      receivedRow.appendChild(createEl('strong', '', formatCardRupiah(payment.cash_received_int)));
      metaBox.appendChild(receivedRow);

      var changeRow = createEl('div', 'trx-meta-row');
      changeRow.appendChild(createEl('span', '', 'Kembalian'));
      changeRow.appendChild(createEl('strong', '', formatCardRupiah(payment.change_int || 0)));
      metaBox.appendChild(changeRow);
    }
    card.appendChild(metaBox);

    card.appendChild(createEl('hr', 'card-divider'));

    var totalRow = createEl('div', 'bill-total-row');
    totalRow.appendChild(createEl('span', 'bill-total-label', 'Total Dibayar'));
    totalRow.appendChild(createEl('strong', 'bill-total-value', formatCardRupiah(payment.total_int || order.total_int)));
    card.appendChild(totalRow);

    var receiptBtn = createEl('button', 'btn btn-outline-cyan btn-block card-action-btn');
    receiptBtn.type = 'button';
    receiptBtn.appendChild(createEl('span', '', 'Lihat Struk'));
    receiptBtn.addEventListener('click', function () {
      openReceiptByOrderId(orderId, '');
    });
    card.appendChild(receiptBtn);

    return card;
  }

  function transactionSignature(entry) {
    var order = entry && entry.order ? entry.order : {};
    var payment = entry && entry.payment ? entry.payment : {};
    return JSON.stringify([
      Number(order.id || payment.order_id || 0),
      order.trx_no || '',
      order.order_no || '',
      order.customer_name || '',
      order.table_code || '',
      order.table_label || '',
      order.status || '',
      Number(order.total_int || 0),
      payment.id || 0,
      payment.method || '',
      Number(payment.total_int || 0),
      payment.confirmed_at || '',
      payment.confirmed_by_name || '',
      payment.cash_received_int,
      payment.change_int,
    ]);
  }

  function renderTransactions() {
    if (!state.hasLoadedTrx) return;

    var filtered = state.transactions.filter(function (entry) {
      var order = entry && entry.order ? entry.order : {};
      var payment = entry && entry.payment ? entry.payment : {};
      if (state.trxMethodFilter && payment.method !== state.trxMethodFilter) return false;
      return matchesOrderSearch(order, payment, state.trxSearch);
    });

    trxEmptyEl.hidden = filtered.length !== 0;

    reconcileKeyedList(trxGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (entry) {
        var order = entry && entry.order ? entry.order : {};
        var payment = entry && entry.payment ? entry.payment : {};
        return String(Number(order.id || payment.order_id || payment.id || 0));
      },
      sigFn: transactionSignature,
      buildFn: buildTransactionCard,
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
          btn.appendChild(createEl('span', 'spinner spinner-navy'));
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

  // Payment Drawer
  function openPaymentDrawer(order) {
    if (!order) return;
    closeReceiptDrawer();
    state.selectedBill = order;
    state.selectedMethod = 'Tunai';
    hidePayError();

    paySubtitleEl.textContent = 'Konfirmasi Pembayaran';
    payTitleEl.textContent = order.order_no || ('#' + order.id);
    payTotalDisplayEl.textContent = formatRupiah(order.total_int);

    clearNode(paySummaryEl);
    [
      ['No. Pesanan', order.order_no || '-'],
      ['No. Transaksi', order.trx_no || '-'],
      ['Nama Customer', order.customer_name || '-'],
      ['Meja', tableDisplay(order)],
      ['Status dapur', order.status || '-'],
      ['Waktu pesan', formatDateTime(order.created_at)],
    ].forEach(function (pair) {
      paySummaryEl.appendChild(createEl('dt', '', pair[0]));
      paySummaryEl.appendChild(createEl('dd', '', pair[1]));
    });

    clearNode(payItemsEl);
    var items = Array.isArray(order.items) ? order.items : [];
    items.forEach(function (item) {
      var li = createEl('li', 'line-item');
      var meta = createEl('div', 'line-item-meta');
      meta.appendChild(createEl('strong', '', String(item.qty || 0) + '× ' + String(item.menu_name_snapshot || 'Menu')));

      var details = [];
      if (item.spice_name_snapshot) details.push(String(item.spice_name_snapshot).trim());
      if (Array.isArray(item.addons)) {
        item.addons.forEach(function (a) {
          if (a && a.addon_name_snapshot) details.push('+ ' + String(a.addon_name_snapshot).trim());
        });
      }
      if (details.length > 0) {
        meta.appendChild(createEl('span', 'line-item-sub', details.join(', ')));
      }
      if (item.note && String(item.note).trim() !== '') {
        meta.appendChild(createEl('span', 'line-item-sub', 'Catatan: ' + String(item.note).trim()));
      }
      meta.appendChild(createEl('span', 'line-item-sub', '@ ' + formatRupiah(item.unit_price_int)));

      li.appendChild(meta);
      li.appendChild(createEl('span', 'line-item-price', formatRupiah(item.line_total_int)));
      payItemsEl.appendChild(li);
    });

    cashInput.value = '';
    manualVerifyCheckbox.checked = false;
    selectPaymentMethod('Tunai');

    paymentDrawerEl.hidden = false;
    syncDrawerScrim();
    cashInput.focus();
  }

  function closePaymentDrawer() {
    state.selectedBill = null;
    paymentDrawerEl.hidden = true;
    hidePayError();
    syncDrawerScrim();
  }

  function selectPaymentMethod(method) {
    state.selectedMethod = method;
    payMethodBtns.forEach(function (btn) {
      var active = btn.getAttribute('data-pay-method') === method;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    var isCash = method === 'Tunai';
    payCashPanel.hidden = !isCash;
    payManualPanel.hidden = isCash;

    if (!isCash) {
      manualVerifyCheckbox.checked = false;
      if (method === 'QRIS') {
        manualWarningTitle.textContent = 'Verifikasi QRIS Manual Wajib';
        manualWarningDesc.textContent = 'Periksa mutasi atau layar notifikasi QRIS merchant terlebih dahulu sebelum mengonfirmasi.';
        manualVerifyLabel.textContent = 'Saya sudah memverifikasi dana pembayaran QRIS telah masuk.';
      } else {
        manualWarningTitle.textContent = 'Verifikasi Mesin EDC Wajib';
        manualWarningDesc.textContent = 'Pastikan transaksi kartu pada mesin EDC berhasil dan struk EDC sudah tercetak.';
        manualVerifyLabel.textContent = 'Saya sudah memverifikasi transaksi debit/EDC telah berhasil.';
      }
    }

    hidePayError();
    updatePaymentFormState();
  }

  function parseCashDigits(raw) {
    var digits = String(raw || '').replace(/[^\d]/g, '');
    if (digits === '') return null;
    var parsed = Number(digits);
    if (!Number.isSafeInteger(parsed) || parsed < 0) return null;
    return parsed;
  }

  function updatePaymentFormState() {
    var order = state.selectedBill;
    if (!order) {
      payConfirmBtn.disabled = true;
      return;
    }

    var orderId = Number(order.id || 0);
    var total = Math.trunc(Number(order.total_int || 0));
    var busy = state.inFlightOrders.has(orderId);

    payConfirmSpinner.hidden = !busy;
    payConfirmLabel.textContent = busy ? 'Memproses...' : 'Konfirmasi Pembayaran';

    if (state.selectedMethod === 'Tunai') {
      var received = parseCashDigits(cashInput.value);
      cashChangeBox.classList.remove('is-ok', 'is-short');
      if (received === null) {
        cashChangeValue.textContent = formatRupiah(0);
        payConfirmBtn.disabled = true;
      } else if (received < total) {
        cashChangeBox.classList.add('is-short');
        cashChangeValue.textContent = 'Kurang ' + formatRupiah(total - received);
        payConfirmBtn.disabled = true;
      } else {
        cashChangeBox.classList.add('is-ok');
        cashChangeValue.textContent = formatRupiah(received - total);
        payConfirmBtn.disabled = busy;
      }
    } else {
      payConfirmBtn.disabled = busy || !manualVerifyCheckbox.checked;
    }
  }

  async function submitPayment() {
    var order = state.selectedBill;
    if (!order) return;

    var orderId = Number(order.id || 0);
    if (orderId <= 0 || state.inFlightOrders.has(orderId)) return;

    var total = Math.trunc(Number(order.total_int || 0));
    var method = state.selectedMethod;
    var body = { method: method };

    if (method === 'Tunai') {
      var received = parseCashDigits(cashInput.value);
      if (received === null) {
        showPayError('Nominal uang tunai wajib diisi angka bulat Rupiah tanpa titik atau desimal.');
        return;
      }
      if (received < total) {
        showPayError('Uang tunai yang diterima kurang dari total tagihan.');
        return;
      }
      body.cash_received_int = received;
    } else {
      if (!manualVerifyCheckbox.checked) {
        showPayError('Centang konfirmasi verifikasi manual terlebih dahulu.');
        return;
      }
      body.manual_verified = true;
    }

    hidePayError();
    state.inFlightOrders.add(orderId);
    updatePaymentFormState();
    renderBills();
    renderOrders();

    try {
      var res = await window.RestoApi.post('/api/cashier/orders/' + orderId + '/pay', body);
      if (!res.ok) {
        if (res.status === 401) {
          redirectToLogin();
          return;
        }
        showPayError(res.error || 'Gagal mengonfirmasi pembayaran.');
        if (res.status === 409) {
          await Promise.all([fetchBills(true, true), fetchTransactions(true, true)]);
        }
        return;
      }

      var receipt = res.data || {};
      var payInfo = receipt.payment || {};
      var ordInfo = receipt.order || {};
      var bannerParts = ['Pembayaran berhasil (' + String(payInfo.method || method) + ')'];
      if (payInfo.method === 'Tunai' && payInfo.change_int !== null && payInfo.change_int !== undefined) {
        bannerParts.push('Kembalian ' + formatRupiah(payInfo.change_int));
      }
      if (ordInfo.table_status === 'Tersedia' && ordInfo.table_code) {
        bannerParts.push('Sesi meja ' + String(ordInfo.table_code) + ' ditutup & Tersedia');
      }

      closePaymentDrawer();
      showReceiptPayload(receipt, bannerParts.join(' · '));
      showToast('Pembayaran ' + String(ordInfo.order_no || ('#' + orderId)) + ' berhasil dikonfirmasi.');
      await refreshActiveData(true, true);
    } catch (_err) {
      showPayError('Tidak dapat terhubung ke server saat memproses pembayaran.');
    } finally {
      state.inFlightOrders.delete(orderId);
      updatePaymentFormState();
      renderBills();
      renderOrders();
    }
  }

  // Receipt Drawer
  async function openReceiptByOrderId(orderId, bannerText) {
    if (!orderId) return;
    closePaymentDrawer();
    state.activeReceiptOrderId = orderId;
    receiptHeadingEl.textContent = '#' + orderId;
    receiptBannerEl.hidden = true;
    receiptBannerEl.textContent = '';
    receiptSheetEl.hidden = true;
    receiptLoadingEl.hidden = false;
    receiptPrintBtn.disabled = true;
    receiptDrawerEl.hidden = false;
    syncDrawerScrim();
    receiptCloseBtn.focus();

    try {
      var res = await window.RestoApi.get('/api/cashier/orders/' + orderId + '/receipt');
      if (!res.ok) {
        if (res.status === 401) {
          redirectToLogin();
          return;
        }
        showError(res.error || 'Gagal memuat struk pembayaran.');
        closeReceiptDrawer();
        return;
      }

      if (state.activeReceiptOrderId !== orderId) return;
      showReceiptPayload(res.data || {}, bannerText);
    } catch (_err) {
      showError('Tidak dapat memuat struk karena gangguan jaringan.');
      closeReceiptDrawer();
    }
  }

  function showReceiptPayload(payload, bannerText) {
    var restaurant = payload.restaurant || {};
    var order = payload.order || {};
    var payment = payload.payment || {};
    state.activeReceiptOrderId = Number(order.id || payment.order_id || 0);

    receiptHeadingEl.textContent = order.trx_no || order.order_no || 'Struk';
    receiptLoadingEl.hidden = true;

    if (bannerText) {
      receiptBannerEl.textContent = bannerText;
      receiptBannerEl.hidden = false;
    } else {
      receiptBannerEl.textContent = '';
      receiptBannerEl.hidden = true;
    }

    clearNode(receiptSheetEl);

    var head = createEl('div', 'receipt-head');
    if (isSafeImageUrl(restaurant.logo_path)) {
      var logo = document.createElement('img');
      logo.className = 'receipt-logo';
      logo.src = restaurant.logo_path.trim();
      logo.alt = 'Logo ' + String(restaurant.name || 'Restoran');
      head.appendChild(logo);
    }
    head.appendChild(createEl('h3', 'receipt-store-name', restaurant.name || 'Restoran'));
    if (restaurant.address) {
      head.appendChild(createEl('p', 'receipt-store-addr', restaurant.address));
    }
    receiptSheetEl.appendChild(head);

    var meta = createEl('div', 'receipt-meta');
    [
      ['No. Transaksi', order.trx_no || '-'],
      ['No. Pesanan', order.order_no || '-'],
      ['Customer', order.customer_name || '-'],
      ['Meja', tableDisplay(order)],
      ['Waktu Bayar', formatDateTime(payment.confirmed_at)],
      ['Kasir', String(payment.confirmed_by_name || '-') + (payment.confirmed_by_role ? ' (' + payment.confirmed_by_role + ')' : '')],
    ].forEach(function (pair) {
      var row = createEl('div', 'receipt-line');
      row.appendChild(createEl('span', '', pair[0]));
      row.appendChild(createEl('strong', '', pair[1]));
      meta.appendChild(row);
    });
    receiptSheetEl.appendChild(meta);

    var itemsBox = createEl('div', 'receipt-items');
    var items = Array.isArray(order.items) ? order.items : [];
    items.forEach(function (item) {
      var itemWrap = createEl('div', 'receipt-item-row');
      var topLine = createEl('div', 'receipt-line');
      topLine.appendChild(createEl('span', '', String(item.qty || 0) + '× ' + String(item.menu_name_snapshot || 'Menu')));
      topLine.appendChild(createEl('strong', '', formatRupiah(item.line_total_int)));
      itemWrap.appendChild(topLine);

      var subParts = ['@ ' + formatRupiah(item.unit_price_int)];
      if (item.spice_name_snapshot) subParts.push(String(item.spice_name_snapshot).trim());
      if (Array.isArray(item.addons)) {
        item.addons.forEach(function (a) {
          if (a && a.addon_name_snapshot) subParts.push('+ ' + String(a.addon_name_snapshot).trim());
        });
      }
      itemWrap.appendChild(createEl('span', 'receipt-line-sub', subParts.join(' · ')));

      if (item.note && String(item.note).trim() !== '') {
        itemWrap.appendChild(createEl('span', 'receipt-line-sub', 'Catatan: ' + String(item.note).trim()));
      }
      itemsBox.appendChild(itemWrap);
    });
    receiptSheetEl.appendChild(itemsBox);

    var totals = createEl('div', 'receipt-totals');
    var grandRow = createEl('div', 'receipt-line receipt-grand-total');
    grandRow.appendChild(createEl('span', '', 'TOTAL'));
    grandRow.appendChild(createEl('span', '', formatRupiah(payment.total_int || order.total_int)));
    totals.appendChild(grandRow);

    var methodRow = createEl('div', 'receipt-line');
    methodRow.appendChild(createEl('span', '', 'Metode'));
    methodRow.appendChild(createEl('strong', '', String(payment.method || '-')));
    totals.appendChild(methodRow);

    if (payment.method === 'Tunai') {
      var receivedRow = createEl('div', 'receipt-line');
      receivedRow.appendChild(createEl('span', '', 'Uang diterima'));
      receivedRow.appendChild(createEl('span', '', formatRupiah(payment.cash_received_int || 0)));
      totals.appendChild(receivedRow);

      var changeRow = createEl('div', 'receipt-line');
      changeRow.appendChild(createEl('span', '', 'Kembalian'));
      changeRow.appendChild(createEl('strong', '', formatRupiah(payment.change_int || 0)));
      totals.appendChild(changeRow);
    }

    receiptSheetEl.appendChild(totals);

    if (restaurant.receipt_note) {
      receiptSheetEl.appendChild(createEl('p', 'receipt-note', restaurant.receipt_note));
    }

    receiptSheetEl.hidden = false;
    receiptPrintBtn.disabled = false;
    receiptDrawerEl.hidden = false;
    syncDrawerScrim();
    receiptPrintBtn.focus();
  }

  function closeReceiptDrawer() {
    state.activeReceiptOrderId = null;
    receiptDrawerEl.hidden = true;
    receiptBannerEl.hidden = true;
    syncDrawerScrim();
  }

  // Notifications Actions
  async function markNotificationRead(id) {
    if (!id || state.inFlightNotifs.has(id)) return;
    state.inFlightNotifs.add(id);
    renderNotifications();
    renderNotifPopover();

    try {
      var res = await window.RestoApi.post('/api/cashier/notifications/' + id + '/read', {});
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
        var res = await window.RestoApi.post('/api/cashier/notifications/' + unreadIds[i] + '/read', {});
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

  if (billsSearchInput) {
    billsSearchInput.addEventListener('input', function () {
      state.billsSearch = billsSearchInput.value || '';
      renderBills();
    });
  }

  if (ordersSearchInput) {
    ordersSearchInput.addEventListener('input', function () {
      state.ordersSearch = ordersSearchInput.value || '';
      renderOrders();
    });
  }

  orderStatusFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.ordersStatusFilter = btn.getAttribute('data-order-status-filter') || '';
      orderStatusFilterBtns.forEach(function (item) {
        item.classList.toggle('is-active', item === btn);
      });
      renderOrders();
    });
  });

  if (trxSearchInput) {
    trxSearchInput.addEventListener('input', function () {
      state.trxSearch = trxSearchInput.value || '';
      renderTransactions();
    });
  }

  methodFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.trxMethodFilter = btn.getAttribute('data-method-filter') || '';
      methodFilterBtns.forEach(function (item) {
        item.classList.toggle('is-active', item === btn);
      });
      renderTransactions();
    });
  });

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

  if (drawerScrimEl) {
    drawerScrimEl.addEventListener('click', function () {
      if (!paymentDrawerEl.hidden) closePaymentDrawer();
      if (!receiptDrawerEl.hidden) closeReceiptDrawer();
    });
  }

  if (payCloseBtn) payCloseBtn.addEventListener('click', closePaymentDrawer);
  payMethodBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      selectPaymentMethod(btn.getAttribute('data-pay-method') || 'Tunai');
    });
  });

  if (cashInput) {
    cashInput.addEventListener('input', function () {
      var cleaned = cashInput.value.replace(/[^\d]/g, '');
      if (cashInput.value !== cleaned) {
        cashInput.value = cleaned;
      }
      updatePaymentFormState();
    });
  }

  quickCashBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!state.selectedBill) return;
      var preset = btn.getAttribute('data-quick-cash');
      if (preset === 'exact') {
        cashInput.value = String(Math.trunc(Number(state.selectedBill.total_int || 0)));
      } else {
        cashInput.value = String(preset || '');
      }
      updatePaymentFormState();
      cashInput.focus();
    });
  });

  if (manualVerifyCheckbox) {
    manualVerifyCheckbox.addEventListener('change', updatePaymentFormState);
  }

  if (payConfirmBtn) {
    payConfirmBtn.addEventListener('click', submitPayment);
  }

  if (receiptCloseBtn) receiptCloseBtn.addEventListener('click', closeReceiptDrawer);
  if (receiptDoneBtn) receiptDoneBtn.addEventListener('click', closeReceiptDrawer);
  if (receiptPrintBtn) {
    receiptPrintBtn.addEventListener('click', function () {
      window.print();
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      if (!paymentDrawerEl.hidden) {
        closePaymentDrawer();
      } else if (!receiptDrawerEl.hidden) {
        closeReceiptDrawer();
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

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      pollActiveTab();
    }
  });

  window.addEventListener('pagehide', stopStatusPolling);

  // Init
  initTheme();
  initSidebarCollapse();
  initViewModes();
  switchTab(readTabFromHash(), { skipFetch: true, skipHash: true });
  refreshActiveData(false, true);
  startStatusPolling();
})();
