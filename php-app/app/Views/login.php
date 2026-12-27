<?php

declare(strict_types=1);

use App\Helpers\Security;

/**
 * @var string $csrfToken
 * @var string $restaurantName
 */
$safeTitle = Security::e($restaurantName ?? 'Dapur Pedas');
$safeCsrf = Security::e($csrfToken ?? '');
?>
<!doctype html>
<html lang="id" class="login-root">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= $safeCsrf ?>">
  <title>Masuk Staf — <?= $safeTitle ?></title>
  <script>
    (function () {
      try {
        if (window.localStorage.getItem("login_theme") === "dark") {
          document.documentElement.classList.add("dark");
        }
      } catch (_e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
  <link rel="stylesheet" href="/assets/css/login.css?v=<?= is_file(__DIR__ . '/../../public/assets/css/login.css') ? (int) filemtime(__DIR__ . '/../../public/assets/css/login.css') : 1 ?>">
</head>
<body class="login-page">
  <main class="lg" aria-labelledby="login-heading">
    <button
      type="button"
      id="theme-toggle"
      class="lg-theme"
      aria-label="Aktifkan mode gelap"
      aria-pressed="false"
      data-tip="Mode gelap"
      title="Mode gelap"
    >
      <svg id="icon-theme-moon" class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
      </svg>
      <svg id="icon-theme-sun" class="lg-icon" aria-hidden="true" viewBox="0 0 24 24" hidden>
        <path d="M12 2v2M14.837 16.385a6 6 0 1 1-7.223-7.222c.624-.147.97.66.715 1.248a4 4 0 0 0 5.26 5.259c.589-.255 1.396.09 1.248.715M16 12a4 4 0 0 0-4-4M19 5l-1.256 1.256M20 12h2"></path>
      </svg>
    </button>

    <section class="lg-form">
      <div class="lg-box">
        <div class="lg-brand">
          <span class="lg-brand-mark" aria-hidden="true">
            <svg class="lg-icon" viewBox="0 0 24 24">
              <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path>
            </svg>
          </span>
          <span class="lg-brand-name"><?= $safeTitle ?></span>
        </div>

        <h1 id="login-heading" class="lg-title">Masuk Staf</h1>
        <p class="lg-subtitle">Silakan masuk untuk mengakses ruang kerja Anda.</p>

        <form id="login-form" class="lg-fields" method="post" action="/api/auth/login" novalidate>
          <div class="lg-group">
            <label for="username" class="lg-label">Nama pengguna</label>
            <div class="lg-field">
              <svg class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M8 7a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"></path>
              </svg>
              <input
                type="text"
                id="username"
                name="username"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                maxlength="60"
                placeholder="Nama pengguna"
                required
                aria-required="true"
                aria-describedby="login-alert"
              >
            </div>
          </div>

          <div class="lg-group">
            <label for="password" class="lg-label">Password</label>
            <div class="lg-field">
              <svg class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-7a2 2 0 0 1 2 -2zM7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                placeholder="Masukkan password"
                required
                aria-required="true"
                aria-describedby="login-alert"
              >
              <button
                type="button"
                id="toggle-password"
                class="lg-eye"
                aria-label="Tampilkan password"
                aria-pressed="false"
                aria-controls="password"
                title="Tampilkan password"
              >
                <svg id="icon-eye-open" class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
                  <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg id="icon-eye-closed" class="lg-icon" aria-hidden="true" viewBox="0 0 24 24" hidden>
                  <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path>
                  <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path>
                  <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path>
                  <path d="m2 2 20 20"></path>
                </svg>
              </button>
            </div>
          </div>

          <div id="login-alert" class="lg-err" role="alert" aria-live="polite" hidden>
            <svg class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
              <path d="M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0M12 8L12 12M12 16L12.01 16"></path>
            </svg>
            <span id="login-alert-text"></span>
          </div>

          <button type="submit" id="submit-btn" class="lg-go">
            <span id="submit-spinner" class="lg-spinner" aria-hidden="true" hidden></span>
            <svg id="submit-icon" class="lg-icon" aria-hidden="true" viewBox="0 0 24 24">
              <path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
            </svg>
            <span id="submit-label">Masuk</span>
          </button>
        </form>

        <small class="lg-hint">Gunakan akun staf yang terdaftar di sistem.</small>
      </div>
    </section>

    <div class="lg-art" aria-hidden="true">
      <svg class="lg-blob" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice">
        <path fill="#0E5663" d="M600 60C480 20 420 140 300 150S90 190 140 300S330 330 320 440S150 560 240 660S480 660 600 720Z"></path>
        <path fill="#08B0C7" d="M600 170C520 140 470 230 390 250S260 290 300 370S450 390 430 480S330 570 390 630S530 590 600 620Z"></path>
        <circle cx="470" cy="120" r="14" fill="#E6008D"></circle>
        <circle cx="180" cy="710" r="8" fill="#E6008D"></circle>
      </svg>

      <div class="lg-mark">
        <svg class="lg-mark-icon" aria-hidden="true" viewBox="0 0 24 24">
          <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1zM9 12l2 2 4-4"></path>
        </svg>
        <span>Workspace Staf</span>
      </div>

      <svg class="lg-wv" viewBox="0 0 200 800" preserveAspectRatio="none">
        <path class="lg-w3" d="M0 0H140C194 70 74 130 106 215C144 300 234 325 176 410C106 480 58 520 114 610C176 690 194 730 108 800H0Z"></path>
        <path class="lg-w2" d="M0 0H118C172 70 52 130 84 215C122 300 212 325 154 410C84 480 36 520 92 610C154 690 172 730 86 800H0Z"></path>
        <path class="lg-w1" d="M0 0H96C150 70 30 130 62 215C100 300 190 325 132 410C62 480 14 520 70 610C132 690 150 730 64 800H0Z"></path>
      </svg>

      <svg class="lg-wh" viewBox="0 0 400 120" preserveAspectRatio="none">
        <path class="lg-w3" d="M0 120V58C50 12 105 34 160 56S270 76 320 38S375 20 400 30V120Z"></path>
        <path class="lg-w2" d="M0 120V72C50 26 105 48 160 70S270 90 320 52S375 34 400 44V120Z"></path>
        <path class="lg-w1" d="M0 120V86C50 40 105 62 160 84S270 104 320 66S375 48 400 58V120Z"></path>
      </svg>
    </div>
  </main>

  <script src="/assets/js/api-client.js" defer></script>
  <script src="/assets/js/login.js?v=<?= is_file(__DIR__ . '/../../public/assets/js/login.js') ? (int) filemtime(__DIR__ . '/../../public/assets/js/login.js') : 1 ?>" defer></script>
</body>
</html>
