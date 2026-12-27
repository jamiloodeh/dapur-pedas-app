(function () {
  "use strict";

  var ROLE_ROUTES = {
    Admin: "/admin",
    Dapur: "/dapur",
    Kasir: "/kasir",
  };

  var STATUS_FALLBACK_MESSAGES = {
    401: "Nama pengguna atau password salah.",
    403: "Akun Anda tidak diizinkan masuk. Hubungi Admin.",
    419: "Token keamanan kedaluwarsa. Muat ulang halaman dan coba lagi.",
    422: "Periksa kembali nama pengguna dan password Anda.",
    429: "Terlalu banyak percobaan masuk yang gagal. Coba lagi nanti.",
    503: "Layanan autentikasi sedang tidak tersedia. Periksa koneksi database.",
  };

  var form = document.getElementById("login-form");
  var usernameInput = document.getElementById("username");
  var passwordInput = document.getElementById("password");
  var toggleBtn = document.getElementById("toggle-password");
  var iconEyeOpen = document.getElementById("icon-eye-open");
  var iconEyeClosed = document.getElementById("icon-eye-closed");
  var submitBtn = document.getElementById("submit-btn");
  var submitSpinner = document.getElementById("submit-spinner");
  var submitIcon = document.getElementById("submit-icon");
  var submitLabel = document.getElementById("submit-label");
  var alertBox = document.getElementById("login-alert");
  var alertText = document.getElementById("login-alert-text");
  var themeToggleBtn = document.getElementById("theme-toggle");
  var iconThemeMoon = document.getElementById("icon-theme-moon");
  var iconThemeSun = document.getElementById("icon-theme-sun");

  var THEME_STORAGE_KEY = "login_theme";

  function applyTheme(mode) {
    var isDark = mode === "dark";
    document.documentElement.classList.toggle("dark", isDark);
    if (iconThemeMoon && iconThemeSun) {
      iconThemeMoon.toggleAttribute("hidden", isDark);
      iconThemeSun.toggleAttribute("hidden", !isDark);
    }
    if (themeToggleBtn) {
      var label = isDark ? "Aktifkan mode terang" : "Aktifkan mode gelap";
      var tip = isDark ? "Mode terang" : "Mode gelap";
      themeToggleBtn.setAttribute("aria-pressed", isDark ? "true" : "false");
      themeToggleBtn.setAttribute("aria-label", label);
      themeToggleBtn.setAttribute("data-tip", tip);
      themeToggleBtn.setAttribute("title", tip);
    }
  }

  function initTheme() {
    var saved = "light";
    try {
      saved =
        window.localStorage.getItem(THEME_STORAGE_KEY) === "dark"
          ? "dark"
          : "light";
    } catch (_e) {
      saved = document.documentElement.classList.contains("dark")
        ? "dark"
        : "light";
    }
    applyTheme(saved);
    if (document.body) {
      window.requestAnimationFrame(function () {
        document.body.classList.add("theme-ready");
      });
    }
  }

  function toggleTheme() {
    var nextMode = document.documentElement.classList.contains("dark")
      ? "light"
      : "dark";
    applyTheme(nextMode);
    try {
      window.localStorage.setItem(THEME_STORAGE_KEY, nextMode);
    } catch (_e) {
      // Abaikan jika penyimpanan browser diblokir.
    }
  }

  initTheme();
  if (themeToggleBtn) {
    themeToggleBtn.addEventListener("click", toggleTheme);
  }

  if (!form || !usernameInput || !passwordInput || !submitBtn) {
    return;
  }

  var isSubmitting = false;

  function showError(message, variant) {
    if (!alertBox || !alertText) return;
    var isWarning = variant === "warning";
    alertBox.className = "lg-err" + (isWarning ? " is-warning" : "");
    alertText.textContent = String(
      message || "Gagal masuk. Silakan coba lagi.",
    );
    alertBox.hidden = false;
  }

  function clearError() {
    if (!alertBox || !alertText) return;
    alertBox.hidden = true;
    alertText.textContent = "";
  }

  function setLoading(loading) {
    isSubmitting = loading;
    submitBtn.disabled = loading;
    submitBtn.setAttribute("aria-busy", loading ? "true" : "false");
    usernameInput.disabled = loading;
    passwordInput.disabled = loading;
    if (toggleBtn) {
      toggleBtn.disabled = loading;
    }
    if (submitSpinner) {
      submitSpinner.hidden = !loading;
    }
    if (submitIcon) {
      submitIcon.toggleAttribute("hidden", loading);
    }
    if (submitLabel) {
      submitLabel.textContent = loading ? "Memproses..." : "Masuk";
    }
  }

  function togglePasswordVisibility() {
    if (!toggleBtn) return;
    var showing = passwordInput.type === "text";
    passwordInput.type = showing ? "password" : "text";
    toggleBtn.setAttribute("aria-pressed", showing ? "false" : "true");
    toggleBtn.setAttribute(
      "aria-label",
      showing ? "Tampilkan password" : "Sembunyikan password",
    );
    toggleBtn.setAttribute(
      "title",
      showing ? "Tampilkan password" : "Sembunyikan password",
    );
    if (iconEyeOpen && iconEyeClosed) {
      iconEyeOpen.toggleAttribute("hidden", !showing);
      iconEyeClosed.toggleAttribute("hidden", showing);
    }
    passwordInput.focus();
  }

  if (toggleBtn) {
    toggleBtn.addEventListener("click", togglePasswordVisibility);
  }

  usernameInput.addEventListener("input", clearError);
  passwordInput.addEventListener("input", clearError);

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    if (isSubmitting) {
      return;
    }

    clearError();

    var username = String(usernameInput.value || "").trim();
    var password = String(passwordInput.value || "");

    if (username === "" || password === "") {
      showError("Nama pengguna dan password wajib diisi.");
      if (username === "") {
        usernameInput.focus();
      } else {
        passwordInput.focus();
      }
      return;
    }

    if (!window.RestoApi || typeof window.RestoApi.post !== "function") {
      showError("Komponen komunikasi server gagal dimuat. Muat ulang halaman.");
      return;
    }

    setLoading(true);

    try {
      var res = await window.RestoApi.post("/api/auth/login", {
        username: username,
        password: password,
      });

      if (!res.ok) {
        var fallback =
          STATUS_FALLBACK_MESSAGES[res.status] ||
          "Gagal masuk. Silakan coba lagi.";
        var msg = res.error ? res.error : fallback;
        showError(msg, res.status === 429 ? "warning" : "error");
        setLoading(false);
        if (res.status === 401) {
          passwordInput.select();
          passwordInput.focus();
        }
        return;
      }

      var user =
        (res.raw && res.raw.user) || (res.data && res.data.user) || null;
      var role = user && typeof user.role === "string" ? user.role : "";
      var target = ROLE_ROUTES[role];

      if (!target) {
        showError("Peran akun tidak dikenali. Hubungi Admin.");
        setLoading(false);
        return;
      }

      window.location.replace(target);
    } catch (_err) {
      showError(
        "Tidak dapat terhubung ke server. Periksa koneksi jaringan Anda lalu coba lagi.",
      );
      setLoading(false);
    }
  });
})();
