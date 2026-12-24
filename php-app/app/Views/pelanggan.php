<?php

declare(strict_types=1);

use App\Helpers\Security;

/** @var string $csrfToken */
/** @var string $restaurantName */
/** @var string $initialQrToken */
$safeRestoName = Security::e($restaurantName ?? 'Dapur Pedas');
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
<style>
body{margin:0}
.app{--bg:#F5F7F9;--card:#FFFFFF;--ink:#171923;--mute:#555B6B;--line:#DDE2E8;--glass:rgba(255,255,255,.72);--pink:#C4007A;background:var(--bg);color:var(--ink);font-family:'Plus Jakarta Sans',system-ui,sans-serif;min-height:100vh}
.app.dark{--bg:#171923;--card:#222535;--ink:#F4F5F8;--mute:#B4B9C9;--line:#383C50;--glass:rgba(34,37,53,.72);--pink:#FF6FC0}
.app button,.app input,.app textarea{font:inherit;color:inherit}
.b{min-height:44px;padding:0 16px;border-radius:12px;border:1px solid var(--line);background:var(--card);cursor:pointer;font-weight:600;transition:transform .15s}
.b:hover{transform:translateY(-1px)}.b:active{transform:scale(.97)}.b:disabled{opacity:.55;cursor:default;transform:none}
.app .p{background:#08B0C7;border-color:#08B0C7;color:#171923}
.app .on{background:#171923;border-color:#08B0C7;color:#fff}
.c{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px}
.g{background:var(--glass);backdrop-filter:blur(16px);border:1px solid var(--line);box-shadow:0 8px 24px rgba(0,0,0,.12)}
.in{min-height:44px;padding:8px 12px;border-radius:12px;border:1px solid var(--mute);background:var(--card);width:100%;box-sizing:border-box}
.row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.sp{justify-content:space-between}
.m{color:var(--mute);font-size:14px}
@keyframes up{from{opacity:0;transform:translateY(12px)}}
.a{animation:up .25s ease-out}
@font-face{font-family:OCRB;src:local('OCR-B 10 BT'),local('OCR-B10BT'),local('OCRB 10 BT')}
.ocr{font-family:OCRB,ui-monospace,monospace}
@media (prefers-reduced-motion:reduce){.a{animation:none}.b{transition:none}}
.i{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round;flex:none;vertical-align:middle}.b{display:inline-flex;align-items:center;justify-content:center;gap:6px}.on .i{stroke:#08B0C7}.i.bell{stroke:#E6008D}nav .b{flex-direction:column;gap:2px;font-size:12px;padding:4px 10px}nav .b .i{width:22px;height:22px}@media(min-width:900px){.main~nav .b,.nav .b{flex-direction:row;justify-content:flex-start;gap:8px;font-size:14px}}
.b:focus-visible,.in:focus-visible,a:focus-visible{outline:3px solid #08B0C7;outline-offset:2px}.nav{max-width:calc(100vw - 24px);box-sizing:border-box;margin-bottom:env(safe-area-inset-bottom)}
.badge{background:#C4007A;color:#fff;border-radius:99px;padding:0 7px;font-size:12px}
.np{position:fixed;top:68px;right:12px;width:min(360px,calc(100vw - 24px));max-height:70vh;overflow:auto;box-sizing:border-box;z-index:7;border-radius:16px;padding:12px;display:flex;flex-direction:column;gap:8px;opacity:0;visibility:hidden;transform:translateY(-8px) scale(.97);transition:.2s ease-out}.np.open{opacity:1;visibility:visible;transform:none}
.app{transition:background .25s,color .25s}.b{position:relative}.b:active{transform:scale(.97)}
.pa{animation:pa .25s ease-out}.pb{animation:pb .25s ease-out}@keyframes pa{from{opacity:0;transform:translateY(8px)}}@keyframes pb{from{opacity:0;transform:translateY(8px)}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
.lbl{display:inline}header .b{padding:0 10px}.nav .b{border-color:transparent}.nav .on{border-color:#08B0C7}
@media(max-width:599px){.stats strong{font-size:22px!important}header{flex-wrap:nowrap!important;gap:6px!important}header .row{flex-wrap:nowrap!important;gap:6px!important}header .lbl{display:none}header strong{font-size:15px!important;white-space:nowrap}h1{font-size:22px!important}.stats{grid-template-columns:1fr 1fr!important}.chips{flex-wrap:nowrap!important;overflow-x:auto;padding:3px}.chips .b{flex:none}}
.app .danger{color:var(--pink);border-color:var(--pink)}.done{display:flex;gap:8px;align-items:center;background:#DDF4E4;color:#11602F;border-radius:12px;padding:12px;font-weight:800;animation:pa .25s}.note{background:#FFF0CC;color:#754C00;border-radius:8px;padding:4px 8px;font-weight:600}.grp{font-size:12px;color:var(--mute);padding:10px 8px 0}.col .grp{display:none}.steps{display:flex;gap:4px}.steps span{flex:1;text-align:center;font-size:11px;border-top:4px solid var(--line);padding-top:4px;color:var(--mute)}.steps .ok{border-color:#08B0C7;color:var(--ink);font-weight:800}.cartbar{position:fixed;left:50%;transform:translateX(-50%);bottom:92px;width:min(420px,calc(100vw - 32px));z-index:2;box-shadow:0 8px 24px rgba(0,0,0,.2)}
.app:has(.act) nav{display:none!important}.act{position:sticky;bottom:0;background:var(--card);border-top:1px solid var(--line);padding:10px 0 calc(10px + env(safe-area-inset-bottom));z-index:1}.act>.row:last-child{flex:1 1 100%}.act .p{flex:1}
.app .b{min-height:36px;padding:0 12px;border-radius:10px;font-size:14px;gap:6px}.app .b .i{width:18px;height:18px}.app .b.ic{width:36px;min-width:36px;padding:0;flex:none}.app .b.ic .t{display:none}
.app .b.ic:hover::after,.app .b.ic:focus-visible::after{content:attr(data-tip);position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:#171923;color:#fff;font-size:12px;font-weight:600;padding:4px 8px;border-radius:6px;white-space:nowrap;z-index:9;pointer-events:none}
.app header .b.ic:hover::after,.app header .b.ic:focus-visible::after,.app .panel>.row .b.ic:hover::after{bottom:auto;top:calc(100% + 6px);left:auto;right:0;transform:none}
.app .b.p{font-weight:700}.app .b.ok2{background:#11602F;border-color:#11602F;color:#fff}.app .b.warn{color:#754C00}.app.dark .b.warn{color:#FFD67A}.app .b.danger{color:#9F1C1C;border-color:#E5B4B4}.app.dark .b.danger{color:#FF9B9B;border-color:#7A3B3B}
.app nav .b{min-height:44px}.app .panel>.b.p,.app .act .b.p,.app .cartbar,.app main>section .b.p,.app main>div.c .b.p{min-height:44px}
@media(pointer:coarse){.app .b{min-height:44px}.app .b.ic{width:44px;min-width:44px}.app .b.ic::after{display:none}}
@media(max-width:599px){.app .b.ic.tg{width:auto;padding:0 10px}.app .b.ic.tg .t{display:inline}}
.app{--r1:10px;--r2:12px;--r3:16px;--e1:0 1px 3px rgba(23,25,35,.08);--e2:0 8px 24px rgba(23,25,35,.14)}.app .c{border-radius:var(--r3);box-shadow:var(--e1)}.app .in{border-radius:var(--r2)}.vt{gap:4px!important;margin-left:auto}.app .vt .b.ic::after{left:auto!important;right:0;transform:none!important;top:calc(100% + 6px);bottom:auto!important}@media(max-width:599px){.view-card>.c>.thumb{max-width:240px;align-self:center}.menu.view-card>.c>.thumb{max-width:none}}
.thumb{aspect-ratio:4/3;width:100%;border-radius:var(--r2);object-fit:cover;object-position:center;background:var(--bg);border:1px dashed var(--line);box-sizing:border-box;display:grid;place-items:center;color:var(--mute)}.app .thumb .i{width:32px;height:32px}
.grid.view-card{grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px}.grid.view-list{grid-template-columns:minmax(0,1fr);gap:8px}
.view-list>.c{flex-direction:row;flex-wrap:wrap;align-items:center;gap:8px 16px;padding:10px 14px}.view-list>.c>strong{min-width:130px}.view-list>.c>.sub{flex:1;min-width:170px}.view-list>.c>.row{margin-left:auto}.view-list>.c .thumb{width:72px}.view-list [role=img][aria-label^=QR]{zoom:.5}
.menu.view-card{grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:12px}.menu.view-card>.c{padding:10px}.menu.view-list{grid-template-columns:minmax(0,1fr);gap:8px}.menu.view-list>.c{display:grid!important;grid-template-columns:88px minmax(0,1fr);column-gap:12px;align-content:start;padding:10px}.menu.view-list .thumb{grid-row:span 3}.menu{display:grid}
</style>
</head>
<body data-qr-token="<?= $safeQr ?>">
<div id="app" class="app">
<header class="g" style="position: sticky; top: 0; z-index: 2; padding: 12px 16px">
  <div class="row sp" style="max-width: 1040px; margin: 0 auto">
    <div>
      <strong id="restoName" style="font-size: 18px"><?= $safeRestoName ?></strong>
      <div class="m"><span class="ocr" id="tableCode">Meja —</span> · <span id="tableStatus">Memuat…</span></div>
    </div>
    <button class="b" id="bellBtn" aria-label="Notifikasi" type="button">
      <svg class="i bell" aria-hidden="true" viewBox="0 0 24 24"><path d="M10.268 21a2 2 0 0 0 3.464 0M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path></svg>
      <span class="badge" id="unreadBadge">0</span>
    </button>
    <button class="b ic" id="themeBtn" aria-label="Ganti tema" data-tip="Ganti tema" type="button">
      <svg class="i" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 2v2M14.837 16.385a6 6 0 1 1-7.223-7.222c.624-.147.97.66.715 1.248a4 4 0 0 0 5.26 5.259c.589-.255 1.396.09 1.248.715M16 12a4 4 0 0 0-4-4M19 5l-1.256 1.256M20 12h2"></path></svg>
      <span class="t"><span class="lbl" id="themeLabel">Mode gelap</span></span>
    </button>
  </div>
</header>

<div id="notifPanel" class="np g" role="dialog" aria-label="Notifikasi">
  <div class="row sp">
    <strong>Notifikasi</strong>
    <button class="b" id="readAllBtn" type="button">
      <svg class="i" aria-hidden="true" viewBox="0 0 24 24"><path d="M18 6 7 17l-5-5M22 10l-7.5 7.5L13 16"></path></svg>
      Tandai semua
    </button>
  </div>
  <div id="notifList" style="display:flex;flex-direction:column;gap:8px"></div>
</div>

<main style="max-width: 1040px; margin: 0 auto; padding: 16px 16px 120px; display: flex; flex-direction: column; gap: 16px">
  <div id="statusMsg" role="status" style="font-weight:600"></div>
  <div id="viewRoot" style="display: flex; flex-direction: column; gap: 16px"></div>
  <button id="cartBar" class="b p cartbar" type="button" style="display:none">
    <svg class="i" aria-hidden="true" viewBox="0 0 24 24"><path d="M7 21a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M18 21a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
    <span id="cartBarText">Lihat keranjang</span>
  </button>
</main>

<nav id="bottomNav" class="g" aria-label="Navigasi" style="position: fixed; bottom: 12px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px; padding: 8px; border-radius: 20px; white-space: nowrap; z-index: 2"></nav>
</div>

<script src="/assets/js/api-client.js"></script>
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
    Menu: 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7',
    Keranjang: 'M7 21a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M18 21a1 1 0 1 0 2 0a1 1 0 1 0 -2 0M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12',
    Status: 'M12 6v6l4 2M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0',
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

  function svgEl(pathD, extraCls) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', extraCls ? 'i ' + extraCls : 'i');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('viewBox', '0 0 24 24');
    var p = document.createElementNS(ns, 'path');
    p.setAttribute('d', pathD);
    svg.appendChild(p);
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
    msg: '',
  };

  var readKey = state.qrToken ? 'dp_read_' + state.qrToken.slice(0, 24) : '';
  if (readKey) {
    try {
      state.readIds = JSON.parse(localStorage.getItem(readKey) || '{}') || {};
    } catch (_) {
      state.readIds = {};
    }
  }

  function saveReadIds() {
    if (!readKey) return;
    try {
      localStorage.setItem(readKey, JSON.stringify(state.readIds));
    } catch (_) {}
  }

  var appEl = document.getElementById('app');
  var rootEl = document.getElementById('viewRoot');
  var navEl = document.getElementById('bottomNav');
  var msgEl = document.getElementById('statusMsg');
  var notifPanel = document.getElementById('notifPanel');
  var notifList = document.getElementById('notifList');
  var badgeEl = document.getElementById('unreadBadge');
  var cartBar = document.getElementById('cartBar');
  var cartBarText = document.getElementById('cartBarText');
  var tableCodeEl = document.getElementById('tableCode');
  var tableStatusEl = document.getElementById('tableStatus');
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
      });
    }
    return el('div', {
      class: 'thumb',
      role: 'img',
      'aria-label': 'Foto ' + (menu ? menu.name : 'menu') + ' belum tersedia',
    }, [svgEl(iconPath(menu ? menu.category_name : 'Semua'))]);
  }

  function renderHeaderAndNotifs() {
    appEl.className = state.dark ? 'app dark' : 'app';
    themeLabelEl.textContent = state.dark ? 'Mode terang' : 'Mode gelap';
    tableCodeEl.textContent = state.table ? 'Meja ' + state.table.table_code : 'Meja —';
    tableStatusEl.textContent = state.table
      ? (state.table.status || 'Tersedia')
      : (state.loading ? 'Memuat…' : 'Belum terhubung');

    msgEl.textContent = state.msg || '';

    var unread = state.notifications.filter(function (n) { return !state.readIds[n.id]; }).length;
    badgeEl.textContent = String(unread);
    notifPanel.className = state.npOpen ? 'np g open' : 'np g';

    notifList.textContent = '';
    if (!state.notifications.length) {
      notifList.appendChild(el('span', {}, [svgEl(IC.BellOff), ' Belum ada notifikasi.']));
      return;
    }

    state.notifications.forEach(function (n) {
      var done = !!state.readIds[n.id];
      var lbl = done ? 'Sudah dibaca' : 'Tandai dibaca';
      notifList.appendChild(el('div', { class: 'c' }, [
        el('span', { style: 'color:var(--mute);font-size:12px', text: (n.category || 'Status pesanan') + ' · ' + api.formatTime(n.created_at) }),
        el('strong', { text: n.message }),
        el('button', {
          class: 'b ic',
          type: 'button',
          disabled: done,
          'aria-label': lbl,
          'data-tip': lbl,
          onClick: function () {
            state.readIds[n.id] = true;
            saveReadIds();
            renderHeaderAndNotifs();
          },
        }, [svgEl(IC.Check), el('span', { class: 't', text: lbl })]),
      ]));
    });
  }

  function renderNav() {
    navEl.textContent = '';
    var count = cartCount();
    [
      ['menu', 'Menu'],
      ['cart', 'Keranjang' + (count ? ' (' + count + ')' : '')],
      ['status', 'Status'],
    ].forEach(function (pair) {
      var key = pair[0];
      var label = pair[1];
      var icName = key === 'menu' ? 'Menu' : (key === 'cart' ? 'Keranjang' : 'Status');
      navEl.appendChild(el('button', {
        class: state.page === key ? 'b on' : 'b',
        type: 'button',
        onClick: function () {
          state.page = key;
          state.msg = '';
          render();
          if (key === 'status' && state.table) loadStatusAndNotifs();
        },
      }, [svgEl(iconPath(icName)), label]));
    });

    var showBar = state.page === 'menu' && count > 0;
    cartBar.style.display = showBar ? '' : 'none';
    if (showBar) {
      cartBarText.textContent = 'Lihat keranjang (' + count + ') · ' + rp(cartTotal());
    }
  }

  function renderMenuPage() {
    rootEl.appendChild(el('h1', { style: 'margin: 0; font-size: 28px', text: 'Mau makan apa hari ini?' }));

    if (state.tableError) {
      rootEl.appendChild(el('div', { class: 'c' }, [
        el('strong', { text: 'Scan QR Meja Diperlukan' }),
        el('div', { class: 'm', style: 'margin-top:4px', text: state.tableError }),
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
      var unavailable = !m.is_available;
      grid.appendChild(el('article', { class: 'c a food', style: 'display: flex; flex-direction: column; gap: 8px' }, [
        makeThumb(m),
        el('strong', { text: m.name }),
        el('div', { class: 'm', text: m.description || '' }),
        el('div', { class: 'row sp' }, [
          el('strong', { style: 'color: var(--pink)', text: rp(m.price_int) }),
          el('button', {
            class: 'b p',
            type: 'button',
            disabled: unavailable,
            onClick: function () {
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
          }, [svgEl(IC.Plus), unavailable ? 'Habis' : 'Pilih']),
        ]),
      ]));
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
            var line = {
              menu_id: menu.id,
              spice_level_id: food ? state.spiceId : null,
              addon_ids: food ? state.addonIds.slice() : [],
              note: String(state.note || '').trim(),
              qty: state.qty,
            };
            if (state.editIndex === null) {
              state.cart.push(line);
              state.msg = menu.name + ' masuk keranjang.';
              state.page = 'menu';
            } else {
              state.cart[state.editIndex] = line;
              state.msg = menu.name + ' diperbarui.';
              state.page = 'cart';
              state.editIndex = null;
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

  function renderCartOrConfirmPage() {
    var isConfirm = state.page === 'confirm';
    rootEl.appendChild(el('h1', { style: 'margin: 0; font-size: 24px', text: isConfirm ? 'Konfirmasi pesanan' : 'Keranjang' }));

    if (!state.cart.length) {
      rootEl.appendChild(el('div', { class: 'c', text: 'Keranjang masih kosong. Pilih menu dulu.' }));
      return;
    }

    state.cart.forEach(function (line, idx) {
      var menu = findMenu(line.menu_id);
      var unit = computeLineUnit(menu, line.spice_level_id, line.addon_ids);
      var row = el('div', { class: 'c a row sp' }, [
        el('div', {}, [
          el('strong', { text: line.qty + '× ' + (menu ? menu.name : 'Menu') }),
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
              render();
            },
          }, [svgEl(IC.Trash), el('span', { class: 't', text: 'Hapus' })]),
        ]));
      }
      rootEl.appendChild(row);
    });

    var totalStr = rp(cartTotal());
    var summaryCard = el('div', { class: 'c', style: 'display: flex; flex-direction: column; gap: 12px' }, [
      el('div', { class: 'row sp' }, [el('span', { text: 'Subtotal' }), el('span', { text: totalStr })]),
      el('div', { class: 'row sp', style: 'font-size: 20px' }, [el('strong', { text: 'Total bayar' }), el('strong', { text: totalStr })]),
    ]);

    if (!isConfirm) {
      summaryCard.appendChild(el('button', {
        class: 'b p',
        type: 'button',
        disabled: !state.table,
        onClick: function () { state.page = 'confirm'; render(); },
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
      state.table ? el('button', {
        class: 'b',
        type: 'button',
        onClick: loadStatusAndNotifs,
      }, [svgEl(IC.Refresh), 'Muat ulang']) : null,
    ]));

    if (!state.table) {
      rootEl.appendChild(el('div', { class: 'c', text: state.tableError || 'Scan QR meja untuk melihat status pesanan Anda.' }));
      return;
    }

    if (!state.orders.length) {
      rootEl.appendChild(el('div', { class: 'c', text: 'Belum ada pesanan di meja ini.' }));
      return;
    }

    state.orders.forEach(function (o, idx) {
      var stepIdx = ST.indexOf(o.status);
      if (stepIdx < 0) stepIdx = 0;
      var card = el('section', { class: 'c a', style: 'display: flex; flex-direction: column; gap: 12px' });

      if (idx === 0 && stepIdx === 0) {
        card.appendChild(el('div', { class: 'done', role: 'status' }, [svgEl(IC.CheckCircle), 'Pesanan terkirim ke dapur']));
      }

      card.appendChild(el('div', { class: 'steps', 'aria-label': 'Tahap pesanan' }, ST.map(function (stName, i) {
        return el('span', { class: i <= stepIdx ? 'ok' : '', text: stName });
      })));

      card.appendChild(el('div', { class: 'row sp' }, [
        el('strong', { class: 'ocr', text: o.order_no + ' · Meja ' + o.table_code }),
        el('strong', { style: 'color: var(--pink)', text: o.status }),
      ]));

      (o.items || []).forEach(function (it) {
        card.appendChild(el('div', { class: 'row sp' }, [
          el('span', { text: it.qty + '× ' + it.menu_name_snapshot }),
          el('span', { text: rp(it.line_total_int) }),
        ]));
      });

      card.appendChild(el('div', { class: 'row sp' }, [
        el('strong', { text: 'Total' }),
        el('strong', { text: rp(o.total_int) }),
      ]));

      (o.logs || []).forEach(function (lg) {
        card.appendChild(el('div', { class: 'm' }, [
          svgEl(IC.Status),
          ' ' + lg.to_status + ' — ' + api.formatTime(lg.created_at),
        ]));
      });

      var paid = o.payment_status === 'Lunas';
      card.appendChild(el('div', { class: 'c' }, [
        svgEl(IC.Wallet),
        ' Pembayaran: ',
        el('strong', { text: paid ? 'Lunas' : 'Belum dibayar' }),
        paid ? '. Terima kasih atas kunjungan Anda.' : '. Bayar di kasir dengan menyebut nomor meja.',
      ]));

      rootEl.appendChild(card);
    });
  }

  function render() {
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
    state.sending = true;
    state.msg = '';
    render();

    var payload = {
      qr_token: state.qrToken,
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

    try {
      var res = await api.post('/api/public/orders', payload);
      state.sending = false;
      if (!res.ok) {
        state.msg = res.error || 'Pesanan gagal dikirim.';
        render();
        return;
      }
      state.cart = [];
      state.page = 'status';
      state.msg = 'Pesanan berhasil dikirim ke dapur.';
      await loadStatusAndNotifs();
    } catch (_) {
      state.sending = false;
      state.msg = 'Terjadi gangguan jaringan saat mengirim pesanan.';
      render();
    }
  }

  async function loadStatusAndNotifs() {
    if (!state.qrToken) return;
    var q = '?qr_token=' + encodeURIComponent(state.qrToken);
    try {
      var results = await Promise.all([
        api.get('/api/public/orders/status' + q),
        api.get('/api/public/notifications' + q),
      ]);
      if (results[0].ok && Array.isArray(results[0].data)) {
        state.orders = results[0].data;
      }
      if (results[1].ok && Array.isArray(results[1].data)) {
        state.notifications = results[1].data;
      }
      render();
    } catch (_) {}
  }

  async function bootstrap() {
    state.loading = true;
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
          state.table = res[1].data;
          state.tableError = '';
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

    if (state.table) {
      await loadStatusAndNotifs();
    }
  }

  document.getElementById('bellBtn').addEventListener('click', function () {
    state.npOpen = !state.npOpen;
    renderHeaderAndNotifs();
  });

  document.getElementById('readAllBtn').addEventListener('click', function () {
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

  window.setInterval(function () {
    if (state.page === 'status' && state.table && document.visibilityState === 'visible') {
      loadStatusAndNotifs();
    }
  }, 10000);

  bootstrap();
})();
</script>
</body>
</html>
