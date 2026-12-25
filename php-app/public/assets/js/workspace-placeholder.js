(function () {
  'use strict';

  var logoutBtn = document.getElementById('logout-btn');
  var logoutLabel = document.getElementById('logout-label');
  var alertBox = document.getElementById('logout-alert');
  var alertText = document.getElementById('logout-alert-text');

  if (!logoutBtn) {
    return;
  }

  var isProcessing = false;

  function showError(message) {
    if (!alertBox || !alertText) return;
    alertText.textContent = String(message || 'Gagal keluar dari sistem. Silakan coba lagi.');
    alertBox.hidden = false;
  }

  function clearError() {
    if (!alertBox || !alertText) return;
    alertBox.hidden = true;
    alertText.textContent = '';
  }

  logoutBtn.addEventListener('click', async function () {
    if (isProcessing) {
      return;
    }

    clearError();

    if (!window.RestoApi || typeof window.RestoApi.post !== 'function') {
      showError('Komponen komunikasi server gagal dimuat. Muat ulang halaman.');
      return;
    }

    isProcessing = true;
    logoutBtn.disabled = true;
    if (logoutLabel) {
      logoutLabel.textContent = 'Memproses...';
    }

    try {
      var res = await window.RestoApi.post('/api/auth/logout', {});
      if (!res.ok) {
        showError(res.error || 'Gagal keluar dari sistem. Silakan coba lagi.');
        isProcessing = false;
        logoutBtn.disabled = false;
        if (logoutLabel) {
          logoutLabel.textContent = 'Keluar';
        }
        return;
      }

      window.location.replace('/login');
    } catch (_err) {
      showError('Tidak dapat terhubung ke server. Periksa koneksi jaringan Anda lalu coba lagi.');
      isProcessing = false;
      logoutBtn.disabled = false;
      if (logoutLabel) {
        logoutLabel.textContent = 'Keluar';
      }
    }
  });
})();
