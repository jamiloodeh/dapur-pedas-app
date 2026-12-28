<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var string $csrfToken */
/** @var string $restaurantName */
/** @var string|null $restaurantLogoUrl */
/** @var string $initialQrToken */
$safeRestoName = Security::e($restaurantName ?? 'Dapur Pedas');
$rawLogoUrl = isset($restaurantLogoUrl) && is_string($restaurantLogoUrl) ? trim($restaurantLogoUrl) : '';
$hasRestaurantLogo = $rawLogoUrl !== '';
$safeLogoUrl = Security::e($rawLogoUrl);
$safeCsrf = Security::e($csrfToken ?? '');
$safeQr = Security::e($initialQrToken ?? '');
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Pelanggan — Pesan lewat QR</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= $safeCsrf ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&amp;display=swap">
<link rel="stylesheet" href="/assets/css/pelanggan.css?v=<?= is_file(__DIR__ . '/../../public/assets/css/pelanggan.css') ? (int) filemtime(__DIR__ . '/../../public/assets/css/pelanggan.css') : 1 ?>">
<link rel="stylesheet" href="/assets/css/pull-to-refresh.css">
<link rel="stylesheet" href="/assets/css/toast.css">
</head>
<body data-qr-token="<?= $safeQr ?>">
<div id="app" class="app">
<header class="g cust-header">
  <div class="row sp header-inner">
    <div class="header-brand">
      <span class="cust-brand-mark<?= $hasRestaurantLogo ? ' has-logo' : '' ?>">
        <img class="brand-logo" data-brand-logo
          alt="Logo <?= $safeRestoName ?>"<?= $hasRestaurantLogo ? ' src="' . $safeLogoUrl . '"' : ' hidden' ?>>
        <svg class="brand-fallback" data-brand-fallback aria-hidden="true"
          viewBox="0 0 24 24"<?= $hasRestaurantLogo ? ' hidden' : '' ?>>
          <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path>
        </svg>
      </span>
      <div class="header-brand-copy">
        <strong id="restoName" style="font-size: 18px"><?= $safeRestoName ?></strong>
        <div class="m"><span class="ocr" id="tableCode">Meja —</span> · <span id="tableStatus">Memuat…</span></div>
      </div>
    </div>
    <div class="header-actions">
      <div class="notif-anchor">
        <button type="button" id="bellBtn" class="header-icon-btn" aria-label="Buka notifikasi" title="Notifikasi" aria-expanded="false" aria-controls="notifPanel">
          <svg class="i header-icon icon-bell" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M10.268 21a2 2 0 0 0 3.464 0"></path>
            <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path>
          </svg>
          <span class="header-notif-badge" id="unreadBadge" hidden>0</span>
        </button>

        <div id="notifPanel" class="np-popover glass-surface" role="dialog" aria-label="Notifikasi" hidden>
          <div class="np-head">
            <strong>Notifikasi</strong>
            <div class="np-head-actions">
              <button class="np-btn" id="readAllBtn" type="button" disabled>Tandai semua</button>
            </div>
          </div>
          <div id="notifList" class="np-list"></div>
        </div>
      </div>

      <button class="header-icon-btn" id="themeBtn" aria-label="Ganti ke tema gelap" aria-pressed="false" title="Ganti tema" type="button">
        <svg class="i header-icon icon-theme-sun" id="themeIconSun" aria-hidden="true" viewBox="0 0 24 24" hidden>
          <circle cx="12" cy="12" r="4"></circle>
          <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
        </svg>
        <svg class="i header-icon icon-theme-moon" id="themeIconMoon" aria-hidden="true" viewBox="0 0 24 24">
          <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
        </svg>
        <span class="visually-hidden" id="themeLabel">Mode gelap</span>
      </button>
    </div>
  </div>
</header>

<main class="cust-main">
  <div id="viewRoot" style="display: flex; flex-direction: column; gap: 16px"></div>
  <button id="cartBar" class="floating-cart" type="button" aria-label="Lihat keranjang" hidden>
    <svg class="i floating-cart-icon" aria-hidden="true" viewBox="0 0 24 24">
      <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
      <path d="M3 6h18"></path>
      <path d="M16 10a4 4 0 0 1-8 0"></path>
    </svg>
    <span id="cartBarText" class="floating-cart-text">0 item · Rp 0</span>
  </button>
</main>

<nav id="bottomNav" class="cust-bottom-nav glass-surface" aria-label="Navigasi"></nav>
</div>

<script src="/assets/js/api-client.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/api-client.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/api-client.js') : 1 ?>"></script>
<script src="/assets/js/pull-to-refresh.js"></script>
<script src="/assets/js/toast.js"></script>
<script>
(function () {
  'use strict';

  var api = window.RestoApi;
  var rp = api.formatRupiah;
  var ST = ['Menunggu', 'Diterima', 'Diproses', 'Siap', 'Selesai'];

  var IC = {
    Semua: 'M4 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-5a1 1 0 0 1 1 -1zM15 3h5a1 1 0 0 1 1 1v5a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-5a1 1 0 0 1 1 -1zM15 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-5a1 1 0 0 1 1 -1zM4 14h5a1 1 0 0 1 1 1v5a1 1 0 0 1 -1 1h-5a1 1 0 0 1 -1 -1v-5a1 1 0 0 1 1 -1z',
    Mi: 'M12 21a9 9 0 0 0 9-9H3a9 9 0 0 0 9 9ZM7 21h10M19.5 12 22 6M16.25 3c.27.1.8.53.75 1.36-.06.83-.93 1.2-1 2.02-.05.78.34 1.24.73 1.62M11.25 3c.27.1.8.53.74 1.36-.05.83-.93 1.2-.98 2.02-.06.78.33 1.24.72 1.62M6.25 3c.27.1.8.53.75 1.36-.06.83-.93 1.2-1 2.02-.05.78.34 1.24.74 1.62',
    Camilan: 'M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5M8.5 8.5v.01M16 15.5v.01M12 12v.01M11 17v.01M7 14v.01',
    Minuman: 'M6 8l1.75 12.28a2 2 0 0 0 2 1.72h4.54a2 2 0 0 0 2-1.72L18 8M5 8h14M7 15a6.47 6.47 0 0 1 5 0 6.47 6.47 0 0 0 5 0M12 8l1-6h2',
    Menu: [
      'm16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8',
      'M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7',
      'm2.1 21.8 6.4-6.3',
      'm19 5-7 7',
    ],
    Keranjang: [
      'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z',
      'M3 6h18',
      'M16 10a4 4 0 0 1-8 0',
    ],
    Status: [
      'M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z',
      'M14 8H8',
      'M16 12H8',
      'M13 16H8',
    ],
    Clock: 'M12 6v6l4 2M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0',
    Search: 'M21 21l-4.34-4.34M3 11a8 8 0 1 0 16 0a8 8 0 1 0 -16 0',
    Plus: 'M5 12h14M12 5v14',
    Minus: 'M5 12h14',
    X: 'M18 6 6 18M6 6l12 12',
    Back: 'M12 19l-7-7 7-7M19 12H5',
    ArrowRight: 'M5 12h14M12 5l7 7-7 7',
    Send: 'M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11zM21.854 2.147l-10.94 10.939',
    Edit: 'M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497zM15 5l4 4',
    Trash: 'M10 11v6M14 11v6M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2',
    Check: 'M20 6 9 17l-5-5',
    CheckCircle: 'M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0M9 12l2 2 4-4',
    BellOff: 'M10.268 21a2 2 0 0 0 3.464 0M17 17H4a1 1 0 0 1-.74-1.673C4.59 13.956 6 12.499 6 8a6 6 0 0 1 .258-1.742M2 2l20 20M8.668 3.01A6 6 0 0 1 18 8c0 2.687.77 4.653 1.707 6.05',
    Wallet: 'M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4',
    Refresh: 'M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8M21 3v5h-5M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16M8 16H3v5',
    List: 'M3 5h.01M3 12h.01M3 19h.01M8 5h13M8 12h13M8 19h13',
  };

  function iconPath(name) {
    return IC[name] || IC.Semua;
  }

  function svgEl(pathData, extraCls) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', extraCls ? 'i ' + extraCls : 'i');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('viewBox', '0 0 24 24');
    var list = Array.isArray(pathData) ? pathData : [pathData];
    list.forEach(function (d) {
      var p = document.createElementNS(ns, 'path');
      p.setAttribute('d', d);
      svg.appendChild(p);
    });
    return svg;
  }

  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        var v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'class') node.className = String(v);
        else if (k === 'text') node.textContent = String(v);
        else if (k.indexOf('on') === 0 && typeof v === 'function') node.addEventListener(k.slice(2).toLowerCase(), v);
        else if (k === 'disabled') node.disabled = !!v;
        else if (k === 'style') node.setAttribute('style', String(v));
        else node.setAttribute(k, v === true ? '' : String(v));
      });
    }
    if (children) {
      children.forEach(function (c) {
        if (c === null || c === undefined || c === false) return;
        node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
      });
    }
    return node;
  }

  var state = {
    qrToken: document.body.getAttribute('data-qr-token') || '',
    table: null,
    tableError: '',
    loading: true,
    catalogError: '',
    orderError: '',
    categories: [],
    menus: [],
    spiceLevels: [],
    addons: [],
    orders: [],
    notifications: [],
    readIds: {},
    npOpen: false,
    dark: false,
    page: 'menu',
    q: '',
    cat: 'Semua',
    viewMode: 'card',
    cart: [],
    selMenuId: null,
    spiceId: null,
    addonIds: [],
    note: '',
    qty: 1,
    editIndex: null,
    sending: false,
    refreshingStatus: false,
    customerName: '',
    customerNameError: '',
    activeSessionId: null,
    sessionEndedMessage: '',
    sessionLockedOut: false,
    msg: '',
  };

  var readKey = state.qrToken ? 'dp_read_' + state.qrToken.slice(0, 24) : '';
  var cnameKey = state.qrToken ? 'dp_cname_' + state.qrToken.slice(0, 24) : '';
  var sessKey = state.qrToken ? 'dp_sess_' + state.qrToken.slice(0, 24) : '';

  function normalizeSessionId(val) {
    if (val === null || val === undefined || val === '') return null;
    var n = Number(val);
    if (!Number.isFinite(n) || Math.floor(n) !== n || n <= 0) return null;
    return n;
  }

  function readStoredSessionId() {
    if (!sessKey) return null;
    try {
      return normalizeSessionId(sessionStorage.getItem(sessKey));
    } catch (_) {
      return null;
    }
  }

  function saveActiveSessionId() {
    if (!sessKey) return;
    try {
      if (state.activeSessionId !== null) {
        sessionStorage.setItem(sessKey, String(state.activeSessionId));
      } else {
        sessionStorage.removeItem(sessKey);
      }
    } catch (_) {}
  }

  if (readKey) {
    try {
      state.readIds = JSON.parse(localStorage.getItem(readKey) || '{}') || {};
    } catch (_) {
      state.readIds = {};
    }
  }
  if (cnameKey) {
    try {
      state.customerName = String(sessionStorage.getItem(cnameKey) || '').slice(0, 60);
    } catch (_) {
      state.customerName = '';
    }
  }
  state.activeSessionId = readStoredSessionId();

  function saveCustomerName() {
    if (!cnameKey) return;
    try {
      if (state.customerName) {
        sessionStorage.setItem(cnameKey, state.customerName);
      } else {
        sessionStorage.removeItem(cnameKey);
      }
    } catch (_) {}
  }

  function saveReadIds() {
    if (!readKey) return;
    try {
      localStorage.setItem(readKey, JSON.stringify(state.readIds));
    } catch (_) {}
  }

  function clearCustomerSessionState(message, lockOut) {
    state.orders = [];
    state.notifications = [];
    state.cart = [];
    state.editIndex = null;
    state.readIds = {};
    state.customerName = '';
    state.customerNameError = '';
    state.orderError = '';
    state.activeSessionId = null;
    state.npOpen = false;
    state.msg = '';
    state.sessionEndedMessage = String(message || '').trim();
    if (readKey) {
      try { localStorage.removeItem(readKey); } catch (_) {}
    }
    if (cnameKey) {
      try { sessionStorage.removeItem(cnameKey); } catch (_) {}
    }
    if (sessKey) {
      try { sessionStorage.removeItem(sessKey); } catch (_) {}
    }
    if (lockOut) {
      state.sessionLockedOut = true;
      state.table = null;
      state.tableError = state.sessionEndedMessage;
      state.page = 'menu';
    } else {
      state.page = 'menu';
    }
  }

  var appEl = document.getElementById('app');
  var rootEl = document.getElementById('viewRoot');
  var navEl = document.getElementById('bottomNav');
  var bellBtn = document.getElementById('bellBtn');
  var notifPanel = document.getElementById('notifPanel');
  var notifList = document.getElementById('notifList');
  var readAllBtn = document.getElementById('readAllBtn');
  var badgeEl = document.getElementById('unreadBadge');
  var cartBar = document.getElementById('cartBar');
  var cartBarText = document.getElementById('cartBarText');
  var tableCodeEl = document.getElementById('tableCode');
  var tableStatusEl = document.getElementById('tableStatus');
  var themeBtnEl = document.getElementById('themeBtn');
  var themeIconSunEl = document.getElementById('themeIconSun');
  var themeIconMoonEl = document.getElementById('themeIconMoon');
  var themeLabelEl = document.getElementById('themeLabel');

  function findMenu(menuId) {
    return state.menus.find(function (m) { return Number(m.id) === Number(menuId); }) || null;
  }

  function findSpice(spiceId) {
    return state.spiceLevels.find(function (s) { return Number(s.id) === Number(spiceId); }) || null;
  }

  function findAddon(addonId) {
    return state.addons.find(function (a) { return Number(a.id) === Number(addonId); }) || null;
  }

  function isFoodMenu(menu) {
    return menu && String(menu.category_name || '').toLowerCase() !== 'minuman';
  }

  function computeLineUnit(menu, spiceId, addonIds) {
    if (!menu) return 0;
    var base = Number(menu.price_int || 0);
    if (!isFoodMenu(menu)) return base;
    var spice = findSpice(spiceId);
    var spiceExtra = spice ? Number(spice.extra_price_int || 0) : 0;
    var addonExtra = (addonIds || []).reduce(function (sum, id) {
      var a = findAddon(id);
      return sum + (a ? Number(a.price_int || 0) : 0);
    }, 0);
    return base + spiceExtra + addonExtra;
  }

  function cartTotal() {
    return state.cart.reduce(function (sum, l) {
      return sum + (computeLineUnit(findMenu(l.menu_id), l.spice_level_id, l.addon_ids) * l.qty);
    }, 0);
  }

  function cartCount() {
    return state.cart.reduce(function (sum, l) { return sum + l.qty; }, 0);
  }

  function makeThumb(menu) {
    if (menu && menu.image_path) {
      return el('img', {
        class: 'thumb',
        src: menu.image_path,
        alt: menu.name,
        loading: 'lazy',
      });
    }
    return el('div', {
      class: 'thumb',
      role: 'img',
      'aria-label': 'Foto ' + (menu ? menu.name : 'menu') + ' belum tersedia',
    }, [svgEl(iconPath(menu ? menu.category_name : 'Semua'))]);
  }

  function svgNode(tag, attrs, children) {
    var ns = 'http://www.w3.org/2000/svg';
    var node = document.createElementNS(ns, tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        node.setAttribute(k, String(attrs[k]));
      });
    }
    if (children) {
      children.forEach(function (c) { node.appendChild(c); });
    }
    return node;
  }

  function makeFullArt(menu) {
    var rawCat = String((menu && menu.category_name) || '');
    var lower = rawCat.toLowerCase();
    var catCls = lower === 'camilan' ? 'Camilan' : (lower === 'minuman' ? 'Minuman' : (lower === 'mi' ? 'Mi' : 'Default'));
    var wrap = el('div', { class: 'full ' + catCls, 'aria-hidden': 'true' });

    if (menu && menu.image_path) {
      wrap.appendChild(el('img', {
        class: 'full-img',
        src: menu.image_path,
        alt: '',
        loading: 'lazy',
      }));
      return wrap;
    }

    if (catCls === 'Camilan') {
      wrap.appendChild(svgNode('svg', { viewBox: '0 0 312 270' }, [
        svgNode('circle', { cx: 125, cy: 115, r: 68, fill: '#e0a458' }),
        svgNode('g', { fill: '#5b341c' }, [
          svgNode('circle', { cx: 105, cy: 90, r: 9 }),
          svgNode('circle', { cx: 140, cy: 105, r: 11 }),
          svgNode('circle', { cx: 112, cy: 138, r: 10 }),
        ]),
        svgNode('circle', { cx: 205, cy: 145, r: 46, fill: '#f0c27a' }),
        svgNode('g', { fill: '#5b341c' }, [
          svgNode('circle', { cx: 195, cy: 135, r: 7 }),
          svgNode('circle', { cx: 220, cy: 158, r: 8 }),
        ]),
      ]));
    } else if (catCls === 'Minuman') {
      wrap.appendChild(svgNode('svg', { viewBox: '0 0 312 270' }, [
        svgNode('path', { d: 'M172 70L196 18', stroke: '#E6008D', 'stroke-width': 10, 'stroke-linecap': 'round' }),
        svgNode('path', { d: 'M100 62h112l-16 140h-80z', fill: '#eafcff' }),
        svgNode('path', { d: 'M108 95h96l-12 100h-72z', fill: '#f59e0b' }),
        svgNode('g', { fill: '#ffffff', opacity: '0.6' }, [
          svgNode('rect', { x: 125, y: 108, width: 30, height: 30, rx: 6 }),
          svgNode('rect', { x: 162, y: 135, width: 26, height: 26, rx: 6 }),
        ]),
      ]));
    } else {
      wrap.appendChild(svgNode('svg', { viewBox: '0 0 312 270' }, [
        svgNode('circle', { cx: 156, cy: 115, r: 92, fill: '#f3ead8' }),
        svgNode('circle', { cx: 156, cy: 115, r: 72, fill: '#9c2f17' }),
        svgNode('path', { d: 'M106 105q20-30 45 0t55-5M100 130q28-25 55 0t55 0', fill: 'none', stroke: '#f2c14e', 'stroke-width': 7, 'stroke-linecap': 'round' }),
      ]));
    }

    return wrap;
  }

  function notifyToast(msg, type) {
    var text = String(msg || '').trim();
    if (!text) return;
    if (window.DapurToast) window.DapurToast.show(text, { type: type || 'info' });
  }

  function renderHeaderAndNotifs() {
    var hasCartBar = state.page === 'menu' && cartCount() > 0;
    appEl.className = 'app' + (state.dark ? ' dark' : '') + (hasCartBar ? ' has-cartbar' : '');
    themeLabelEl.textContent = state.dark ? 'Mode terang' : 'Mode gelap';
    if (themeBtnEl) {
      themeBtnEl.setAttribute('aria-label', state.dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
      themeBtnEl.setAttribute('aria-pressed', state.dark ? 'true' : 'false');
      themeBtnEl.setAttribute('title', state.dark ? 'Tema gelap' : 'Tema terang');
    }
    if (themeIconSunEl) themeIconSunEl.hidden = !state.dark;
    if (themeIconMoonEl) themeIconMoonEl.hidden = state.dark;
    tableCodeEl.textContent = state.table ? 'Meja ' + state.table.table_code : 'Meja —';
    tableStatusEl.textContent = state.table
      ? (state.table.status || 'Tersedia')
      : (state.sessionLockedOut ? 'Sesi berakhir' : (state.loading ? 'Memuat…' : 'Belum terhubung'));

    var unread = state.notifications.filter(function (n) { return !state.readIds[n.id]; }).length;
    var badgeText = unread > 9 ? '9+' : String(unread);
    badgeEl.textContent = badgeText;
    badgeEl.hidden = unread === 0;
    bellBtn.setAttribute('aria-expanded', state.npOpen ? 'true' : 'false');
    bellBtn.setAttribute('aria-label', unread > 0 ? 'Buka notifikasi (' + badgeText + ' belum dibaca)' : 'Buka notifikasi');
    notifPanel.hidden = !state.npOpen;
    if (readAllBtn) {
      readAllBtn.disabled = unread === 0;
    }

    notifList.textContent = '';
    if (!state.notifications.length) {
      notifList.appendChild(el('div', { class: 'np-empty', text: 'Belum ada notifikasi.' }));
      return;
    }

    state.notifications.forEach(function (n) {
      var done = !!state.readIds[n.id];
      var lbl = done ? 'Sudah dibaca' : 'Tandai dibaca';
      notifList.appendChild(el('div', {
        class: done ? 'np-item' : 'np-item is-unread',
        onClick: function () {
          state.readIds[n.id] = true;
          saveReadIds();
          state.npOpen = false;
          if (state.table) {
            state.page = 'status';
            state.msg = '';
            render();
            loadStatusAndNotifs();
          } else {
            renderHeaderAndNotifs();
          }
        },
      }, [
        el('div', { class: 'np-item-meta', text: (n.category || 'Status pesanan') + ' · ' + api.formatTime(n.created_at) }),
        el('div', { class: 'np-item-msg', text: n.message }),
        el('button', {
          class: 'np-item-btn',
          type: 'button',
          disabled: done,
          'aria-label': lbl,
          title: lbl,
          onClick: function (ev) {
            ev.stopPropagation();
            state.readIds[n.id] = true;
            saveReadIds();
            renderHeaderAndNotifs();
          },
        }, [svgEl(IC.Check)]),
      ]));
    });
  }

  function renderNav() {
    navEl.textContent = '';
    var count = cartCount();
    var showBar = state.page === 'menu' && count > 0;
    var showBadge = count > 0 && !showBar;
    var badgeText = count > 99 ? '99+' : String(count);

    var inner = el('div', { class: 'cust-bottom-nav-inner' });
    [
      ['menu', 'Menu', 'Menu'],
      ['cart', 'Keranjang', 'Keranjang'],
      ['status', 'Riwayat', 'Status'],
    ].forEach(function (item) {
      var key = item[0];
      var label = item[1];
      var icName = item[2];
      var isActive = state.page === key || (key === 'cart' && state.page === 'confirm');
      var iconWrap = el('span', { class: 'nav-ic-wrap' }, [svgEl(iconPath(icName))]);
      if (key === 'cart') {
        var cartBadge = el('span', {
          class: 'nav-cart-badge',
          text: badgeText,
          'aria-label': String(count) + ' item di keranjang',
        });
        cartBadge.hidden = !showBadge;
        iconWrap.appendChild(cartBadge);
      }

      inner.appendChild(el('button', {
        class: isActive ? 'cust-nav-btn is-active' : 'cust-nav-btn',
        type: 'button',
        'aria-current': isActive ? 'page' : false,
        onClick: function () {
          state.page = key;
          state.msg = '';
          render();
          if (key === 'status' && state.table) loadStatusAndNotifs();
        },
      }, [
        iconWrap,
        el('span', { class: 'nav-lbl', text: label }),
      ]));
    });
    navEl.appendChild(inner);

    appEl.classList.toggle('has-cartbar', showBar);
    cartBar.hidden = !showBar;
    if (showBar) {
      cartBarText.textContent = count + ' item · ' + rp(cartTotal());
    }
  }

  function renderMenuPage() {
    rootEl.appendChild(el('h1', { style: 'margin: 0; font-size: 28px', text: 'Mau makan apa hari ini?' }));

    if (state.tableError) {
      var errChildren = [
        el('strong', { text: state.sessionLockedOut ? 'Sesi Meja Telah Berakhir' : 'Scan QR Meja Diperlukan' }),
        el('div', { class: 'm', style: 'margin-top:4px', text: state.tableError }),
      ];
      if (state.sessionLockedOut) {
        errChildren.push(el('div', { class: 'row', style: 'margin-top:10px' }, [
          el('button', {
            class: 'b p',
            type: 'button',
            onClick: function () { window.location.reload(); },
          }, [svgEl(IC.Refresh), 'Pindai / Muat Sesi Baru']),
        ]));
      }
      rootEl.appendChild(el('div', { class: 'c', role: 'status' }, errChildren));
    } else if (state.sessionEndedMessage) {
      rootEl.appendChild(el('div', { class: 'c', role: 'status' }, [
        el('strong', { text: 'Sesi Sebelumnya Berakhir' }),
        el('div', { class: 'm', style: 'margin-top:4px', text: state.sessionEndedMessage }),
      ]));
    }

    if (state.catalogError) {
      rootEl.appendChild(el('div', { class: 'c', text: state.catalogError }));
      return;
    }

    if (state.loading) {
      rootEl.appendChild(el('div', { class: 'c m', text: 'Memuat daftar menu dari server…' }));
      return;
    }

    var searchInput = el('input', {
      class: 'in',
      'aria-label': 'Cari menu',
      placeholder: 'Cari menu…',
      value: state.q,
      onInput: function (e) {
        state.q = e.target.value;
        var pos = e.target.selectionStart;
        render();
        var nextInput = rootEl.querySelector('input[aria-label="Cari menu"]');
        if (nextInput) {
          nextInput.focus();
          try { nextInput.setSelectionRange(pos, pos); } catch (_) {}
        }
      },
    });
    rootEl.appendChild(el('div', { class: 'row', style: 'flex-wrap:nowrap' }, [svgEl(IC.Search), searchInput]));

    var catNames = ['Semua'].concat(state.categories.map(function (c) { return c.name; }));
    rootEl.appendChild(el('div', { class: 'row chips' }, catNames.map(function (name) {
      return el('button', {
        class: state.cat === name ? 'b on' : 'b',
        type: 'button',
        onClick: function () { state.cat = name; render(); },
      }, [svgEl(iconPath(name)), name]);
    })));

    rootEl.appendChild(el('div', { class: 'row vt', style: 'align-self:flex-end', role: 'group', 'aria-label': 'Pilih tampilan' }, [
      el('button', {
        class: state.viewMode === 'card' ? 'b ic on' : 'b ic',
        type: 'button',
        'aria-label': 'Tampilan kartu',
        'aria-pressed': String(state.viewMode === 'card'),
        'data-tip': 'Tampilan kartu',
        onClick: function () { state.viewMode = 'card'; render(); },
      }, [svgEl(IC.Semua)]),
      el('button', {
        class: state.viewMode === 'list' ? 'b ic on' : 'b ic',
        type: 'button',
        'aria-label': 'Tampilan daftar',
        'aria-pressed': String(state.viewMode === 'list'),
        'data-tip': 'Tampilan daftar',
        onClick: function () { state.viewMode = 'list'; render(); },
      }, [svgEl(IC.List)]),
    ]));

    var qLower = state.q.toLowerCase();
    var filtered = state.menus.filter(function (m) {
      var matchCat = state.cat === 'Semua' || m.category_name === state.cat;
      var matchQ = String(m.name || '').toLowerCase().indexOf(qLower) !== -1;
      return matchCat && matchQ;
    });

    var grid = el('div', { class: 'menu view-' + state.viewMode });
    filtered.forEach(function (m) {
      var unavailable = Boolean(m.is_sold_out) || !m.is_available;
      var cardChildren = [
        makeFullArt(m),
        makeThumb(m),
      ];
      if (unavailable) {
        cardChildren.push(el('span', { class: 'menu-soldout-badge', text: 'Habis' }));
      }
      cardChildren.push(
        el('strong', { text: m.name }),
        el('div', { class: 'm', text: m.description || '' }),
        el('div', { class: 'row sp menu-price-row' }, [
          el('strong', { class: 'menu-price', style: 'color: var(--pink)', text: rp(m.price_int) }),
          el('button', {
            class: unavailable ? 'b p menu-act-btn is-unavailable' : 'b p menu-act-btn',
            type: 'button',
            disabled: unavailable,
            onClick: function () {
              if (Boolean(m.is_sold_out) || !m.is_available) return;
              var defaultSpice = state.spiceLevels[1] || state.spiceLevels[0] || null;
              state.selMenuId = m.id;
              state.spiceId = defaultSpice ? defaultSpice.id : null;
              state.addonIds = [];
              state.note = '';
              state.qty = 1;
              state.editIndex = null;
              state.page = 'detail';
              state.msg = '';
              render();
            },
          }, unavailable ? ['Habis'] : [svgEl(IC.Plus), 'Pilih']),
        ])
      );
      grid.appendChild(el('article', {
        class: unavailable ? 'c a food is-sold-out' : 'c a food',
        style: 'display: flex; flex-direction: column; gap: 8px',
      }, cardChildren));
    });
    rootEl.appendChild(grid);

    if (!filtered.length) {
      rootEl.appendChild(el('div', { class: 'c', text: 'Menu tidak ditemukan. Coba kata lain.' }));
    }
  }

  function renderDetailPage() {
    var menu = findMenu(state.selMenuId);
    if (!menu) {
      state.page = 'menu';
      renderMenuPage();
      return;
    }
    if (Boolean(menu.is_sold_out) || !menu.is_available) {
      notifyToast(menu.name + ' sedang habis dan tidak dapat dipesan saat ini.', 'warning');
      state.page = 'menu';
      renderMenuPage();
      return;
    }

    var food = isFoodMenu(menu);
    var unit = computeLineUnit(menu, state.spiceId, state.addonIds);

    var section = el('section', { class: 'c a', style: 'display: flex; flex-direction: column; gap: 16px; max-width: 560px; width: 100%; box-sizing: border-box; margin: 0 auto' }, [
      makeThumb(menu),
      el('div', {}, [
        el('h1', { style: 'margin: 0; font-size: 24px', text: menu.name }),
        el('div', { class: 'm', text: menu.description || '' }),
        el('strong', { style: 'color: var(--pink)', text: rp(menu.price_int) }),
      ]),
    ]);

    if (food && state.spiceLevels.length) {
      section.appendChild(el('strong', { text: 'Tingkat pedas' }));
      section.appendChild(el('div', { class: 'row' }, state.spiceLevels.map(function (sp) {
        var extra = Number(sp.extra_price_int || 0);
        var label = extra > 0 ? sp.name + ' +' + rp(extra) : sp.name;
        return el('button', {
          class: Number(state.spiceId) === Number(sp.id) ? 'b on' : 'b',
          type: 'button',
          onClick: function () { state.spiceId = sp.id; render(); },
        }, [label]);
      })));
    }

    if (food && state.addons.length) {
      section.appendChild(el('strong', { text: 'Tambahan' }));
      section.appendChild(el('div', { class: 'row' }, state.addons.map(function (ad) {
        var active = state.addonIds.indexOf(ad.id) !== -1;
        return el('button', {
          class: active ? 'b on' : 'b',
          type: 'button',
          onClick: function () {
            state.addonIds = active
              ? state.addonIds.filter(function (id) { return id !== ad.id; })
              : state.addonIds.concat([ad.id]);
            render();
          },
        }, [ad.name + ' +' + rp(ad.price_int)]);
      })));
    }

    section.appendChild(el('label', { class: 'm' }, [
      'Catatan khusus',
      el('textarea', {
        class: 'in',
        rows: 2,
        maxlength: 250,
        value: state.note,
        onInput: function (e) { state.note = e.target.value; },
      }),
    ]));

    section.appendChild(el('div', { class: 'row sp act' }, [
      el('div', { class: 'row' }, [
        el('button', {
          class: 'b',
          type: 'button',
          'aria-label': 'Kurangi jumlah',
          onClick: function () { state.qty = Math.max(1, state.qty - 1); render(); },
        }, [svgEl(IC.Minus)]),
        el('strong', { text: String(state.qty) }),
        el('button', {
          class: 'b',
          type: 'button',
          'aria-label': 'Tambah jumlah',
          onClick: function () { state.qty = Math.min(99, state.qty + 1); render(); },
        }, [svgEl(IC.Plus)]),
      ]),
      el('div', { class: 'row' }, [
        el('button', {
          class: 'b',
          type: 'button',
          onClick: function () {
            state.page = state.editIndex === null ? 'menu' : 'cart';
            state.editIndex = null;
            render();
          },
        }, [svgEl(IC.X), 'Batal']),
        el('button', {
          class: 'b p',
          type: 'button',
          onClick: function () {
            if (Boolean(menu.is_sold_out) || !menu.is_available) {
              notifyToast(menu.name + ' sedang habis.', 'warning');
              state.page = 'menu';
              render();
              return;
            }
            var line = {
              menu_id: menu.id,
              spice_level_id: food ? state.spiceId : null,
              addon_ids: food ? state.addonIds.slice() : [],
              note: String(state.note || '').trim(),
              qty: state.qty,
            };
            state.orderError = '';
            state.sessionEndedMessage = '';
            if (state.editIndex === null) {
              state.cart.push(line);
              state.page = 'menu';
              notifyToast(menu.name + ' masuk keranjang.', 'success');
            } else {
              state.cart[state.editIndex] = line;
              state.page = 'cart';
              state.editIndex = null;
              notifyToast(menu.name + ' diperbarui.', 'success');
            }
            render();
          },
        }, [svgEl(IC.Keranjang), (state.editIndex === null ? 'Tambah · ' : 'Simpan · ') + rp(unit * state.qty)]),
      ]),
    ]));

    rootEl.appendChild(section);
  }

  function formatCartInfo(line, menu) {
    var parts = [];
    if (isFoodMenu(menu) && line.spice_level_id) {
      var sp = findSpice(line.spice_level_id);
      if (sp) parts.push('Pedas: ' + sp.name);
    }
    if (line.addon_ids && line.addon_ids.length) {
      parts.push(line.addon_ids.map(function (id) {
        var a = findAddon(id);
        return a ? a.name : '';
      }).filter(Boolean).join(', '));
    }
    if (line.note) parts.push(line.note);
    return parts.join(' · ') || 'Tanpa tambahan';
  }

  function normalizeCustomerName(raw) {
    return String(raw || '').replace(/\s+/g, ' ').trim();
  }

  function validateCustomerName(raw) {
    var rawStr = String(raw || '');
    if (/[\u0000-\u001F\u007F]/.test(rawStr)) {
      return { ok: false, error: 'Nama customer mengandung karakter tidak valid.', value: '' };
    }
    var cleaned = normalizeCustomerName(rawStr);
    if (!cleaned) {
      return { ok: false, error: 'Nama customer wajib diisi sebelum mengonfirmasi pesanan.', value: '' };
    }
    if (cleaned.length > 60) {
      return { ok: false, error: 'Nama customer maksimal 60 karakter.', value: '' };
    }
    return { ok: true, error: '', value: cleaned };
  }

  function buildCustomerNameField() {
    var inputId = 'customerNameInput';
    var errEl = el('div', {
      id: 'customerNameError',
      class: 'field-error',
      role: 'alert',
      text: state.customerNameError || '',
    });
    errEl.hidden = !state.customerNameError;

    var inputEl = el('input', {
      id: inputId,
      class: state.customerNameError ? 'in is-invalid' : 'in',
      type: 'text',
      name: 'customer_name',
      maxlength: 60,
      required: true,
      autocomplete: 'name',
      placeholder: 'Masukkan nama Anda',
      value: state.customerName,
      'aria-required': 'true',
      'aria-invalid': state.customerNameError ? 'true' : 'false',
      'aria-describedby': 'customerNameError',
      disabled: state.sending,
      onInput: function (e) {
        state.customerName = e.target.value;
        saveCustomerName();
        if (state.customerNameError) {
          var check = validateCustomerName(state.customerName);
          if (check.ok) {
            state.customerNameError = '';
            inputEl.className = 'in';
            inputEl.setAttribute('aria-invalid', 'false');
            errEl.textContent = '';
            errEl.hidden = true;
          }
        }
      },
    });

    return el('div', { class: 'customer-field' }, [
      el('label', { class: 'customer-field-label', for: inputId }, [
        'Nama Customer',
        el('span', { class: 'customer-field-req', 'aria-hidden': 'true', text: ' *' }),
      ]),
      inputEl,
      errEl,
    ]);
  }

  function showCustomerNameValidationError(message) {
    state.customerNameError = message;
    render();
    notifyToast(message, 'warning');
    var inputEl = document.getElementById('customerNameInput');
    if (inputEl) inputEl.focus();
  }

  function renderCartOrConfirmPage() {
    var isConfirm = state.page === 'confirm';
    rootEl.appendChild(el('h1', { style: 'margin: 0; font-size: 24px', text: isConfirm ? 'Konfirmasi pesanan' : 'Keranjang' }));

    if (!state.cart.length) {
      state.orderError = '';
      rootEl.appendChild(el('div', { class: 'c', text: 'Keranjang masih kosong. Pilih menu dulu.' }));
      return;
    }

    if (state.orderError) {
      rootEl.appendChild(el('div', {
        class: 'order-error-banner',
        role: 'alert',
        text: state.orderError,
      }));
    }

    var customerField = buildCustomerNameField();
    var totalStr = rp(cartTotal());

    if (isConfirm) {
      rootEl.appendChild(el('div', { class: 'c', style: 'display: flex; flex-direction: column; gap: 12px' }, [
        customerField,
      ]));
      rootEl.appendChild(el('strong', { style: 'font-size: 16px', text: 'Ringkasan Pesanan' }));
    }

    state.cart.forEach(function (line, idx) {
      var menu = findMenu(line.menu_id);
      var itemMissing = !menu;
      var itemSoldOut = menu && (Boolean(menu.is_sold_out) || !menu.is_available);
      var unit = computeLineUnit(menu, line.spice_level_id, line.addon_ids);
      var titleChildren = [el('strong', { text: line.qty + '× ' + (menu ? menu.name : 'Menu') })];
      if (itemSoldOut) {
        titleChildren.push(el('span', { class: 'cart-soldout-badge', text: 'Habis' }));
      } else if (itemMissing) {
        titleChildren.push(el('span', { class: 'cart-soldout-badge', text: 'Tidak tersedia' }));
      }
      var row = el('div', { class: (itemSoldOut || itemMissing) ? 'c a row sp is-cart-unavailable' : 'c a row sp' }, [
        el('div', {}, [
          el('div', { class: 'row', style: 'gap: 6px; align-items: center' }, titleChildren),
          el('div', { class: 'm', text: formatCartInfo(line, menu) }),
          el('strong', { text: rp(unit * line.qty) }),
        ]),
      ]);
      if (!isConfirm) {
        row.appendChild(el('div', { class: 'row' }, [
          el('button', {
            class: 'b ic',
            type: 'button',
            'aria-label': 'Ubah pesanan',
            'data-tip': 'Ubah pesanan',
            disabled: Boolean(itemSoldOut || itemMissing),
            onClick: function () {
              state.selMenuId = line.menu_id;
              state.spiceId = line.spice_level_id;
              state.addonIds = (line.addon_ids || []).slice();
              state.note = line.note || '';
              state.qty = line.qty;
              state.editIndex = idx;
              state.page = 'detail';
              render();
            },
          }, [svgEl(IC.Edit), el('span', { class: 't', text: 'Ubah' })]),
          el('button', {
            class: 'b ic danger',
            type: 'button',
            'aria-label': 'Hapus dari keranjang',
            'data-tip': 'Hapus dari keranjang',
            onClick: function () {
              state.cart.splice(idx, 1);
              state.orderError = '';
              render();
            },
          }, [svgEl(IC.Trash), el('span', { class: 't', text: 'Hapus' })]),
        ]));
      }
      rootEl.appendChild(row);
    });

    var summaryCard = el('div', { class: 'c', style: 'display: flex; flex-direction: column; gap: 12px' });
    if (!isConfirm) {
      summaryCard.appendChild(customerField);
    }
    summaryCard.appendChild(el('div', { class: 'row sp' }, [el('span', { text: 'Jumlah item' }), el('span', { text: String(cartCount()) + ' item' })]));
    summaryCard.appendChild(el('div', { class: 'row sp' }, [el('span', { text: 'Subtotal' }), el('span', { text: totalStr })]));
    summaryCard.appendChild(el('div', { class: 'row sp', style: 'font-size: 20px' }, [el('strong', { text: 'Total bayar' }), el('strong', { text: totalStr })]));

    if (!isConfirm) {
      summaryCard.appendChild(el('button', {
        class: 'b p',
        type: 'button',
        disabled: !state.table,
        onClick: function () {
          var check = validateCustomerName(state.customerName);
          if (!check.ok) {
            showCustomerNameValidationError(check.error);
            return;
          }
          state.customerName = check.value;
          state.customerNameError = '';
          saveCustomerName();
          state.page = 'confirm';
          render();
        },
      }, [svgEl(IC.ArrowRight), state.table ? 'Lanjut ke konfirmasi' : 'Scan QR meja terlebih dahulu']));
    } else {
      summaryCard.appendChild(el('div', {
        class: 'm',
        text: 'Meja ' + (state.table ? state.table.table_code : '—') + '. Estimasi total dihitung ulang secara resmi oleh server saat pesanan dikirim.',
      }));
      summaryCard.appendChild(el('div', { class: 'row sp' }, [
        el('button', {
          class: 'b',
          type: 'button',
          disabled: state.sending,
          onClick: function () { state.page = 'cart'; render(); },
        }, [svgEl(IC.Back), 'Kembali']),
        el('button', {
          class: 'b p',
          type: 'button',
          disabled: state.sending || !state.table,
          onClick: submitOrder,
        }, [svgEl(IC.Send), state.sending ? 'Mengirim…' : 'Konfirmasi pesanan']),
      ]));
    }

    rootEl.appendChild(summaryCard);
  }

  function renderStatusPage() {
    rootEl.appendChild(el('div', { class: 'row sp' }, [
      el('h1', { style: 'margin: 0; font-size: 24px', text: 'Status pesanan' }),
    ]));

    if (state.sessionEndedMessage && !state.sessionLockedOut) {
      rootEl.appendChild(el('div', { class: 'c', role: 'status', text: state.sessionEndedMessage }));
    }

    if (!state.table) {
      rootEl.appendChild(el('div', { class: 'c', text: state.tableError || 'Scan QR meja untuk melihat status pesanan Anda.' }));
      return;
    }

    if (!state.orders.length) {
      rootEl.appendChild(el('div', { class: 'c', text: 'Belum ada pesanan di meja ini.' }));
      return;
    }

    state.orders.forEach(function (o, idx) {
      var isCancelled = o.status === 'Dibatalkan';
      var stepIdx = ST.indexOf(o.status);
      if (stepIdx < 0) stepIdx = 0;
      var card = el('section', { class: 'c a', style: 'display: flex; flex-direction: column; gap: 12px' });

      if (isCancelled) {
        card.appendChild(el('div', { class: 'note', role: 'status' }, [
          svgEl(IC.X),
          ' Pesanan dibatalkan oleh dapur' + (o.cancelled_reason ? ': ' + o.cancelled_reason : '.'),
        ]));
      } else {
        if (idx === 0 && stepIdx === 0) {
          card.appendChild(el('div', { class: 'done', role: 'status' }, [svgEl(IC.CheckCircle), 'Pesanan terkirim ke dapur']));
        }

        card.appendChild(el('div', { class: 'steps', 'aria-label': 'Tahap pesanan' }, ST.map(function (stName, i) {
          return el('span', { class: i <= stepIdx ? 'ok' : '', text: stName });
        })));
      }

      card.appendChild(el('div', { class: 'row sp' }, [
        el('strong', { class: 'ocr', text: o.order_no + ' · Meja ' + o.table_code }),
        el('strong', { style: 'color: var(--pink)', text: o.status }),
      ]));
      if (o.customer_name) {
        card.appendChild(el('div', { class: 'order-customer-line', text: 'Customer: ' + o.customer_name }));
      }

      (o.items || []).forEach(function (it) {
        card.appendChild(el('div', { class: 'row sp' }, [
          el('span', { text: it.qty + '× ' + it.menu_name_snapshot }),
          el('span', { text: rp(it.line_total_int) }),
        ]));
      });

      card.appendChild(el('div', { class: 'row sp' }, [
        el('strong', { text: 'Total' }),
        el('strong', { text: isCancelled ? rp(0) : rp(o.total_int) }),
      ]));

      (o.logs || []).forEach(function (lg) {
        card.appendChild(el('div', { class: 'm' }, [
          svgEl(IC.Clock),
          ' ' + lg.to_status + ' — ' + api.formatTime(lg.created_at),
        ]));
      });

      if (isCancelled) {
        card.appendChild(el('div', { class: 'c' }, [
          svgEl(IC.X),
          ' Tidak masuk tagihan kasir.',
        ]));
      } else {
        var paid = o.payment_status === 'Lunas';
        card.appendChild(el('div', { class: 'c' }, [
          svgEl(IC.Wallet),
          ' Pembayaran: ',
          el('strong', { text: paid ? 'Lunas' : 'Belum dibayar' }),
          paid ? '. Terima kasih atas kunjungan Anda.' : '. Bayar di kasir dengan menyebut nomor meja.',
        ]));
      }

      rootEl.appendChild(card);
    });
  }

  function syncCustomerHash() {
    if (state.page !== 'menu' && state.page !== 'cart' && state.page !== 'status') return;
    var nextHash = '#' + state.page;
    if (window.location.hash === nextHash) return;
    try {
      window.history.replaceState(null, '', window.location.pathname + window.location.search + nextHash);
    } catch (_e) {
      // Abaikan jika browser membatasi history API.
    }
  }

  function readCustomerHash() {
    var raw = String(window.location.hash || '').replace(/^#/, '');
    if (raw === 'menu' || raw === 'cart' || raw === 'status') return raw;
    return 'menu';
  }

  function render() {
    syncCustomerHash();
    renderHeaderAndNotifs();
    rootEl.textContent = '';
    if (state.page === 'menu') renderMenuPage();
    else if (state.page === 'detail') renderDetailPage();
    else if (state.page === 'cart' || state.page === 'confirm') renderCartOrConfirmPage();
    else if (state.page === 'status') renderStatusPage();
    renderNav();
  }

  async function submitOrder() {
    if (!state.cart.length || !state.table || state.sending) return;

    var nameCheck = validateCustomerName(state.customerName);
    if (!nameCheck.ok) {
      showCustomerNameValidationError(nameCheck.error);
      return;
    }

    state.customerName = nameCheck.value;
    state.customerNameError = '';
    saveCustomerName();
    state.sending = true;
    state.msg = '';
    render();

    var payload = {
      qr_token: state.qrToken,
      customer_name: nameCheck.value,
      items: state.cart.map(function (l) {
        return {
          menu_id: l.menu_id,
          qty: l.qty,
          spice_level_id: l.spice_level_id,
          addon_ids: l.addon_ids,
          note: l.note,
        };
      }),
    };
    if (state.activeSessionId !== null) {
      payload.session_id = state.activeSessionId;
    }

    try {
      var res = await api.post('/api/public/orders', payload);
      state.sending = false;
      if (!res.ok) {
        var errCode = res.raw && res.raw.code ? String(res.raw.code) : '';
        if (res.status === 409 && errCode === 'SESSION_CLOSED') {
          var closedMsg = res.error || 'Sesi meja sebelumnya telah berakhir. Silakan mulai pesanan baru atau pindai ulang QR meja.';
          clearCustomerSessionState(closedMsg, false);
          notifyToast(closedMsg, 'warning');
          render();
          await refreshTableOnly();
          return;
        }
        var errText = res.error || 'Pesanan gagal dikirim.';
        state.orderError = errText;
        if (res.status === 422 && String(errText).toLowerCase().indexOf('nama customer') !== -1) {
          state.customerNameError = errText;
        }
        notifyToast(errText, 'error');
        render();
        // Muat ulang katalog di latar belakang agar badge Habis langsung terbaru,
        // tanpa menghapus atau mengubah isi keranjang pelanggan.
        refreshCatalogOnly();
        return;
      }
      var createdSessId = normalizeSessionId(res.data && res.data.session_id);
      if (createdSessId !== null) {
        state.activeSessionId = createdSessId;
        saveActiveSessionId();
      }
      state.cart = [];
      state.orderError = '';
      state.customerNameError = '';
      state.sessionEndedMessage = '';
      state.sessionLockedOut = false;
      state.page = 'status';
      notifyToast('Pesanan berhasil dikirim ke dapur.', 'success');
      await loadStatusAndNotifs(false);
    } catch (_) {
      state.sending = false;
      notifyToast('Terjadi gangguan jaringan saat mengirim pesanan.', 'error');
      render();
    }
  }

  async function refreshCatalogOnly() {
    try {
      var menuRes = await api.get('/api/public/menu');
      if (menuRes && menuRes.ok && menuRes.data) {
        state.categories = Array.isArray(menuRes.data.categories) ? menuRes.data.categories : [];
        state.menus = Array.isArray(menuRes.data.menus) ? menuRes.data.menus : [];
        state.spiceLevels = Array.isArray(menuRes.data.spice_levels) ? menuRes.data.spice_levels : [];
        state.addons = Array.isArray(menuRes.data.addons) ? menuRes.data.addons : [];
        state.catalogError = '';
        render();
      }
    } catch (_) {
      // Abaikan jika gagal memuat ulang katalog di latar belakang.
    }
  }

  async function refreshTableOnly() {
    if (!state.qrToken || state.sessionLockedOut) return;
    try {
      var tableRes = await api.get('/api/public/table?qr_token=' + encodeURIComponent(state.qrToken));
      if (tableRes && tableRes.ok && tableRes.data) {
        state.table = tableRes.data;
        state.tableError = '';
        renderHeaderAndNotifs();
      }
    } catch (_) {
      // Abaikan gangguan jaringan saat menyegarkan status meja.
    }
  }

  async function loadStatusAndNotifs(isManual) {
    if (!state.qrToken || state.sessionLockedOut || state.refreshingStatus) return true;
    state.refreshingStatus = true;
    var okAll = true;
    var needTableRefresh = false;
    if (isManual) {
      state.msg = '';
      render();
    }
    var q = '?qr_token=' + encodeURIComponent(state.qrToken);
    try {
      var results = await Promise.all([
        api.get('/api/public/orders/status' + q),
        api.get('/api/public/notifications' + q),
      ]);
      var statusRes = results[0];
      var notifRes = results[1];

      var hasServerSession = false;
      var serverSessionId = null;
      if (statusRes.ok && statusRes.raw && Object.prototype.hasOwnProperty.call(statusRes.raw, 'active_session_id')) {
        hasServerSession = true;
        serverSessionId = normalizeSessionId(statusRes.raw.active_session_id);
      } else if (notifRes.ok && notifRes.raw && Object.prototype.hasOwnProperty.call(notifRes.raw, 'active_session_id')) {
        hasServerSession = true;
        serverSessionId = normalizeSessionId(notifRes.raw.active_session_id);
      }

      if (hasServerSession && state.activeSessionId !== null && serverSessionId === null) {
        var endedMsg = 'Sesi meja sebelumnya telah berakhir. Silakan mulai pesanan baru atau pindai ulang QR meja.';
        clearCustomerSessionState(endedMsg, false);
        notifyToast(endedMsg, 'warning');
        needTableRefresh = true;
      } else if (hasServerSession && state.activeSessionId !== null && serverSessionId !== null && serverSessionId !== state.activeSessionId) {
        var replacedMsg = 'Sesi meja sebelumnya telah berakhir dan meja sudah digunakan sesi baru. Silakan pindai ulang QR meja untuk memulai kembali.';
        clearCustomerSessionState(replacedMsg, true);
        notifyToast(replacedMsg, 'warning');
      } else {
        if (hasServerSession && state.activeSessionId === null && serverSessionId !== null) {
          state.activeSessionId = serverSessionId;
          saveActiveSessionId();
        }
        if (statusRes.ok && Array.isArray(statusRes.data)) {
          state.orders = statusRes.data;
        } else {
          okAll = false;
        }
        if (notifRes.ok && Array.isArray(notifRes.data)) {
          state.notifications = notifRes.data;
        } else {
          okAll = false;
        }
        if (isManual) {
          if (!statusRes.ok) {
            notifyToast(statusRes.error || 'Gagal memuat ulang status pesanan. Data sebelumnya tetap ditampilkan.', 'error');
          } else if (!notifRes.ok) {
            notifyToast(notifRes.error || 'Status diperbarui, namun notifikasi gagal dimuat ulang.', 'warning');
          } else {
            notifyToast('Status pesanan diperbarui.', 'success');
          }
        }
      }
    } catch (_) {
      okAll = false;
      if (isManual) {
        notifyToast('Gagal memuat ulang status pesanan karena gangguan jaringan. Data sebelumnya tetap ditampilkan.', 'error');
      }
    } finally {
      state.refreshingStatus = false;
      render();
    }
    if (needTableRefresh) {
      await refreshTableOnly();
    }
    return okAll;
  }

  var refreshingCatalog = false;
  async function refreshCustomerData() {
    if (state.loading || state.sending || state.refreshingStatus || refreshingCatalog) return true;
    if (state.sessionLockedOut) return true;
    if (state.page === 'status') {
      if (!state.table) return true;
      return loadStatusAndNotifs(false);
    }

    refreshingCatalog = true;
    var okAll = true;
    try {
      var jobs = [api.get('/api/public/menu')];
      if (state.qrToken) {
        jobs.push(api.get('/api/public/table?qr_token=' + encodeURIComponent(state.qrToken)));
      }
      var res = await Promise.all(jobs);
      var menuRes = res[0];
      if (menuRes && menuRes.ok && menuRes.data) {
        state.categories = Array.isArray(menuRes.data.categories) ? menuRes.data.categories : [];
        state.menus = Array.isArray(menuRes.data.menus) ? menuRes.data.menus : [];
        state.spiceLevels = Array.isArray(menuRes.data.spice_levels) ? menuRes.data.spice_levels : [];
        state.addons = Array.isArray(menuRes.data.addons) ? menuRes.data.addons : [];
        state.catalogError = '';
      } else {
        okAll = false;
      }
      if (res[1]) {
        if (res[1].ok && res[1].data) {
          var nextSessId = normalizeSessionId(res[1].data.active_session_id);
          if (state.activeSessionId !== null && nextSessId !== null && nextSessId !== state.activeSessionId) {
            var replacedOnRefresh = 'Sesi meja sebelumnya telah berakhir dan meja sudah digunakan sesi baru. Silakan pindai ulang QR meja untuk memulai kembali.';
            clearCustomerSessionState(replacedOnRefresh, true);
            notifyToast(replacedOnRefresh, 'warning');
          } else {
            state.table = res[1].data;
            state.tableError = '';
          }
        } else {
          okAll = false;
        }
      }
      if (state.table && !state.sessionLockedOut) {
        var stOk = await loadStatusAndNotifs(false);
        if (!stOk) okAll = false;
      } else {
        render();
      }
    } catch (_) {
      okAll = false;
    } finally {
      refreshingCatalog = false;
    }
    return okAll;
  }

  async function bootstrap() {
    state.loading = true;
    var storedSessionId = readStoredSessionId();
    render();

    var jobs = [api.get('/api/public/menu')];
    if (state.qrToken) {
      jobs.push(api.get('/api/public/table?qr_token=' + encodeURIComponent(state.qrToken)));
    } else {
      state.tableError = 'Silakan pindai QR code di meja Anda (tambahkan parameter ?qr=TOKEN_MEJA pada URL).';
    }

    try {
      var res = await Promise.all(jobs);
      var menuRes = res[0];
      if (menuRes.ok && menuRes.data) {
        state.categories = Array.isArray(menuRes.data.categories) ? menuRes.data.categories : [];
        state.menus = Array.isArray(menuRes.data.menus) ? menuRes.data.menus : [];
        state.spiceLevels = Array.isArray(menuRes.data.spice_levels) ? menuRes.data.spice_levels : [];
        state.addons = Array.isArray(menuRes.data.addons) ? menuRes.data.addons : [];
      } else {
        state.catalogError = menuRes.error || 'Menu belum tersedia (database belum terhubung).';
      }

      if (res[1]) {
        if (res[1].ok && res[1].data) {
          var serverSessionId = normalizeSessionId(res[1].data.active_session_id);
          if (storedSessionId !== null && serverSessionId === null) {
            clearCustomerSessionState('Sesi meja sebelumnya telah berakhir. Silakan mulai pesanan baru atau pindai ulang QR meja.', false);
            state.table = res[1].data;
            state.tableError = '';
          } else if (storedSessionId !== null && serverSessionId !== null && storedSessionId !== serverSessionId) {
            clearCustomerSessionState('Sesi meja sebelumnya telah berakhir dan meja sudah digunakan sesi baru. Silakan pindai ulang QR meja untuk memulai kembali.', true);
          } else {
            state.table = res[1].data;
            state.tableError = '';
            state.activeSessionId = serverSessionId;
            saveActiveSessionId();
          }
        } else {
          state.table = null;
          state.tableError = res[1].error || 'Meja tidak ditemukan atau sedang nonaktif.';
        }
      }
    } catch (_) {
      state.catalogError = 'Tidak dapat terhubung ke server.';
    }

    state.loading = false;
    render();

    if (state.table && !state.sessionLockedOut) {
      await loadStatusAndNotifs();
    }
  }

  bellBtn.addEventListener('click', function (ev) {
    ev.stopPropagation();
    state.npOpen = !state.npOpen;
    renderHeaderAndNotifs();
  });

  document.addEventListener('click', function (ev) {
    if (!state.npOpen) return;
    if (notifPanel.contains(ev.target) || bellBtn.contains(ev.target)) return;
    state.npOpen = false;
    renderHeaderAndNotifs();
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && state.npOpen) {
      state.npOpen = false;
      renderHeaderAndNotifs();
      bellBtn.focus();
    }
  });

  readAllBtn.addEventListener('click', function () {
    state.notifications.forEach(function (n) { state.readIds[n.id] = true; });
    saveReadIds();
    renderHeaderAndNotifs();
  });

  document.getElementById('themeBtn').addEventListener('click', function () {
    state.dark = !state.dark;
    renderHeaderAndNotifs();
  });

  cartBar.addEventListener('click', function () {
    state.page = 'cart';
    render();
  });

  window.addEventListener('hashchange', function () {
    var nextPage = readCustomerHash();
    if (nextPage !== state.page) {
      state.page = nextPage;
      state.msg = '';
      render();
      if (nextPage === 'status' && state.table) loadStatusAndNotifs(false);
    }
  });

  if (window.DapurPullToRefresh && typeof window.DapurPullToRefresh.init === 'function') {
    window.DapurPullToRefresh.init({
      onRefresh: refreshCustomerData,
      isBusy: function () {
        return Boolean(state.loading || state.sending || state.refreshingStatus || refreshingCatalog);
      },
      canStart: function () {
        return !state.npOpen && state.page !== 'detail';
      },
    });
  }

  function canAutoSyncSession() {
    return Boolean(
      document.visibilityState === 'visible' &&
      state.qrToken &&
      state.table &&
      !state.sessionLockedOut &&
      !state.loading &&
      !state.sending &&
      !state.refreshingStatus &&
      !refreshingCatalog
    );
  }

  document.addEventListener('visibilitychange', function () {
    if (canAutoSyncSession()) {
      loadStatusAndNotifs(false);
    }
  });

  window.setInterval(function () {
    if (canAutoSyncSession()) {
      loadStatusAndNotifs(false);
    }
  }, 15000);

  state.page = readCustomerHash();
  bootstrap();
})();
</script>
</body>
</html>
