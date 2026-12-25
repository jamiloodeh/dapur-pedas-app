<?php

declare(strict_types=1);

use App\Helpers\Security;

/**
 * Halaman placeholder bersama untuk ruang kerja staf (/admin, /dapur, /kasir)
 * serta tampilan penolakan akses HTTP 403 jika peran tidak sesuai.
 *
 * @var string $csrfToken
 * @var string $restaurantName
 * @var array<string, mixed> $currentUser
 * @var string $workspaceTitle
 * @var string $workspaceDescription
 * @var string $ownWorkspaceUrl
 * @var bool $isForbidden
 */
$safeRestaurant = Security::e($restaurantName ?? 'Dapur Pedas');
$safeCsrf = Security::e($csrfToken ?? '');
$safeName = Security::e((string) ($currentUser['name'] ?? 'Staf'));
$safeUsername = Security::e((string) ($currentUser['username'] ?? ''));
$safeRole = Security::e((string) ($currentUser['role'] ?? ''));
$safeWorkspaceTitle = Security::e($workspaceTitle ?? 'Ruang Kerja Staf');
$safeWorkspaceDesc = Security::e($workspaceDescription ?? 'Modul ini sedang disiapkan dan akan tersedia pada tahap berikutnya.');
$rawOwnUrl = (string) ($ownWorkspaceUrl ?? '/login');
$safeOwnUrl = Security::isSafeUrl($rawOwnUrl) ? Security::e($rawOwnUrl) : '/login';
$forbidden = (bool) ($isForbidden ?? false);
$pageTitle = $forbidden ? 'Akses Ditolak (403)' : $safeWorkspaceTitle;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= $safeCsrf ?>">
  <title><?= $pageTitle ?> — <?= $safeRestaurant ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
  <link rel="stylesheet" href="/assets/css/login.css">
</head>
<body class="auth-page">
  <header class="topbar">
    <div class="topbar-inner">
      <a href="<?= $safeOwnUrl ?>" class="brand-link" aria-label="Ruang kerja <?= $safeRestaurant ?>">
        <span class="brand-mark" aria-hidden="true">
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path>
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-name"><?= $safeRestaurant ?></span>
          <span class="brand-sub">Panel Operasional Staf</span>
        </span>
      </a>
      <span class="topbar-tag">
        <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <?= $safeRole ?>
      </span>
    </div>
  </header>

  <main class="auth-main">
    <section class="auth-card workspace-card" aria-labelledby="workspace-heading">
      <?php if ($forbidden): ?>
        <span class="status-badge status-badge-error">
          <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="15" y1="9" x2="9" y2="15"></line>
            <line x1="9" y1="9" x2="15" y2="15"></line>
          </svg>
          HTTP 403 · Akses Ditolak
        </span>
        <div class="card-header">
          <h1 id="workspace-heading" class="card-title">Halaman tidak sesuai peran</h1>
          <p class="card-subtitle">
            Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke ruang kerja sesuai peran Anda atau keluar untuk masuk dengan akun lain.
          </p>
        </div>
      <?php else: ?>
        <span class="status-badge status-badge-success">
          <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          Berhasil Masuk
        </span>
        <div class="card-header">
          <p class="eyebrow">
            <span class="eyebrow-dot" aria-hidden="true"></span>
            Halaman Sementara
          </p>
          <h1 id="workspace-heading" class="card-title"><?= $safeWorkspaceTitle ?></h1>
          <p class="card-subtitle"><?= $safeWorkspaceDesc ?></p>
        </div>
      <?php endif; ?>

      <div id="logout-alert" class="alert alert-error" role="alert" aria-live="polite" hidden>
        <svg class="icon alert-icon" aria-hidden="true" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span id="logout-alert-text"></span>
      </div>

      <dl class="info-panel">
        <div class="info-row">
          <dt class="info-label">Nama</dt>
          <dd class="info-value"><?= $safeName ?></dd>
        </div>
        <?php if ($safeUsername !== ''): ?>
          <div class="info-row">
            <dt class="info-label">Nama pengguna</dt>
            <dd class="info-value"><?= $safeUsername ?></dd>
          </div>
        <?php endif; ?>
        <div class="info-row">
          <dt class="info-label">Peran</dt>
          <dd class="info-value"><span class="role-chip"><?= $safeRole ?></span></dd>
        </div>
      </dl>

      <div class="actions-stack <?= $forbidden ? 'actions-stack-row' : '' ?>">
        <?php if ($forbidden): ?>
          <a href="<?= $safeOwnUrl ?>" class="btn btn-primary">Kembali ke Ruang Kerja</a>
        <?php endif; ?>
        <button type="button" id="logout-btn" class="btn <?= $forbidden ? 'btn-secondary' : 'btn-danger' ?>">
          <svg class="icon icon-sm" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span id="logout-label">Keluar</span>
        </button>
      </div>
    </section>
  </main>

  <footer class="auth-footer">
    &copy; <?= date('Y') ?> <?= $safeRestaurant ?>
  </footer>

  <script src="/assets/js/api-client.js" defer></script>
  <script src="/assets/js/workspace-placeholder.js" defer></script>
</body>
</html>
