(function (global) {
  'use strict';

  var cachedCsrf = null;

  function readMetaCsrf() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute('content') || '').trim() : '';
  }

  async function ensureCsrfToken(forceRefresh) {
    if (!forceRefresh) {
      if (cachedCsrf) return cachedCsrf;
      var fromMeta = readMetaCsrf();
      if (fromMeta) {
        cachedCsrf = fromMeta;
        return cachedCsrf;
      }
    }

    var res = await fetch('/api/auth/csrf', {
      method: 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });
    var body = await res.json().catch(function () { return {}; });
    if (res.ok && body && body.csrf_token) {
      cachedCsrf = String(body.csrf_token);
      return cachedCsrf;
    }
    throw new Error('Gagal memuat token keamanan. Muat ulang halaman.');
  }

  async function request(url, options) {
    var opts = options || {};
    var method = String(opts.method || 'GET').toUpperCase();
    var headers = Object.assign({ Accept: 'application/json' }, opts.headers || {});
    var fetchOpts = {
      method: method,
      credentials: 'same-origin',
      headers: headers,
    };

    if (method !== 'GET' && method !== 'HEAD') {
      var token = await ensureCsrfToken(false);
      headers['X-CSRF-Token'] = token;
      if (opts.body !== undefined) {
        headers['Content-Type'] = 'application/json';
        fetchOpts.body = JSON.stringify(opts.body);
      }
    }

    var res = await fetch(url, fetchOpts);
    var data = await res.json().catch(function () {
      return { ok: false, error: 'Respons server tidak dapat dibaca.' };
    });

    if (res.status === 419 && method !== 'GET' && !opts._retriedCsrf) {
      await ensureCsrfToken(true);
      return request(url, Object.assign({}, opts, { _retriedCsrf: true }));
    }

    return {
      ok: res.ok && data && data.ok !== false,
      status: res.status,
      data: data && data.data !== undefined ? data.data : data,
      error: data && data.error ? String(data.error) : '',
      raw: data,
    };
  }

  function formatRupiah(amount) {
    var num = Number(amount);
    if (!Number.isFinite(num)) num = 0;
    return 'Rp ' + Math.trunc(num).toLocaleString('id-ID');
  }

  function formatTime(isoString) {
    if (!isoString) return '';
    var d = new Date(isoString);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
  }

  function showBrandFallback(img) {
    if (!img) return;
    img.hidden = true;
    img.removeAttribute('src');
    var wrap = img.closest ? img.closest('.brand-mark, .cust-brand-mark') : img.parentElement;
    if (wrap) {
      wrap.classList.remove('has-logo');
      var fallback = wrap.querySelector('[data-brand-fallback]');
      if (fallback) fallback.hidden = false;
    }
  }

  function bindBrandLogoFallback() {
    var imgs = document.querySelectorAll('img[data-brand-logo]');
    Array.prototype.forEach.call(imgs, function (img) {
      if (img.dataset.logoFallbackBound === '1') return;
      img.dataset.logoFallbackBound = '1';
      img.addEventListener('error', function () {
        if (!img.hidden && img.getAttribute('src')) {
          showBrandFallback(img);
        }
      });
      if (!img.hidden && img.getAttribute('src') && img.complete && img.naturalWidth === 0) {
        showBrandFallback(img);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindBrandLogoFallback);
  } else {
    bindBrandLogoFallback();
  }

  global.RestoApi = {
    request: request,
    get: function (url) { return request(url, { method: 'GET' }); },
    post: function (url, body) { return request(url, { method: 'POST', body: body }); },
    formatRupiah: formatRupiah,
    formatTime: formatTime,
    showBrandFallback: showBrandFallback,
  };
})(window);
