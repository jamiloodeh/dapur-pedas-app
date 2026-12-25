(function () {
  'use strict';

  var MAX_IMAGE_BYTES = 2 * 1024 * 1024;
  var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  var SVG_NS = 'http://www.w3.org/2000/svg';

  var TAB_TITLES = {
    dashboard: 'Dashboard',
    reports: 'Laporan Penjualan',
    menus: 'Katalog Menu',
    categories: 'Kategori Menu',
    spice: 'Level Pedas',
    addons: 'Add-on & Topping',
    tables: 'Meja & Kode QR',
    staff: 'Akun Staf',
    settings: 'Pengaturan',
    notifications: 'Notifikasi Admin',
  };

  var ICONS = {
    edit: 'M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497zM15 5l4 4',
    trash: 'M10 11v6M14 11v6M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2',
    print: 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z',
    refresh: 'M21 12a9 9 0 1 1-2.64-6.36L21 8M21 3v5h-5',
    key: 'M15 7a4 4 0 1 0-3.87 5L3 20v3h3l1-1v-2h2v-2l3.13-3.13A4 4 0 0 0 15 7z',
    door: 'M10 12h.01M18 20V6a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14M2 20h20',
    check: 'M20 6 9 17l-5-5',
    image: 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM7 9a2 2 0 1 0 4 0a2 2 0 1 0-4 0M21 15l-3.086-3.086a2 2 0 0 0-2.828 0L6 21',
  };

  var state = {
    activeTab: 'dashboard',
    dashboard: null,
    reportPeriod: 'daily',
    reportData: null,
    catalog: { categories: [], menus: [], spice_levels: [], addons: [] },
    menuSearch: '',
    menuCategoryFilter: '',
    tables: [],
    tableSearch: '',
    staff: [],
    staffSearch: '',
    staffRoleFilter: '',
    settings: null,
    notifications: [],
    hasLoadedCatalog: false,
    hasLoadedTables: false,
    hasLoadedStaff: false,
    hasLoadedSettings: false,
    hasLoadedNotifs: false,
    inFlightNotifs: new Set(),
    markingAll: false,
    isLoggingOut: false,
    redirecting: false,
    toastTimer: null,
    formSubmitHandler: null,
    formSaving: false,
    confirmAction: null,
    confirmBusy: false,
    previewObjectUrl: null,
    restaurantName: document.body.getAttribute('data-restaurant') || 'Dapur Pedas',
  };

  // Elements
  var bodyEl = document.body;
  var sidebarEl = document.getElementById('sidebar');
  var navScrimEl = document.getElementById('nav-scrim');
  var openNavBtn = document.getElementById('open-nav-btn');
  var closeNavBtn = document.getElementById('close-nav-btn');
  var sidebarBrandNameEl = document.getElementById('sidebar-brand-name');
  var sidebarUserNameEl = document.getElementById('sidebar-user-name');
  var pageTitleEl = document.getElementById('page-title');
  var lastUpdatedEl = document.getElementById('last-updated');
  var refreshBtn = document.getElementById('refresh-btn');
  var bellBtn = document.getElementById('bell-btn');
  var themeBtn = document.getElementById('theme-btn');
  var logoutBtn = document.getElementById('logout-btn');
  var logoutLabelEl = document.getElementById('logout-label');
  var navNotifBadge = document.getElementById('nav-notif-badge');
  var headerNotifBadge = document.getElementById('header-notif-badge');

  var globalAlertEl = document.getElementById('global-alert');
  var globalAlertTextEl = document.getElementById('global-alert-text');
  var globalAlertCloseBtn = document.getElementById('global-alert-close');
  var toastEl = document.getElementById('status-toast');

  var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-tab]'));
  var panels = {
    dashboard: document.getElementById('panel-dashboard'),
    reports: document.getElementById('panel-reports'),
    menus: document.getElementById('panel-menus'),
    categories: document.getElementById('panel-categories'),
    spice: document.getElementById('panel-spice'),
    addons: document.getElementById('panel-addons'),
    tables: document.getElementById('panel-tables'),
    staff: document.getElementById('panel-staff'),
    settings: document.getElementById('panel-settings'),
    notifications: document.getElementById('panel-notifications'),
  };

  // Dashboard elements
  var dashLoadingEl = document.getElementById('dash-loading');
  var dashContentEl = document.getElementById('dash-content');
  var kpiRevenueEl = document.getElementById('kpi-revenue');
  var kpiTrxEl = document.getElementById('kpi-trx');
  var kpiActiveOrdersEl = document.getElementById('kpi-active-orders');
  var kpiUnpaidEl = document.getElementById('kpi-unpaid');
  var kpiTablesEl = document.getElementById('kpi-tables');
  var qMenungguEl = document.getElementById('q-menunggu');
  var qDiterimaEl = document.getElementById('q-diterima');
  var qDiprosesEl = document.getElementById('q-diproses');
  var qSiapEl = document.getElementById('q-siap');
  var dashMethodsEl = document.getElementById('dash-methods');
  var dashNoteEl = document.getElementById('dash-note');

  // Catalog elements
  var menuSearchInput = document.getElementById('menu-search');
  var addMenuBtn = document.getElementById('add-menu-btn');
  var menuCatChipsEl = document.getElementById('menu-cat-chips');
  var menusLoadingEl = document.getElementById('menus-loading');
  var menusEmptyEl = document.getElementById('menus-empty');
  var menusGridEl = document.getElementById('menus-grid');

  var addCategoryBtn = document.getElementById('add-category-btn');
  var categoriesEmptyEl = document.getElementById('categories-empty');
  var categoriesGridEl = document.getElementById('categories-grid');

  var addSpiceBtn = document.getElementById('add-spice-btn');
  var spiceEmptyEl = document.getElementById('spice-empty');
  var spiceGridEl = document.getElementById('spice-grid');

  var addAddonBtn = document.getElementById('add-addon-btn');
  var addonsEmptyEl = document.getElementById('addons-empty');
  var addonsGridEl = document.getElementById('addons-grid');

  // Tables elements
  var tableSearchInput = document.getElementById('table-search');
  var printAllQrBtn = document.getElementById('print-all-qr-btn');
  var addTableBtn = document.getElementById('add-table-btn');
  var tablesLoadingEl = document.getElementById('tables-loading');
  var tablesEmptyEl = document.getElementById('tables-empty');
  var tablesGridEl = document.getElementById('tables-grid');

  // Staff elements
  var staffSearchInput = document.getElementById('staff-search');
  var addStaffBtn = document.getElementById('add-staff-btn');
  var roleFilterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-role-filter]'));
  var staffLoadingEl = document.getElementById('staff-loading');
  var staffEmptyEl = document.getElementById('staff-empty');
  var staffGridEl = document.getElementById('staff-grid');

  // Reports elements
  var reportPeriodBtns = Array.prototype.slice.call(document.querySelectorAll('[data-report-period]'));
  var reportRangeLabelEl = document.getElementById('report-range-label');
  var reportLoadingEl = document.getElementById('report-loading');
  var reportContentEl = document.getElementById('report-content');
  var repRevenueEl = document.getElementById('rep-revenue');
  var repTrxEl = document.getElementById('rep-trx');
  var repAvgEl = document.getElementById('rep-avg');
  var repMethodsEl = document.getElementById('rep-methods');
  var repTopMenusEl = document.getElementById('rep-top-menus');
  var repTrxEmptyEl = document.getElementById('rep-transactions-empty');
  var repTrxWrapEl = document.getElementById('rep-transactions-wrap');
  var repTrxBodyEl = document.getElementById('rep-transactions-body');
  var repNoteEl = document.getElementById('rep-note');

  // Settings elements
  var settingsLoadingEl = document.getElementById('settings-loading');
  var settingsContentEl = document.getElementById('settings-content');
  var settingsFormEl = document.getElementById('settings-form');
  var settingsAlertEl = document.getElementById('settings-alert');
  var setNameInput = document.getElementById('set-name');
  var setAddressInput = document.getElementById('set-address');
  var setReceiptNoteInput = document.getElementById('set-receipt-note');
  var settingsSaveBtn = document.getElementById('settings-save-btn');

  var profileFormEl = document.getElementById('profile-form');
  var profileAlertEl = document.getElementById('profile-alert');
  var profNameInput = document.getElementById('prof-name');
  var profileSaveBtn = document.getElementById('profile-save-btn');

  var passwordFormEl = document.getElementById('password-form');
  var passwordAlertEl = document.getElementById('password-alert');
  var pwOldInput = document.getElementById('pw-old');
  var pwNewInput = document.getElementById('pw-new');
  var pwConfirmInput = document.getElementById('pw-confirm');
  var passwordSaveBtn = document.getElementById('password-save-btn');

  // Notifications elements
  var markAllReadBtn = document.getElementById('mark-all-read-btn');
  var notifLoadingEl = document.getElementById('notif-loading');
  var notifEmptyEl = document.getElementById('notif-empty');
  var notifListEl = document.getElementById('notif-list');

  // Drawers & Confirm Modal
  var drawerScrimEl = document.getElementById('drawer-scrim');
  var formDrawerEl = document.getElementById('form-drawer');
  var formDrawerSubtitleEl = document.getElementById('form-drawer-subtitle');
  var formDrawerTitleEl = document.getElementById('form-drawer-title');
  var formDrawerCloseBtn = document.getElementById('form-drawer-close');
  var entityFormEl = document.getElementById('entity-form');
  var formDrawerAlertEl = document.getElementById('form-drawer-alert');
  var formDrawerFieldsEl = document.getElementById('form-drawer-fields');
  var formDrawerSaveBtn = document.getElementById('form-drawer-save');
  var formDrawerSpinnerEl = document.getElementById('form-drawer-spinner');
  var formDrawerSaveLabelEl = document.getElementById('form-drawer-save-label');

  var confirmScrimEl = document.getElementById('confirm-scrim');
  var confirmDialogEl = document.getElementById('confirm-dialog');
  var confirmTitleEl = document.getElementById('confirm-title');
  var confirmDescEl = document.getElementById('confirm-desc');
  var confirmAlertEl = document.getElementById('confirm-alert');
  var confirmCancelBtn = document.getElementById('confirm-cancel-btn');
  var confirmOkBtn = document.getElementById('confirm-ok-btn');

  var qrPrintDrawerEl = document.getElementById('qr-print-drawer');
  var qrPrintTitleEl = document.getElementById('qr-print-title');
  var qrPrintCloseBtn = document.getElementById('qr-print-close');
  var qrPrintSheetEl = document.getElementById('qr-print-sheet');
  var qrPrintGoBtn = document.getElementById('qr-print-go');
  var qrPrintDoneBtn = document.getElementById('qr-print-done');

  // Safe DOM helpers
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

  function formatRupiah(value) {
    if (window.RestoApi && typeof window.RestoApi.formatRupiah === 'function') {
      return window.RestoApi.formatRupiah(value);
    }
    return 'Rp ' + Math.trunc(Number(value) || 0).toLocaleString('id-ID');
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

  function updateSyncText() {
    if (lastUpdatedEl) {
      lastUpdatedEl.textContent = 'Diperbarui ' + nowClock();
    }
  }

  function isSafeImageUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== 'string') return false;
    var trimmed = rawUrl.trim();
    if (trimmed === '') return false;
    return /^\/(?!\/)/.test(trimmed) || /^https?:\/\//i.test(trimmed);
  }

  function revokePreviewUrl() {
    if (state.previewObjectUrl) {
      URL.revokeObjectURL(state.previewObjectUrl);
      state.previewObjectUrl = null;
    }
  }

  function redirectToLogin() {
    if (state.redirecting) return;
    state.redirecting = true;
    window.location.replace('/login');
  }

  function showError(msg) {
    globalAlertTextEl.textContent = String(msg || 'Terjadi kesalahan. Silakan coba lagi.');
    globalAlertEl.hidden = false;
  }

  function hideError() {
    globalAlertEl.hidden = true;
    globalAlertTextEl.textContent = '';
  }

  function setInlineAlert(el, msg) {
    if (!el) return;
    if (msg) {
      el.textContent = String(msg);
      el.hidden = false;
    } else {
      el.textContent = '';
      el.hidden = true;
    }
  }

  function showToast(msg) {
    toastEl.textContent = String(msg || '');
    toastEl.hidden = false;
    if (state.toastTimer) clearTimeout(state.toastTimer);
    state.toastTimer = setTimeout(function () {
      toastEl.hidden = true;
    }, 3400);
  }

  function handleApiFailure(res, fallback) {
    if (res && res.status === 401) {
      redirectToLogin();
      return true;
    }
    showError((res && res.error) ? res.error : fallback);
    return false;
  }

  // CSRF helper for FormData multipart requests
  async function getCsrfToken(forceRefresh) {
    if (!forceRefresh) {
      var meta = document.querySelector('meta[name="csrf-token"]');
      var token = meta ? String(meta.getAttribute('content') || '').trim() : '';
      if (token) return token;
    }
    var res = await fetch('/api/auth/csrf', {
      method: 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });
    var body = await res.json().catch(function () { return {}; });
    if (res.ok && body && body.csrf_token) {
      var fresh = String(body.csrf_token);
      var metaEl = document.querySelector('meta[name="csrf-token"]');
      if (metaEl) metaEl.setAttribute('content', fresh);
      return fresh;
    }
    throw new Error('Gagal memuat token keamanan. Muat ulang halaman.');
  }

  async function postFormData(url, formData, retried) {
    var token = await getCsrfToken(Boolean(retried));
    var res = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-Token': token,
      },
      body: formData,
    });
    var data = await res.json().catch(function () {
      return { ok: false, error: 'Respons server tidak dapat dibaca.' };
    });
    if (res.status === 419 && !retried) {
      return postFormData(url, formData, true);
    }
    return {
      ok: res.ok && data && data.ok !== false,
      status: res.status,
      data: data && data.data !== undefined ? data.data : data,
      error: data && data.error ? String(data.error) : '',
    };
  }

  // Vector SVG QR Code generator (using local MIT qrcode.js)
  function buildQrSvg(urlText, ariaLabel) {
    var wrapper = createEl('div', '');
    if (typeof window.qrcode !== 'function') {
      wrapper.textContent = 'Library QR belum termuat.';
      return wrapper;
    }

    var safeText = String(urlText || '').trim();
    if (!safeText) {
      wrapper.textContent = 'URL QR belum tersedia.';
      return wrapper;
    }

    var qr = window.qrcode(0, 'M');
    qr.addData(safeText);
    qr.make();

    var moduleCount = qr.getModuleCount();
    var margin = 2;
    var size = moduleCount + margin * 2;
    var pathParts = [];

    for (var row = 0; row < moduleCount; row++) {
      for (var col = 0; col < moduleCount; col++) {
        if (qr.isDark(row, col)) {
          pathParts.push('M' + (col + margin) + ' ' + (row + margin) + 'h1v1h-1z');
        }
      }
    }

    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('class', 'qr-svg');
    svg.setAttribute('viewBox', '0 0 ' + size + ' ' + size);
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', ariaLabel || 'Kode QR Meja');
    svg.setAttribute('shape-rendering', 'crispEdges');

    var bg = document.createElementNS(SVG_NS, 'rect');
    bg.setAttribute('width', String(size));
    bg.setAttribute('height', String(size));
    bg.setAttribute('fill', '#FFFFFF');
    svg.appendChild(bg);

    var path = document.createElementNS(SVG_NS, 'path');
    path.setAttribute('d', pathParts.join(''));
    path.setAttribute('fill', '#171923');
    svg.appendChild(path);

    return svg;
  }

  // Theme
  function initTheme() {
    var saved = 'light';
    try {
      saved = window.localStorage.getItem('admin_theme') === 'dark' ? 'dark' : 'light';
    } catch (_e) {
      saved = 'light';
    }
    applyTheme(saved);
  }

  function applyTheme(theme) {
    var mode = theme === 'dark' ? 'dark' : 'light';
    bodyEl.setAttribute('data-theme', mode);
    themeBtn.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
    try {
      window.localStorage.setItem('admin_theme', mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // Navigation & Drawers
  function openNavDrawer() {
    sidebarEl.classList.add('is-open');
    navScrimEl.hidden = false;
    openNavBtn.setAttribute('aria-expanded', 'true');
  }

  function closeNavDrawer() {
    sidebarEl.classList.remove('is-open');
    navScrimEl.hidden = true;
    openNavBtn.setAttribute('aria-expanded', 'false');
  }

  function syncDrawerScrim() {
    drawerScrimEl.hidden = formDrawerEl.hidden && qrPrintDrawerEl.hidden;
  }

  function switchTab(tab) {
    if (!TAB_TITLES[tab]) return;
    state.activeTab = tab;
    closeNavDrawer();
    hideError();

    tabButtons.forEach(function (btn) {
      var active = btn.getAttribute('data-tab') === tab;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    Object.keys(panels).forEach(function (key) {
      if (panels[key]) panels[key].hidden = key !== tab;
    });

    pageTitleEl.textContent = TAB_TITLES[tab];
    loadActiveTabData(false);
  }

  function loadActiveTabData(silent) {
    var tab = state.activeTab;
    if (tab === 'dashboard') fetchDashboard(silent);
    else if (tab === 'reports') fetchReport(state.reportPeriod, silent);
    else if (tab === 'menus' || tab === 'categories' || tab === 'spice' || tab === 'addons') fetchCatalog(silent);
    else if (tab === 'tables') fetchTables(silent);
    else if (tab === 'staff') fetchStaff(silent);
    else if (tab === 'settings') fetchSettings(silent);
    else if (tab === 'notifications') fetchNotifications(silent);
  }

  // Form Drawer helpers
  function openFormDrawer(subtitle, title, saveLabel, buildFieldsFn, submitHandler) {
    closeQrPrintDrawer();
    revokePreviewUrl();
    setInlineAlert(formDrawerAlertEl, '');
    clearNode(formDrawerFieldsEl);

    formDrawerSubtitleEl.textContent = subtitle || 'Formulir';
    formDrawerTitleEl.textContent = title || '-';
    formDrawerSaveLabelEl.textContent = saveLabel || 'Simpan';
    formDrawerSpinnerEl.hidden = true;
    formDrawerSaveBtn.disabled = false;
    state.formSaving = false;
    state.formSubmitHandler = submitHandler;

    buildFieldsFn(formDrawerFieldsEl);

    formDrawerEl.hidden = false;
    syncDrawerScrim();
    var firstInput = formDrawerFieldsEl.querySelector('input, select, textarea');
    if (firstInput) firstInput.focus();
  }

  function closeFormDrawer() {
    revokePreviewUrl();
    state.formSubmitHandler = null;
    state.formSaving = false;
    formDrawerEl.hidden = true;
    setInlineAlert(formDrawerAlertEl, '');
    syncDrawerScrim();
  }

  function addFieldGroup(parent, labelText, inputEl, hintText) {
    var wrap = createEl('label', 'field-group');
    wrap.appendChild(createEl('span', 'field-label', labelText));
    wrap.appendChild(inputEl);
    if (hintText) {
      wrap.appendChild(createEl('span', 'field-hint', hintText));
    }
    parent.appendChild(wrap);
    return wrap;
  }

  function addCheckboxField(parent, labelText, checked) {
    var wrap = createEl('label', 'checkbox-card');
    var input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = Boolean(checked);
    wrap.appendChild(input);
    wrap.appendChild(createEl('span', '', labelText));
    parent.appendChild(wrap);
    return input;
  }

  // In-page Confirm Modal
  function openConfirmDialog(title, description, okLabel, onConfirm) {
    state.confirmAction = onConfirm;
    state.confirmBusy = false;
    confirmTitleEl.textContent = title || 'Konfirmasi';
    confirmDescEl.textContent = description || '';
    confirmOkBtn.textContent = okLabel || 'Ya, Lanjutkan';
    confirmOkBtn.disabled = false;
    confirmCancelBtn.disabled = false;
    setInlineAlert(confirmAlertEl, '');
    confirmScrimEl.hidden = false;
    confirmDialogEl.hidden = false;
    confirmCancelBtn.focus();
  }

  function closeConfirmDialog() {
    state.confirmAction = null;
    state.confirmBusy = false;
    confirmScrimEl.hidden = true;
    confirmDialogEl.hidden = true;
    setInlineAlert(confirmAlertEl, '');
  }

  // QR Print Preview Drawer
  function openQrPrintDrawer(tablesToPrint, title) {
    closeFormDrawer();
    clearNode(qrPrintSheetEl);
    var isSingle = tablesToPrint.length === 1;
    qrPrintSheetEl.classList.toggle('is-single', isSingle);
    qrPrintTitleEl.textContent = title || (isSingle ? 'Cetak QR Meja' : 'Cetak Semua QR Meja');

    tablesToPrint.forEach(function (tbl) {
      var card = createEl('article', 'qr-print-card');
      card.appendChild(createEl('span', 'qr-print-brand', state.restaurantName));
      card.appendChild(createEl('h3', 'qr-print-table-code', tbl.table_code || '-'));
      if (tbl.label) {
        card.appendChild(createEl('span', 'qr-print-label', tbl.label));
      }
      var svgWrap = createEl('div', 'qr-print-svg-wrap');
      svgWrap.appendChild(buildQrSvg(tbl.qr_url, 'QR Pemesanan Meja ' + (tbl.table_code || '')));
      card.appendChild(svgWrap);
      card.appendChild(createEl('span', 'qr-print-hint', 'Pindai untuk melihat menu & memesan'));
      card.appendChild(createEl('span', 'qr-print-url', tbl.qr_url || '-'));
      qrPrintSheetEl.appendChild(card);
    });

    qrPrintDrawerEl.hidden = false;
    syncDrawerScrim();
    qrPrintGoBtn.focus();
  }

  function closeQrPrintDrawer() {
    qrPrintDrawerEl.hidden = true;
    syncDrawerScrim();
  }

  // Shared Progress Bars builder
  function renderMethodBars(container, methodsObj) {
    clearNode(container);
    var names = ['Tunai', 'QRIS', 'EDC'];
    var maxTotal = 0;
    names.forEach(function (m) {
      var t = Number((methodsObj && methodsObj[m] && methodsObj[m].total_int) || 0);
      if (t > maxTotal) maxTotal = t;
    });

    names.forEach(function (m) {
      var entry = (methodsObj && methodsObj[m]) || { count: 0, total_int: 0 };
      var total = Number(entry.total_int || 0);
      var count = Number(entry.count || 0);

      var row = createEl('div', 'bar-row');
      var meta = createEl('div', 'bar-meta');
      meta.appendChild(createEl('span', '', m + ' (' + count + ' trx)'));
      meta.appendChild(createEl('strong', '', formatRupiah(total)));
      row.appendChild(meta);

      var prog = document.createElement('progress');
      prog.className = 'bar-progress';
      prog.max = maxTotal > 0 ? maxTotal : 1;
      prog.value = total;
      prog.setAttribute('aria-label', 'Total ' + m);
      row.appendChild(prog);

      container.appendChild(row);
    });
  }

  // Notifications Badge
  function updateNotifBadges(unreadCount) {
    var count = Math.max(0, Number(unreadCount || 0));
    [navNotifBadge, headerNotifBadge].forEach(function (badge) {
      badge.textContent = String(count);
      badge.hidden = count === 0;
    });
    if (markAllReadBtn) {
      var actualUnread = state.notifications.reduce(function (acc, n) {
        return acc + (n && !n.is_read ? 1 : 0);
      }, 0);
      markAllReadBtn.disabled = actualUnread === 0 || state.markingAll;
    }
  }

  // ================= FETCH & RENDER: DASHBOARD =================
  async function fetchDashboard(silent) {
    if (!silent && !state.dashboard) {
      dashLoadingEl.hidden = false;
      dashContentEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/dashboard');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat dashboard.')) {
          dashLoadingEl.hidden = true;
        }
        return;
      }
      state.dashboard = res.data || {};
      dashLoadingEl.hidden = true;
      dashContentEl.hidden = false;
      renderDashboard();
      updateSyncText();
    } catch (_err) {
      dashLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat dashboard.');
    }
  }

  function renderDashboard() {
    var d = state.dashboard || {};
    var kpi = d.kpi || {};
    var q = d.queue || {};

    kpiRevenueEl.textContent = formatRupiah(kpi.today_revenue_int || 0);
    kpiTrxEl.textContent = String(Number(kpi.today_transactions || 0));
    kpiActiveOrdersEl.textContent = String(Number(kpi.active_orders || 0));
    kpiUnpaidEl.textContent = String(Number(kpi.unpaid_orders || 0));
    kpiTablesEl.textContent = String(Number(kpi.active_tables || 0)) + ' / ' + String(Number(kpi.total_tables || 0));

    qMenungguEl.textContent = String(Number(q.menunggu || 0));
    qDiterimaEl.textContent = String(Number(q.diterima || 0));
    qDiprosesEl.textContent = String(Number(q.diproses || 0));
    qSiapEl.textContent = String(Number(q.siap || 0));

    renderMethodBars(dashMethodsEl, d.payment_methods_today || {});

    if (d.schema_limitation_note) {
      dashNoteEl.textContent = String(d.schema_limitation_note);
      dashNoteEl.hidden = false;
    } else {
      dashNoteEl.hidden = true;
    }

    updateNotifBadges(kpi.unread_notifications || 0);
  }

  // ================= FETCH & RENDER: REPORTS =================
  async function fetchReport(period, silent) {
    state.reportPeriod = period || 'daily';
    reportPeriodBtns.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-report-period') === state.reportPeriod);
    });

    if (!silent) {
      reportLoadingEl.hidden = false;
      reportContentEl.hidden = true;
    }

    try {
      var res = await window.RestoApi.get('/api/admin/reports?period=' + encodeURIComponent(state.reportPeriod));
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat laporan penjualan.')) {
          reportLoadingEl.hidden = true;
        }
        return;
      }
      state.reportData = res.data || {};
      reportLoadingEl.hidden = true;
      reportContentEl.hidden = false;
      renderReport();
      updateSyncText();
    } catch (_err) {
      reportLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat laporan.');
    }
  }

  function renderReport() {
    var data = state.reportData || {};
    var summary = data.summary || {};
    var range = data.range || {};

    reportRangeLabelEl.textContent = (range.start && range.end)
      ? formatDateTime(range.start) + ' – ' + formatDateTime(range.end)
      : '';

    repRevenueEl.textContent = formatRupiah(summary.total_revenue_int || 0);
    repTrxEl.textContent = String(Number(summary.total_transactions || 0));
    repAvgEl.textContent = formatRupiah(summary.average_transaction_int || 0);

    renderMethodBars(repMethodsEl, data.payment_methods || {});

    clearNode(repTopMenusEl);
    var topMenus = Array.isArray(data.top_menus) ? data.top_menus : [];
    if (topMenus.length === 0) {
      repTopMenusEl.appendChild(createEl('p', 'empty-inline', 'Belum ada penjualan menu pada periode ini.'));
    } else {
      topMenus.forEach(function (item, idx) {
        var row = createEl('div', 'rank-row');
        var left = createEl('div', 'rank-left');
        left.appendChild(createEl('span', 'rank-num', String(idx + 1)));
        var meta = createEl('div', 'rank-meta');
        meta.appendChild(createEl('strong', '', item.menu_name || '-'));
        meta.appendChild(createEl('span', '', String(Number(item.qty || 0)) + ' porsi terjual'));
        left.appendChild(meta);
        row.appendChild(left);
        row.appendChild(createEl('strong', '', formatRupiah(item.revenue_int || 0)));
        repTopMenusEl.appendChild(row);
      });
    }

    clearNode(repTrxBodyEl);
    var transactions = Array.isArray(data.transactions) ? data.transactions : [];
    if (transactions.length === 0) {
      repTrxEmptyEl.hidden = false;
      repTrxWrapEl.hidden = true;
    } else {
      repTrxEmptyEl.hidden = true;
      repTrxWrapEl.hidden = false;
      transactions.forEach(function (t) {
        var tr = document.createElement('tr');
        tr.appendChild(createEl('td', 'ocr', t.trx_no || '-'));
        tr.appendChild(createEl('td', 'ocr', t.order_no || '-'));
        var mTd = document.createElement('td');
        mTd.appendChild(createEl('span', 'pill pill-cyan', t.method || '-'));
        tr.appendChild(mTd);
        tr.appendChild(createEl('td', '', formatDateTime(t.confirmed_at)));
        tr.appendChild(createEl('td', 'text-right', formatRupiah(t.total_int || 0)));
        repTrxBodyEl.appendChild(tr);
      });
    }

    if (data.schema_limitation_note) {
      repNoteEl.textContent = String(data.schema_limitation_note);
      repNoteEl.hidden = false;
    } else {
      repNoteEl.hidden = true;
    }
  }

  // ================= FETCH & RENDER: CATALOG =================
  async function fetchCatalog(silent) {
    if (!silent && !state.hasLoadedCatalog) {
      menusLoadingEl.hidden = false;
      menusEmptyEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/catalog');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat katalog menu.')) {
          menusLoadingEl.hidden = true;
        }
        return;
      }
      var data = res.data || {};
      state.catalog = {
        categories: Array.isArray(data.categories) ? data.categories : [],
        menus: Array.isArray(data.menus) ? data.menus : [],
        spice_levels: Array.isArray(data.spice_levels) ? data.spice_levels : [],
        addons: Array.isArray(data.addons) ? data.addons : [],
      };
      state.hasLoadedCatalog = true;
      menusLoadingEl.hidden = true;
      renderMenuCategoryChips();
      renderMenus();
      renderCategories();
      renderSpiceLevels();
      renderAddons();
      updateSyncText();
    } catch (_err) {
      menusLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat katalog.');
    }
  }

  function categoryNameById(id) {
    var found = state.catalog.categories.find(function (c) { return Number(c.id) === Number(id); });
    return found ? String(found.name || '-') : '-';
  }

  function renderMenuCategoryChips() {
    clearNode(menuCatChipsEl);
    var allBtn = createEl('button', state.menuCategoryFilter === '' ? 'chip-btn is-active' : 'chip-btn', 'Semua');
    allBtn.type = 'button';
    allBtn.addEventListener('click', function () {
      state.menuCategoryFilter = '';
      renderMenuCategoryChips();
      renderMenus();
    });
    menuCatChipsEl.appendChild(allBtn);

    state.catalog.categories.forEach(function (cat) {
      var cid = String(cat.id);
      var btn = createEl('button', state.menuCategoryFilter === cid ? 'chip-btn is-active' : 'chip-btn', cat.name || '-');
      btn.type = 'button';
      btn.addEventListener('click', function () {
        state.menuCategoryFilter = cid;
        renderMenuCategoryChips();
        renderMenus();
      });
      menuCatChipsEl.appendChild(btn);
    });
  }

  function renderMenus() {
    clearNode(menusGridEl);
    var q = state.menuSearch.trim().toLowerCase();
    var filtered = state.catalog.menus.filter(function (m) {
      if (state.menuCategoryFilter && String(m.category_id) !== state.menuCategoryFilter) return false;
      if (!q) return true;
      return (String(m.name || '') + ' ' + String(m.description || '') + ' ' + categoryNameById(m.category_id)).toLowerCase().indexOf(q) !== -1;
    });

    if (filtered.length === 0) {
      menusEmptyEl.hidden = false;
      return;
    }
    menusEmptyEl.hidden = true;

    filtered.forEach(function (menu) {
      var card = createEl('article', 'entity-card');
      if (isSafeImageUrl(menu.image_path)) {
        var img = document.createElement('img');
        img.className = 'menu-thumb';
        img.src = menu.image_path.trim();
        img.alt = 'Foto ' + String(menu.name || 'Menu');
        img.loading = 'lazy';
        card.appendChild(img);
      } else {
        var ph = createEl('div', 'menu-thumb-empty');
        ph.appendChild(createIcon(ICONS.image));
        ph.appendChild(createEl('span', '', 'Belum ada foto'));
        card.appendChild(ph);
      }

      var head = createEl('div', 'entity-head');
      var tw = createEl('div', 'entity-title-wrap');
      tw.appendChild(createEl('h3', 'entity-title', menu.name || '-'));
      tw.appendChild(createEl('span', 'entity-sub', categoryNameById(menu.category_id)));
      head.appendChild(tw);
      head.appendChild(createEl('span', 'entity-price', formatRupiah(menu.price_int || 0)));
      card.appendChild(head);

      if (menu.description) {
        card.appendChild(createEl('p', 'entity-desc', menu.description));
      }

      var pills = createEl('div', 'pill-row');
      pills.appendChild(createEl('span', menu.is_active ? 'pill pill-ok' : 'pill pill-off', menu.is_active ? 'Aktif' : 'Nonaktif'));
      card.appendChild(pills);

      var actions = createEl('div', 'entity-actions');
      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openMenuForm(menu); });
      actions.appendChild(editBtn);

      var toggleBtn = createEl('button', 'btn btn-secondary btn-sm', menu.is_active ? 'Nonaktifkan' : 'Aktifkan');
      toggleBtn.type = 'button';
      toggleBtn.addEventListener('click', function () { toggleMenuActive(menu); });
      actions.appendChild(toggleBtn);

      var delBtn = createEl('button', 'btn btn-danger btn-sm');
      delBtn.type = 'button';
      delBtn.appendChild(createIcon(ICONS.trash, 'icon-sm'));
      delBtn.appendChild(createEl('span', '', 'Hapus'));
      delBtn.addEventListener('click', function () {
        openConfirmDialog(
          'Hapus Menu?',
          'Menu "' + (menu.name || '') + '" akan dihapus dari katalog.',
          'Hapus Menu',
          async function () {
            var res = await window.RestoApi.request('/api/admin/menus/' + menu.id, { method: 'DELETE' });
            if (!res.ok) return res;
            showToast('Menu berhasil dihapus.');
            await fetchCatalog(true);
            return res;
          }
        );
      });
      actions.appendChild(delBtn);

      card.appendChild(actions);
      menusGridEl.appendChild(card);
    });
  }

  function openMenuForm(existing) {
    if (state.catalog.categories.length === 0) {
      showError('Tambahkan kategori terlebih dahulu sebelum membuat menu.');
      switchTab('categories');
      return;
    }

    var isEdit = Boolean(existing);
    var nameInput = createEl('input', 'input-control');
    nameInput.type = 'text';
    nameInput.maxLength = 120;
    nameInput.required = true;
    nameInput.value = isEdit ? String(existing.name || '') : '';

    var catSelect = createEl('select', 'input-control');
    state.catalog.categories.forEach(function (c) {
      var opt = document.createElement('option');
      opt.value = String(c.id);
      opt.textContent = String(c.name || '-') + (c.is_active ? '' : ' (Nonaktif)');
      if (isEdit && Number(c.id) === Number(existing.category_id)) opt.selected = true;
      catSelect.appendChild(opt);
    });

    var priceInput = createEl('input', 'input-control');
    priceInput.type = 'text';
    priceInput.inputMode = 'numeric';
    priceInput.required = true;
    priceInput.placeholder = 'Contoh: 15000';
    priceInput.value = isEdit ? String(existing.price_int || '') : '';
    priceInput.addEventListener('input', function () {
      priceInput.value = priceInput.value.replace(/[^\d]/g, '');
    });

    var descInput = createEl('textarea', 'input-control textarea-control');
    descInput.rows = 3;
    descInput.value = isEdit ? String(existing.description || '') : '';

    var fileInput = createEl('input', 'input-control');
    fileInput.type = 'file';
    fileInput.accept = 'image/jpeg,image/png,image/webp';

    var previewImg = document.createElement('img');
    previewImg.className = 'img-preview';
    previewImg.alt = 'Pratinjau foto menu';
    if (isEdit && isSafeImageUrl(existing.image_path)) {
      previewImg.src = existing.image_path.trim();
      previewImg.hidden = false;
    } else {
      previewImg.hidden = true;
    }

    fileInput.addEventListener('change', function () {
      revokePreviewUrl();
      var file = fileInput.files && fileInput.files[0];
      if (!file) {
        if (isEdit && isSafeImageUrl(existing.image_path)) {
          previewImg.src = existing.image_path.trim();
          previewImg.hidden = false;
        } else {
          previewImg.hidden = true;
        }
        return;
      }
      state.previewObjectUrl = URL.createObjectURL(file);
      previewImg.src = state.previewObjectUrl;
      previewImg.hidden = false;
    });

    var activeCheckbox = null;

    openFormDrawer(
      isEdit ? 'Ubah Menu' : 'Menu Baru',
      isEdit ? String(existing.name || 'Edit Menu') : 'Tambah Menu',
      isEdit ? 'Simpan Perubahan' : 'Tambah Menu',
      function (container) {
        addFieldGroup(container, 'Foto menu (JPG, PNG, WebP · maks. 2 MB)', fileInput);
        container.appendChild(previewImg);
        addFieldGroup(container, 'Nama menu', nameInput);
        addFieldGroup(container, 'Kategori', catSelect);
        addFieldGroup(container, 'Harga (Rp, angka bulat tanpa titik)', priceInput);
        addFieldGroup(container, 'Deskripsi', descInput);
        activeCheckbox = addCheckboxField(container, 'Menu aktif & tampil di pelanggan', isEdit ? existing.is_active : true);
      },
      async function () {
        var nameVal = nameInput.value.trim();
        var priceVal = priceInput.value.trim();
        if (!nameVal) return { ok: false, error: 'Nama menu wajib diisi.' };
        if (!/^\d+$/.test(priceVal) || Number(priceVal) <= 0) {
          return { ok: false, error: 'Harga harus angka bulat di atas 0 tanpa titik.' };
        }
        var file = fileInput.files && fileInput.files[0];
        if (file) {
          if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
            return { ok: false, error: 'Format foto harus JPG, PNG, atau WebP.' };
          }
          if (file.size > MAX_IMAGE_BYTES) {
            return { ok: false, error: 'Ukuran foto maksimal 2 MB.' };
          }
        }

        var fd = new FormData();
        fd.append('name', nameVal);
        fd.append('category_id', catSelect.value);
        fd.append('price_int', priceVal);
        fd.append('description', descInput.value.trim());
        fd.append('is_active', activeCheckbox.checked ? '1' : '0');
        if (file) fd.append('image', file);

        var url = isEdit ? '/api/admin/menus/' + existing.id : '/api/admin/menus';
        var res = await postFormData(url, fd, false);
        if (res.ok) {
          showToast(isEdit ? 'Menu berhasil diperbarui.' : 'Menu baru berhasil ditambahkan.');
          await fetchCatalog(true);
        }
        return res;
      }
    );
  }

  async function toggleMenuActive(menu) {
    try {
      var res = await window.RestoApi.post('/api/admin/menus/' + menu.id, {
        name: String(menu.name || ''),
        category_id: Number(menu.category_id || 0),
        price_int: String(menu.price_int || 0),
        description: String(menu.description || ''),
        is_active: !menu.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status menu.');
        return;
      }
      showToast('Status menu "' + (menu.name || '') + '" diperbarui.');
      await fetchCatalog(true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status menu.');
    }
  }

  function renderCategories() {
    clearNode(categoriesGridEl);
    if (state.catalog.categories.length === 0) {
      categoriesEmptyEl.hidden = false;
      return;
    }
    categoriesEmptyEl.hidden = true;

    state.catalog.categories.forEach(function (cat) {
      var menuCount = state.catalog.menus.filter(function (m) { return Number(m.category_id) === Number(cat.id); }).length;
      var card = createEl('article', 'entity-card');
      var head = createEl('div', 'entity-head');
      var tw = createEl('div', 'entity-title-wrap');
      tw.appendChild(createEl('h3', 'entity-title', cat.name || '-'));
      tw.appendChild(createEl('span', 'entity-sub', 'Urutan: ' + String(cat.sort_order || 0) + ' · ' + menuCount + ' menu'));
      head.appendChild(tw);
      head.appendChild(createEl('span', cat.is_active ? 'pill pill-ok' : 'pill pill-off', cat.is_active ? 'Aktif' : 'Nonaktif'));
      card.appendChild(head);

      var actions = createEl('div', 'entity-actions');
      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openCategoryForm(cat); });
      actions.appendChild(editBtn);

      var delBtn = createEl('button', 'btn btn-danger btn-sm');
      delBtn.type = 'button';
      delBtn.appendChild(createIcon(ICONS.trash, 'icon-sm'));
      delBtn.appendChild(createEl('span', '', 'Hapus'));
      delBtn.addEventListener('click', function () {
        openConfirmDialog(
          'Hapus Kategori?',
          'Kategori "' + (cat.name || '') + '" akan dihapus jika tidak sedang dipakai menu.',
          'Hapus',
          async function () {
            var res = await window.RestoApi.request('/api/admin/categories/' + cat.id, { method: 'DELETE' });
            if (!res.ok) return res;
            showToast('Kategori berhasil dihapus.');
            await fetchCatalog(true);
            return res;
          }
        );
      });
      actions.appendChild(delBtn);

      card.appendChild(actions);
      categoriesGridEl.appendChild(card);
    });
  }

  function openCategoryForm(existing) {
    var isEdit = Boolean(existing);
    var nameInput = createEl('input', 'input-control');
    nameInput.type = 'text';
    nameInput.maxLength = 60;
    nameInput.required = true;
    nameInput.value = isEdit ? String(existing.name || '') : '';

    var sortInput = createEl('input', 'input-control');
    sortInput.type = 'number';
    sortInput.min = '0';
    sortInput.value = isEdit ? String(existing.sort_order || 0) : '0';

    var activeCheckbox = null;
    openFormDrawer(
      'Kategori Menu',
      isEdit ? 'Edit Kategori' : 'Tambah Kategori',
      'Simpan',
      function (container) {
        addFieldGroup(container, 'Nama kategori', nameInput);
        addFieldGroup(container, 'Urutan tampil', sortInput);
        activeCheckbox = addCheckboxField(container, 'Kategori aktif', isEdit ? existing.is_active : true);
      },
      async function () {
        var url = isEdit ? '/api/admin/categories/' + existing.id : '/api/admin/categories';
        var res = await window.RestoApi.post(url, {
          name: nameInput.value.trim(),
          sort_order: Number(sortInput.value || 0),
          is_active: activeCheckbox.checked,
        });
        if (res.ok) {
          showToast(isEdit ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
          await fetchCatalog(true);
        }
        return res;
      }
    );
  }

  function renderSpiceLevels() {
    clearNode(spiceGridEl);
    if (state.catalog.spice_levels.length === 0) {
      spiceEmptyEl.hidden = false;
      return;
    }
    spiceEmptyEl.hidden = true;

    state.catalog.spice_levels.forEach(function (sp) {
      var card = createEl('article', 'entity-card');
      var head = createEl('div', 'entity-head');
      var tw = createEl('div', 'entity-title-wrap');
      tw.appendChild(createEl('h3', 'entity-title', sp.name || '-'));
      tw.appendChild(createEl('span', 'entity-sub', 'Urutan: ' + String(sp.sort_order || 0)));
      head.appendChild(tw);
      head.appendChild(createEl('span', 'entity-price', '+ ' + formatRupiah(sp.extra_price_int || 0)));
      card.appendChild(head);

      var pills = createEl('div', 'pill-row');
      pills.appendChild(createEl('span', sp.is_active ? 'pill pill-ok' : 'pill pill-off', sp.is_active ? 'Aktif' : 'Nonaktif'));
      card.appendChild(pills);

      var actions = createEl('div', 'entity-actions');
      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openSpiceForm(sp); });
      actions.appendChild(editBtn);

      card.appendChild(actions);
      spiceGridEl.appendChild(card);
    });
  }

  function openSpiceForm(existing) {
    var isEdit = Boolean(existing);
    var nameInput = createEl('input', 'input-control');
    nameInput.type = 'text';
    nameInput.maxLength = 60;
    nameInput.required = true;
    nameInput.value = isEdit ? String(existing.name || '') : '';

    var priceInput = createEl('input', 'input-control');
    priceInput.type = 'text';
    priceInput.inputMode = 'numeric';
    priceInput.value = isEdit ? String(existing.extra_price_int || 0) : '0';
    priceInput.addEventListener('input', function () {
      priceInput.value = priceInput.value.replace(/[^\d]/g, '');
    });

    var sortInput = createEl('input', 'input-control');
    sortInput.type = 'number';
    sortInput.min = '0';
    sortInput.value = isEdit ? String(existing.sort_order || 0) : '0';

    var activeCheckbox = null;
    openFormDrawer(
      'Level Pedas',
      isEdit ? 'Edit Level Pedas' : 'Tambah Level Pedas',
      'Simpan',
      function (container) {
        addFieldGroup(container, 'Nama level pedas', nameInput);
        addFieldGroup(container, 'Tambahan harga (Rp, angka bulat)', priceInput);
        addFieldGroup(container, 'Urutan tampil', sortInput);
        activeCheckbox = addCheckboxField(container, 'Level pedas aktif', isEdit ? existing.is_active : true);
      },
      async function () {
        var url = isEdit ? '/api/admin/spice-levels/' + existing.id : '/api/admin/spice-levels';
        var res = await window.RestoApi.post(url, {
          name: nameInput.value.trim(),
          extra_price_int: priceInput.value.trim() || '0',
          sort_order: Number(sortInput.value || 0),
          is_active: activeCheckbox.checked,
        });
        if (res.ok) {
          showToast(isEdit ? 'Level pedas diperbarui.' : 'Level pedas ditambahkan.');
          await fetchCatalog(true);
        }
        return res;
      }
    );
  }

  function renderAddons() {
    clearNode(addonsGridEl);
    if (state.catalog.addons.length === 0) {
      addonsEmptyEl.hidden = false;
      return;
    }
    addonsEmptyEl.hidden = true;

    state.catalog.addons.forEach(function (addon) {
      var card = createEl('article', 'entity-card');
      var head = createEl('div', 'entity-head');
      head.appendChild(createEl('h3', 'entity-title', addon.name || '-'));
      head.appendChild(createEl('span', 'entity-price', formatRupiah(addon.price_int || 0)));
      card.appendChild(head);

      var pills = createEl('div', 'pill-row');
      pills.appendChild(createEl('span', addon.is_active ? 'pill pill-ok' : 'pill pill-off', addon.is_active ? 'Aktif' : 'Nonaktif'));
      card.appendChild(pills);

      var actions = createEl('div', 'entity-actions');
      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openAddonForm(addon); });
      actions.appendChild(editBtn);

      var delBtn = createEl('button', 'btn btn-danger btn-sm');
      delBtn.type = 'button';
      delBtn.appendChild(createIcon(ICONS.trash, 'icon-sm'));
      delBtn.appendChild(createEl('span', '', 'Hapus'));
      delBtn.addEventListener('click', function () {
        openConfirmDialog(
          'Hapus Add-on?',
          'Add-on "' + (addon.name || '') + '" akan dihapus dari katalog.',
          'Hapus',
          async function () {
            var res = await window.RestoApi.request('/api/admin/addons/' + addon.id, { method: 'DELETE' });
            if (!res.ok) return res;
            showToast('Add-on berhasil dihapus.');
            await fetchCatalog(true);
            return res;
          }
        );
      });
      actions.appendChild(delBtn);

      card.appendChild(actions);
      addonsGridEl.appendChild(card);
    });
  }

  function openAddonForm(existing) {
    var isEdit = Boolean(existing);
    var nameInput = createEl('input', 'input-control');
    nameInput.type = 'text';
    nameInput.maxLength = 80;
    nameInput.required = true;
    nameInput.value = isEdit ? String(existing.name || '') : '';

    var priceInput = createEl('input', 'input-control');
    priceInput.type = 'text';
    priceInput.inputMode = 'numeric';
    priceInput.value = isEdit ? String(existing.price_int || 0) : '0';
    priceInput.addEventListener('input', function () {
      priceInput.value = priceInput.value.replace(/[^\d]/g, '');
    });

    var activeCheckbox = null;
    openFormDrawer(
      'Add-on & Topping',
      isEdit ? 'Edit Add-on' : 'Tambah Add-on',
      'Simpan',
      function (container) {
        addFieldGroup(container, 'Nama add-on', nameInput);
        addFieldGroup(container, 'Harga (Rp, angka bulat)', priceInput);
        activeCheckbox = addCheckboxField(container, 'Add-on aktif', isEdit ? existing.is_active : true);
      },
      async function () {
        var url = isEdit ? '/api/admin/addons/' + existing.id : '/api/admin/addons';
        var res = await window.RestoApi.post(url, {
          name: nameInput.value.trim(),
          price_int: priceInput.value.trim() || '0',
          is_active: activeCheckbox.checked,
        });
        if (res.ok) {
          showToast(isEdit ? 'Add-on diperbarui.' : 'Add-on ditambahkan.');
          await fetchCatalog(true);
        }
        return res;
      }
    );
  }

  // ================= FETCH & RENDER: TABLES & QR =================
  async function fetchTables(silent) {
    if (!silent && !state.hasLoadedTables) {
      tablesLoadingEl.hidden = false;
      tablesEmptyEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/tables');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat daftar meja.')) {
          tablesLoadingEl.hidden = true;
        }
        return;
      }
      state.tables = Array.isArray(res.data) ? res.data : [];
      state.hasLoadedTables = true;
      tablesLoadingEl.hidden = true;
      renderTables();
      updateSyncText();
    } catch (_err) {
      tablesLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat data meja.');
    }
  }

  function renderTables() {
    clearNode(tablesGridEl);
    var q = state.tableSearch.trim().toLowerCase();
    var filtered = state.tables.filter(function (t) {
      if (!q) return true;
      return (String(t.table_code || '') + ' ' + String(t.label || '') + ' ' + String(t.status || '')).toLowerCase().indexOf(q) !== -1;
    });

    printAllQrBtn.disabled = state.tables.length === 0;
    if (filtered.length === 0) {
      tablesEmptyEl.hidden = false;
      return;
    }
    tablesEmptyEl.hidden = true;

    filtered.forEach(function (tbl) {
      var card = createEl('article', 'entity-card');
      var head = createEl('div', 'entity-head');
      var tw = createEl('div', 'entity-title-wrap');
      tw.appendChild(createEl('h3', 'entity-title ocr', tbl.table_code || '-'));
      tw.appendChild(createEl('span', 'entity-sub', tbl.label || 'Tanpa label'));
      head.appendChild(tw);

      var statusClass = tbl.status === 'Tersedia' ? 'pill pill-ok' : (tbl.status === 'Aktif' ? 'pill pill-info' : 'pill pill-off');
      head.appendChild(createEl('span', statusClass, String(tbl.status || '-')));
      card.appendChild(head);

      var qrBox = createEl('div', 'qr-box');
      qrBox.appendChild(buildQrSvg(tbl.qr_url, 'Kode QR Meja ' + (tbl.table_code || '')));
      card.appendChild(qrBox);

      card.appendChild(createEl('div', 'qr-url', tbl.qr_url || '-'));

      var actions = createEl('div', 'entity-actions');

      var printBtn = createEl('button', 'btn btn-primary btn-sm');
      printBtn.type = 'button';
      printBtn.appendChild(createIcon(ICONS.print, 'icon-sm'));
      printBtn.appendChild(createEl('span', '', 'Cetak QR'));
      printBtn.addEventListener('click', function () {
        openQrPrintDrawer([tbl], 'Cetak QR Meja ' + (tbl.table_code || ''));
      });
      actions.appendChild(printBtn);

      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openTableForm(tbl); });
      actions.appendChild(editBtn);

      var regenBtn = createEl('button', 'btn btn-warn btn-sm');
      regenBtn.type = 'button';
      regenBtn.appendChild(createIcon(ICONS.refresh, 'icon-sm'));
      regenBtn.appendChild(createEl('span', '', 'Buat Ulang QR'));
      regenBtn.addEventListener('click', function () {
        openConfirmDialog(
          'Buat Ulang Token QR?',
          'QR lama untuk meja "' + (tbl.table_code || '') + '" tidak akan berlaku lagi setelah token baru dibuat. Pastikan Anda mencetak dan menempel QR terbaru di meja.',
          'Buat Ulang Token',
          async function () {
            var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id + '/qr-regenerate', {});
            if (!res.ok) return res;
            showToast('Token QR meja ' + (tbl.table_code || '') + ' berhasil diperbarui.');
            await fetchTables(true);
            return res;
          }
        );
      });
      actions.appendChild(regenBtn);

      if (tbl.status === 'Aktif') {
        var closeBtn = createEl('button', 'btn btn-danger btn-sm');
        closeBtn.type = 'button';
        closeBtn.appendChild(createIcon(ICONS.door, 'icon-sm'));
        closeBtn.appendChild(createEl('span', '', 'Tutup Sesi'));
        closeBtn.addEventListener('click', function () {
          openConfirmDialog(
            'Tutup Sesi Meja?',
            'Sesi aktif pada meja "' + (tbl.table_code || '') + '" akan ditutup dan meja dikembalikan ke Tersedia bila tidak ada tagihan belum dibayar.',
            'Tutup Sesi',
            async function () {
              var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id + '/close-session', {});
              if (!res.ok) return res;
              showToast('Sesi meja ' + (tbl.table_code || '') + ' berhasil ditutup.');
              await fetchTables(true);
              return res;
            }
          );
        });
        actions.appendChild(closeBtn);
      }

      card.appendChild(actions);
      tablesGridEl.appendChild(card);
    });
  }

  function openTableForm(existing) {
    var isEdit = Boolean(existing);
    var codeInput = createEl('input', 'input-control ocr');
    codeInput.type = 'text';
    codeInput.maxLength = 20;
    codeInput.required = true;
    codeInput.placeholder = 'Contoh: M01';
    codeInput.value = isEdit ? String(existing.table_code || '') : '';

    var labelInput = createEl('input', 'input-control');
    labelInput.type = 'text';
    labelInput.maxLength = 120;
    labelInput.placeholder = 'Contoh: Meja 01 (Indoor)';
    labelInput.value = isEdit ? String(existing.label || '') : '';

    var activeCheckbox = null;
    openFormDrawer(
      'Manajemen Meja',
      isEdit ? 'Edit Meja ' + (existing.table_code || '') : 'Tambah Meja',
      'Simpan',
      function (container) {
        addFieldGroup(container, 'Kode / Nomor meja', codeInput, 'Hanya huruf, angka, "-" atau "_" (maks. 20 karakter).');
        addFieldGroup(container, 'Label meja', labelInput);
        activeCheckbox = addCheckboxField(container, 'Meja aktif untuk pemesanan QR', isEdit ? existing.is_active : true);
      },
      async function () {
        var url = isEdit ? '/api/admin/tables/' + existing.id : '/api/admin/tables';
        var res = await window.RestoApi.post(url, {
          table_code: codeInput.value.trim(),
          label: labelInput.value.trim(),
          is_active: activeCheckbox.checked,
        });
        if (res.ok) {
          showToast(isEdit ? 'Data meja diperbarui.' : 'Meja baru ditambahkan beserta kode QR.');
          await fetchTables(true);
        }
        return res;
      }
    );
  }

  // ================= FETCH & RENDER: STAFF =================
  async function fetchStaff(silent) {
    if (!silent && !state.hasLoadedStaff) {
      staffLoadingEl.hidden = false;
      staffEmptyEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/staff');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat akun staf.')) {
          staffLoadingEl.hidden = true;
        }
        return;
      }
      state.staff = Array.isArray(res.data) ? res.data : [];
      state.hasLoadedStaff = true;
      staffLoadingEl.hidden = true;
      renderStaff();
      updateSyncText();
    } catch (_err) {
      staffLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat akun staf.');
    }
  }

  function renderStaff() {
    clearNode(staffGridEl);
    var q = state.staffSearch.trim().toLowerCase();
    var filtered = state.staff.filter(function (u) {
      if (state.staffRoleFilter && u.role !== state.staffRoleFilter) return false;
      if (!q) return true;
      return (String(u.name || '') + ' ' + String(u.username || '') + ' ' + String(u.role || '')).toLowerCase().indexOf(q) !== -1;
    });

    if (filtered.length === 0) {
      staffEmptyEl.hidden = false;
      return;
    }
    staffEmptyEl.hidden = true;

    filtered.forEach(function (user) {
      var card = createEl('article', 'entity-card');
      var head = createEl('div', 'entity-head');
      var tw = createEl('div', 'entity-title-wrap');
      tw.appendChild(createEl('h3', 'entity-title', user.name || '-'));
      tw.appendChild(createEl('span', 'entity-sub ocr', user.username || '-'));
      head.appendChild(tw);
      head.appendChild(createEl('span', user.is_active ? 'pill pill-ok' : 'pill pill-off', user.is_active ? 'Aktif' : 'Nonaktif'));
      card.appendChild(head);

      var pills = createEl('div', 'pill-row');
      var rolePill = user.role === 'Admin' ? 'pill pill-info' : (user.role === 'Kasir' ? 'pill pill-cyan' : 'pill pill-warn');
      pills.appendChild(createEl('span', rolePill, user.role || '-'));
      card.appendChild(pills);

      var actions = createEl('div', 'entity-actions');
      var editBtn = createEl('button', 'btn btn-secondary btn-sm');
      editBtn.type = 'button';
      editBtn.appendChild(createIcon(ICONS.edit, 'icon-sm'));
      editBtn.appendChild(createEl('span', '', 'Edit'));
      editBtn.addEventListener('click', function () { openStaffForm(user); });
      actions.appendChild(editBtn);

      var resetBtn = createEl('button', 'btn btn-warn btn-sm');
      resetBtn.type = 'button';
      resetBtn.appendChild(createIcon(ICONS.key, 'icon-sm'));
      resetBtn.appendChild(createEl('span', '', 'Reset Password'));
      resetBtn.addEventListener('click', function () { openResetPasswordForm(user); });
      actions.appendChild(resetBtn);

      card.appendChild(actions);
      staffGridEl.appendChild(card);
    });
  }

  function openStaffForm(existing) {
    var isEdit = Boolean(existing);
    var nameInput = createEl('input', 'input-control');
    nameInput.type = 'text';
    nameInput.maxLength = 100;
    nameInput.required = true;
    nameInput.value = isEdit ? String(existing.name || '') : '';

    var usernameInput = createEl('input', 'input-control ocr');
    usernameInput.type = 'text';
    usernameInput.maxLength = 60;
    usernameInput.autocomplete = 'off';
    usernameInput.required = !isEdit;
    usernameInput.disabled = isEdit;
    usernameInput.value = isEdit ? String(existing.username || '') : '';

    var roleSelect = createEl('select', 'input-control');
    ['Kasir', 'Dapur', 'Admin'].forEach(function (r) {
      var opt = document.createElement('option');
      opt.value = r;
      opt.textContent = r;
      if (isEdit && existing.role === r) opt.selected = true;
      roleSelect.appendChild(opt);
    });

    var pwInput = createEl('input', 'input-control');
    pwInput.type = 'password';
    pwInput.autocomplete = 'new-password';
    pwInput.required = !isEdit;

    var activeCheckbox = null;
    openFormDrawer(
      'Akun Staf',
      isEdit ? 'Edit Staf' : 'Tambah Staf Baru',
      'Simpan',
      function (container) {
        addFieldGroup(container, 'Nama lengkap', nameInput);
        addFieldGroup(container, 'Username', usernameInput, isEdit ? 'Username tidak dapat diubah.' : '3–60 karakter (huruf, angka, titik, "-", "_").');
        addFieldGroup(container, 'Peran (Role)', roleSelect);
        if (!isEdit) {
          addFieldGroup(container, 'Password awal', pwInput);
        } else {
          activeCheckbox = addCheckboxField(container, 'Akun staf aktif', existing.is_active);
        }
      },
      async function () {
        var res;
        if (isEdit) {
          res = await window.RestoApi.post('/api/admin/staff/' + existing.id, {
            name: nameInput.value.trim(),
            role: roleSelect.value,
            is_active: activeCheckbox.checked,
          });
        } else {
          res = await window.RestoApi.post('/api/admin/staff', {
            name: nameInput.value.trim(),
            username: usernameInput.value.trim(),
            role: roleSelect.value,
            password: pwInput.value,
          });
        }
        if (res.ok) {
          showToast(isEdit ? 'Data staf diperbarui.' : 'Akun staf baru berhasil dibuat.');
          await fetchStaff(true);
        }
        return res;
      }
    );
  }

  function openResetPasswordForm(user) {
    var newPw = createEl('input', 'input-control');
    newPw.type = 'password';
    newPw.autocomplete = 'new-password';
    newPw.required = true;

    var confirmPw = createEl('input', 'input-control');
    confirmPw.type = 'password';
    confirmPw.autocomplete = 'new-password';
    confirmPw.required = true;

    openFormDrawer(
      'Keamanan Akun',
      'Reset Password: ' + (user.username || ''),
      'Simpan Password Baru',
      function (container) {
        addFieldGroup(container, 'Password baru', newPw);
        addFieldGroup(container, 'Konfirmasi password baru', confirmPw);
      },
      async function () {
        var res = await window.RestoApi.post('/api/admin/staff/' + user.id + '/reset-password', {
          new_password: newPw.value,
          confirm_password: confirmPw.value,
        });
        if (res.ok) {
          showToast('Password staf "' + (user.username || '') + '" berhasil direset.');
        }
        return res;
      }
    );
  }

  // ================= FETCH & RENDER: SETTINGS =================
  async function fetchSettings(silent) {
    if (!silent && !state.hasLoadedSettings) {
      settingsLoadingEl.hidden = false;
      settingsContentEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/settings');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat pengaturan restoran.')) {
          settingsLoadingEl.hidden = true;
        }
        return;
      }
      state.settings = res.data || {};
      state.hasLoadedSettings = true;
      setNameInput.value = String(state.settings.name || '');
      setAddressInput.value = String(state.settings.address || '');
      setReceiptNoteInput.value = String(state.settings.receipt_note || '');
      settingsLoadingEl.hidden = true;
      settingsContentEl.hidden = false;
      updateSyncText();
    } catch (_err) {
      settingsLoadingEl.hidden = true;
      showError('Gangguan jaringan saat memuat pengaturan.');
    }
  }

  // ================= FETCH & RENDER: NOTIFICATIONS =================
  async function fetchNotifications(silent) {
    if (!silent && !state.hasLoadedNotifs) {
      notifLoadingEl.hidden = false;
      notifEmptyEl.hidden = true;
    }
    try {
      var res = await window.RestoApi.get('/api/admin/notifications?limit=50');
      if (!res.ok) {
        if (!handleApiFailure(res, 'Gagal memuat notifikasi admin.')) {
          notifLoadingEl.hidden = true;
        }
        return;
      }
      state.notifications = Array.isArray(res.data) ? res.data : [];
      state.hasLoadedNotifs = true;
      notifLoadingEl.hidden = true;
      renderNotifications();
      var unread = state.notifications.reduce(function (acc, n) {
        return acc + (n && !n.is_read ? 1 : 0);
      }, 0);
      updateNotifBadges(unread);
      if (state.activeTab === 'notifications') updateSyncText();
    } catch (_err) {
      notifLoadingEl.hidden = true;
      if (!silent) showError('Gangguan jaringan saat memuat notifikasi.');
    }
  }

  function renderNotifications() {
    clearNode(notifListEl);
    if (state.notifications.length === 0) {
      notifEmptyEl.hidden = false;
      return;
    }
    notifEmptyEl.hidden = true;

    state.notifications.forEach(function (notif) {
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

      var btn = createEl('button', isRead ? 'btn btn-secondary btn-sm' : 'btn btn-primary btn-sm');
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
      btn.addEventListener('click', function () { markNotificationRead(id); });

      card.appendChild(body);
      card.appendChild(btn);
      notifListEl.appendChild(card);
    });
  }

  async function markNotificationRead(id) {
    if (!id || state.inFlightNotifs.has(id)) return;
    state.inFlightNotifs.add(id);
    renderNotifications();
    try {
      var res = await window.RestoApi.post('/api/admin/notifications/' + id + '/read', {});
      if (!res.ok) {
        handleApiFailure(res, 'Gagal menandai notifikasi dibaca.');
        return;
      }
      state.notifications = state.notifications.map(function (n) {
        return Number(n.id) === id ? Object.assign({}, n, { is_read: true }) : n;
      });
      var unread = state.notifications.reduce(function (acc, n) {
        return acc + (n && !n.is_read ? 1 : 0);
      }, 0);
      updateNotifBadges(unread);
      renderNotifications();
    } catch (_err) {
      showError('Gangguan jaringan saat menandai notifikasi.');
    } finally {
      state.inFlightNotifs.delete(id);
      renderNotifications();
    }
  }

  async function markAllNotificationsRead() {
    var unreadIds = state.notifications
      .filter(function (n) { return n && !n.is_read; })
      .map(function (n) { return Number(n.id); });
    if (unreadIds.length === 0 || state.markingAll) return;

    state.markingAll = true;
    markAllReadBtn.disabled = true;
    try {
      for (var i = 0; i < unreadIds.length; i++) {
        var res = await window.RestoApi.post('/api/admin/notifications/' + unreadIds[i] + '/read', {});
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
      var unread = state.notifications.reduce(function (acc, n) {
        return acc + (n && !n.is_read ? 1 : 0);
      }, 0);
      updateNotifBadges(unread);
      renderNotifications();
      showToast('Notifikasi berhasil ditandai dibaca.');
    } catch (_err) {
      showError('Gangguan jaringan saat menandai semua notifikasi.');
    } finally {
      state.markingAll = false;
      var remaining = state.notifications.reduce(function (acc, n) {
        return acc + (n && !n.is_read ? 1 : 0);
      }, 0);
      updateNotifBadges(remaining);
    }
  }

  // Logout
  async function handleLogout() {
    if (state.isLoggingOut) return;
    state.isLoggingOut = true;
    logoutBtn.disabled = true;
    logoutLabelEl.textContent = 'Memproses...';
    try {
      var res = await window.RestoApi.post('/api/auth/logout', {});
      if (!res.ok && res.status !== 401) {
        showError(res.error || 'Gagal keluar dari sistem.');
        state.isLoggingOut = false;
        logoutBtn.disabled = false;
        logoutLabelEl.textContent = 'Keluar';
        return;
      }
      redirectToLogin();
    } catch (_err) {
      showError('Tidak dapat terhubung ke server saat keluar.');
      state.isLoggingOut = false;
      logoutBtn.disabled = false;
      logoutLabelEl.textContent = 'Keluar';
    }
  }

  // Event Bindings
  openNavBtn.addEventListener('click', openNavDrawer);
  closeNavBtn.addEventListener('click', closeNavDrawer);
  navScrimEl.addEventListener('click', closeNavDrawer);
  globalAlertCloseBtn.addEventListener('click', hideError);

  tabButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-tab'));
    });
  });

  refreshBtn.addEventListener('click', function () {
    loadActiveTabData(false);
    fetchNotifications(true);
  });

  bellBtn.addEventListener('click', function () {
    switchTab('notifications');
  });

  themeBtn.addEventListener('click', function () {
    applyTheme(bodyEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });

  logoutBtn.addEventListener('click', handleLogout);
  markAllReadBtn.addEventListener('click', markAllNotificationsRead);

  // Catalog bindings
  menuSearchInput.addEventListener('input', function () {
    state.menuSearch = menuSearchInput.value || '';
    renderMenus();
  });
  addMenuBtn.addEventListener('click', function () { openMenuForm(null); });
  addCategoryBtn.addEventListener('click', function () { openCategoryForm(null); });
  addSpiceBtn.addEventListener('click', function () { openSpiceForm(null); });
  addAddonBtn.addEventListener('click', function () { openAddonForm(null); });

  // Tables bindings
  tableSearchInput.addEventListener('input', function () {
    state.tableSearch = tableSearchInput.value || '';
    renderTables();
  });
  addTableBtn.addEventListener('click', function () { openTableForm(null); });
  printAllQrBtn.addEventListener('click', function () {
    if (state.tables.length > 0) {
      openQrPrintDrawer(state.tables, 'Cetak Semua QR Meja (' + state.tables.length + ')');
    }
  });

  // Staff bindings
  staffSearchInput.addEventListener('input', function () {
    state.staffSearch = staffSearchInput.value || '';
    renderStaff();
  });
  roleFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.staffRoleFilter = btn.getAttribute('data-role-filter') || '';
      roleFilterBtns.forEach(function (item) {
        item.classList.toggle('is-active', item === btn);
      });
      renderStaff();
    });
  });
  addStaffBtn.addEventListener('click', function () { openStaffForm(null); });

  // Reports bindings
  reportPeriodBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      fetchReport(btn.getAttribute('data-report-period') || 'daily', false);
    });
  });

  // Settings forms
  settingsFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(settingsAlertEl, '');
    settingsSaveBtn.disabled = true;
    try {
      var res = await window.RestoApi.post('/api/admin/settings', {
        name: setNameInput.value.trim(),
        address: setAddressInput.value.trim(),
        receipt_note: setReceiptNoteInput.value.trim(),
      });
      if (!res.ok) {
        if (res.status === 401) { redirectToLogin(); return; }
        setInlineAlert(settingsAlertEl, res.error || 'Gagal menyimpan pengaturan.');
        return;
      }
      var updated = res.data || {};
      if (updated.name) {
        state.restaurantName = String(updated.name);
        sidebarBrandNameEl.textContent = state.restaurantName;
        bodyEl.setAttribute('data-restaurant', state.restaurantName);
      }
      showToast('Pengaturan restoran berhasil disimpan.');
    } catch (_err) {
      setInlineAlert(settingsAlertEl, 'Gangguan jaringan saat menyimpan pengaturan.');
    } finally {
      settingsSaveBtn.disabled = false;
    }
  });

  profileFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(profileAlertEl, '');
    profileSaveBtn.disabled = true;
    try {
      var res = await window.RestoApi.post('/api/admin/profile', {
        name: profNameInput.value.trim(),
      });
      if (!res.ok) {
        if (res.status === 401) { redirectToLogin(); return; }
        setInlineAlert(profileAlertEl, res.error || 'Gagal menyimpan profil.');
        return;
      }
      if (res.data && res.data.name) {
        sidebarUserNameEl.textContent = String(res.data.name);
      }
      showToast('Profil Anda berhasil diperbarui.');
    } catch (_err) {
      setInlineAlert(profileAlertEl, 'Gangguan jaringan saat menyimpan profil.');
    } finally {
      profileSaveBtn.disabled = false;
    }
  });

  passwordFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(passwordAlertEl, '');
    passwordSaveBtn.disabled = true;
    try {
      var res = await window.RestoApi.post('/api/admin/profile/password', {
        old_password: pwOldInput.value,
        new_password: pwNewInput.value,
        confirm_password: pwConfirmInput.value,
      });
      if (!res.ok) {
        if (res.status === 401) { redirectToLogin(); return; }
        setInlineAlert(passwordAlertEl, res.error || 'Gagal mengubah password.');
        return;
      }
      pwOldInput.value = '';
      pwNewInput.value = '';
      pwConfirmInput.value = '';
      showToast('Password Anda berhasil diubah.');
    } catch (_err) {
      setInlineAlert(passwordAlertEl, 'Gangguan jaringan saat mengubah password.');
    } finally {
      passwordSaveBtn.disabled = false;
    }
  });

  // Form Drawer events
  formDrawerCloseBtn.addEventListener('click', closeFormDrawer);
  drawerScrimEl.addEventListener('click', function () {
    if (!formDrawerEl.hidden) closeFormDrawer();
    if (!qrPrintDrawerEl.hidden) closeQrPrintDrawer();
  });

  entityFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!state.formSubmitHandler || state.formSaving) return;

    state.formSaving = true;
    formDrawerSaveBtn.disabled = true;
    formDrawerSpinnerEl.hidden = false;
    setInlineAlert(formDrawerAlertEl, '');

    try {
      var res = await state.formSubmitHandler();
      if (!res || !res.ok) {
        if (res && res.status === 401) {
          redirectToLogin();
          return;
        }
        setInlineAlert(formDrawerAlertEl, (res && res.error) ? res.error : 'Gagal menyimpan data.');
        return;
      }
      closeFormDrawer();
    } catch (_err) {
      setInlineAlert(formDrawerAlertEl, 'Gangguan jaringan saat menyimpan data.');
    } finally {
      state.formSaving = false;
      formDrawerSaveBtn.disabled = false;
      formDrawerSpinnerEl.hidden = true;
    }
  });

  // Confirm Dialog events
  confirmCancelBtn.addEventListener('click', closeConfirmDialog);
  confirmScrimEl.addEventListener('click', function () {
    if (!state.confirmBusy) closeConfirmDialog();
  });

  confirmOkBtn.addEventListener('click', async function () {
    if (!state.confirmAction || state.confirmBusy) return;
    state.confirmBusy = true;
    confirmOkBtn.disabled = true;
    confirmCancelBtn.disabled = true;
    setInlineAlert(confirmAlertEl, '');
    try {
      var res = await state.confirmAction();
      if (!res || !res.ok) {
        if (res && res.status === 401) {
          redirectToLogin();
          return;
        }
        setInlineAlert(confirmAlertEl, (res && res.error) ? res.error : 'Tindakan gagal dijalankan.');
        return;
      }
      closeConfirmDialog();
    } catch (_err) {
      setInlineAlert(confirmAlertEl, 'Gangguan jaringan saat memproses tindakan.');
    } finally {
      state.confirmBusy = false;
      confirmOkBtn.disabled = false;
      confirmCancelBtn.disabled = false;
    }
  });

  // QR Print Drawer events
  qrPrintCloseBtn.addEventListener('click', closeQrPrintDrawer);
  qrPrintDoneBtn.addEventListener('click', closeQrPrintDrawer);
  qrPrintGoBtn.addEventListener('click', function () {
    window.print();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      if (!confirmDialogEl.hidden) {
        if (!state.confirmBusy) closeConfirmDialog();
      } else if (!formDrawerEl.hidden) {
        closeFormDrawer();
      } else if (!qrPrintDrawerEl.hidden) {
        closeQrPrintDrawer();
      } else if (sidebarEl.classList.contains('is-open')) {
        closeNavDrawer();
      }
    }
  });

  // Init
  initTheme();
  fetchDashboard(false);
  fetchNotifications(true);
})();
