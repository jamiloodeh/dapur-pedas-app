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
    mapPin: 'M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0M12 10m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0',
    receipt: 'M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1ZM8 8h8M8 12h8M8 16h5',
  };

  var state = {
    activeTab: 'dashboard',
    dashboard: null,
    dashPeriod: 'daily',
    dashDate: '',
    dashStartDate: '',
    dashEndDate: '',
    dashSearch: '',
    dashCalYear: 0,
    dashCalMonth: 0,
    dashCustomOpen: false,
    dashCache: {},
    dashSearchTimer: null,
    dashRefreshBusy: false,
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
    settingsCategory: 'restoran',
    logoFile: null,
    logoPreviewUrl: null,
    logoUploading: false,
    logoDeleting: false,
    notifications: [],
    hasLoadedDashboard: false,
    hasLoadedReport: false,
    hasLoadedCatalog: false,
    hasLoadedTables: false,
    hasLoadedStaff: false,
    hasLoadedSettings: false,
    hasLoadedNotifs: false,
    reportCache: {},
    lastFetchedAt: {},
    reqSeq: {
      dashboard: 0,
      reports: 0,
      catalog: 0,
      tables: 0,
      staff: 0,
      settings: 0,
      notifications: 0,
    },
    inFlight: {
      dashboard: null,
      dashboardKey: '',
      reports: null,
      reportPeriod: '',
      catalog: null,
      tables: null,
      staff: null,
      settings: null,
      notifications: null,
    },
    bgFetchCount: 0,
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
    sidebarCollapsed: false,
    notifPopoverOpen: false,
    svgGradSeq: 0,
    viewModes: {
      menus: 'card',
      categories: 'card',
      spice: 'card',
      addons: 'card',
      tables: 'card',
      staff: 'card',
    },
  };

  var VIEW_SCOPES = ['menus', 'categories', 'spice', 'addons', 'tables', 'staff'];
  var DASH_MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  ];
  var DASH_RING_CIRCUMFERENCE = 2 * Math.PI * 34;

  // Elements
  var bodyEl = document.body;
  var sidebarEl = document.getElementById('sidebar');
  var navScrimEl = document.getElementById('nav-scrim');
  var openNavBtn = document.getElementById('open-nav-btn');
  var closeNavBtn = document.getElementById('close-nav-btn');
  var collapseNavBtn = document.getElementById('collapse-nav-btn');
  var collapseNavLabelEl = document.getElementById('collapse-nav-label');
  var sidebarBrandMarkEl = document.getElementById('sidebar-brand-mark');
  var sidebarBrandLogoEl = document.getElementById('sidebar-brand-logo');
  var sidebarBrandFallbackEl = document.getElementById('sidebar-brand-fallback');
  var sidebarBrandNameEl = document.getElementById('sidebar-brand-name');
  var sidebarUserNameEl = document.getElementById('sidebar-user-name');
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
  var navNotifBadge = document.getElementById('nav-notif-badge');
  var headerNotifBadge = document.getElementById('header-notif-badge');
  var viewToggleBtns = Array.prototype.slice.call(document.querySelectorAll('[data-view-scope]'));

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

  // Topbar Dashboard elements
  var dashSearchWrapEl = document.getElementById('dash-search-wrap');
  var dashSearchInput = document.getElementById('dash-search');
  var topbarProfileBtn = document.getElementById('topbar-profile-btn');

  // Dashboard elements
  var dashLoadingEl = document.getElementById('dash-loading');
  var dashContentEl = document.getElementById('dash-content');
  var dashPeriodBtns = Array.prototype.slice.call(document.querySelectorAll('[data-dash-period]'));
  var dashRangeBtn = document.getElementById('dash-range-btn');
  var dashRangeLabelEl = document.getElementById('dash-range-label');
  var dashCustomBarEl = document.getElementById('dash-custom-bar');
  var dashStartDateInput = document.getElementById('dash-start-date');
  var dashEndDateInput = document.getElementById('dash-end-date');
  var dashCancelCustomBtn = document.getElementById('dash-cancel-custom-btn');
  var dashCustomErrorEl = document.getElementById('dash-custom-error');
  var kpiRevenueEl = document.getElementById('kpi-revenue');
  var kpiRevenueDeltaEl = document.getElementById('kpi-revenue-delta');
  var kpiTrxEl = document.getElementById('kpi-trx');
  var kpiTrxDeltaEl = document.getElementById('kpi-trx-delta');
  var kpiActiveOrdersEl = document.getElementById('kpi-active-orders');
  var kpiActiveOrdersSubEl = document.getElementById('kpi-active-orders-sub');
  var kpiUnpaidEl = document.getElementById('kpi-unpaid');
  var kpiUnpaidSubEl = document.getElementById('kpi-unpaid-sub');
  var dashChartTitleEl = document.getElementById('dash-chart-title');
  var dashChartSubEl = document.getElementById('dash-chart-sub');
  var dashChartExpandBtn = document.getElementById('dash-chart-expand-btn');
  var dashChartWrapEl = document.getElementById('dash-chart-wrap');
  var dashChartEmptyEl = document.getElementById('dash-chart-empty');
  var dashCalPrevBtn = document.getElementById('dash-cal-prev');
  var dashCalNextBtn = document.getElementById('dash-cal-next');
  var dashCalTitleEl = document.getElementById('dash-cal-title');
  var dashCalGridEl = document.getElementById('dash-cal-grid');
  var kpiTablesEl = document.getElementById('kpi-tables');
  var dashTablesSubEl = document.getElementById('dash-tables-sub');
  var dashTableRingProgressEl = document.getElementById('dash-table-ring-progress');
  var dashTableRingPctEl = document.getElementById('dash-table-ring-pct');
  var dashRecentSubEl = document.getElementById('dash-recent-sub');
  var dashRecentRefreshBtn = document.getElementById('dash-recent-refresh-btn');
  var dashRecentExpandBtn = document.getElementById('dash-recent-expand-btn');
  var dashRecentEmptyEl = document.getElementById('dash-recent-empty');
  var dashRecentWrapEl = document.getElementById('dash-recent-wrap');
  var dashRecentBodyEl = document.getElementById('dash-recent-body');
  var qMenungguEl = document.getElementById('q-menunggu');
  var qDiterimaEl = document.getElementById('q-diterima');
  var qDiprosesEl = document.getElementById('q-diproses');
  var qSiapEl = document.getElementById('q-siap');
  var dashMethodsTitleEl = document.getElementById('dash-methods-title');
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
  var SETTINGS_CAT_STORAGE_KEY = 'dp_admin_settings_cat';
  var VALID_SETTINGS_CATS = ['restoran', 'struk', 'akun'];
  var settingsLoadingEl = document.getElementById('settings-loading');
  var settingsContentEl = document.getElementById('settings-content');
  var settingsCatBtns = Array.prototype.slice.call(document.querySelectorAll('[data-settings-cat]'));
  var settingsCatPanels = {
    restoran: document.getElementById('settings-cat-restoran'),
    struk: document.getElementById('settings-cat-struk'),
    akun: document.getElementById('settings-cat-akun'),
  };

  var logoAlertEl = document.getElementById('logo-alert');
  var logoPreviewImg = document.getElementById('logo-preview-img');
  var logoPreviewEmpty = document.getElementById('logo-preview-empty');
  var logoFileInput = document.getElementById('logo-file-input');
  var logoFileMetaEl = document.getElementById('logo-file-meta');
  var logoPickLabelEl = document.getElementById('logo-pick-label');
  var logoUploadBtn = document.getElementById('logo-upload-btn');
  var logoUploadSpinner = document.getElementById('logo-upload-spinner');
  var logoUploadLabel = document.getElementById('logo-upload-label');
  var logoCancelPickBtn = document.getElementById('logo-cancel-pick-btn');
  var logoDeleteBtn = document.getElementById('logo-delete-btn');

  var settingsFormEl = document.getElementById('settings-form');
  var settingsAlertEl = document.getElementById('settings-alert');
  var setNameInput = document.getElementById('set-name');
  var setAddressInput = document.getElementById('set-address');
  var setNameCountEl = document.getElementById('set-name-count');
  var setAddressCountEl = document.getElementById('set-address-count');
  var settingsSaveBtn = document.getElementById('settings-save-btn');
  var settingsSaveSpinner = document.getElementById('settings-save-spinner');
  var settingsSaveLabel = document.getElementById('settings-save-label');

  var receiptSettingsFormEl = document.getElementById('receipt-settings-form');
  var receiptSettingsAlertEl = document.getElementById('receipt-settings-alert');
  var receiptSetNameInput = document.getElementById('receipt-set-name');
  var receiptSetAddressInput = document.getElementById('receipt-set-address');
  var setReceiptNoteInput = document.getElementById('set-receipt-note');
  var receiptSetNameCountEl = document.getElementById('receipt-set-name-count');
  var receiptSetAddressCountEl = document.getElementById('receipt-set-address-count');
  var setReceiptNoteCountEl = document.getElementById('set-receipt-note-count');
  var receiptLogoThumb = document.getElementById('receipt-logo-thumb');
  var receiptLogoThumbEmpty = document.getElementById('receipt-logo-thumb-empty');
  var receiptLogoStatusEl = document.getElementById('receipt-logo-status');
  var receiptManageLogoBtn = document.getElementById('receipt-manage-logo-btn');
  var receiptSettingsSaveBtn = document.getElementById('receipt-settings-save-btn');
  var receiptSaveSpinner = document.getElementById('receipt-save-spinner');
  var receiptSaveLabel = document.getElementById('receipt-save-label');
  var receiptPreviewSheetEl = document.getElementById('receipt-preview-sheet');

  var profileFormEl = document.getElementById('profile-form');
  var profileAlertEl = document.getElementById('profile-alert');
  var profNameInput = document.getElementById('prof-name');
  var profileSaveBtn = document.getElementById('profile-save-btn');
  var profileSaveSpinner = document.getElementById('profile-save-spinner');
  var profileSaveLabel = document.getElementById('profile-save-label');

  var passwordFormEl = document.getElementById('password-form');
  var passwordAlertEl = document.getElementById('password-alert');
  var pwOldInput = document.getElementById('pw-old');
  var pwNewInput = document.getElementById('pw-new');
  var pwConfirmInput = document.getElementById('pw-confirm');
  var passwordSaveBtn = document.getElementById('password-save-btn');
  var passwordSaveSpinner = document.getElementById('password-save-spinner');
  var passwordSaveLabel = document.getElementById('password-save-label');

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

  function createSvgEl(tag, attrs, children) {
    var el = document.createElementNS(SVG_NS, tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        if (attrs[k] !== undefined && attrs[k] !== null) {
          el.setAttribute(k, String(attrs[k]));
        }
      });
    }
    if (Array.isArray(children)) {
      children.forEach(function (child) {
        if (child) el.appendChild(child);
      });
    }
    return el;
  }

  function createRkIcon(pathData) {
    return createSvgEl('svg', { viewBox: '0 0 24 24', 'aria-hidden': 'true', class: 'rk-ic' }, [
      createSvgEl('path', { d: pathData }),
    ]);
  }

  function classifyMenuArt(menu) {
    var hay = (String((menu && menu.name) || '') + ' ' + categoryNameById(menu && menu.category_id)).toLowerCase();
    if (/es|teh|kopi|minum|jus|lemon|jeruk|soda|matcha|cokelat|drink|milk/.test(hay)) return 'drink';
    if (/camil|snack|dimsum|pangsit|udang|keju|kentang|lumpia|risol|siomay|kue|roti/.test(hay)) return 'snack';
    return 'mi';
  }

  function classifyCategoryArt(cat) {
    var hay = String((cat && cat.name) || '').toLowerCase();
    if (/minum|es|kopi|teh|jus|drink/.test(hay)) return 'drink';
    if (/camil|snack|goreng|dimsum|kudapan|side/.test(hay)) return 'snack';
    return 'cmi';
  }

  function classifyAddonArt(addon) {
    var hay = String((addon && addon.name) || '').toLowerCase();
    if (/telur|egg|mata sapi/.test(hay)) return 'telur';
    if (/pangsit|dumpling|kerupuk|siomay|bakso/.test(hay)) return 'pangsit';
    return 'snack';
  }

  function rkBgClassForArt(art) {
    if (art === 'mi') return 'rk-bg-mi';
    if (art === 'cmi') return 'rk-bg-cmi';
    if (art === 'snack') return 'rk-bg-snack';
    if (art === 'drink') return 'rk-bg-drink';
    if (art === 'telur') return 'rk-bg-telur';
    if (art === 'pangsit') return 'rk-bg-pangsit';
    return 'rk-bg-cmi';
  }

  function rkBgClassForRole(role) {
    if (role === 'Admin') return 'rk-bg-role-admin';
    if (role === 'Dapur') return 'rk-bg-role-dapur';
    return 'rk-bg-role-kasir';
  }

  function nextSvgGradId(prefix) {
    state.svgGradSeq += 1;
    return prefix + '-' + String(state.svgGradSeq);
  }

  function buildRkArtwork(art, label) {
    var frag = document.createDocumentFragment();
    if (art === 'mi') {
      var gMi = nextSvgGradId('rk-g-mi');
      frag.appendChild(createSvgEl('svg', {
        class: 'rk-af',
        preserveAspectRatio: 'xMidYMin slice',
        viewBox: '0 0 488 650',
        role: 'img',
        'aria-label': label || 'Ilustrasi semangkuk mi pedas',
      }, [
        createSvgEl('defs', {}, [
          createSvgEl('linearGradient', { id: gMi, x1: '0', y1: '0', x2: '0', y2: '1' }, [
            createSvgEl('stop', { offset: '0.48', 'stop-color': '#1c0f08', 'stop-opacity': '0' }),
            createSvgEl('stop', { offset: '0.72', 'stop-color': '#1c0f08', 'stop-opacity': '0.95' }),
          ]),
        ]),
        createSvgEl('rect', { width: '488', height: '650', fill: '#b4532a' }),
        createSvgEl('circle', { cx: '244', cy: '230', r: '175', fill: '#f3ead8' }),
        createSvgEl('circle', { cx: '244', cy: '230', r: '142', fill: '#9c2f17' }),
        createSvgEl('g', { fill: 'none', stroke: '#f2c14e', 'stroke-width': '9', 'stroke-linecap': 'round' }, [
          createSvgEl('path', { d: 'M140 210q40-60 90 0t100-10M130 250q50-50 105 0t120 0M165 295q40-40 85 0t80-10M170 165q35-35 75 0t70 0' }),
        ]),
        createSvgEl('g', { fill: '#7a4a28' }, [
          createSvgEl('circle', { cx: '220', cy: '225', r: '18' }),
          createSvgEl('circle', { cx: '248', cy: '212', r: '15' }),
          createSvgEl('circle', { cx: '250', cy: '240', r: '17' }),
        ]),
        createSvgEl('g', { fill: '#4f8a3a' }, [
          createSvgEl('circle', { cx: '305', cy: '180', r: '14' }),
          createSvgEl('circle', { cx: '325', cy: '200', r: '11' }),
        ]),
        createSvgEl('g', { stroke: '#e0321c', 'stroke-width': '10', 'stroke-linecap': 'round' }, [
          createSvgEl('path', { d: 'M170 250l28 14M300 265l24-18' }),
        ]),
        createSvgEl('rect', { width: '488', height: '650', fill: 'url(#' + gMi + ')' }),
      ]));
      return frag;
    }

    if (art === 'cmi') {
      frag.appendChild(createSvgEl('svg', { class: 'rk-ac', viewBox: '0 0 312 270', role: 'img', 'aria-label': label || 'Ilustrasi Mi' }, [
        createSvgEl('circle', { cx: '156', cy: '115', r: '92', fill: '#f3ead8' }),
        createSvgEl('circle', { cx: '156', cy: '115', r: '72', fill: '#9c2f17' }),
        createSvgEl('path', { d: 'M106 105q20-30 45 0t55-5M100 130q28-25 55 0t55 0', fill: 'none', stroke: '#f2c14e', 'stroke-width': '7', 'stroke-linecap': 'round' }),
      ]));
      frag.appendChild(createEl('div', 'rk-fade'));
      return frag;
    }

    if (art === 'snack') {
      frag.appendChild(createSvgEl('svg', { class: 'rk-ac', viewBox: '0 0 312 270', role: 'img', 'aria-label': label || 'Ilustrasi Camilan' }, [
        createSvgEl('circle', { cx: '125', cy: '115', r: '68', fill: '#e0a458' }),
        createSvgEl('g', { fill: '#5b341c' }, [
          createSvgEl('circle', { cx: '105', cy: '90', r: '9' }),
          createSvgEl('circle', { cx: '140', cy: '105', r: '11' }),
          createSvgEl('circle', { cx: '112', cy: '138', r: '10' }),
        ]),
        createSvgEl('circle', { cx: '205', cy: '145', r: '46', fill: '#f0c27a' }),
        createSvgEl('g', { fill: '#5b341c' }, [
          createSvgEl('circle', { cx: '195', cy: '135', r: '7' }),
          createSvgEl('circle', { cx: '220', cy: '158', r: '8' }),
        ]),
      ]));
      frag.appendChild(createEl('div', 'rk-fade'));
      return frag;
    }

    if (art === 'drink') {
      frag.appendChild(createSvgEl('svg', { class: 'rk-ac', viewBox: '0 0 312 270', role: 'img', 'aria-label': label || 'Ilustrasi Minuman' }, [
        createSvgEl('path', { d: 'M172 70L196 18', stroke: '#E6008D', 'stroke-width': '10', 'stroke-linecap': 'round' }),
        createSvgEl('path', { d: 'M100 62h112l-16 140h-80z', fill: '#eafcff' }),
        createSvgEl('path', { d: 'M108 95h96l-12 100h-72z', fill: '#f59e0b' }),
        createSvgEl('g', { fill: '#ffffff', opacity: '0.6' }, [
          createSvgEl('rect', { x: '125', y: '108', width: '30', height: '30', rx: '6' }),
          createSvgEl('rect', { x: '162', y: '135', width: '26', height: '26', rx: '6' }),
        ]),
      ]));
      frag.appendChild(createEl('div', 'rk-fade'));
      return frag;
    }

    if (art === 'telur') {
      var gEgg = nextSvgGradId('rk-g-egg');
      frag.appendChild(createSvgEl('svg', {
        class: 'rk-af',
        preserveAspectRatio: 'xMidYMin slice',
        viewBox: '0 0 488 650',
        role: 'img',
        'aria-label': label || 'Ilustrasi Telur',
      }, [
        createSvgEl('defs', {}, [
          createSvgEl('linearGradient', { id: gEgg, x1: '0', y1: '0', x2: '0', y2: '1' }, [
            createSvgEl('stop', { offset: '0.48', 'stop-color': '#171923', 'stop-opacity': '0' }),
            createSvgEl('stop', { offset: '0.72', 'stop-color': '#171923' }),
          ]),
        ]),
        createSvgEl('circle', { cx: '244', cy: '230', r: '175', fill: '#f3ead8' }),
        createSvgEl('ellipse', { cx: '244', cy: '230', rx: '120', ry: '135', fill: '#ffffff' }),
        createSvgEl('circle', { cx: '244', cy: '240', r: '62', fill: '#f5a524' }),
        createSvgEl('rect', { width: '488', height: '650', fill: 'url(#' + gEgg + ')' }),
      ]));
      return frag;
    }

    if (art === 'pangsit') {
      var gPg = nextSvgGradId('rk-g-pg');
      frag.appendChild(createSvgEl('svg', {
        class: 'rk-af',
        preserveAspectRatio: 'xMidYMin slice',
        viewBox: '0 0 488 650',
        role: 'img',
        'aria-label': label || 'Ilustrasi Pangsit',
      }, [
        createSvgEl('defs', {}, [
          createSvgEl('linearGradient', { id: gPg, x1: '0', y1: '0', x2: '0', y2: '1' }, [
            createSvgEl('stop', { offset: '0.48', 'stop-color': '#171923', 'stop-opacity': '0' }),
            createSvgEl('stop', { offset: '0.72', 'stop-color': '#171923' }),
          ]),
        ]),
        createSvgEl('circle', { cx: '244', cy: '230', r: '175', fill: '#f3ead8' }),
        createSvgEl('g', { fill: '#e9b45f' }, [
          createSvgEl('path', { d: 'M140 250q20-120 120-60q-30 90-120 60z' }),
          createSvgEl('path', { d: 'M225 175q110-40 130 70q-90 50-130-70z' }),
          createSvgEl('path', { d: 'M190 305q50-100 130-25q-50 70-130 25z' }),
        ]),
        createSvgEl('rect', { width: '488', height: '650', fill: 'url(#' + gPg + ')' }),
      ]));
      return frag;
    }

    if (art === 'person') {
      frag.appendChild(createSvgEl('svg', { class: 'rk-ap', viewBox: '0 0 488 440', 'aria-hidden': 'true' }, [
        createSvgEl('circle', { cx: '244', cy: '230', r: '150', fill: 'rgba(255,255,255,0.14)' }),
        createSvgEl('circle', { cx: '244', cy: '185', r: '55', fill: '#F5F7F9' }),
        createSvgEl('path', { d: 'M150 340a94 90 0 0 1 188 0z', fill: '#F5F7F9' }),
      ]));
      frag.appendChild(createEl('div', 'rk-fade rk-fade-p'));
      return frag;
    }

    return frag;
  }

  function buildRkBadge(variant, label) {
    var badge = createEl('div', 'rk-badge ' + variant);
    badge.appendChild(document.createElement('i'));
    badge.appendChild(createEl('span', '', label));
    return badge;
  }

  function buildRkEditBtn(ariaLabel, onClick) {
    var btn = createEl('button', 'rk-ed');
    btn.type = 'button';
    btn.setAttribute('aria-label', ariaLabel);
    btn.setAttribute('title', 'Edit');
    btn.appendChild(createRkIcon('M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3'));
    btn.addEventListener('click', onClick);
    return btn;
  }

  function buildRkToggleBtn(isActive, entityTitle, onClick, useCyan) {
    var actionText = isActive ? 'Nonaktifkan' : 'Aktifkan';
    var btn = createEl('button', 'rk-tg');
    btn.type = 'button';
    btn.setAttribute('aria-label', actionText + ' ' + entityTitle);
    btn.setAttribute('title', actionText);
    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    var trackCls = 'rk-track' + (isActive ? (useCyan ? ' is-on-cyan' : ' is-on') : '');
    var track = createEl('span', trackCls);
    track.appendChild(document.createElement('span'));
    btn.appendChild(track);
    btn.appendChild(createEl('span', '', isActive ? 'Aktif' : 'Nonaktif'));
    btn.addEventListener('click', onClick);
    return btn;
  }

  function buildRkIconBtn(extraCls, iconPath, ariaLabel, onClick) {
    var btn = createEl('button', 'rk-dl' + (extraCls ? ' ' + extraCls : ''));
    btn.type = 'button';
    btn.setAttribute('aria-label', ariaLabel);
    btn.setAttribute('title', ariaLabel);
    btn.appendChild(createRkIcon(iconPath));
    btn.addEventListener('click', onClick);
    return btn;
  }

  function buildRkFlameRow(spice, index) {
    var raw = Number(spice && spice.sort_order);
    var text = String((spice && spice.name) || '');
    var m = text.match(/(\d+)/);
    var lit = m ? Number(m[1]) : (Number.isFinite(raw) ? raw : index);
    lit = Math.max(0, Math.min(4, Math.round(lit)));
    var wrap = createEl('div', 'rk-mid rk-fl');
    wrap.setAttribute('role', 'img');
    wrap.setAttribute('aria-label', 'Tingkat pedas ' + lit + ' dari 4');
    for (var i = 0; i < 4; i++) {
      var active = i < lit;
      wrap.appendChild(createSvgEl('svg', {
        viewBox: '0 0 24 24',
        fill: active ? '#f59e0b' : 'none',
        stroke: active ? '#fef08a' : 'rgba(255,255,255,0.45)',
        'stroke-width': '1.8',
      }, [
        createSvgEl('path', { d: 'M12 3c1 4 7 6 7 11a7 7 0 0 1-14 0c0-3 1-5 3-7 0 2 1 3 2 3 1-2 1-4 2-7z' }),
      ]));
    }
    return wrap;
  }

  function spiceBgClass(spice, index) {
    var text = String((spice && spice.name) || '');
    var m = text.match(/(\d+)/);
    var lv = m ? Number(m[1]) : index;
    lv = Math.max(0, Math.min(4, Math.round(lv)));
    return 'rk-bg-lv-' + String(lv);
  }

  function clearNode(node) {
    if (!node) return;
    while (node.firstChild) {
      node.removeChild(node.firstChild);
    }
  }

  var TAB_FRESH_MS = 15000;
  var reconcileInitialized = new WeakSet();

  function isCacheFresh(key, ttlMs) {
    var ts = Number(state.lastFetchedAt[key] || 0);
    if (!ts) return false;
    return (Date.now() - ts) < (ttlMs || TAB_FRESH_MS);
  }

  var activeRefreshCount = 0;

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
    var text = String(msg || 'Terjadi kesalahan. Silakan coba lagi.');
    if (window.DapurToast) window.DapurToast.error(text);
  }

  function hideError() {
    if (window.DapurToast) window.DapurToast.dismissByType('error');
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

  function showToast(msg, type) {
    var text = String(msg || '');
    if (!text) return;
    if (window.DapurToast) window.DapurToast.show(text, { type: type || 'success' });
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
    var margin = 3;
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
    path.setAttribute('fill', '#000000');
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
    themeBtn.setAttribute('aria-label', mode === 'dark' ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
    themeBtn.setAttribute('title', mode === 'dark' ? 'Tema gelap · Ganti ke tema terang' : 'Tema terang · Ganti ke tema gelap');
    try {
      window.localStorage.setItem('admin_theme', mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  // Sidebar collapse & View modes
  function initSidebarCollapse() {
    var saved = false;
    try {
      saved = window.localStorage.getItem('admin_sidebar_collapsed') === '1';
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
      window.localStorage.setItem('admin_sidebar_collapsed', state.sidebarCollapsed ? '1' : '0');
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  function initViewModes() {
    VIEW_SCOPES.forEach(function (scope) {
      try {
        var saved = window.localStorage.getItem('admin_view_' + scope);
        if (saved === 'card' || saved === 'list') {
          state.viewModes[scope] = saved;
        }
      } catch (_e) {
        // Abaikan jika penyimpanan browser diblokir.
      }
    });
    applyViewModeButtons();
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

  function setViewMode(scope, mode) {
    if (VIEW_SCOPES.indexOf(scope) === -1 || (mode !== 'card' && mode !== 'list')) return;
    state.viewModes[scope] = mode;
    try {
      window.localStorage.setItem('admin_view_' + scope, mode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
    applyViewModeButtons();
    if (scope === 'menus') renderMenus();
    else if (scope === 'categories') renderCategories();
    else if (scope === 'spice') renderSpiceLevels();
    else if (scope === 'addons') renderAddons();
    else if (scope === 'tables') renderTables();
    else if (scope === 'staff') renderStaff();
  }

  function setGridModeClass(gridEl, scope) {
    if (!gridEl) return false;
    var isList = state.viewModes[scope] === 'list';
    gridEl.classList.toggle('is-list', isList);
    return isList;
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

  function closeNotifPopover() {
    if (!notifPopoverEl) return;
    state.notifPopoverOpen = false;
    notifPopoverEl.hidden = true;
    bellBtn.setAttribute('aria-expanded', 'false');
  }

  function toggleNotifPopover() {
    if (!notifPopoverEl) {
      switchTab('notifications');
      return;
    }
    state.notifPopoverOpen = !state.notifPopoverOpen;
    notifPopoverEl.hidden = !state.notifPopoverOpen;
    bellBtn.setAttribute('aria-expanded', state.notifPopoverOpen ? 'true' : 'false');
    if (state.notifPopoverOpen) {
      renderNotifPopover();
      fetchNotifications(true, false);
    }
  }

  function syncDrawerScrim() {
    drawerScrimEl.hidden = formDrawerEl.hidden && qrPrintDrawerEl.hidden;
  }

  function readTabFromHash() {
    var raw = String(window.location.hash || '').replace(/^#/, '');
    return TAB_TITLES[raw] ? raw : 'dashboard';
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

  function activeFetchCacheKey() {
    var tab = state.activeTab;
    if (tab === 'menus' || tab === 'categories' || tab === 'spice' || tab === 'addons') return 'catalog';
    return tab;
  }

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

    Object.keys(panels).forEach(function (key) {
      if (panels[key]) panels[key].hidden = key !== tab;
    });

    pageTitleEl.textContent = TAB_TITLES[tab];
    if (dashSearchWrapEl) {
      dashSearchWrapEl.hidden = tab !== 'dashboard';
    }
    if (!options.skipHash) syncTabHash(tab);
    if (!options.skipFetch) loadActiveTabData(true, false);
  }

  function loadActiveTabData(silent, force) {
    var tab = state.activeTab;
    if (tab === 'dashboard') return fetchDashboard(silent, force);
    if (tab === 'reports') return fetchReport(state.reportPeriod, silent, force);
    if (tab === 'menus' || tab === 'categories' || tab === 'spice' || tab === 'addons') return fetchCatalog(silent, force);
    if (tab === 'tables') return fetchTables(silent, force);
    if (tab === 'staff') return fetchStaff(silent, force);
    if (tab === 'settings') return fetchSettings(silent, force);
    if (tab === 'notifications') return fetchNotifications(silent, force);
    return Promise.resolve();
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
  function openConfirmDialog(title, description, okLabel, onConfirm, okVariant) {
    state.confirmAction = onConfirm;
    state.confirmBusy = false;
    confirmTitleEl.textContent = title || 'Konfirmasi';
    confirmDescEl.textContent = description || '';
    confirmOkBtn.textContent = okLabel || 'Ya, Lanjutkan';
    confirmOkBtn.className = 'btn ' + (okVariant || 'btn-danger');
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
    var names = ['Tunai', 'QRIS', 'EDC'];
    var maxTotal = 0;
    names.forEach(function (m) {
      var t = Number((methodsObj && methodsObj[m] && methodsObj[m].total_int) || 0);
      if (t > maxTotal) maxTotal = t;
    });
    var safeMax = maxTotal > 0 ? maxTotal : 1;

    reconcileKeyedList(container, names, {
      skipEnter: true,
      keyFn: function (m) { return m; },
      sigFn: function (m) {
        var entry = (methodsObj && methodsObj[m]) || { count: 0, total_int: 0 };
        return m + '|' + Number(entry.count || 0) + '|' + Number(entry.total_int || 0) + '|' + safeMax;
      },
      buildFn: function (m) {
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
        prog.max = safeMax;
        prog.value = total;
        prog.setAttribute('aria-label', 'Total ' + m);
        row.appendChild(prog);
        return row;
      },
      updateFn: function (row, m) {
        var entry = (methodsObj && methodsObj[m]) || { count: 0, total_int: 0 };
        var total = Number(entry.total_int || 0);
        var count = Number(entry.count || 0);
        var labelSpan = row.querySelector('.bar-meta span');
        var valueEl = row.querySelector('.bar-meta strong');
        var prog = row.querySelector('progress');
        if (!labelSpan || !valueEl || !prog) return false;
        labelSpan.textContent = m + ' (' + count + ' trx)';
        valueEl.textContent = formatRupiah(total);
        prog.max = safeMax;
        prog.value = total;
        return true;
      },
    });
  }

  // Notifications Badge & Popover
  function updateNotifBadges(unreadCount) {
    var count = Math.max(0, Number(unreadCount || 0));
    var headerText = count > 9 ? '9+' : String(count);
    if (navNotifBadge) {
      navNotifBadge.textContent = String(count);
      navNotifBadge.hidden = count === 0;
    }
    if (headerNotifBadge) {
      headerNotifBadge.textContent = headerText;
      headerNotifBadge.hidden = count === 0;
    }
    if (bellBtn) {
      bellBtn.setAttribute('aria-label', count > 0 ? 'Buka notifikasi (' + headerText + ' belum dibaca)' : 'Buka notifikasi');
    }
    var actualUnread = state.notifications.reduce(function (acc, n) {
      return acc + (n && !n.is_read ? 1 : 0);
    }, 0);
    if (markAllReadBtn) {
      markAllReadBtn.disabled = actualUnread === 0 || state.markingAll;
    }
    if (npMarkAllBtn) {
      npMarkAllBtn.disabled = actualUnread === 0 || state.markingAll;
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

  // ================= FETCH & RENDER: DASHBOARD =================
  function parseIsoDateParts(isoDate) {
    if (typeof isoDate !== 'string') return null;
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(isoDate.trim());
    if (!m) return null;
    var year = Number(m[1]);
    var month = Number(m[2]);
    var day = Number(m[3]);
    if (month < 1 || month > 12 || day < 1 || day > 31) return null;
    return { year: year, month: month, day: day };
  }

  function toIsoDate(year, monthIndex, day) {
    var d = new Date(year, monthIndex, day);
    var y = String(d.getFullYear());
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + dd;
  }

  function buildDashboardParams() {
    var params = new URLSearchParams();
    var period = state.dashPeriod || 'daily';
    params.set('period', period);
    if (period === 'custom') {
      if (state.dashStartDate) params.set('start_date', state.dashStartDate);
      if (state.dashEndDate) params.set('end_date', state.dashEndDate);
    } else if (state.dashDate) {
      params.set('date', state.dashDate);
    }
    var trimmedSearch = (state.dashSearch || '').trim();
    if (trimmedSearch !== '') {
      params.set('search', trimmedSearch);
    }
    return params.toString();
  }

  function syncDashPeriodButtons() {
    var activePeriod = state.dashPeriod || 'daily';
    dashPeriodBtns.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-dash-period') === activePeriod);
    });
  }

  function setDashCustomError(msg) {
    if (!dashCustomErrorEl) return;
    if (msg) {
      dashCustomErrorEl.textContent = msg;
      dashCustomErrorEl.hidden = false;
    } else {
      dashCustomErrorEl.textContent = '';
      dashCustomErrorEl.hidden = true;
    }
  }

  function setDashCustomOpen(open) {
    state.dashCustomOpen = Boolean(open);
    if (dashCustomBarEl) dashCustomBarEl.hidden = !state.dashCustomOpen;
    if (dashRangeBtn) dashRangeBtn.setAttribute('aria-expanded', state.dashCustomOpen ? 'true' : 'false');
    if (state.dashCustomOpen) {
      var range = (state.dashboard && state.dashboard.range) ? state.dashboard.range : {};
      if (dashStartDateInput && !dashStartDateInput.value) {
        dashStartDateInput.value = state.dashStartDate || range.start_date || state.dashDate || '';
      }
      if (dashEndDateInput && !dashEndDateInput.value) {
        dashEndDateInput.value = state.dashEndDate || range.end_date || state.dashDate || '';
      }
      setDashCustomError('');
    } else {
      setDashCustomError('');
    }
  }

  function fetchDashboard(silent, force) {
    syncDashPeriodButtons();
    var queryKey = buildDashboardParams();
    var cached = state.dashCache[queryKey];

    if (!force && cached && cached.data) {
      state.dashboard = cached.data;
      state.hasLoadedDashboard = true;
      dashLoadingEl.hidden = true;
      dashContentEl.hidden = false;
      renderDashboard();
      if ((Date.now() - cached.fetchedAt) < TAB_FRESH_MS) {
        return Promise.resolve();
      }
    }

    if (!force && state.inFlight.dashboard && state.inFlight.dashboardKey === queryKey) {
      return state.inFlight.dashboard;
    }

    var seq = (state.reqSeq.dashboard += 1);
    var showFullLoading = !state.hasLoadedDashboard;
    if (showFullLoading) {
      dashLoadingEl.hidden = false;
      dashContentEl.hidden = true;
    } else if (silent) {
      setTopbarIndicator(1);
    }

    if (dashRecentRefreshBtn && state.hasLoadedDashboard) {
      dashRecentRefreshBtn.classList.add('is-spinning');
    }

    var url = '/api/admin/dashboard' + (queryKey ? '?' + queryKey : '');
    var p = (async function () {
      try {
        var res = await window.RestoApi.get(url);
        if (seq !== state.reqSeq.dashboard) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat dashboard.')) {
            dashLoadingEl.hidden = true;
            if (state.dashPeriod === 'custom' && res.status === 422) {
              setDashCustomOpen(true);
              setDashCustomError(res.error || 'Rentang tanggal tidak valid.');
            }
          }
          return;
        }
        var data = res.data || {};
        state.dashboard = data;
        state.dashCache[queryKey] = { data: data, fetchedAt: Date.now() };
        state.hasLoadedDashboard = true;
        state.lastFetchedAt.dashboard = Date.now();

        if (!state.dashCalYear || !state.dashCalMonth) {
          var initParts = parseIsoDateParts(data.anchor_date || data.date || '');
          if (initParts) {
            state.dashCalYear = initParts.year;
            state.dashCalMonth = initParts.month;
          } else {
            var nowObj = new Date();
            state.dashCalYear = nowObj.getFullYear();
            state.dashCalMonth = nowObj.getMonth() + 1;
          }
        }
        if (data.range) {
          if (state.dashPeriod === 'custom') {
            if (dashStartDateInput) dashStartDateInput.value = data.range.start_date || state.dashStartDate;
            if (dashEndDateInput) dashEndDateInput.value = data.range.end_date || state.dashEndDate;
          } else if (dashStartDateInput && dashEndDateInput && !state.dashCustomOpen) {
            dashStartDateInput.value = data.range.start_date || '';
            dashEndDateInput.value = data.range.end_date || '';
          }
        }

        dashLoadingEl.hidden = true;
        dashContentEl.hidden = false;
        renderDashboard();
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.dashboard) return;
        dashLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedDashboard) {
          showError('Gangguan jaringan saat memuat dashboard.');
        }
      } finally {
        if (state.inFlight.dashboard === p) {
          state.inFlight.dashboard = null;
          state.inFlight.dashboardKey = '';
        }
        if (dashRecentRefreshBtn) dashRecentRefreshBtn.classList.remove('is-spinning');
        if (!showFullLoading && silent) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.dashboard = p;
    state.inFlight.dashboardKey = queryKey;
    return p;
  }

  function renderComparisonEl(el, cmp) {
    if (!el) return;
    el.classList.remove('is-up', 'is-down', 'is-flat');
    if (!cmp || typeof cmp !== 'object') {
      el.textContent = '-';
      el.classList.add('is-flat');
      return;
    }
    var dir = cmp.direction === 'up' || cmp.direction === 'down' ? cmp.direction : 'flat';
    if (cmp.available && cmp.pct_change !== null && cmp.pct_change !== undefined && Number.isFinite(Number(cmp.pct_change))) {
      var pctNum = Number(cmp.pct_change);
      var arrow = pctNum > 0 ? '↗ ' : (pctNum < 0 ? '↘ ' : '→ ');
      var sign = pctNum > 0 ? '+' : '';
      var pctText = sign + pctNum.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) + '%';
      el.textContent = arrow + pctText + (cmp.label ? ' ' + String(cmp.label) : '');
      el.classList.add('is-' + dir);
    } else {
      el.textContent = cmp.label ? String(cmp.label) : 'Belum ada pembanding';
      el.classList.add('is-flat');
    }
  }

  function formatCompactRupiah(val) {
    var num = Math.max(0, Number(val) || 0);
    if (num >= 1000000000) {
      var b = num / 1000000000;
      return 'Rp ' + b.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    }
    if (num >= 1000000) {
      var m = num / 1000000;
      return 'Rp ' + m.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    }
    if (num >= 1000) {
      var k = num / 1000;
      return 'Rp ' + Math.round(k).toLocaleString('id-ID') + ' rb';
    }
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
  }

  function niceChartMax(maxVal) {
    if (maxVal <= 0) return 0;
    var rough = maxVal / 4;
    var mag = Math.pow(10, Math.floor(Math.log10(rough)));
    var norm = rough / mag;
    var niceStep;
    if (norm <= 1) niceStep = 1 * mag;
    else if (norm <= 2) niceStep = 2 * mag;
    else if (norm <= 2.5) niceStep = 2.5 * mag;
    else if (norm <= 5) niceStep = 5 * mag;
    else niceStep = 10 * mag;
    return Math.ceil(maxVal / niceStep) * niceStep;
  }

  function renderRevenueChart(trend, period, range) {
    if (!dashChartWrapEl || !dashChartEmptyEl) return;
    clearNode(dashChartWrapEl);

    var periodLabels = {
      daily: 'Harian',
      weekly: 'Mingguan',
      monthly: 'Bulanan',
      yearly: 'Tahunan',
      custom: 'Kustom',
    };
    if (dashChartTitleEl) {
      dashChartTitleEl.textContent = 'Tren Pendapatan · ' + (periodLabels[period] || 'Harian');
    }
    if (dashChartSubEl) {
      dashChartSubEl.textContent = range && range.label
        ? 'Transaksi lunas (' + String(range.label) + ')'
        : 'Berdasarkan transaksi lunas';
    }

    var points = Array.isArray(trend) ? trend : [];
    var maxRev = 0;
    var peakIdx = -1;
    for (var i = 0; i < points.length; i++) {
      var rev = Math.max(0, Number(points[i].revenue_int || 0));
      if (rev > maxRev) {
        maxRev = rev;
        peakIdx = i;
      }
    }

    if (points.length === 0 || maxRev <= 0) {
      dashChartWrapEl.hidden = true;
      dashChartEmptyEl.hidden = false;
      return;
    }

    dashChartWrapEl.hidden = false;
    dashChartEmptyEl.hidden = true;

    var chartMax = niceChartMax(maxRev);
    var tooltipEl = createEl('div', 'dash-chart-tooltip');
    tooltipEl.hidden = true;
    var tipLabelEl = createEl('span', 'dash-chart-tooltip-label');
    var tipValEl = createEl('span', 'dash-chart-tooltip-val');
    var tipMetaEl = createEl('span', 'dash-chart-tooltip-meta');
    tooltipEl.appendChild(tipLabelEl);
    tooltipEl.appendChild(tipValEl);
    tooltipEl.appendChild(tipMetaEl);
    dashChartWrapEl.appendChild(tooltipEl);

    var layoutEl = createEl('div', 'dash-chart-layout');
    var yAxisEl = createEl('div', 'dash-chart-yaxis');
    yAxisEl.setAttribute('aria-hidden', 'true');
    for (var t = 4; t >= 0; t--) {
      var tickVal = (chartMax / 4) * t;
      yAxisEl.appendChild(createEl('span', '', formatCompactRupiah(tickVal)));
    }
    layoutEl.appendChild(yAxisEl);

    var plotEl = createEl('div', 'dash-chart-plot');
    var gridlinesEl = createEl('div', 'dash-chart-gridlines');
    gridlinesEl.setAttribute('aria-hidden', 'true');
    for (var g = 0; g < 5; g++) {
      gridlinesEl.appendChild(createEl('div', 'dash-chart-gridline'));
    }
    plotEl.appendChild(gridlinesEl);

    var barsEl = createEl('div', 'dash-chart-bars');
    var barButtons = [];

    function showTooltipFor(idx) {
      var pt = points[idx];
      if (!pt) return;
      tipLabelEl.textContent = String(pt.range_label || pt.label || '-');
      tipValEl.textContent = formatRupiah(pt.revenue_int || 0);
      tipMetaEl.textContent = String(Number(pt.transactions || 0)) + ' transaksi lunas';
      tooltipEl.hidden = false;
      barButtons.forEach(function (b, bIdx) {
        b.classList.toggle('is-active', bIdx === idx);
      });
    }

    function hideTooltip() {
      tooltipEl.hidden = true;
      barButtons.forEach(function (b) {
        b.classList.remove('is-active');
      });
    }

    points.forEach(function (pt, idx) {
      var revVal = Math.max(0, Number(pt.revenue_int || 0));
      var pctHeight = chartMax > 0 ? Math.round((revVal / chartMax) * 1000) / 10 : 0;
      if (revVal > 0 && pctHeight < 4) pctHeight = 4;

      var colBtn = createEl('button', 'dash-bar-col' + (idx === peakIdx ? ' is-peak' : ''));
      colBtn.type = 'button';
      colBtn.setAttribute(
        'aria-label',
        String(pt.range_label || pt.label || '-') + ': ' + formatRupiah(revVal) + ' (' + String(Number(pt.transactions || 0)) + ' transaksi)'
      );

      var trackEl = createEl('span', 'dash-bar-track');
      var fillEl = createEl('span', 'dash-bar-fill' + (revVal <= 0 ? ' is-zero' : ''));
      fillEl.style.height = (revVal <= 0 ? 2 : pctHeight) + '%';
      trackEl.appendChild(fillEl);

      var labelEl = createEl('span', 'dash-bar-label', String(pt.label || ''));
      colBtn.appendChild(trackEl);
      colBtn.appendChild(labelEl);

      colBtn.addEventListener('mouseenter', function () { showTooltipFor(idx); });
      colBtn.addEventListener('focus', function () { showTooltipFor(idx); });
      colBtn.addEventListener('click', function () {
        if (colBtn.classList.contains('is-active') && !tooltipEl.hidden) {
          hideTooltip();
        } else {
          showTooltipFor(idx);
        }
      });
      colBtn.addEventListener('mouseleave', hideTooltip);
      colBtn.addEventListener('blur', hideTooltip);

      barButtons.push(colBtn);
      barsEl.appendChild(colBtn);
    });

    plotEl.appendChild(barsEl);
    layoutEl.appendChild(plotEl);
    dashChartWrapEl.appendChild(layoutEl);
  }

  function renderCalendar(d) {
    if (!dashCalTitleEl || !dashCalGridEl) return;
    var data = d || state.dashboard || {};
    var todayIso = String(data.date || '');
    var anchorIso = String(data.anchor_date || todayIso);
    var range = data.range || {};
    var rangeStart = String(range.start_date || '');
    var rangeEnd = String(range.end_date || '');
    var showRangeHighlight = rangeStart !== '' && rangeEnd !== '' && rangeStart !== rangeEnd;

    if (!state.dashCalYear || !state.dashCalMonth) {
      var parts = parseIsoDateParts(anchorIso || todayIso);
      if (parts) {
        state.dashCalYear = parts.year;
        state.dashCalMonth = parts.month;
      } else {
        var nowObj = new Date();
        state.dashCalYear = nowObj.getFullYear();
        state.dashCalMonth = nowObj.getMonth() + 1;
      }
    }

    var year = state.dashCalYear;
    var monthIndex = state.dashCalMonth - 1;
    dashCalTitleEl.textContent = (DASH_MONTHS_ID[monthIndex] || '') + ' ' + String(year);

    var firstDay = new Date(year, monthIndex, 1);
    var startWeekday = (firstDay.getDay() + 6) % 7; // Senin = 0 .. Minggu = 6
    var daysInMonth = new Date(year, monthIndex + 1, 0).getDate();
    var totalCells = Math.ceil((startWeekday + daysInMonth) / 7) * 7;

    clearNode(dashCalGridEl);
    for (var i = 0; i < totalCells; i++) {
      var dayOffset = i - startWeekday + 1;
      var cellDate = new Date(year, monthIndex, dayOffset);
      var iso = toIsoDate(cellDate.getFullYear(), cellDate.getMonth(), cellDate.getDate());
      var isOutside = cellDate.getMonth() !== monthIndex;
      var isSelected = iso === anchorIso && !showRangeHighlight;
      var isInRange = showRangeHighlight && iso >= rangeStart && iso <= rangeEnd;
      var isRangeEdge = showRangeHighlight && (iso === rangeStart || iso === rangeEnd);
      var isToday = iso === todayIso;

      var cls = 'dash-cal-day';
      if (isOutside) cls += ' is-outside';
      if (isToday) cls += ' is-today';
      if (isInRange) cls += ' is-in-range';
      if (isSelected || isRangeEdge) cls += ' is-selected';

      var btn = createEl('button', cls, String(cellDate.getDate()));
      btn.type = 'button';
      btn.setAttribute('aria-label', String(cellDate.getDate()) + ' ' + (DASH_MONTHS_ID[cellDate.getMonth()] || '') + ' ' + String(cellDate.getFullYear()));
      if (isSelected || isRangeEdge) btn.setAttribute('aria-pressed', 'true');

      (function (pickedIso, pickedYear, pickedMonth) {
        btn.addEventListener('click', function () {
          state.dashDate = pickedIso;
          state.dashCalYear = pickedYear;
          state.dashCalMonth = pickedMonth;
          if (state.dashPeriod === 'custom') {
            state.dashPeriod = 'daily';
            state.dashStartDate = '';
            state.dashEndDate = '';
            setDashCustomOpen(false);
          }
          fetchDashboard(true, true);
        });
      })(iso, cellDate.getFullYear(), cellDate.getMonth() + 1);

      dashCalGridEl.appendChild(btn);
    }
  }

  function renderTableRing(kpi) {
    var active = Math.max(0, Number(kpi.active_tables || 0));
    var available = kpi.available_tables !== undefined
      ? Math.max(0, Number(kpi.available_tables || 0))
      : Math.max(0, Number(kpi.total_tables || 0));
    var total = Math.max(0, Number(kpi.total_tables || 0));
    var pct = kpi.active_tables_pct !== undefined
      ? Number(kpi.active_tables_pct || 0)
      : (available > 0 ? Math.round((active / available) * 100) : 0);
    pct = Math.max(0, Math.min(100, Math.round(pct)));

    if (kpiTablesEl) {
      kpiTablesEl.textContent = String(active) + ' / ' + String(available);
    }
    if (dashTablesSubEl) {
      var inactiveCount = Math.max(0, total - available);
      if (available === 0) {
        dashTablesSubEl.textContent = 'Belum ada meja tersedia aktif';
      } else if (inactiveCount > 0) {
        dashTablesSubEl.textContent = String(inactiveCount) + ' meja nonaktif dikecualikan';
      } else {
        dashTablesSubEl.textContent = 'Meja tersedia sedang digunakan';
      }
    }
    if (dashTableRingProgressEl) {
      var offset = DASH_RING_CIRCUMFERENCE * (1 - pct / 100);
      dashTableRingProgressEl.style.strokeDasharray = DASH_RING_CIRCUMFERENCE.toFixed(2);
      dashTableRingProgressEl.style.strokeDashoffset = offset.toFixed(2);
    }
    if (dashTableRingPctEl) {
      dashTableRingPctEl.textContent = String(pct) + '%';
    }
  }

  function renderRecentTransactions(rows, totalMatching) {
    if (!dashRecentBodyEl || !dashRecentWrapEl || !dashRecentEmptyEl) return;
    clearNode(dashRecentBodyEl);
    var list = Array.isArray(rows) ? rows : [];
    var totalCount = Math.max(list.length, Number(totalMatching || 0));
    var searchVal = (state.dashSearch || '').trim();

    if (dashRecentSubEl) {
      if (list.length === 0) {
        dashRecentSubEl.textContent = searchVal
          ? 'Tidak ada hasil untuk "' + searchVal + '"'
          : 'Belum ada transaksi lunas pada periode terpilih';
      } else if (searchVal) {
        dashRecentSubEl.textContent = 'Menampilkan ' + list.length + ' dari ' + totalCount + ' hasil untuk "' + searchVal + '"';
      } else {
        dashRecentSubEl.textContent = 'Menampilkan ' + list.length + ' dari ' + totalCount + ' transaksi lunas terbaru';
      }
    }

    if (list.length === 0) {
      dashRecentWrapEl.hidden = true;
      dashRecentEmptyEl.hidden = false;
      dashRecentEmptyEl.textContent = searchVal
        ? 'Tidak ada transaksi lunas yang cocok dengan pencarian "' + searchVal + '".'
        : 'Belum ada transaksi lunas yang tercatat pada periode ini.';
      return;
    }

    dashRecentEmptyEl.hidden = true;
    dashRecentWrapEl.hidden = false;

    list.forEach(function (tx) {
      var tr = createEl('tr');

      var idTd = createEl('td');
      var idWrap = createEl('div', 'dash-trx-id');
      var primaryCode = tx.trx_no ? String(tx.trx_no) : (tx.order_no ? String(tx.order_no) : '#' + String(tx.payment_id || '-'));
      idWrap.appendChild(createEl('span', 'dash-trx-code', primaryCode));
      if (tx.trx_no && tx.order_no && String(tx.order_no) !== String(tx.trx_no)) {
        idWrap.appendChild(createEl('span', 'dash-trx-order', String(tx.order_no)));
      }
      idTd.appendChild(idWrap);
      tr.appendChild(idTd);

      var custTd = createEl('td');
      if (tx.customer_name) {
        custTd.textContent = String(tx.customer_name);
      } else {
        custTd.className = 'dash-cell-muted';
        custTd.textContent = 'Tanpa nama';
      }
      tr.appendChild(custTd);

      var tableTd = createEl('td');
      tableTd.appendChild(createEl('span', 'dash-table-pill', tx.table_code ? String(tx.table_code) : '-'));
      tr.appendChild(tableTd);

      var timeTd = createEl('td', 'dash-cell-time', formatDateTime(tx.confirmed_at));
      tr.appendChild(timeTd);

      var totalTd = createEl('td', 'text-right dash-cell-money tabular-nums', formatRupiah(tx.total_int || 0));
      tr.appendChild(totalTd);

      var statusTd = createEl('td');
      statusTd.appendChild(createEl('span', 'dash-status-pill', tx.payment_status ? String(tx.payment_status) : 'Lunas'));
      tr.appendChild(statusTd);

      dashRecentBodyEl.appendChild(tr);
    });
  }

  function renderDashboard() {
    var d = state.dashboard || {};
    var kpi = d.kpi || {};
    var q = d.queue || {};
    var range = d.range || {};
    var period = String(d.period || state.dashPeriod || 'daily');

    syncDashPeriodButtons();

    if (dashRangeLabelEl) {
      dashRangeLabelEl.textContent = range.label ? String(range.label) : '-';
    }

    var revVal = kpi.revenue_int !== undefined ? kpi.revenue_int : (kpi.today_revenue_int || 0);
    var trxVal = kpi.transactions !== undefined ? kpi.transactions : (kpi.today_transactions || 0);

    kpiRevenueEl.textContent = formatRupiah(revVal);
    renderComparisonEl(kpiRevenueDeltaEl, kpi.revenue_comparison);

    kpiTrxEl.textContent = Number(trxVal || 0).toLocaleString('id-ID');
    renderComparisonEl(kpiTrxDeltaEl, kpi.transactions_comparison);

    kpiActiveOrdersEl.textContent = Number(kpi.active_orders || 0).toLocaleString('id-ID');
    if (kpiActiveOrdersSubEl) {
      var activeTotal = Number(kpi.active_orders || 0);
      kpiActiveOrdersSubEl.textContent = activeTotal > 0 ? 'Sedang diproses di dapur' : 'Tidak ada antrean aktif';
    }

    kpiUnpaidEl.textContent = Number(kpi.unpaid_orders || 0).toLocaleString('id-ID');
    if (kpiUnpaidSubEl) {
      var unpaidTotal = Number(kpi.unpaid_orders || 0);
      kpiUnpaidSubEl.textContent = unpaidTotal > 0 ? 'Tagihan non-batal belum lunas' : 'Semua tagihan sudah lunas';
    }

    renderRevenueChart(d.trend || [], period, range);
    renderCalendar(d);
    renderTableRing(kpi);
    renderRecentTransactions(d.recent_transactions || [], d.recent_transactions_total || 0);

    qMenungguEl.textContent = String(Number(q.menunggu || 0));
    qDiterimaEl.textContent = String(Number(q.diterima || 0));
    qDiprosesEl.textContent = String(Number(q.diproses || 0));
    qSiapEl.textContent = String(Number(q.siap || 0));

    if (dashMethodsTitleEl) {
      dashMethodsTitleEl.textContent = range.label
        ? 'Ringkasan Metode Pembayaran · ' + String(range.label)
        : 'Ringkasan Metode Pembayaran';
    }
    renderMethodBars(dashMethodsEl, d.payment_methods || d.payment_methods_today || {});

    if (d.schema_limitation_note) {
      dashNoteEl.textContent = String(d.schema_limitation_note);
      dashNoteEl.hidden = false;
    } else {
      dashNoteEl.hidden = true;
    }

    updateNotifBadges(kpi.unread_notifications || 0);
  }

  // ================= FETCH & RENDER: REPORTS =================
  function fetchReport(period, silent, force) {
    var targetPeriod = period || 'daily';
    state.reportPeriod = targetPeriod;
    reportPeriodBtns.forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-report-period') === targetPeriod);
    });

    var cached = state.reportCache[targetPeriod];
    if (cached && cached.data) {
      state.reportData = cached.data;
      state.hasLoadedReport = true;
      reportLoadingEl.hidden = true;
      reportContentEl.hidden = false;
      renderReport();
      if (!force && (Date.now() - cached.fetchedAt) < TAB_FRESH_MS) {
        return Promise.resolve();
      }
    }

    if (!force && state.inFlight.reports && state.inFlight.reportPeriod === targetPeriod) {
      return state.inFlight.reports;
    }

    var seq = (state.reqSeq.reports += 1);
    var showFullLoading = !state.hasLoadedReport;
    if (showFullLoading) {
      reportLoadingEl.hidden = false;
      reportContentEl.hidden = true;
    } else {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/admin/reports?period=' + encodeURIComponent(targetPeriod));
        if (seq !== state.reqSeq.reports || targetPeriod !== state.reportPeriod) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat laporan penjualan.')) {
            reportLoadingEl.hidden = true;
          }
          return;
        }
        var data = res.data || {};
        state.reportCache[targetPeriod] = { data: data, fetchedAt: Date.now() };
        state.reportData = data;
        state.hasLoadedReport = true;
        state.lastFetchedAt.reports = Date.now();
        reportLoadingEl.hidden = true;
        reportContentEl.hidden = false;
        renderReport();
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.reports || targetPeriod !== state.reportPeriod) return;
        reportLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedReport) {
          showError('Gangguan jaringan saat memuat laporan.');
        }
      } finally {
        if (state.inFlight.reports === p) {
          state.inFlight.reports = null;
          state.inFlight.reportPeriod = '';
        }
        if (!showFullLoading) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.reports = p;
    state.inFlight.reportPeriod = targetPeriod;
    return p;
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

    var topMenus = Array.isArray(data.top_menus) ? data.top_menus : [];
    if (topMenus.length === 0) {
      if (!repTopMenusEl.querySelector('.empty-inline')) {
        clearNode(repTopMenusEl);
        repTopMenusEl.appendChild(createEl('p', 'empty-inline', 'Belum ada penjualan menu pada periode ini.'));
      }
    } else {
      reconcileKeyedList(repTopMenusEl, topMenus, {
        skipEnter: true,
        keyFn: function (item, idx) { return String(item.menu_id || item.menu_name || idx); },
        sigFn: function (item, idx) {
          return JSON.stringify([idx + 1, item.menu_name || '-', Number(item.qty || 0), Number(item.revenue_int || 0)]);
        },
        buildFn: function (item, idx) {
          var row = createEl('div', 'rank-row');
          var left = createEl('div', 'rank-left');
          left.appendChild(createEl('span', 'rank-num', String(idx + 1)));
          var meta = createEl('div', 'rank-meta');
          meta.appendChild(createEl('strong', '', item.menu_name || '-'));
          meta.appendChild(createEl('span', '', String(Number(item.qty || 0)) + ' porsi terjual'));
          left.appendChild(meta);
          row.appendChild(left);
          row.appendChild(createEl('strong', '', formatRupiah(item.revenue_int || 0)));
          return row;
        },
      });
    }

    var transactions = Array.isArray(data.transactions) ? data.transactions : [];
    if (transactions.length === 0) {
      repTrxEmptyEl.hidden = false;
      repTrxWrapEl.hidden = true;
    } else {
      repTrxEmptyEl.hidden = true;
      repTrxWrapEl.hidden = false;
      reconcileKeyedList(repTrxBodyEl, transactions, {
        skipEnter: true,
        keyFn: function (t, idx) { return String(t.trx_no || t.order_no || idx); },
        sigFn: function (t) {
          return JSON.stringify([t.trx_no || '-', t.order_no || '-', t.method || '-', t.confirmed_at || '', Number(t.total_int || 0)]);
        },
        buildFn: function (t) {
          var tr = document.createElement('tr');
          tr.appendChild(createEl('td', 'ocr', t.trx_no || '-'));
          tr.appendChild(createEl('td', 'ocr', t.order_no || '-'));
          var mTd = document.createElement('td');
          mTd.appendChild(createEl('span', 'pill pill-cyan', t.method || '-'));
          tr.appendChild(mTd);
          tr.appendChild(createEl('td', '', formatDateTime(t.confirmed_at)));
          tr.appendChild(createEl('td', 'text-right', formatRupiah(t.total_int || 0)));
          return tr;
        },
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
  function fetchCatalog(silent, force) {
    if (!force && state.inFlight.catalog) return state.inFlight.catalog;
    if (!force && state.hasLoadedCatalog && isCacheFresh('catalog', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.catalog += 1);
    var showFullLoading = !state.hasLoadedCatalog;
    if (showFullLoading) {
      menusLoadingEl.hidden = false;
      menusEmptyEl.hidden = true;
    } else if (silent) {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/admin/catalog');
        if (seq !== state.reqSeq.catalog) return;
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
        state.lastFetchedAt.catalog = Date.now();
        menusLoadingEl.hidden = true;
        renderMenuCategoryChips();
        renderMenus();
        renderCategories();
        renderSpiceLevels();
        renderAddons();
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.catalog) return;
        menusLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedCatalog) {
          showError('Gangguan jaringan saat memuat katalog.');
        }
      } finally {
        if (state.inFlight.catalog === p) state.inFlight.catalog = null;
        if (!showFullLoading && silent) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.catalog = p;
    return p;
  }

  function categoryNameById(id) {
    var found = state.catalog.categories.find(function (c) { return Number(c.id) === Number(id); });
    return found ? String(found.name || '-') : '-';
  }

  function renderMenuCategoryChips() {
    var chips = [{ id: '', name: 'Semua' }].concat(state.catalog.categories.map(function (cat) {
      return { id: String(cat.id), name: cat.name || '-' };
    }));
    reconcileKeyedList(menuCatChipsEl, chips, {
      skipEnter: true,
      keyFn: function (c) { return c.id === '' ? '__all__' : c.id; },
      sigFn: function (c) { return c.id + '|' + c.name + '|' + (state.menuCategoryFilter === c.id ? '1' : '0'); },
      buildFn: function (c) {
        var btn = createEl('button', state.menuCategoryFilter === c.id ? 'chip-btn is-active' : 'chip-btn', c.name);
        btn.type = 'button';
        btn.addEventListener('click', function () {
          state.menuCategoryFilter = c.id;
          renderMenuCategoryChips();
          renderMenus();
        });
        return btn;
      },
      updateFn: function (btn, c) {
        btn.textContent = c.name;
        btn.classList.toggle('is-active', state.menuCategoryFilter === c.id);
        return true;
      },
    });
  }

  function renderMenus() {
    var isList = setGridModeClass(menusGridEl, 'menus');
    var q = state.menuSearch.trim().toLowerCase();
    var filtered = state.catalog.menus.filter(function (m) {
      if (state.menuCategoryFilter && String(m.category_id) !== state.menuCategoryFilter) return false;
      if (!q) return true;
      return (String(m.name || '') + ' ' + String(m.description || '') + ' ' + categoryNameById(m.category_id)).toLowerCase().indexOf(q) !== -1;
    });

    menusEmptyEl.hidden = filtered.length !== 0;

    reconcileKeyedList(menusGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (menu) { return String(menu.id); },
      sigFn: function (menu) {
        var lastLog = menu.last_availability_change || null;
        return JSON.stringify([
          isList ? 'list' : 'card',
          menu.name || '-',
          Number(menu.category_id || 0),
          categoryNameById(menu.category_id),
          Number(menu.price_int || 0),
          menu.description || '',
          Boolean(menu.is_active),
          Boolean(menu.is_sold_out),
          lastLog ? String(lastLog.changed_at || '') + '|' + String(lastLog.changed_by_name || '') : '',
          menu.image_path || '',
        ]);
      },
      buildFn: function (menu) {
        var menuTitle = String(menu.name || '-');
        var catName = categoryNameById(menu.category_id);
        var isActive = Boolean(menu.is_active);
        var isSoldOut = Boolean(menu.is_sold_out);
        var hasPhoto = isSafeImageUrl(menu.image_path);
        var lastChangeText = formatAvailabilityChange(menu.last_availability_change);

        var confirmDelete = function () {
          openConfirmDialog(
            'Hapus Menu?',
            'Menu "' + (menu.name || '') + '" akan dihapus dari katalog.',
            'Hapus Menu',
            async function () {
              var res = await window.RestoApi.request('/api/admin/menus/' + menu.id, { method: 'DELETE' });
              if (!res.ok) return res;
              showToast('Menu berhasil dihapus.');
              await fetchCatalog(true, true);
              return res;
            }
          );
        };

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          if (hasPhoto) {
            var lImg = document.createElement('img');
            lImg.className = 'admin-list-thumb';
            lImg.src = menu.image_path.trim();
            lImg.alt = 'Foto ' + menuTitle;
            lImg.loading = 'lazy';
            row.appendChild(lImg);
          } else {
            var lPh = createEl('div', 'admin-list-thumb-empty');
            lPh.appendChild(createIcon(ICONS.image, 'icon-sm'));
            row.appendChild(lPh);
          }

          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title', menuTitle));
          info.appendChild(createEl('span', 'admin-list-sub', catName + (menu.description ? ' · ' + menu.description : '')));
          if (lastChangeText) {
            info.appendChild(createEl('span', 'admin-stock-meta', lastChangeText));
          }
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', 'admin-list-price', formatRupiah(menu.price_int || 0)));
          meta.appendChild(createEl('span', isActive ? 'pill pill-ok' : 'pill pill-off', isActive ? 'Aktif' : 'Nonaktif'));
          if (isActive) {
            meta.appendChild(createEl('span', isSoldOut ? 'pill pill-err' : 'pill pill-stock-ok', isSoldOut ? 'Habis' : 'Tersedia'));
          }
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lStock = createEl(
            'button',
            'btn btn-sm ' + (isSoldOut ? 'btn-stock-available' : 'btn-stock-soldout'),
            isSoldOut ? 'Tandai Tersedia' : 'Tandai Habis'
          );
          lStock.type = 'button';
          lStock.addEventListener('click', function () { toggleMenuSoldOut(menu, lStock); });
          lActions.appendChild(lStock);

          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openMenuForm(menu); });
          lActions.appendChild(lEdit);

          var lToggle = createEl('button', 'btn btn-secondary btn-sm', isActive ? 'Nonaktifkan' : 'Aktifkan');
          lToggle.type = 'button';
          lToggle.addEventListener('click', function () { toggleMenuActive(menu); });
          lActions.appendChild(lToggle);

          var lDel = createEl('button', 'btn btn-danger btn-sm');
          lDel.type = 'button';
          lDel.appendChild(createIcon(ICONS.trash, 'icon-sm'));
          lDel.appendChild(createEl('span', '', 'Hapus'));
          lDel.addEventListener('click', confirmDelete);
          lActions.appendChild(lDel);

          row.appendChild(lActions);
          return row;
        }

        var artType = classifyMenuArt(menu);
        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu ' + (hasPhoto ? 'rk-bg-mi' : rkBgClassForArt(artType)) + (isActive && isSoldOut ? ' is-sold-out' : ''));

        if (hasPhoto) {
          var img = document.createElement('img');
          img.className = 'rk-af';
          img.src = menu.image_path.trim();
          img.alt = 'Foto ' + menuTitle;
          img.loading = 'lazy';
          card.appendChild(img);
          card.appendChild(createEl('div', 'rk-fade'));
        } else {
          card.appendChild(buildRkArtwork(artType, 'Ilustrasi ' + menuTitle));
        }

        var badgeClass = !isActive ? 'rk-badge-off' : (isSoldOut ? 'rk-badge-soldout' : 'rk-badge-ok');
        var badgeLabel = !isActive ? 'Nonaktif' : (isSoldOut ? 'Habis' : 'Aktif · Tersedia');
        card.appendChild(buildRkBadge(badgeClass, badgeLabel));
        card.appendChild(buildRkEditBtn('Edit ' + menuTitle, function () { openMenuForm(menu); }));

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('p', 'rk-lab', catName));
        var hd = createEl('div', 'rk-hd');
        hd.appendChild(createEl('h3', '', menuTitle));
        bd.appendChild(hd);
        bd.appendChild(createEl('div', 'rk-pr', formatRupiah(menu.price_int || 0)));
        if (menu.description) {
          bd.appendChild(createEl('div', 'rk-ds', menu.description));
        }
        if (lastChangeText) {
          bd.appendChild(createEl('div', 'rk-stock-meta', lastChangeText));
        }
        bd.appendChild(createEl('hr', 'rk-hr'));

        var stockRow = createEl('div', 'rk-stock-row');
        var stockBtn = createEl(
          'button',
          'rk-stock-btn ' + (isSoldOut ? 'is-available' : 'is-soldout'),
          isSoldOut ? 'Tandai Tersedia' : 'Tandai Habis'
        );
        stockBtn.type = 'button';
        stockBtn.addEventListener('click', function () { toggleMenuSoldOut(menu, stockBtn); });
        stockRow.appendChild(stockBtn);
        bd.appendChild(stockRow);

        var acRow = createEl('div', 'rk-ac-row');
        acRow.appendChild(buildRkToggleBtn(isActive, menuTitle, function () { toggleMenuActive(menu); }, false));
        acRow.appendChild(buildRkIconBtn('', ICONS.trash, 'Hapus ' + menuTitle, confirmDelete));
        bd.appendChild(acRow);

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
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
          await fetchCatalog(true, true);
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
      await fetchCatalog(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status menu.');
    }
  }

  function formatAvailabilityChange(log) {
    if (!log || typeof log !== 'object' || !log.changed_at) return '';
    var d = new Date(log.changed_at);
    var timeLabel = Number.isNaN(d.getTime())
      ? ''
      : d.toLocaleString('id-ID', {
          day: '2-digit',
          month: 'short',
          hour: '2-digit',
          minute: '2-digit',
        });
    var actor = log.changed_by_name ? String(log.changed_by_name) : '';
    var statusText = log.new_is_sold_out ? 'Habis' : 'Tersedia';
    if (actor && timeLabel) return 'Stok ' + statusText + ' · ' + actor + ' (' + timeLabel + ')';
    if (timeLabel) return 'Stok ' + statusText + ' · ' + timeLabel;
    if (actor) return 'Stok ' + statusText + ' · ' + actor;
    return '';
  }

  async function toggleMenuSoldOut(menu, triggerBtn) {
    var nextSoldOut = !Boolean(menu.is_sold_out);
    if (triggerBtn) {
      triggerBtn.disabled = true;
      triggerBtn.textContent = 'Menyimpan...';
    }
    try {
      var res = await window.RestoApi.post('/api/staff/menus/' + menu.id + '/availability', {
        is_sold_out: nextSoldOut ? 1 : 0,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah ketersediaan menu.');
        return;
      }
      var confirmedSoldOut = res.data && res.data.menu
        ? Boolean(res.data.menu.is_sold_out)
        : nextSoldOut;
      showToast('Menu "' + (menu.name || '') + '" sekarang ' + (confirmedSoldOut ? 'Habis.' : 'Tersedia.'));
      await fetchCatalog(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah ketersediaan menu.');
    } finally {
      if (triggerBtn) {
        triggerBtn.disabled = false;
      }
    }
  }

  async function toggleCategoryActive(cat) {
    try {
      var res = await window.RestoApi.post('/api/admin/categories/' + cat.id, {
        name: String(cat.name || ''),
        sort_order: Number(cat.sort_order || 0),
        is_active: !cat.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status kategori.');
        return;
      }
      showToast('Status kategori "' + (cat.name || '') + '" diperbarui.');
      await fetchCatalog(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status kategori.');
    }
  }

  function renderCategories() {
    var isList = setGridModeClass(categoriesGridEl, 'categories');
    categoriesEmptyEl.hidden = state.catalog.categories.length !== 0;

    reconcileKeyedList(categoriesGridEl, state.catalog.categories, {
      enterClass: 'is-entering',
      keyFn: function (cat) { return String(cat.id); },
      sigFn: function (cat) {
        var menuCount = state.catalog.menus.filter(function (m) { return Number(m.category_id) === Number(cat.id); }).length;
        return JSON.stringify([isList ? 'list' : 'card', cat.name || '-', Number(cat.sort_order || 0), Boolean(cat.is_active), menuCount]);
      },
      buildFn: function (cat) {
        var title = String(cat.name || '-');
        var isActive = Boolean(cat.is_active);
        var menuCount = state.catalog.menus.filter(function (m) { return Number(m.category_id) === Number(cat.id); }).length;
        var confirmDelete = function () {
          openConfirmDialog(
            'Hapus Kategori?',
            'Kategori "' + (cat.name || '') + '" akan dihapus jika tidak sedang dipakai menu.',
            'Hapus',
            async function () {
              var res = await window.RestoApi.request('/api/admin/categories/' + cat.id, { method: 'DELETE' });
              if (!res.ok) return res;
              showToast('Kategori berhasil dihapus.');
              await fetchCatalog(true, true);
              return res;
            }
          );
        };

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title', title));
          info.appendChild(createEl('span', 'admin-list-sub', 'Urutan: ' + String(cat.sort_order || 0) + ' · ' + menuCount + ' menu'));
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', isActive ? 'pill pill-ok' : 'pill pill-off', isActive ? 'Aktif' : 'Nonaktif'));
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openCategoryForm(cat); });
          lActions.appendChild(lEdit);

          var lToggle = createEl('button', 'btn btn-secondary btn-sm', isActive ? 'Nonaktifkan' : 'Aktifkan');
          lToggle.type = 'button';
          lToggle.addEventListener('click', function () { toggleCategoryActive(cat); });
          lActions.appendChild(lToggle);

          var lDel = createEl('button', 'btn btn-danger btn-sm');
          lDel.type = 'button';
          lDel.appendChild(createIcon(ICONS.trash, 'icon-sm'));
          lDel.appendChild(createEl('span', '', 'Hapus'));
          lDel.addEventListener('click', confirmDelete);
          lActions.appendChild(lDel);

          row.appendChild(lActions);
          return row;
        }

        var artType = classifyCategoryArt(cat);
        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu ' + rkBgClassForArt(artType));
        card.appendChild(buildRkArtwork(artType, 'Ilustrasi kategori ' + title));
        card.appendChild(buildRkBadge(isActive ? 'rk-badge-ok' : 'rk-badge-off', isActive ? 'Aktif' : 'Nonaktif'));
        card.appendChild(buildRkEditBtn('Edit ' + title, function () { openCategoryForm(cat); }));

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('p', 'rk-lab', 'Kategori'));
        var hd = createEl('div', 'rk-hd');
        hd.appendChild(createEl('h3', '', title));
        hd.appendChild(createEl('div', 'rk-pr', String(menuCount) + ' menu'));
        bd.appendChild(hd);
        bd.appendChild(createEl('div', 'rk-ds', 'Urutan tampil: ' + String(cat.sort_order || 0)));
        bd.appendChild(createEl('hr', 'rk-hr'));

        var acRow = createEl('div', 'rk-ac-row');
        acRow.appendChild(buildRkToggleBtn(isActive, title, function () { toggleCategoryActive(cat); }, false));
        acRow.appendChild(buildRkIconBtn('', ICONS.trash, 'Hapus ' + title, confirmDelete));
        bd.appendChild(acRow);

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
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
          await fetchCatalog(true, true);
        }
        return res;
      }
    );
  }

  async function toggleSpiceActive(sp) {
    try {
      var res = await window.RestoApi.post('/api/admin/spice-levels/' + sp.id, {
        name: String(sp.name || ''),
        extra_price_int: String(sp.extra_price_int || 0),
        sort_order: Number(sp.sort_order || 0),
        is_active: !sp.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status level pedas.');
        return;
      }
      showToast('Status level pedas "' + (sp.name || '') + '" diperbarui.');
      await fetchCatalog(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status level pedas.');
    }
  }

  function renderSpiceLevels() {
    var isList = setGridModeClass(spiceGridEl, 'spice');
    spiceEmptyEl.hidden = state.catalog.spice_levels.length !== 0;

    reconcileKeyedList(spiceGridEl, state.catalog.spice_levels, {
      enterClass: 'is-entering',
      keyFn: function (sp) { return String(sp.id); },
      sigFn: function (sp, idx) {
        return JSON.stringify([isList ? 'list' : 'card', sp.name || '-', Number(sp.extra_price_int || 0), Number(sp.sort_order || 0), Boolean(sp.is_active), idx]);
      },
      buildFn: function (sp, idx) {
        var title = String(sp.name || '-');
        var isActive = Boolean(sp.is_active);
        var extraText = '+ ' + formatRupiah(sp.extra_price_int || 0);

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title', title));
          info.appendChild(createEl('span', 'admin-list-sub', 'Urutan: ' + String(sp.sort_order || 0)));
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', 'admin-list-price', extraText));
          meta.appendChild(createEl('span', isActive ? 'pill pill-ok' : 'pill pill-off', isActive ? 'Aktif' : 'Nonaktif'));
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openSpiceForm(sp); });
          lActions.appendChild(lEdit);

          var lToggle = createEl('button', 'btn btn-secondary btn-sm', isActive ? 'Nonaktifkan' : 'Aktifkan');
          lToggle.type = 'button';
          lToggle.addEventListener('click', function () { toggleSpiceActive(sp); });
          lActions.appendChild(lToggle);

          row.appendChild(lActions);
          return row;
        }

        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu ' + spiceBgClass(sp, idx));
        card.appendChild(buildRkBadge(isActive ? 'rk-badge-ok' : 'rk-badge-off', isActive ? 'Aktif' : 'Nonaktif'));
        card.appendChild(buildRkEditBtn('Edit ' + title, function () { openSpiceForm(sp); }));
        card.appendChild(buildRkFlameRow(sp, idx));

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('p', 'rk-lab', 'Level pedas'));
        var hd = createEl('div', 'rk-hd');
        hd.appendChild(createEl('h3', '', title));
        bd.appendChild(hd);
        bd.appendChild(createEl('div', 'rk-pr', extraText));
        bd.appendChild(createEl('div', 'rk-ds', 'Urutan tampil: ' + String(sp.sort_order || 0)));
        bd.appendChild(createEl('hr', 'rk-hr'));

        var acRow = createEl('div', 'rk-ac-row');
        acRow.appendChild(buildRkToggleBtn(isActive, title, function () { toggleSpiceActive(sp); }, false));
        bd.appendChild(acRow);

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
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
          await fetchCatalog(true, true);
        }
        return res;
      }
    );
  }

  async function toggleAddonActive(addon) {
    try {
      var res = await window.RestoApi.post('/api/admin/addons/' + addon.id, {
        name: String(addon.name || ''),
        price_int: String(addon.price_int || 0),
        is_active: !addon.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status add-on.');
        return;
      }
      showToast('Status add-on "' + (addon.name || '') + '" diperbarui.');
      await fetchCatalog(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status add-on.');
    }
  }

  function renderAddons() {
    var isList = setGridModeClass(addonsGridEl, 'addons');
    addonsEmptyEl.hidden = state.catalog.addons.length !== 0;

    reconcileKeyedList(addonsGridEl, state.catalog.addons, {
      enterClass: 'is-entering',
      keyFn: function (addon) { return String(addon.id); },
      sigFn: function (addon) {
        return JSON.stringify([isList ? 'list' : 'card', addon.name || '-', Number(addon.price_int || 0), Boolean(addon.is_active)]);
      },
      buildFn: function (addon) {
        var title = String(addon.name || '-');
        var isActive = Boolean(addon.is_active);
        var confirmDelete = function () {
          openConfirmDialog(
            'Hapus Add-on?',
            'Add-on "' + (addon.name || '') + '" akan dihapus dari katalog.',
            'Hapus',
            async function () {
              var res = await window.RestoApi.request('/api/admin/addons/' + addon.id, { method: 'DELETE' });
              if (!res.ok) return res;
              showToast('Add-on berhasil dihapus.');
              await fetchCatalog(true, true);
              return res;
            }
          );
        };

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title', title));
          info.appendChild(createEl('span', 'admin-list-sub', 'Add-on & Topping'));
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', 'admin-list-price', formatRupiah(addon.price_int || 0)));
          meta.appendChild(createEl('span', isActive ? 'pill pill-ok' : 'pill pill-off', isActive ? 'Aktif' : 'Nonaktif'));
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openAddonForm(addon); });
          lActions.appendChild(lEdit);

          var lToggle = createEl('button', 'btn btn-secondary btn-sm', isActive ? 'Nonaktifkan' : 'Aktifkan');
          lToggle.type = 'button';
          lToggle.addEventListener('click', function () { toggleAddonActive(addon); });
          lActions.appendChild(lToggle);

          var lDel = createEl('button', 'btn btn-danger btn-sm');
          lDel.type = 'button';
          lDel.appendChild(createIcon(ICONS.trash, 'icon-sm'));
          lDel.appendChild(createEl('span', '', 'Hapus'));
          lDel.addEventListener('click', confirmDelete);
          lActions.appendChild(lDel);

          row.appendChild(lActions);
          return row;
        }

        var artType = classifyAddonArt(addon);
        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu ' + rkBgClassForArt(artType));
        card.appendChild(buildRkArtwork(artType, 'Ilustrasi ' + title));
        card.appendChild(buildRkBadge(isActive ? 'rk-badge-ok' : 'rk-badge-off', isActive ? 'Aktif' : 'Nonaktif'));
        card.appendChild(buildRkEditBtn('Edit ' + title, function () { openAddonForm(addon); }));

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('p', 'rk-lab', 'Add-on'));
        var hd = createEl('div', 'rk-hd');
        hd.appendChild(createEl('h3', '', title));
        bd.appendChild(hd);
        bd.appendChild(createEl('div', 'rk-pr', formatRupiah(addon.price_int || 0)));
        bd.appendChild(createEl('hr', 'rk-hr'));

        var acRow = createEl('div', 'rk-ac-row');
        acRow.appendChild(buildRkToggleBtn(isActive, title, function () { toggleAddonActive(addon); }, false));
        acRow.appendChild(buildRkIconBtn('', ICONS.trash, 'Hapus ' + title, confirmDelete));
        bd.appendChild(acRow);

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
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
          await fetchCatalog(true, true);
        }
        return res;
      }
    );
  }

  // ================= FETCH & RENDER: TABLES & QR =================
  function fetchTables(silent, force) {
    if (!force && state.inFlight.tables) return state.inFlight.tables;
    if (!force && state.hasLoadedTables && isCacheFresh('tables', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.tables += 1);
    var showFullLoading = !state.hasLoadedTables;
    if (showFullLoading) {
      tablesLoadingEl.hidden = false;
      tablesEmptyEl.hidden = true;
    } else if (silent) {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/admin/tables');
        if (seq !== state.reqSeq.tables) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat daftar meja.')) {
            tablesLoadingEl.hidden = true;
          }
          return;
        }
        state.tables = Array.isArray(res.data) ? res.data : [];
        state.hasLoadedTables = true;
        state.lastFetchedAt.tables = Date.now();
        tablesLoadingEl.hidden = true;
        renderTables();
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.tables) return;
        tablesLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedTables) {
          showError('Gangguan jaringan saat memuat data meja.');
        }
      } finally {
        if (state.inFlight.tables === p) state.inFlight.tables = null;
        if (!showFullLoading && silent) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.tables = p;
    return p;
  }

  async function toggleTableActive(tbl) {
    try {
      var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id, {
        table_code: String(tbl.table_code || ''),
        label: String(tbl.label || ''),
        is_active: !tbl.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status meja.');
        return;
      }
      showToast('Status meja "' + (tbl.table_code || '') + '" diperbarui.');
      await fetchTables(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status meja.');
    }
  }

  function formatTableSessionSummary(tbl, session) {
    if (!session || !Number(session.id)) {
      return 'Belum ada sesi';
    }
    var statusLabel = session.status === 'Aktif' ? 'Aktif' : 'Ditutup';
    var orderCount = Number(session.order_count || 0);
    var paidCount = Number(session.paid_order_count || 0);
    var unpaidCount = Number(session.unpaid_order_count || 0);
    var parts = ['Sesi #' + Number(session.id), statusLabel];
    if (orderCount > 0) {
      if (unpaidCount > 0) {
        parts.push(orderCount + ' pesanan (' + paidCount + ' lunas)');
      } else {
        parts.push(orderCount + ' pesanan (lunas)');
      }
    } else {
      parts.push('0 pesanan');
    }
    return parts.join(' · ');
  }

  function buildTableSessionDetails(session) {
    if (!session || !Number(session.id)) {
      return {
        hasSession: false,
        text: 'Belum ada sesi aktif',
        paymentLabel: '',
        paymentClass: '',
      };
    }
    var orderCount = Number(session.order_count || 0);
    var unpaidCount = Number(session.unpaid_order_count || 0);
    var text = 'Sesi #' + Number(session.id) + ' · ' + orderCount + ' pesanan';
    if (orderCount === 0) {
      return {
        hasSession: true,
        text: text,
        paymentLabel: session.status === 'Aktif' ? 'Aktif' : 'Ditutup',
        paymentClass: session.status === 'Aktif' ? 'is-neutral' : 'is-closed',
      };
    }
    if (unpaidCount > 0) {
      return {
        hasSession: true,
        text: text,
        paymentLabel: 'Belum Lunas',
        paymentClass: 'is-unpaid',
      };
    }
    return {
      hasSession: true,
      text: text,
      paymentLabel: 'Lunas',
      paymentClass: 'is-paid',
    };
  }

  function renderTables() {
    var isList = setGridModeClass(tablesGridEl, 'tables');
    var q = state.tableSearch.trim().toLowerCase();
    var filtered = state.tables.filter(function (t) {
      if (!q) return true;
      var session = t.current_session || null;
      var sessionToken = session ? ('sesi ' + session.id + ' ' + (session.status === 'Aktif' ? 'aktif' : 'ditutup')) : '';
      return (String(t.table_code || '') + ' ' + String(t.label || '') + ' ' + String(t.status || '') + ' ' + sessionToken).toLowerCase().indexOf(q) !== -1;
    });

    printAllQrBtn.disabled = state.tables.length === 0;
    tablesEmptyEl.hidden = filtered.length !== 0;

    reconcileKeyedList(tablesGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (tbl) { return String(tbl.id); },
      sigFn: function (tbl) {
        var s = tbl.current_session || null;
        return JSON.stringify([
          isList ? 'list' : 'card',
          tbl.table_code || '-',
          tbl.label || '',
          tbl.status || '-',
          Boolean(tbl.is_active),
          tbl.qr_url || '',
          s ? Number(s.id || 0) : 0,
          s ? String(s.status || '') : '',
          s ? Number(s.order_count || 0) : 0,
          s ? Number(s.paid_order_count || 0) : 0,
          s ? Number(s.unpaid_order_count || 0) : 0,
          Boolean(tbl.has_active_session),
          Boolean(tbl.can_reopen_session),
        ]);
      },
      buildFn: function (tbl) {
        var code = String(tbl.table_code || '-');
        var tblLabel = tbl.label ? String(tbl.label) : 'Tanpa label';
        var session = tbl.current_session && Number(tbl.current_session.id) > 0 ? tbl.current_session : null;
        var hasActiveSession = Boolean(tbl.has_active_session || tbl.status === 'Aktif' || (session && session.status === 'Aktif'));
        var hasClosedSession = !hasActiveSession && Boolean(session && session.status === 'Selesai');
        var isActiveFlag = Boolean(tbl.is_active);
        var canReopen = hasClosedSession && isActiveFlag && tbl.status !== 'Nonaktif';
        var sessionSummaryText = formatTableSessionSummary(tbl, session);

        var statusPillCls = tbl.status === 'Tersedia' ? 'pill pill-ok' : (hasActiveSession ? 'pill pill-info' : 'pill pill-off');
        var badgeCls = tbl.status === 'Tersedia' ? 'rk-badge-ok' : (hasActiveSession ? 'rk-badge-warn' : 'rk-badge-off');

        var openPrint = function () {
          openQrPrintDrawer([tbl], 'Cetak QR Meja ' + (tbl.table_code || ''));
        };
        var openRegen = function () {
          openConfirmDialog(
            'Buat Ulang Token QR?',
            'QR lama untuk meja "' + (tbl.table_code || '') + '" tidak akan berlaku lagi setelah token baru dibuat. Pastikan Anda mencetak dan menempel QR terbaru di meja.',
            'Buat Ulang Token',
            async function () {
              var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id + '/qr-regenerate', {});
              if (!res.ok) return res;
              showToast('Token QR meja ' + (tbl.table_code || '') + ' berhasil diperbarui.');
              await fetchTables(true, true);
              return res;
            }
          );
        };
        var openCloseSession = function () {
          openConfirmDialog(
            'Tutup Sesi Meja?',
            'Sesi aktif pada meja "' + (tbl.table_code || '') + '" akan ditutup dan meja dikembalikan ke Tersedia bila tidak ada tagihan belum dibayar.',
            'Tutup Sesi',
            async function () {
              var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id + '/close-session', {});
              if (!res.ok) {
                if (res.status === 404 || res.status === 409) {
                  await fetchTables(true, true);
                }
                return res;
              }
              showToast('Sesi meja ' + (tbl.table_code || '') + ' berhasil ditutup.');
              await fetchTables(true, true);
              return res;
            }
          );
        };
        var openReopenSession = function () {
          if (!session || !Number(session.id)) return;
          openConfirmDialog(
            'Buka Kembali Sesi?',
            'Sesi meja ini sudah ditutup. Apakah Anda yakin ingin membukanya kembali? Pesanan dan riwayat pembayaran sebelumnya tetap tersimpan.',
            'Ya, Buka Kembali',
            async function () {
              var res = await window.RestoApi.post('/api/admin/tables/' + tbl.id + '/reopen-session', {
                session_id: Number(session.id),
              });
              if (!res.ok) {
                showError(res.error || 'Gagal membuka kembali sesi meja.');
                if (res.status === 404 || res.status === 409) {
                  await fetchTables(true, true);
                }
                return res;
              }
              showToast('Sesi #' + Number(session.id) + ' meja ' + (tbl.table_code || '') + ' berhasil dibuka kembali.');
              await fetchTables(true, true);
              return res;
            },
            'btn-warn'
          );
        };

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          var qrMini = createEl('div', 'admin-list-qr');
          qrMini.appendChild(buildQrSvg(tbl.qr_url, 'Kode QR Meja ' + code));
          row.appendChild(qrMini);

          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title ocr', code));
          info.appendChild(createEl('span', 'admin-list-sub', tblLabel + ' · ' + sessionSummaryText));
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', statusPillCls, String(tbl.status || '-')));
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lPrint = createEl('button', 'btn btn-primary btn-sm');
          lPrint.type = 'button';
          lPrint.appendChild(createIcon(ICONS.print, 'icon-sm'));
          lPrint.appendChild(createEl('span', '', 'Cetak QR'));
          lPrint.addEventListener('click', openPrint);
          lActions.appendChild(lPrint);

          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openTableForm(tbl); });
          lActions.appendChild(lEdit);

          var lRegen = createEl('button', 'btn btn-warn btn-sm');
          lRegen.type = 'button';
          lRegen.appendChild(createIcon(ICONS.refresh, 'icon-sm'));
          lRegen.appendChild(createEl('span', '', 'Buat Ulang QR'));
          lRegen.addEventListener('click', openRegen);
          lActions.appendChild(lRegen);

          if (hasActiveSession) {
            var lClose = createEl('button', 'btn btn-danger btn-sm');
            lClose.type = 'button';
            lClose.appendChild(createIcon(ICONS.door, 'icon-sm'));
            lClose.appendChild(createEl('span', '', 'Tutup Sesi'));
            lClose.addEventListener('click', openCloseSession);
            lActions.appendChild(lClose);
          } else if (hasClosedSession) {
            var lReopen = createEl('button', 'btn btn-warn btn-sm');
            lReopen.type = 'button';
            lReopen.disabled = !canReopen;
            lReopen.appendChild(createIcon(ICONS.refresh, 'icon-sm'));
            lReopen.appendChild(createEl('span', '', 'Buka Kembali Sesi'));
            lReopen.addEventListener('click', openReopenSession);
            lActions.appendChild(lReopen);
          }

          row.appendChild(lActions);
          return row;
        }

        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu rk-meja rk-bg-table' + (!isActiveFlag ? ' is-inactive' : ''));

        var topRow = createEl('div', 'rk-meja-top');
        topRow.appendChild(buildRkBadge(isActiveFlag ? 'rk-badge-ok' : 'rk-badge-off', isActiveFlag ? 'Aktif' : 'Nonaktif'));
        topRow.appendChild(buildRkEditBtn('Edit Meja ' + code, function () { openTableForm(tbl); }));
        card.appendChild(topRow);

        var headBlock = createEl('div', 'rk-meja-head');
        headBlock.appendChild(createEl('h3', 'rk-meja-title', code));
        var locLine = createEl('div', 'rk-meja-loc');
        locLine.appendChild(createIcon(ICONS.mapPin, 'rk-meja-loc-ic'));
        locLine.appendChild(createEl('span', '', tblLabel));
        headBlock.appendChild(locLine);
        card.appendChild(headBlock);

        var qrStage = createEl('div', 'rk-qr-stage');
        var qrFrame = createEl('div', 'rk-qr-frame');
        var qrBox = createEl('div', 'rk-qr');
        qrBox.appendChild(buildQrSvg(tbl.qr_url, 'Kode QR Meja ' + code));
        qrFrame.appendChild(qrBox);
        qrFrame.appendChild(createEl('span', 'rk-qr-caption', 'SCAN UNTUK MEMESAN'));
        qrStage.appendChild(qrFrame);
        card.appendChild(qrStage);

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('hr', 'rk-hr'));

        var sDetails = buildTableSessionDetails(session);
        var sessionRow = createEl('div', 'rk-session-row');
        sessionRow.appendChild(createIcon(ICONS.receipt, 'rk-session-ic'));
        sessionRow.appendChild(createEl('span', 'rk-session-text', sDetails.text));
        if (sDetails.paymentLabel) {
          sessionRow.appendChild(createEl('span', 'rk-pay-pill ' + sDetails.paymentClass, sDetails.paymentLabel));
        }
        bd.appendChild(sessionRow);

        var statusLabelText = hasActiveSession
          ? 'Meja Aktif'
          : (!isActiveFlag || tbl.status === 'Nonaktif' ? 'Nonaktif' : 'Tersedia');
        var statusDotClass = hasActiveSession
          ? 'is-active'
          : (!isActiveFlag || tbl.status === 'Nonaktif' ? 'is-off' : 'is-ready');

        var acRow = createEl('div', 'rk-ac-row rk-meja-status-row');
        var statusChip = createEl('div', 'rk-meja-state');
        statusChip.appendChild(createEl('span', 'rk-state-dot ' + statusDotClass));
        statusChip.appendChild(createEl('span', 'rk-state-label', statusLabelText));
        acRow.appendChild(statusChip);

        var acBtns = createEl('div', 'rk-ac-btns');
        acBtns.appendChild(buildRkIconBtn('rk-dl-neutral rk-meja-icbtn', ICONS.print, 'Cetak QR ' + code, openPrint));
        acBtns.appendChild(buildRkIconBtn('rk-dl-neutral rk-meja-icbtn', ICONS.refresh, 'Regenerasi QR ' + code, openRegen));
        acRow.appendChild(acBtns);
        bd.appendChild(acRow);

        var toggleRow = createEl('div', 'rk-meja-toggle-row');
        toggleRow.appendChild(buildRkToggleBtn(isActiveFlag, 'Meja ' + code, function () { toggleTableActive(tbl); }, true));
        bd.appendChild(toggleRow);

        if (hasActiveSession) {
          var closeBtn = createEl('button', 'rk-ts');
          closeBtn.type = 'button';
          closeBtn.appendChild(createRkIcon('M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M4 21h16M14 12h.01'));
          closeBtn.appendChild(createEl('span', '', 'Tutup Sesi'));
          closeBtn.addEventListener('click', openCloseSession);
          bd.appendChild(closeBtn);
        } else if (hasClosedSession) {
          var reopenBtn = createEl('button', 'rk-ts rk-ts-reopen');
          reopenBtn.type = 'button';
          reopenBtn.disabled = !canReopen;
          reopenBtn.appendChild(createRkIcon('M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5'));
          reopenBtn.appendChild(createEl('span', '', 'Buka Kembali Sesi'));
          reopenBtn.addEventListener('click', openReopenSession);
          bd.appendChild(reopenBtn);
        } else {
          var emptySessionBtn = createEl('button', 'rk-ts');
          emptySessionBtn.type = 'button';
          emptySessionBtn.disabled = true;
          emptySessionBtn.appendChild(createRkIcon('M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M4 21h16M14 12h.01'));
          emptySessionBtn.appendChild(createEl('span', '', 'Tutup Sesi'));
          bd.appendChild(emptySessionBtn);
        }

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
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
          await fetchTables(true, true);
        }
        return res;
      }
    );
  }

  // ================= FETCH & RENDER: STAFF =================
  function fetchStaff(silent, force) {
    if (!force && state.inFlight.staff) return state.inFlight.staff;
    if (!force && state.hasLoadedStaff && isCacheFresh('staff', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.staff += 1);
    var showFullLoading = !state.hasLoadedStaff;
    if (showFullLoading) {
      staffLoadingEl.hidden = false;
      staffEmptyEl.hidden = true;
    } else if (silent) {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/admin/staff');
        if (seq !== state.reqSeq.staff) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat akun staf.')) {
            staffLoadingEl.hidden = true;
          }
          return;
        }
        state.staff = Array.isArray(res.data) ? res.data : [];
        state.hasLoadedStaff = true;
        state.lastFetchedAt.staff = Date.now();
        staffLoadingEl.hidden = true;
        renderStaff();
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.staff) return;
        staffLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedStaff) {
          showError('Gangguan jaringan saat memuat akun staf.');
        }
      } finally {
        if (state.inFlight.staff === p) state.inFlight.staff = null;
        if (!showFullLoading && silent) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.staff = p;
    return p;
  }

  async function toggleStaffActive(user) {
    try {
      var res = await window.RestoApi.post('/api/admin/staff/' + user.id, {
        name: String(user.name || ''),
        role: String(user.role || 'Kasir'),
        is_active: !user.is_active,
      });
      if (!res.ok) {
        handleApiFailure(res, 'Gagal mengubah status akun staf.');
        return;
      }
      showToast('Status staf "' + (user.username || '') + '" diperbarui.');
      await fetchStaff(true, true);
    } catch (_err) {
      showError('Gangguan jaringan saat mengubah status staf.');
    }
  }

  function getStaffInitials(name) {
    var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return '?';
    return parts.slice(0, 2).map(function (pt) {
      return pt.charAt(0).toUpperCase();
    }).join('');
  }

  function getStaffPhotoUrl(user) {
    if (!user) return '';
    var raw = user.photo_url ? String(user.photo_url).trim() : (user.photo_path ? String(user.photo_path).trim() : '');
    if (!raw) return '';
    var base = raw.split('?')[0];
    if (!/^\/assets\/images\/staff\/[a-f0-9]{32}\.(?:jpg|png|webp)$/.test(base)) return '';
    return raw;
  }

  function staffAvatarRoleClass(role) {
    if (role === 'Admin') return 'is-admin';
    if (role === 'Kasir') return 'is-kasir';
    return 'is-dapur';
  }

  function buildStaffAvatar(user, sizeClass) {
    var name = String((user && user.name) || '-');
    var role = String((user && user.role) || '');
    var initials = getStaffInitials(name);
    var photoUrl = getStaffPhotoUrl(user);

    var wrap = createEl('div', sizeClass + ' ' + staffAvatarRoleClass(role));
    var fallback = createEl('span', 'staff-avatar-initials', initials);
    fallback.setAttribute('aria-hidden', 'true');

    if (photoUrl) {
      var img = document.createElement('img');
      img.className = 'staff-avatar-img';
      img.setAttribute('src', photoUrl);
      img.setAttribute('alt', 'Foto profil ' + name);
      img.decoding = 'async';
      fallback.hidden = true;
      img.addEventListener('error', function () {
        img.remove();
        fallback.hidden = false;
      });
      wrap.appendChild(img);
    }

    wrap.appendChild(fallback);
    return wrap;
  }

  function renderStaff() {
    var isList = setGridModeClass(staffGridEl, 'staff');
    var q = state.staffSearch.trim().toLowerCase();
    var filtered = state.staff.filter(function (u) {
      if (state.staffRoleFilter && u.role !== state.staffRoleFilter) return false;
      if (!q) return true;
      return (String(u.name || '') + ' ' + String(u.username || '') + ' ' + String(u.role || '')).toLowerCase().indexOf(q) !== -1;
    });

    staffEmptyEl.hidden = filtered.length !== 0;

    reconcileKeyedList(staffGridEl, filtered, {
      enterClass: 'is-entering',
      keyFn: function (user) { return String(user.id); },
      sigFn: function (user) {
        return JSON.stringify([
          isList ? 'list' : 'card',
          user.name || '-',
          user.username || '-',
          user.role || '-',
          Boolean(user.is_active),
          getStaffPhotoUrl(user),
        ]);
      },
      buildFn: function (user) {
        var name = String(user.name || '-');
        var username = String(user.username || '-');
        var role = String(user.role || '-');
        var isActive = Boolean(user.is_active);
        var rolePill = role === 'Admin' ? 'pill pill-info' : (role === 'Kasir' ? 'pill pill-cyan' : 'pill pill-warn');

        if (isList) {
          var row = createEl('article', 'admin-list-row');
          row.appendChild(buildStaffAvatar(user, 'staff-list-avatar'));
          var info = createEl('div', 'admin-list-info');
          info.appendChild(createEl('h3', 'admin-list-title', name));
          info.appendChild(createEl('span', 'admin-list-sub ocr', username));
          row.appendChild(info);

          var meta = createEl('div', 'admin-list-meta');
          meta.appendChild(createEl('span', rolePill, role));
          meta.appendChild(createEl('span', isActive ? 'pill pill-ok' : 'pill pill-off', isActive ? 'Aktif' : 'Nonaktif'));
          row.appendChild(meta);

          var lActions = createEl('div', 'admin-list-actions');
          var lEdit = createEl('button', 'btn btn-secondary btn-sm');
          lEdit.type = 'button';
          lEdit.appendChild(createIcon(ICONS.edit, 'icon-sm'));
          lEdit.appendChild(createEl('span', '', 'Edit'));
          lEdit.addEventListener('click', function () { openStaffForm(user); });
          lActions.appendChild(lEdit);

          var lReset = createEl('button', 'btn btn-warn btn-sm');
          lReset.type = 'button';
          lReset.appendChild(createIcon(ICONS.key, 'icon-sm'));
          lReset.appendChild(createEl('span', '', 'Reset Password'));
          lReset.addEventListener('click', function () { openResetPasswordForm(user); });
          lActions.appendChild(lReset);

          var lToggle = createEl('button', 'btn btn-secondary btn-sm', isActive ? 'Nonaktifkan' : 'Aktifkan');
          lToggle.type = 'button';
          lToggle.addEventListener('click', function () { toggleStaffActive(user); });
          lActions.appendChild(lToggle);

          row.appendChild(lActions);
          return row;
        }

        var wrap = createEl('div', 'rw');
        var card = createEl('article', 'rk menu rk-staff ' + rkBgClassForRole(role));
        card.appendChild(buildStaffAvatar(user, 'staff-card-avatar'));
        card.appendChild(createEl('div', 'rk-fade rk-fade-p'));
        card.appendChild(buildRkBadge(isActive ? 'rk-badge-ok' : 'rk-badge-off', isActive ? 'Aktif' : 'Nonaktif'));
        card.appendChild(buildRkEditBtn('Edit ' + name, function () { openStaffForm(user); }));

        var bd = createEl('div', 'rk-bd');
        bd.appendChild(createEl('p', 'rk-lab rk-lab-cyan', role));
        var hd = createEl('div', 'rk-hd');
        hd.appendChild(createEl('h3', '', name));
        bd.appendChild(hd);
        bd.appendChild(createEl('div', 'rk-ds ocr', '@' + username));
        bd.appendChild(createEl('hr', 'rk-hr'));

        var acRow = createEl('div', 'rk-ac-row');
        acRow.appendChild(buildRkToggleBtn(isActive, name, function () { toggleStaffActive(user); }, false));
        acRow.appendChild(buildRkIconBtn('rk-dl-neutral', ICONS.key, 'Reset Password ' + username, function () { openResetPasswordForm(user); }));
        bd.appendChild(acRow);

        card.appendChild(bd);
        wrap.appendChild(card);
        return wrap;
      },
    });
  }

  function openStaffForm(existing) {
    var isEdit = Boolean(existing);
    var savedPhotoUrl = isEdit ? getStaffPhotoUrl(existing) : '';
    var stagedFile = null;
    var removePhoto = false;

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

    // Photo profile control
    var photoSection = createEl('div', 'field-group');
    photoSection.appendChild(createEl('span', 'field-label', 'Foto Profil (opsional)'));

    var photoCard = createEl('div', 'staff-photo-field');
    var previewWrap = createEl('div', 'staff-photo-preview ' + staffAvatarRoleClass(roleSelect.value));
    var previewImg = document.createElement('img');
    previewImg.className = 'staff-avatar-img';
    previewImg.alt = 'Pratinjau foto profil staf';
    previewImg.hidden = true;
    var previewInitials = createEl('span', 'staff-avatar-initials', getStaffInitials(nameInput.value));
    previewInitials.setAttribute('aria-hidden', 'true');
    previewWrap.appendChild(previewImg);
    previewWrap.appendChild(previewInitials);
    photoCard.appendChild(previewWrap);

    var photoBody = createEl('div', 'staff-photo-body');
    var photoInputId = 'staff-photo-input-' + Date.now();
    var photoInput = createEl('input', 'visually-hidden');
    photoInput.id = photoInputId;
    photoInput.type = 'file';
    photoInput.accept = 'image/jpeg,image/png,image/webp';
    photoBody.appendChild(photoInput);

    var photoMeta = createEl('p', 'staff-photo-meta', '');
    var photoErr = createEl('p', 'staff-photo-error', '');
    photoErr.setAttribute('role', 'alert');
    photoErr.hidden = true;
    photoBody.appendChild(photoMeta);

    var photoActions = createEl('div', 'staff-photo-actions');
    var pickLabel = createEl('label', 'btn btn-secondary btn-sm staff-photo-pick-btn');
    pickLabel.setAttribute('for', photoInputId);
    var pickText = createEl('span', '', 'Unggah Foto');
    pickLabel.appendChild(pickText);
    photoActions.appendChild(pickLabel);

    var deletePhotoBtn = createEl('button', 'btn btn-danger btn-sm', 'Hapus Foto');
    deletePhotoBtn.type = 'button';
    deletePhotoBtn.hidden = true;
    photoActions.appendChild(deletePhotoBtn);

    var cancelPhotoBtn = createEl('button', 'btn btn-secondary btn-sm', 'Batal');
    cancelPhotoBtn.type = 'button';
    cancelPhotoBtn.hidden = true;
    photoActions.appendChild(cancelPhotoBtn);

    photoBody.appendChild(photoActions);
    photoBody.appendChild(photoErr);
    photoBody.appendChild(createEl('span', 'field-hint', 'Format JPG, PNG, atau WebP (maks. 2 MB). Perubahan tersimpan setelah menekan Simpan.'));
    photoCard.appendChild(photoBody);
    photoSection.appendChild(photoCard);

    function setPhotoError(msg) {
      photoErr.textContent = msg || '';
      photoErr.hidden = !msg;
    }

    function refreshPhotoPreview() {
      previewWrap.className = 'staff-photo-preview ' + staffAvatarRoleClass(roleSelect.value);
      previewInitials.textContent = getStaffInitials(nameInput.value);

      var activeSrc = '';
      if (state.previewObjectUrl) {
        activeSrc = state.previewObjectUrl;
      } else if (!removePhoto && savedPhotoUrl) {
        activeSrc = savedPhotoUrl;
      }

      if (activeSrc) {
        if (previewImg.getAttribute('src') !== activeSrc) {
          previewImg.setAttribute('src', activeSrc);
        }
        previewImg.hidden = false;
        previewInitials.hidden = true;
      } else {
        previewImg.hidden = true;
        previewImg.removeAttribute('src');
        previewInitials.hidden = false;
      }

      if (stagedFile) {
        photoMeta.textContent = 'Dipilih: ' + stagedFile.name + ' (' + formatFileSize(stagedFile.size) + ') — belum disimpan.';
        pickText.textContent = 'Ganti Foto';
        cancelPhotoBtn.textContent = 'Batal perubahan';
        cancelPhotoBtn.hidden = false;
        deletePhotoBtn.hidden = true;
      } else if (removePhoto) {
        photoMeta.textContent = 'Foto akan dihapus setelah Anda menekan Simpan.';
        pickText.textContent = 'Unggah Foto';
        cancelPhotoBtn.textContent = 'Batal hapus';
        cancelPhotoBtn.hidden = false;
        deletePhotoBtn.hidden = true;
      } else if (savedPhotoUrl) {
        photoMeta.textContent = 'Foto profil tersimpan aktif.';
        pickText.textContent = 'Ganti Foto';
        cancelPhotoBtn.hidden = true;
        deletePhotoBtn.hidden = false;
      } else {
        photoMeta.textContent = 'Belum ada foto. Inisial nama akan ditampilkan.';
        pickText.textContent = 'Unggah Foto';
        cancelPhotoBtn.hidden = true;
        deletePhotoBtn.hidden = true;
      }
    }

    previewImg.addEventListener('error', function () {
      previewImg.hidden = true;
      previewImg.removeAttribute('src');
      previewInitials.hidden = false;
      if (!stagedFile && !removePhoto && savedPhotoUrl) {
        photoMeta.textContent = 'Foto lama gagal dimuat. Menampilkan inisial.';
      }
    });

    photoInput.addEventListener('change', function () {
      setPhotoError('');
      var file = photoInput.files && photoInput.files[0];
      if (!file) return;
      if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
        photoInput.value = '';
        setPhotoError('Format foto harus JPG, PNG, atau WebP.');
        return;
      }
      if (file.size > MAX_IMAGE_BYTES) {
        photoInput.value = '';
        setPhotoError('Ukuran foto maksimal 2 MB.');
        return;
      }
      revokePreviewUrl();
      stagedFile = file;
      removePhoto = false;
      state.previewObjectUrl = URL.createObjectURL(file);
      refreshPhotoPreview();
    });

    deletePhotoBtn.addEventListener('click', function () {
      setPhotoError('');
      revokePreviewUrl();
      stagedFile = null;
      photoInput.value = '';
      removePhoto = true;
      refreshPhotoPreview();
    });

    cancelPhotoBtn.addEventListener('click', function () {
      setPhotoError('');
      revokePreviewUrl();
      stagedFile = null;
      photoInput.value = '';
      removePhoto = false;
      refreshPhotoPreview();
    });

    nameInput.addEventListener('input', refreshPhotoPreview);
    roleSelect.addEventListener('change', refreshPhotoPreview);
    refreshPhotoPreview();

    var activeCheckbox = null;
    openFormDrawer(
      'Akun Staf',
      isEdit ? 'Edit Staf' : 'Tambah Staf Baru',
      'Simpan',
      function (container) {
        container.appendChild(photoSection);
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
        var fd = new FormData();
        fd.append('name', nameInput.value.trim());
        fd.append('role', roleSelect.value);
        if (isEdit) {
          fd.append('is_active', activeCheckbox.checked ? '1' : '0');
          if (removePhoto) fd.append('remove_photo', '1');
        } else {
          fd.append('username', usernameInput.value.trim());
          fd.append('password', pwInput.value);
        }
        if (stagedFile) {
          fd.append('photo', stagedFile);
        }

        var url = isEdit ? '/api/admin/staff/' + existing.id : '/api/admin/staff';
        var res = await postFormData(url, fd, false);
        if (res.ok) {
          revokePreviewUrl();
          var currentUserId = Number(bodyEl.getAttribute('data-user-id') || 0);
          if (res.data && currentUserId > 0 && Number(res.data.id) === currentUserId) {
            var nextName = String(res.data.name || '');
            var nextRole = String(res.data.role || 'Admin');
            var nextPhotoUrl = getStaffPhotoUrl(res.data);
            if (nextName && sidebarUserNameEl) {
              sidebarUserNameEl.textContent = nextName;
            }
            if (nextName && profNameInput) {
              profNameInput.value = nextName;
            }
            if (window.RestoApi && typeof window.RestoApi.syncProfileAvatars === 'function') {
              window.RestoApi.syncProfileAvatars(nextPhotoUrl, nextName, nextRole, false);
            }
          }
          showToast(isEdit ? 'Data staf diperbarui.' : 'Akun staf baru berhasil dibuat.');
          await fetchStaff(true, true);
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
  function readSavedSettingsCategory() {
    try {
      var saved = localStorage.getItem(SETTINGS_CAT_STORAGE_KEY);
      if (saved && VALID_SETTINGS_CATS.indexOf(saved) !== -1) {
        return saved;
      }
    } catch (_err) {
      // ignore storage errors
    }
    return 'restoran';
  }

  function switchSettingsCategory(cat) {
    var target = VALID_SETTINGS_CATS.indexOf(cat) !== -1 ? cat : 'restoran';
    state.settingsCategory = target;
    settingsCatBtns.forEach(function (btn) {
      var isMatch = btn.getAttribute('data-settings-cat') === target;
      btn.classList.toggle('is-active', isMatch);
      btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
    });
    VALID_SETTINGS_CATS.forEach(function (key) {
      var panel = settingsCatPanels[key];
      if (panel) panel.hidden = key !== target;
    });
    try {
      localStorage.setItem(SETTINGS_CAT_STORAGE_KEY, target);
    } catch (_err) {
      // ignore storage errors
    }
    if (target === 'struk') {
      renderReceiptPreview();
    }
  }

  function setButtonLoading(btn, spinner, labelEl, isLoading, loadingText, idleText) {
    if (btn) btn.disabled = Boolean(isLoading);
    if (spinner) spinner.hidden = !isLoading;
    if (labelEl) labelEl.textContent = isLoading ? loadingText : idleText;
  }

  function formatFileSize(bytes) {
    var num = Number(bytes || 0);
    if (num >= 1024 * 1024) {
      return (num / (1024 * 1024)).toFixed(2) + ' MB';
    }
    return Math.max(1, Math.round(num / 1024)) + ' KB';
  }

  function updateCharCounter(inputEl, counterEl, maxLen) {
    if (!inputEl || !counterEl) return;
    var len = String(inputEl.value || '').length;
    counterEl.textContent = len + '/' + maxLen;
    var ratio = maxLen > 0 ? len / maxLen : 0;
    counterEl.classList.toggle('is-at-limit', len >= maxLen);
    counterEl.classList.toggle('is-near-limit', len < maxLen && ratio >= 0.85);
  }

  function updateAllSettingsCounters() {
    updateCharCounter(setNameInput, setNameCountEl, 120);
    updateCharCounter(setAddressInput, setAddressCountEl, 255);
    updateCharCounter(receiptSetNameInput, receiptSetNameCountEl, 120);
    updateCharCounter(receiptSetAddressInput, receiptSetAddressCountEl, 255);
    updateCharCounter(setReceiptNoteInput, setReceiptNoteCountEl, 255);
  }

  function revokeLogoPreviewUrl() {
    if (state.logoPreviewUrl) {
      try {
        URL.revokeObjectURL(state.logoPreviewUrl);
      } catch (_err) {
        // ignore revoke failure
      }
      state.logoPreviewUrl = null;
    }
  }

  function clearStagedLogo() {
    state.logoFile = null;
    revokeLogoPreviewUrl();
    if (logoFileInput) logoFileInput.value = '';
  }

  function getSavedLogoPath() {
    var raw = state.settings && state.settings.logo_path ? String(state.settings.logo_path) : '';
    return isSafeImageUrl(raw) ? raw : '';
  }

  function getEffectiveLogoSrc() {
    if (state.logoPreviewUrl) return state.logoPreviewUrl;
    return getSavedLogoPath();
  }

  function renderLogoUI() {
    var savedPath = getSavedLogoPath();
    var stagedFile = state.logoFile;
    var effectiveSrc = getEffectiveLogoSrc();
    var busy = Boolean(state.logoUploading || state.logoDeleting);

    if (logoPreviewImg && logoPreviewEmpty) {
      if (effectiveSrc) {
        if (logoPreviewImg.getAttribute('src') !== effectiveSrc) {
          logoPreviewImg.setAttribute('src', effectiveSrc);
        }
        logoPreviewImg.hidden = false;
        logoPreviewEmpty.hidden = true;
      } else {
        logoPreviewImg.removeAttribute('src');
        logoPreviewImg.hidden = true;
        logoPreviewEmpty.hidden = false;
      }
    }

    if (logoFileMetaEl) {
      if (stagedFile) {
        logoFileMetaEl.textContent = 'Dipilih: ' + stagedFile.name + ' (' + formatFileSize(stagedFile.size) + ') — belum disimpan.';
      } else if (savedPath) {
        logoFileMetaEl.textContent = 'Logo restoran aktif dan tampil pada struk pembayaran Kasir.';
      } else {
        logoFileMetaEl.textContent = 'Belum ada file logo tersimpan.';
      }
    }

    if (logoPickLabelEl) {
      logoPickLabelEl.textContent = (savedPath || stagedFile) ? 'Ganti Logo' : 'Pilih Logo';
    }
    if (logoUploadBtn) {
      logoUploadBtn.disabled = !stagedFile || busy;
    }
    if (logoCancelPickBtn) {
      logoCancelPickBtn.hidden = !stagedFile;
      logoCancelPickBtn.disabled = busy;
    }
    if (logoDeleteBtn) {
      logoDeleteBtn.hidden = !savedPath;
      logoDeleteBtn.disabled = busy;
    }

    if (receiptLogoThumb && receiptLogoThumbEmpty) {
      if (effectiveSrc) {
        if (receiptLogoThumb.getAttribute('src') !== effectiveSrc) {
          receiptLogoThumb.setAttribute('src', effectiveSrc);
        }
        receiptLogoThumb.hidden = false;
        receiptLogoThumbEmpty.hidden = true;
      } else {
        receiptLogoThumb.removeAttribute('src');
        receiptLogoThumb.hidden = true;
        receiptLogoThumbEmpty.hidden = false;
      }
    }
    if (receiptLogoStatusEl) {
      if (stagedFile) {
        receiptLogoStatusEl.textContent = 'Pratinjau logo baru (belum disimpan di kategori Restoran).';
      } else if (savedPath) {
        receiptLogoStatusEl.textContent = 'Logo aktif dari kategori Restoran.';
      } else {
        receiptLogoStatusEl.textContent = 'Belum ada logo. Anda dapat mengunggahnya di kategori Restoran.';
      }
    }
  }

  function appendReceiptLine(parent, label, value, extraClass) {
    var line = createEl('div', 'receipt-line' + (extraClass ? ' ' + extraClass : ''));
    line.appendChild(createEl('span', '', label));
    line.appendChild(createEl('span', '', value));
    parent.appendChild(line);
  }

  function renderReceiptPreview() {
    if (!receiptPreviewSheetEl) return;
    clearNode(receiptPreviewSheetEl);

    var nameVal = (receiptSetNameInput ? receiptSetNameInput.value : (setNameInput ? setNameInput.value : '')).trim();
    var addrVal = (receiptSetAddressInput ? receiptSetAddressInput.value : (setAddressInput ? setAddressInput.value : '')).trim();
    var noteVal = (setReceiptNoteInput ? setReceiptNoteInput.value : '').trim();
    var logoSrc = getEffectiveLogoSrc();

    receiptPreviewSheetEl.appendChild(createEl('div', 'receipt-preview-ribbon', 'PRATINJAU'));

    var head = createEl('div', 'receipt-head');
    if (logoSrc) {
      var logoImg = createEl('img', 'receipt-logo');
      logoImg.setAttribute('src', logoSrc);
      logoImg.setAttribute('alt', 'Logo pratinjau struk');
      logoImg.addEventListener('error', function () {
        logoImg.remove();
      });
      head.appendChild(logoImg);
    }
    head.appendChild(createEl('h3', 'receipt-store-name', nameVal || 'Nama Restoran'));
    if (addrVal) {
      head.appendChild(createEl('p', 'receipt-store-addr', addrVal));
    }
    receiptPreviewSheetEl.appendChild(head);

    var meta = createEl('div', 'receipt-meta');
    appendReceiptLine(meta, 'No. Transaksi', 'TRX-CONTOH-001');
    appendReceiptLine(meta, 'No. Pesanan', 'ORD-0001');
    appendReceiptLine(meta, 'Customer', 'Budi (Contoh)');
    appendReceiptLine(meta, 'Meja', 'M-01');
    appendReceiptLine(meta, 'Waktu Bayar', formatDateTime(new Date().toISOString()));
    appendReceiptLine(meta, 'Kasir', sidebarUserNameEl ? sidebarUserNameEl.textContent : 'Staf Kasir');
    receiptPreviewSheetEl.appendChild(meta);

    var sampleItems = [
      {
        name: 'Ayam Bakar Pedas',
        qty: 2,
        price: 25000,
        sub: 'Level 3 (+Rp0), Extra Sambal (+Rp3.000)',
        total: 56000,
      },
      {
        name: 'Es Teh Manis',
        qty: 2,
        price: 6000,
        sub: '',
        total: 12000,
      },
    ];
    var itemsWrap = createEl('div', 'receipt-items');
    sampleItems.forEach(function (item) {
      var row = createEl('div', 'receipt-item-row');
      appendReceiptLine(row, item.name + ' x' + item.qty, formatRupiah(item.total));
      if (item.sub) {
        row.appendChild(createEl('div', 'receipt-line-sub', item.sub));
      }
      itemsWrap.appendChild(row);
    });
    receiptPreviewSheetEl.appendChild(itemsWrap);

    var totals = createEl('div', 'receipt-totals');
    appendReceiptLine(totals, 'TOTAL', formatRupiah(68000), 'receipt-grand-total');
    appendReceiptLine(totals, 'Metode', 'Tunai');
    appendReceiptLine(totals, 'Uang diterima', formatRupiah(100000));
    appendReceiptLine(totals, 'Kembalian', formatRupiah(32000));
    receiptPreviewSheetEl.appendChild(totals);

    if (noteVal) {
      receiptPreviewSheetEl.appendChild(createEl('p', 'receipt-note', noteVal));
    }
  }

  function applyRestaurantNameToChrome(nameVal) {
    if (!nameVal) return;
    state.restaurantName = String(nameVal);
    if (sidebarBrandNameEl) sidebarBrandNameEl.textContent = state.restaurantName;
    if (sidebarBrandLogoEl) sidebarBrandLogoEl.setAttribute('alt', 'Logo ' + state.restaurantName);
    bodyEl.setAttribute('data-restaurant', state.restaurantName);
  }

  function applyRestaurantLogoToChrome(rawLogoPath, bustCache) {
    if (!sidebarBrandMarkEl || !sidebarBrandLogoEl || !sidebarBrandFallbackEl) return;
    var cleanPath = rawLogoPath && typeof rawLogoPath === 'string' ? rawLogoPath.trim() : '';
    var isValidLogo = /^\/assets\/images\/logo\/[a-f0-9]{32}\.(?:jpg|png|webp)$/.test(cleanPath);
    if (isValidLogo) {
      var nextSrc = bustCache ? (cleanPath + '?v=' + Date.now()) : cleanPath;
      var currentSrc = sidebarBrandLogoEl.getAttribute('src') || '';
      var currentBase = currentSrc.split('?')[0];
      if (bustCache || currentBase !== cleanPath || sidebarBrandLogoEl.hidden) {
        sidebarBrandLogoEl.setAttribute('src', nextSrc);
      }
      sidebarBrandLogoEl.setAttribute('alt', 'Logo ' + (state.restaurantName || 'Restoran'));
      sidebarBrandLogoEl.hidden = false;
      sidebarBrandFallbackEl.hidden = true;
      sidebarBrandMarkEl.classList.add('has-logo');
    } else {
      sidebarBrandLogoEl.hidden = true;
      sidebarBrandLogoEl.removeAttribute('src');
      sidebarBrandFallbackEl.hidden = false;
      sidebarBrandMarkEl.classList.remove('has-logo');
    }
  }

  function syncSettingsInputsFromState(data) {
    var safeData = data || {};
    var nameStr = String(safeData.name || '');
    var addrStr = String(safeData.address || '');
    var noteStr = String(safeData.receipt_note || '');

    if (setNameInput) setNameInput.value = nameStr;
    if (receiptSetNameInput) receiptSetNameInput.value = nameStr;
    if (setAddressInput) setAddressInput.value = addrStr;
    if (receiptSetAddressInput) receiptSetAddressInput.value = addrStr;
    if (setReceiptNoteInput) setReceiptNoteInput.value = noteStr;

    updateAllSettingsCounters();
    renderLogoUI();
    renderReceiptPreview();
  }

  function syncNameFields(sourceEl) {
    var val = sourceEl ? sourceEl.value : '';
    if (sourceEl === setNameInput && receiptSetNameInput) {
      receiptSetNameInput.value = val;
    } else if (sourceEl === receiptSetNameInput && setNameInput) {
      setNameInput.value = val;
    }
    updateCharCounter(setNameInput, setNameCountEl, 120);
    updateCharCounter(receiptSetNameInput, receiptSetNameCountEl, 120);
    renderReceiptPreview();
  }

  function syncAddressFields(sourceEl) {
    var val = sourceEl ? sourceEl.value : '';
    if (sourceEl === setAddressInput && receiptSetAddressInput) {
      receiptSetAddressInput.value = val;
    } else if (sourceEl === receiptSetAddressInput && setAddressInput) {
      setAddressInput.value = val;
    }
    updateCharCounter(setAddressInput, setAddressCountEl, 255);
    updateCharCounter(receiptSetAddressInput, receiptSetAddressCountEl, 255);
    renderReceiptPreview();
  }

  function fetchSettings(silent, force) {
    if (!force && state.inFlight.settings) return state.inFlight.settings;
    if (!force && state.hasLoadedSettings && isCacheFresh('settings', TAB_FRESH_MS)) {
      return Promise.resolve();
    }

    var seq = (state.reqSeq.settings += 1);
    var showFullLoading = !state.hasLoadedSettings;
    if (showFullLoading) {
      settingsLoadingEl.hidden = false;
      settingsContentEl.hidden = true;
    } else if (silent) {
      setTopbarIndicator(1);
    }

    var p = (async function () {
      try {
        var res = await window.RestoApi.get('/api/admin/settings');
        if (seq !== state.reqSeq.settings) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat pengaturan restoran.')) {
            settingsLoadingEl.hidden = true;
          }
          return;
        }
        state.settings = res.data || {};
        state.hasLoadedSettings = true;
        state.lastFetchedAt.settings = Date.now();
        syncSettingsInputsFromState(state.settings);
        if (state.settings.name) {
          applyRestaurantNameToChrome(state.settings.name);
        }
        applyRestaurantLogoToChrome(state.settings.logo_path || null, false);
        switchSettingsCategory(state.settingsCategory);
        settingsLoadingEl.hidden = true;
        settingsContentEl.hidden = false;
        updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.settings) return;
        settingsLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedSettings) {
          showError('Gangguan jaringan saat memuat pengaturan.');
        }
      } finally {
        if (state.inFlight.settings === p) state.inFlight.settings = null;
        if (!showFullLoading && silent) setTopbarIndicator(-1);
      }
    })();

    state.inFlight.settings = p;
    return p;
  }

  // ================= FETCH & RENDER: NOTIFICATIONS =================
  function fetchNotifications(silent, force) {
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
        var res = await window.RestoApi.get('/api/admin/notifications?limit=50');
        if (seq !== state.reqSeq.notifications) return;
        if (!res.ok) {
          if (!handleApiFailure(res, 'Gagal memuat notifikasi admin.')) {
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
        var unread = state.notifications.reduce(function (acc, n) {
          return acc + (n && !n.is_read ? 1 : 0);
        }, 0);
        updateNotifBadges(unread);
        if (state.activeTab === 'notifications') updateSyncText();
      } catch (_err) {
        if (seq !== state.reqSeq.notifications) return;
        notifLoadingEl.hidden = true;
        if (!silent || !state.hasLoadedNotifs) showError('Gangguan jaringan saat memuat notifikasi.');
      } finally {
        if (state.inFlight.notifications === p) state.inFlight.notifications = null;
        if (!showFullLoading && silent && state.activeTab === 'notifications') setTopbarIndicator(-1);
      }
    })();

    state.inFlight.notifications = p;
    return p;
  }

  function renderNotifications() {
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
        return card;
      },
    });
  }

  async function markNotificationRead(id) {
    if (!id || state.inFlightNotifs.has(id)) return;
    state.inFlightNotifs.add(id);
    renderNotifications();
    renderNotifPopover();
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
      renderNotifPopover();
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
    markAllReadBtn.disabled = true;
    if (npMarkAllBtn) npMarkAllBtn.disabled = true;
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
      renderNotifPopover();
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

  if (collapseNavBtn) {
    collapseNavBtn.addEventListener('click', function () {
      applySidebarCollapse(!state.sidebarCollapsed);
    });
  }

  viewToggleBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setViewMode(btn.getAttribute('data-view-scope'), btn.getAttribute('data-view-mode'));
    });
  });

  tabButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-tab'));
    });
  });

  async function refreshActiveWorkspace() {
    if (activeRefreshCount > 0) return true;
    activeRefreshCount += 1;
    var cacheKey = activeFetchCacheKey();
    var beforeTs = Number(state.lastFetchedAt[cacheKey] || 0);
    try {
      await Promise.allSettled([
        Promise.resolve(loadActiveTabData(true, true)),
        Promise.resolve(fetchNotifications(true, true)),
      ]);
      var afterTs = Number(state.lastFetchedAt[cacheKey] || 0);
      return afterTs > beforeTs;
    } catch (_err) {
      return false;
    } finally {
      activeRefreshCount = Math.max(0, activeRefreshCount - 1);
    }
  }

  bellBtn.addEventListener('click', function (event) {
    event.stopPropagation();
    toggleNotifPopover();
  });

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
    if (notifPopoverEl.contains(event.target) || bellBtn.contains(event.target)) return;
    closeNotifPopover();
  });

  themeBtn.addEventListener('click', function () {
    applyTheme(bodyEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });

  if (topbarProfileBtn) {
    topbarProfileBtn.addEventListener('click', function () {
      switchTab('settings');
    });
  }

  // Dashboard bindings
  if (dashSearchInput) {
    dashSearchInput.addEventListener('input', function () {
      state.dashSearch = dashSearchInput.value || '';
      if (state.dashSearchTimer) clearTimeout(state.dashSearchTimer);
      state.dashSearchTimer = setTimeout(function () {
        if (state.activeTab === 'dashboard') {
          fetchDashboard(true, true);
        }
      }, 250);
    });
  }

  dashPeriodBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-dash-period') || 'daily';
      if (target === 'custom') {
        state.dashPeriod = 'custom';
        syncDashPeriodButtons();
        setDashCustomOpen(true);
        return;
      }
      state.dashPeriod = target;
      state.dashStartDate = '';
      state.dashEndDate = '';
      setDashCustomOpen(false);
      fetchDashboard(true, false);
    });
  });

  if (dashRangeBtn) {
    dashRangeBtn.addEventListener('click', function () {
      setDashCustomOpen(!state.dashCustomOpen);
    });
  }

  if (dashCancelCustomBtn) {
    dashCancelCustomBtn.addEventListener('click', function () {
      setDashCustomOpen(false);
      if (state.dashPeriod === 'custom' && state.dashboard && state.dashboard.period && state.dashboard.period !== 'custom') {
        state.dashPeriod = String(state.dashboard.period);
        syncDashPeriodButtons();
      }
    });
  }

  if (dashCustomBarEl) {
    dashCustomBarEl.addEventListener('submit', function (event) {
      event.preventDefault();
      var startVal = dashStartDateInput ? dashStartDateInput.value.trim() : '';
      var endVal = dashEndDateInput ? dashEndDateInput.value.trim() : '';
      if (!parseIsoDateParts(startVal) || !parseIsoDateParts(endVal)) {
        setDashCustomError('Pilih tanggal awal dan tanggal akhir yang valid.');
        return;
      }
      if (startVal > endVal) {
        setDashCustomError('Tanggal awal tidak boleh melebihi tanggal akhir.');
        return;
      }
      var sMs = Date.parse(startVal + 'T00:00:00Z');
      var eMs = Date.parse(endVal + 'T00:00:00Z');
      var diffDays = Math.floor((eMs - sMs) / 86400000) + 1;
      if (diffDays > 366) {
        setDashCustomError('Rentang tanggal khusus maksimal 366 hari.');
        return;
      }
      setDashCustomError('');
      state.dashPeriod = 'custom';
      state.dashStartDate = startVal;
      state.dashEndDate = endVal;
      var endParts = parseIsoDateParts(endVal);
      if (endParts) {
        state.dashCalYear = endParts.year;
        state.dashCalMonth = endParts.month;
      }
      setDashCustomOpen(false);
      fetchDashboard(true, true);
    });
  }

  if (dashCalPrevBtn) {
    dashCalPrevBtn.addEventListener('click', function () {
      if (!state.dashCalYear || !state.dashCalMonth) {
        var nowObj = new Date();
        state.dashCalYear = nowObj.getFullYear();
        state.dashCalMonth = nowObj.getMonth() + 1;
      }
      state.dashCalMonth -= 1;
      if (state.dashCalMonth < 1) {
        state.dashCalMonth = 12;
        state.dashCalYear -= 1;
      }
      renderCalendar(state.dashboard);
    });
  }

  if (dashCalNextBtn) {
    dashCalNextBtn.addEventListener('click', function () {
      if (!state.dashCalYear || !state.dashCalMonth) {
        var nowObj = new Date();
        state.dashCalYear = nowObj.getFullYear();
        state.dashCalMonth = nowObj.getMonth() + 1;
      }
      state.dashCalMonth += 1;
      if (state.dashCalMonth > 12) {
        state.dashCalMonth = 1;
        state.dashCalYear += 1;
      }
      renderCalendar(state.dashboard);
    });
  }

  if (dashRecentRefreshBtn) {
    dashRecentRefreshBtn.addEventListener('click', function () {
      fetchDashboard(true, true);
    });
  }

  if (dashChartExpandBtn) {
    dashChartExpandBtn.addEventListener('click', function () {
      switchTab('reports');
    });
  }

  if (dashRecentExpandBtn) {
    dashRecentExpandBtn.addEventListener('click', function () {
      switchTab('reports');
    });
  }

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
      fetchReport(btn.getAttribute('data-report-period') || 'daily', true, false);
    });
  });

  // Settings category navigation & live preview bindings
  settingsCatBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchSettingsCategory(btn.getAttribute('data-settings-cat') || 'restoran');
    });
  });

  if (receiptManageLogoBtn) {
    receiptManageLogoBtn.addEventListener('click', function () {
      switchSettingsCategory('restoran');
      if (logoFileInput) logoFileInput.focus();
    });
  }

  if (setNameInput) {
    setNameInput.addEventListener('input', function () { syncNameFields(setNameInput); });
  }
  if (receiptSetNameInput) {
    receiptSetNameInput.addEventListener('input', function () { syncNameFields(receiptSetNameInput); });
  }
  if (setAddressInput) {
    setAddressInput.addEventListener('input', function () { syncAddressFields(setAddressInput); });
  }
  if (receiptSetAddressInput) {
    receiptSetAddressInput.addEventListener('input', function () { syncAddressFields(receiptSetAddressInput); });
  }
  if (setReceiptNoteInput) {
    setReceiptNoteInput.addEventListener('input', function () {
      updateCharCounter(setReceiptNoteInput, setReceiptNoteCountEl, 255);
      renderReceiptPreview();
    });
  }

  if (logoPreviewImg) {
    logoPreviewImg.addEventListener('error', function () {
      logoPreviewImg.hidden = true;
      if (logoPreviewEmpty) logoPreviewEmpty.hidden = false;
    });
  }
  if (receiptLogoThumb) {
    receiptLogoThumb.addEventListener('error', function () {
      receiptLogoThumb.hidden = true;
      if (receiptLogoThumbEmpty) receiptLogoThumbEmpty.hidden = false;
    });
  }

  if (logoFileInput) {
    logoFileInput.addEventListener('change', function () {
      setInlineAlert(logoAlertEl, '');
      var file = logoFileInput.files && logoFileInput.files[0];
      if (!file) {
        clearStagedLogo();
        renderLogoUI();
        renderReceiptPreview();
        return;
      }
      if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
        clearStagedLogo();
        renderLogoUI();
        renderReceiptPreview();
        setInlineAlert(logoAlertEl, 'Format logo harus JPG, PNG, atau WebP.');
        return;
      }
      if (file.size > MAX_IMAGE_BYTES) {
        clearStagedLogo();
        renderLogoUI();
        renderReceiptPreview();
        setInlineAlert(logoAlertEl, 'Ukuran logo maksimal 2 MB.');
        return;
      }
      revokeLogoPreviewUrl();
      state.logoFile = file;
      state.logoPreviewUrl = URL.createObjectURL(file);
      renderLogoUI();
      renderReceiptPreview();
    });
  }

  if (logoCancelPickBtn) {
    logoCancelPickBtn.addEventListener('click', function () {
      setInlineAlert(logoAlertEl, '');
      clearStagedLogo();
      renderLogoUI();
      renderReceiptPreview();
    });
  }

  if (logoUploadBtn) {
    logoUploadBtn.addEventListener('click', async function () {
      if (!state.logoFile || state.logoUploading || state.logoDeleting) return;
      setInlineAlert(logoAlertEl, '');
      state.logoUploading = true;
      setButtonLoading(logoUploadBtn, logoUploadSpinner, logoUploadLabel, true, 'Menyimpan...', 'Simpan Logo');
      if (logoCancelPickBtn) logoCancelPickBtn.disabled = true;
      if (logoDeleteBtn) logoDeleteBtn.disabled = true;

      try {
        var fd = new FormData();
        fd.append('logo', state.logoFile);
        var res = await postFormData('/api/admin/settings/logo', fd, false);
        if (!res.ok) {
          if (res.status === 401) { redirectToLogin(); return; }
          setInlineAlert(logoAlertEl, res.error || 'Gagal mengunggah logo restoran.');
          return;
        }
        state.settings = res.data || state.settings || {};
        state.lastFetchedAt.settings = Date.now();
        clearStagedLogo();
        applyRestaurantLogoToChrome(state.settings.logo_path || null, true);
        showToast('Logo restoran berhasil disimpan.');
      } catch (_err) {
        setInlineAlert(logoAlertEl, 'Gangguan jaringan saat mengunggah logo restoran.');
      } finally {
        state.logoUploading = false;
        setButtonLoading(logoUploadBtn, logoUploadSpinner, logoUploadLabel, false, 'Menyimpan...', 'Simpan Logo');
        renderLogoUI();
        renderReceiptPreview();
      }
    });
  }

  if (logoDeleteBtn) {
    logoDeleteBtn.addEventListener('click', function () {
      if (state.logoUploading || state.logoDeleting || !getSavedLogoPath()) return;
      setInlineAlert(logoAlertEl, '');
      openConfirmDialog(
        'Hapus logo restoran?',
        'Logo akan dihapus dari server dan tidak lagi tampil pada struk Kasir.',
        'Hapus Logo',
        async function () {
          state.logoDeleting = true;
          renderLogoUI();
          try {
            var res = await window.RestoApi.request('/api/admin/settings/logo', {
              method: 'DELETE',
            });
            if (res.ok) {
              state.settings = res.data || Object.assign({}, state.settings || {}, { logo_path: null });
              state.lastFetchedAt.settings = Date.now();
              clearStagedLogo();
              applyRestaurantLogoToChrome(null, false);
              showToast('Logo restoran berhasil dihapus.');
            }
            return res;
          } finally {
            state.logoDeleting = false;
            renderLogoUI();
            renderReceiptPreview();
          }
        },
        'btn-danger'
      );
    });
  }

  // Settings forms
  settingsFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(settingsAlertEl, '');
    var nameVal = setNameInput.value.trim();
    var addrVal = setAddressInput.value.trim();
    if (!nameVal) {
      setInlineAlert(settingsAlertEl, 'Nama restoran wajib diisi.');
      setNameInput.focus();
      return;
    }
    if (nameVal.length > 120) {
      setInlineAlert(settingsAlertEl, 'Nama restoran maksimal 120 karakter.');
      setNameInput.focus();
      return;
    }
    if (addrVal.length > 255) {
      setInlineAlert(settingsAlertEl, 'Alamat restoran maksimal 255 karakter.');
      setAddressInput.focus();
      return;
    }
    setButtonLoading(settingsSaveBtn, settingsSaveSpinner, settingsSaveLabel, true, 'Menyimpan...', 'Simpan Identitas');
    try {
      var res = await window.RestoApi.post('/api/admin/settings', {
        name: nameVal,
        address: addrVal,
      });
      if (!res.ok) {
        if (res.status === 401) { redirectToLogin(); return; }
        setInlineAlert(settingsAlertEl, res.error || 'Gagal menyimpan identitas restoran.');
        return;
      }
      state.settings = res.data || Object.assign({}, state.settings || {}, { name: nameVal, address: addrVal });
      state.lastFetchedAt.settings = Date.now();
      syncSettingsInputsFromState(state.settings);
      applyRestaurantNameToChrome(state.settings.name || nameVal);
      showToast('Identitas restoran berhasil disimpan.');
    } catch (_err) {
      setInlineAlert(settingsAlertEl, 'Gangguan jaringan saat menyimpan identitas restoran.');
    } finally {
      setButtonLoading(settingsSaveBtn, settingsSaveSpinner, settingsSaveLabel, false, 'Menyimpan...', 'Simpan Identitas');
    }
  });

  if (receiptSettingsFormEl) {
    receiptSettingsFormEl.addEventListener('submit', async function (event) {
      event.preventDefault();
      setInlineAlert(receiptSettingsAlertEl, '');
      var nameVal = receiptSetNameInput.value.trim();
      var addrVal = receiptSetAddressInput.value.trim();
      var noteVal = setReceiptNoteInput.value.trim();
      if (!nameVal) {
        setInlineAlert(receiptSettingsAlertEl, 'Nama restoran wajib diisi.');
        receiptSetNameInput.focus();
        return;
      }
      if (nameVal.length > 120) {
        setInlineAlert(receiptSettingsAlertEl, 'Nama restoran maksimal 120 karakter.');
        receiptSetNameInput.focus();
        return;
      }
      if (addrVal.length > 255) {
        setInlineAlert(receiptSettingsAlertEl, 'Alamat restoran maksimal 255 karakter.');
        receiptSetAddressInput.focus();
        return;
      }
      if (noteVal.length > 255) {
        setInlineAlert(receiptSettingsAlertEl, 'Catatan kaki struk maksimal 255 karakter.');
        setReceiptNoteInput.focus();
        return;
      }
      setButtonLoading(
        receiptSettingsSaveBtn,
        receiptSaveSpinner,
        receiptSaveLabel,
        true,
        'Menyimpan...',
        'Simpan Pengaturan Struk'
      );
      try {
        var res = await window.RestoApi.post('/api/admin/settings', {
          name: nameVal,
          address: addrVal,
          receipt_note: noteVal,
        });
        if (!res.ok) {
          if (res.status === 401) { redirectToLogin(); return; }
          setInlineAlert(receiptSettingsAlertEl, res.error || 'Gagal menyimpan pengaturan struk.');
          return;
        }
        state.settings = res.data || Object.assign({}, state.settings || {}, {
          name: nameVal,
          address: addrVal,
          receipt_note: noteVal,
        });
        state.lastFetchedAt.settings = Date.now();
        syncSettingsInputsFromState(state.settings);
        applyRestaurantNameToChrome(state.settings.name || nameVal);
        showToast('Pengaturan struk berhasil disimpan.');
      } catch (_err) {
        setInlineAlert(receiptSettingsAlertEl, 'Gangguan jaringan saat menyimpan pengaturan struk.');
      } finally {
        setButtonLoading(
          receiptSettingsSaveBtn,
          receiptSaveSpinner,
          receiptSaveLabel,
          false,
          'Menyimpan...',
          'Simpan Pengaturan Struk'
        );
      }
    });
  }

  profileFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(profileAlertEl, '');
    var nextName = profNameInput.value.trim();
    if (!nextName) {
      setInlineAlert(profileAlertEl, 'Nama tampilan wajib diisi.');
      profNameInput.focus();
      return;
    }
    if (nextName.length > 100) {
      setInlineAlert(profileAlertEl, 'Nama tampilan maksimal 100 karakter.');
      profNameInput.focus();
      return;
    }
    setButtonLoading(profileSaveBtn, profileSaveSpinner, profileSaveLabel, true, 'Menyimpan...', 'Simpan Profil');
    try {
      var res = await window.RestoApi.post('/api/admin/profile', {
        name: nextName,
      });
      if (!res.ok) {
        if (res.status === 401) { redirectToLogin(); return; }
        setInlineAlert(profileAlertEl, res.error || 'Gagal menyimpan profil.');
        return;
      }
      if (res.data && res.data.name) {
        var updatedName = String(res.data.name);
        profNameInput.value = updatedName;
        sidebarUserNameEl.textContent = updatedName;
        if (window.RestoApi && typeof window.RestoApi.syncProfileAvatars === 'function') {
          window.RestoApi.syncProfileAvatars(null, updatedName, null, true);
        }
        renderReceiptPreview();
      }
      showToast('Profil Anda berhasil diperbarui.');
    } catch (_err) {
      setInlineAlert(profileAlertEl, 'Gangguan jaringan saat menyimpan profil.');
    } finally {
      setButtonLoading(profileSaveBtn, profileSaveSpinner, profileSaveLabel, false, 'Menyimpan...', 'Simpan Profil');
    }
  });

  passwordFormEl.addEventListener('submit', async function (event) {
    event.preventDefault();
    setInlineAlert(passwordAlertEl, '');
    if (!pwOldInput.value) {
      setInlineAlert(passwordAlertEl, 'Password lama wajib diisi.');
      pwOldInput.focus();
      return;
    }
    if (pwNewInput.value.length < 8) {
      setInlineAlert(passwordAlertEl, 'Password baru minimal 8 karakter.');
      pwNewInput.focus();
      return;
    }
    if (pwNewInput.value !== pwConfirmInput.value) {
      setInlineAlert(passwordAlertEl, 'Konfirmasi password baru tidak cocok.');
      pwConfirmInput.focus();
      return;
    }
    setButtonLoading(passwordSaveBtn, passwordSaveSpinner, passwordSaveLabel, true, 'Menyimpan...', 'Ubah Password');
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
      setButtonLoading(passwordSaveBtn, passwordSaveSpinner, passwordSaveLabel, false, 'Menyimpan...', 'Ubah Password');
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
      } else if (state.notifPopoverOpen) {
        closeNotifPopover();
      } else if (sidebarEl.classList.contains('is-open')) {
        closeNavDrawer();
      }
    }
  });

  window.addEventListener('hashchange', function () {
    var nextTab = readTabFromHash();
    if (nextTab !== state.activeTab) {
      switchTab(nextTab, { skipHash: true });
    }
  });

  if (window.DapurPullToRefresh && typeof window.DapurPullToRefresh.init === 'function') {
    window.DapurPullToRefresh.init({
      onRefresh: refreshActiveWorkspace,
      isBusy: function () {
        return activeRefreshCount > 0;
      },
    });
  }

  // Init
  initTheme();
  initSidebarCollapse();
  initViewModes();
  switchSettingsCategory(readSavedSettingsCategory());
  var initialTab = readTabFromHash();
  switchTab(initialTab, { skipFetch: true, skipHash: true });
  loadActiveTabData(false, true);
  if (initialTab !== 'notifications') {
    fetchNotifications(true, true);
  }
})();
