(function (global) {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';

  var state = {
    initialized: false,
    menus: [],
    hasLoaded: false,
    loading: false,
    search: '',
    filter: 'all',
    inFlightIds: new Set(),
    onAuthError: null,
  };

  var panelEl = null;
  var gridEl = null;
  var loadingEl = null;
  var emptyEl = null;
  var emptyTitleEl = null;
  var emptyDescEl = null;
  var searchEl = null;
  var filterBtns = [];
  var statTotalEl = null;
  var statAvailableEl = null;
  var statSoldOutEl = null;

  function createEl(tag, className, text) {
    var el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined && text !== null) el.textContent = String(text);
    return el;
  }

  function createSvg(pathD, className) {
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    if (className) svg.setAttribute('class', className);
    var path = document.createElementNS(SVG_NS, 'path');
    path.setAttribute('d', pathD);
    svg.appendChild(path);
    return svg;
  }

  function formatRupiah(val) {
    if (global.RestoApi && typeof global.RestoApi.formatRupiah === 'function') {
      return global.RestoApi.formatRupiah(val);
    }
    var num = Number(val);
    if (!Number.isFinite(num)) num = 0;
    return 'Rp ' + Math.trunc(num).toLocaleString('id-ID');
  }

  function formatLastChanged(log) {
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
    if (actor && timeLabel) return 'Diubah ' + actor + ' · ' + timeLabel;
    if (timeLabel) return 'Diubah ' + timeLabel;
    if (actor) return 'Diubah oleh ' + actor;
    return '';
  }

  function isSafeImageUrl(rawUrl) {
    var url = String(rawUrl || '').trim();
    if (!url) return false;
    if (url.charAt(0) === '/') return url.indexOf('//') !== 0;
    return /^https?:\/\//i.test(url);
  }

  function notify(type, message) {
    var text = String(message || '').trim();
    if (!text) return;
    if (global.DapurToast) {
      if (type === 'error' && typeof global.DapurToast.error === 'function') {
        global.DapurToast.error(text);
        return;
      }
      if (type === 'success' && typeof global.DapurToast.success === 'function') {
        global.DapurToast.success(text);
        return;
      }
      if (typeof global.DapurToast.show === 'function') {
        global.DapurToast.show(text, { type: type || 'info' });
      }
    }
  }

  function handleApiError(res, fallback) {
    if (res && res.status === 401) {
      if (typeof state.onAuthError === 'function') {
        state.onAuthError(res);
        return;
      }
      global.location.href = '/login';
      return;
    }
    notify('error', (res && res.error) ? res.error : fallback);
  }

  function updateSummary() {
    var total = state.menus.length;
    var soldOut = 0;
    for (var i = 0; i < total; i += 1) {
      if (Boolean(state.menus[i].is_sold_out)) soldOut += 1;
    }
    var available = Math.max(0, total - soldOut);
    if (statTotalEl) statTotalEl.textContent = String(total);
    if (statAvailableEl) statAvailableEl.textContent = String(available);
    if (statSoldOutEl) statSoldOutEl.textContent = String(soldOut);
  }

  function filteredMenus() {
    var q = state.search.trim().toLowerCase();
    return state.menus.filter(function (m) {
      var isSoldOut = Boolean(m.is_sold_out);
      if (state.filter === 'available' && isSoldOut) return false;
      if (state.filter === 'sold_out' && !isSoldOut) return false;
      if (!q) return true;
      var hay = String(m.name || '').toLowerCase() + ' ' + String(m.category_name || '').toLowerCase();
      return hay.indexOf(q) !== -1;
    });
  }

  function buildCard(menu) {
    var menuId = Number(menu.id || 0);
    var menuName = String(menu.name || '-');
    var catName = String(menu.category_name || 'Tanpa kategori');
    var isSoldOut = Boolean(menu.is_sold_out);
    var isBusy = state.inFlightIds.has(menuId);

    var card = createEl('article', 'stock-card' + (isSoldOut ? ' is-sold-out' : ''));
    card.setAttribute('data-menu-id', String(menuId));

    var media = createEl('div', 'stock-media');
    if (isSafeImageUrl(menu.image_path)) {
      var img = document.createElement('img');
      img.className = 'stock-img';
      img.src = String(menu.image_path).trim();
      img.alt = 'Foto ' + menuName;
      img.loading = 'lazy';
      img.decoding = 'async';
      img.addEventListener('error', function () {
        img.remove();
        var fb = createEl('div', 'stock-img-fallback');
        fb.appendChild(createSvg('M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 15l4-4 4 4 3-3 5 5', 'icon'));
        media.insertBefore(fb, media.firstChild);
      });
      media.appendChild(img);
    } else {
      var fallback = createEl('div', 'stock-img-fallback');
      fallback.appendChild(createSvg('M4 6h16M4 12h16M4 18h10M18 16l2 2 4-4', 'icon'));
      media.appendChild(fallback);
    }

    var badge = createEl(
      'span',
      'stock-badge ' + (isSoldOut ? 'is-sold-out' : 'is-available'),
      isSoldOut ? 'Habis' : 'Tersedia'
    );
    media.appendChild(badge);
    card.appendChild(media);

    var body = createEl('div', 'stock-body');
    var catEl = createEl('span', 'stock-cat', catName);
    var titleEl = createEl('h3', 'stock-name', menuName);
    var priceEl = createEl('div', 'stock-price', formatRupiah(menu.price_int || 0));

    body.appendChild(catEl);
    body.appendChild(titleEl);
    body.appendChild(priceEl);

    var metaText = formatLastChanged(menu.last_availability_change);
    if (metaText) {
      body.appendChild(createEl('span', 'stock-meta', metaText));
    }

    var actions = createEl('div', 'stock-actions');
    var toggleBtn = createEl(
      'button',
      'stock-toggle-btn ' + (isSoldOut ? 'is-mark-available' : 'is-mark-soldout')
    );
    toggleBtn.type = 'button';
    toggleBtn.disabled = isBusy;
    toggleBtn.setAttribute('aria-pressed', isSoldOut ? 'true' : 'false');
    toggleBtn.setAttribute('aria-label', (isSoldOut ? 'Tandai tersedia: ' : 'Tandai habis: ') + menuName);

    if (isBusy) {
      toggleBtn.appendChild(createEl('span', 'stock-spinner'));
      toggleBtn.appendChild(createEl('span', '', 'Menyimpan...'));
    } else {
      toggleBtn.appendChild(createEl('span', 'stock-dot'));
      toggleBtn.appendChild(createEl('span', '', isSoldOut ? 'Tandai Tersedia' : 'Tandai Habis'));
    }

    toggleBtn.addEventListener('click', function () {
      toggleAvailability(menuId, !isSoldOut, menuName);
    });

    actions.appendChild(toggleBtn);
    body.appendChild(actions);
    card.appendChild(body);
    return card;
  }

  function render() {
    if (!panelEl || !gridEl) return;
    updateSummary();

    if (loadingEl) loadingEl.hidden = state.hasLoaded || !state.loading;

    var list = filteredMenus();
    gridEl.textContent = '';

    if (state.hasLoaded && list.length === 0) {
      if (emptyEl) emptyEl.hidden = false;
      if (emptyTitleEl) {
        emptyTitleEl.textContent = state.menus.length === 0
          ? 'Belum ada menu aktif'
          : 'Menu tidak ditemukan';
      }
      if (emptyDescEl) {
        emptyDescEl.textContent = state.menus.length === 0
          ? 'Menu yang diaktifkan Admin akan muncul di sini untuk pengaturan ketersediaan.'
          : 'Coba ubah kata kunci pencarian atau filter status.';
      }
      return;
    }

    if (emptyEl) emptyEl.hidden = true;
    var frag = document.createDocumentFragment();
    for (var i = 0; i < list.length; i += 1) {
      frag.appendChild(buildCard(list[i]));
    }
    gridEl.appendChild(frag);
  }

  async function toggleAvailability(menuId, targetSoldOut, menuName) {
    if (!global.RestoApi || menuId <= 0 || state.inFlightIds.has(menuId)) return;

    state.inFlightIds.add(menuId);
    render();

    try {
      var res = await global.RestoApi.post('/api/staff/menus/' + menuId + '/availability', {
        is_sold_out: targetSoldOut ? 1 : 0,
      });

      if (!res.ok) {
        handleApiError(res, 'Gagal memperbarui status ketersediaan menu.');
        return;
      }

      var payload = res.data || {};
      var updatedMenu = payload.menu || null;
      var confirmedSoldOut = updatedMenu
        ? Boolean(updatedMenu.is_sold_out)
        : Boolean(payload.new_is_sold_out);
      var confirmedLog = payload.last_availability_change || (updatedMenu ? updatedMenu.last_availability_change : null);

      // Perbarui state UI HANYA setelah server mengonfirmasi sukses.
      for (var i = 0; i < state.menus.length; i += 1) {
        if (Number(state.menus[i].id) === menuId) {
          state.menus[i] = Object.assign({}, state.menus[i], {
            is_sold_out: confirmedSoldOut,
            last_availability_change: confirmedLog !== undefined ? confirmedLog : state.menus[i].last_availability_change,
          });
          break;
        }
      }

      notify(
        'success',
        'Menu "' + menuName + '" sekarang ' + (confirmedSoldOut ? 'Habis.' : 'Tersedia.')
      );
    } catch (_err) {
      notify('error', 'Gangguan jaringan saat memperbarui status ketersediaan menu.');
    } finally {
      state.inFlightIds.delete(menuId);
      render();
    }
  }

  async function load(silent) {
    if (!global.RestoApi || !panelEl) return;
    if (state.loading) return;

    state.loading = true;
    if (!silent && !state.hasLoaded) {
      render();
    }

    try {
      var res = await global.RestoApi.get('/api/staff/menus');
      if (!res.ok) {
        if (!silent || res.status === 401) {
          handleApiError(res, 'Gagal memuat daftar stok menu.');
        }
        return;
      }

      var data = res.data || {};
      state.menus = Array.isArray(data.menus) ? data.menus : [];
      state.hasLoaded = true;
    } catch (_err) {
      if (!silent) {
        notify('error', 'Gangguan jaringan saat memuat daftar stok menu.');
      }
    } finally {
      state.loading = false;
      render();
    }
  }

  function init(options) {
    var opts = options || {};
    if (opts.onAuthError) state.onAuthError = opts.onAuthError;

    panelEl = document.getElementById('panel-stock');
    if (!panelEl) return;
    if (state.initialized) return;

    gridEl = document.getElementById('stock-grid');
    loadingEl = document.getElementById('stock-loading');
    emptyEl = document.getElementById('stock-empty');
    emptyTitleEl = document.getElementById('stock-empty-title');
    emptyDescEl = document.getElementById('stock-empty-desc');
    searchEl = document.getElementById('stock-search');
    filterBtns = Array.prototype.slice.call(panelEl.querySelectorAll('[data-stock-filter]'));
    statTotalEl = document.getElementById('stock-stat-total');
    statAvailableEl = document.getElementById('stock-stat-available');
    statSoldOutEl = document.getElementById('stock-stat-soldout');

    if (searchEl) {
      searchEl.addEventListener('input', function () {
        state.search = searchEl.value || '';
        render();
      });
    }

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var next = btn.getAttribute('data-stock-filter') || 'all';
        state.filter = next;
        filterBtns.forEach(function (b) {
          var active = b.getAttribute('data-stock-filter') === next;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        render();
      });
    });

    state.initialized = true;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  global.MenuStockPanel = {
    init: init,
    load: function (silent) {
      if (!state.initialized) init();
      return load(Boolean(silent));
    },
    refresh: function () {
      if (!state.initialized) init();
      return load(true);
    },
  };
})(window);
