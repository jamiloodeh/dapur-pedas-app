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
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= $safeCsrf ?>">
  <title>Masuk Staf — <?= $safeTitle ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
  <link rel="stylesheet" href="/assets/css/login.css">
</head>
<body class="auth-page">
  <header class="topbar">
    <div class="topbar-inner">
      <a href="/login" class="brand-link" aria-label="Halaman masuk staf <?= $safeTitle ?>">
        <span class="brand-mark" aria-hidden="true">
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path>
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-name"><?= $safeTitle ?></span>
          <span class="brand-sub">Panel Operasional Staf</span>
        </span>
      </a>
      <span class="topbar-tag">
        <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
        Akses Staf
      </span>
    </div>
  </header>

  <main class="auth-main">
    <section class="auth-card" aria-labelledby="login-heading">
      <div class="card-header">
        <p class="eyebrow">
          <span class="eyebrow-dot" aria-hidden="true"></span>
          Autentikasi Staf
        </p>
        <h1 id="login-heading" class="card-title">Masuk ke ruang kerja</h1>
        <p class="card-subtitle">
          Gunakan akun staf (Admin, Dapur, atau Kasir) untuk mengakses sistem operasional restoran.
        </p>
      </div>

      <div id="login-alert" class="alert alert-error" role="alert" aria-live="polite" hidden>
        <svg class="icon alert-icon" aria-hidden="true" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span id="login-alert-text"></span>
      </div>

      <form id="login-form" class="auth-form" method="post" action="/api/auth/login" novalidate>
        <div class="field">
          <label for="username" class="field-label">Nama pengguna</label>
          <input
            type="text"
            id="username"
            name="username"
            class="input-control"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            maxlength="60"
            placeholder="Contoh: admin"
            required
            aria-required="true"
            aria-describedby="login-alert"
          >
        </div>

        <div class="field">
          <label for="password" class="field-label">Password</label>
          <div class="password-wrapper">
            <input
              type="password"
              id="password"
              name="password"
              class="input-control"
              autocomplete="current-password"
              placeholder="Masukkan password"
              required
              aria-required="true"
              aria-describedby="login-alert"
            >
            <button
              type="button"
              id="toggle-password"
              class="password-toggle"
              aria-label="Tampilkan password"
              aria-pressed="false"
              aria-controls="password"
            >
              <svg id="icon-eye-open" class="icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <svg id="icon-eye-closed" class="icon" aria-hidden="true" viewBox="0 0 24 24" hidden>
                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path>
                <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path>
                <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path>
                <path d="m2 2 20 20"></path>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" id="submit-btn" class="btn btn-primary">
          <span id="submit-spinner" class="spinner" aria-hidden="true" hidden></span>
          <span id="submit-label">Masuk</span>
        </button>
      </form>

      <div class="card-footer-note">
        <p>Mengalami kendala masuk atau lupa password? Hubungi Admin untuk mengatur ulang akun Anda.</p>
        <a href="/pelanggan" class="footer-link">Buka halaman pemesanan pelanggan</a>
      </div>
    </section>
  </main>

  <footer class="auth-footer">
    &copy; <?= date('Y') ?> <?= $safeTitle ?>
  </footer>

  <script src="/assets/js/api-client.js" defer></script>
  <script src="/assets/js/login.js" defer></script>
</body>
</html>
