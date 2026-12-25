# Aplikasi PHP Native — Pemesanan Menu Restoran via QR Code

Implementasi **PHP Native 8.1+ (tanpa framework, tanpa Composer)** dengan database utama **MySQL 8.0+ (PDO / InnoDB / utf8mb4)**, dirancang untuk dijalankan di **Laragon + VS Code**.

Folder `php-app/` terpisah dari prototype desain asli (`../Prototype pemesanan menu resto via QR Code-project (3)/`) agar desain referensi tetap utuh.

## Fitur Utama
- **Pelanggan (`/pelanggan?qr=TOKEN`)** — Scan QR meja, pilih menu/level pedas/add-on/catatan, keranjang, kirim pesanan (harga dihitung ulang di server dalam satu transaksi database), pantau status & notifikasi meja.
- **Login Staf (`/login`)** — Autentikasi session aman, proteksi CSRF, pembatasan percobaan gagal, dan redirect otomatis sesuai peran (`Admin`, `Dapur`, `Kasir`).
- **Dapur (`/dapur`)** — Antrean real-time (auto-refresh 10 detik), transisi status berurutan (`Menunggu → Diterima → Diproses → Siap → Selesai`), pembatalan pesanan saat masih `Menunggu` dengan alasan wajib (tidak masuk tagihan), tab riwayat, dan notifikasi.
- **Kasir (`/kasir`)** — Daftar tagihan belum lunas (mengecualikan pesanan dibatalkan), pembayaran manual Tunai (hitung kembalian)/QRIS/EDC (verifikasi manual), struk cetak, riwayat transaksi, notifikasi, dan penutupan sesi meja otomatis saat seluruh pesanan sesi selesai & lunas.
- **Admin (`/admin`)** — Dashboard KPI, laporan penjualan harian/mingguan/bulanan, CRUD kategori/menu (termasuk upload foto JPG/PNG/WebP maks. 2 MB)/level pedas/add-on, manajemen meja & cetak QR satuan/massal (library QR lokal MIT), buat ulang token QR, kelola akun staf & reset password, pengaturan restoran, profil, dan notifikasi.

## Struktur Folder
- `app/Controllers/` — Handler HTTP (`AdminController`, `AuthController`, `CashierController`, `CustomerController`, `KitchenController`, `ReportController`).
- `app/Services/` — Logika bisnis (`AdminService`, `AuthService`, `CashierService`, `KitchenService`, `OrderService`, `ReportService`).
- `app/Repositories/Contracts/` — Interface repository agar lapisan bisnis independen dari engine DB.
- `app/Repositories/MySQL/` — Koneksi `Database` (PDO InnoDB, UTC, prepared statements asli) dan 8 repository MySQL aktif.
- `app/Repositories/Supabase/` — Cadangan repository Supabase/PostgreSQL lama (tidak aktif di routing utama).
- `app/Middleware/` — `AuthMiddleware` (session, RBAC peran, CSRF).
- `app/Helpers/` — `Env`, `Logger`, `Security`, `Response`, `Upload`, `LoginRateLimiter`, `OrderRateLimiter`.
- `app/Views/` — Template PHP (`pelanggan.php`, `login.php`, `dapur.php`, `kasir.php`, `admin.php`).
- `public/` — Document root (`index.php`, `.htaccess`, `assets/css/`, `assets/js/`).
- `database/` — Skema MySQL (`001_schema_mysql.sql`, `002_seed_mysql.sql`, `004_orders_cancel_mysql.sql`), cadangan skema PostgreSQL lama, dan `seed_admin.php`.
- `config/` — `app.php`, `database.php` (serta cadangan `supabase.php`).
- `routes/web.php` — Routing frontend & REST API + dependency wiring MySQL PDO.
- `storage/` — Log aplikasi (`logs/`) dan file rate limit (`rate_limits/`, dilindungi `.htaccess`).
- `tests/` — Pengujian unit/logika in-memory (`flow_unit_test.php`, `cashier_smoke_test.php`).

## Persyaratan Lokal (Laragon)
- **Laragon** (Windows) dengan **PHP 8.1+** (ekstensi aktif: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`).
- **MySQL 8.0.16+** (dibutuhkan untuk `CHECK` constraint dan `DEFAULT` expression pada kolom `TEXT`).
- **VS Code** (opsional, untuk mengedit kode dan menjalankan terminal).

## Panduan Menjalankan di Laragon + VS Code
1. **Nyalakan layanan Laragon**
   Buka Laragon lalu klik **Start All** agar Apache/MySQL berjalan. Pastikan versi MySQL ≥ 8.0.16.

2. **Salin dan isi konfigurasi `.env`**
   Di terminal VS Code (dari folder `php-app/`):
   ```bash
   copy .env.example .env
   ```
   *(Di Git Bash / macOS / Linux gunakan `cp .env.example .env`.)*

   Sesuaikan nilai MySQL di `.env` (jangan commit file `.env`):
   ```env
   APP_URL=http://localhost:8000
   APP_TIMEZONE=Asia/Jakarta
   SESSION_SECURE=false

   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=dapur_pedas
   DB_USER=root
   DB_PASS=
   DB_CHARSET=utf8mb4
   ```

3. **Buat database dan impor skema MySQL**
   Buka **HeidiSQL / phpMyAdmin** di Laragon atau MySQL CLI, lalu buat database:
   ```sql
   CREATE DATABASE IF NOT EXISTS dapur_pedas
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   USE dapur_pedas;
   ```
   - **Instalasi baru:** jalankan secara berurutan:
     1. `database/schema/001_schema_mysql.sql` (sudah mencakup kolom & status pembatalan pesanan)
     2. `database/schema/002_seed_mysql.sql` (data contoh awal: kategori, menu, level pedas, add-on, meja, pengaturan)
   - **Upgrade database lama** (yang sudah dibuat sebelum fitur pembatalan Dapur): jalankan **sekali saja**:
     - `database/schema/004_orders_cancel_mysql.sql`

4. **Buat akun staf (Admin, Dapur, Kasir)**
   Dari folder `php-app/`, jalankan script interaktif:
   ```bash
   php database/seed_admin.php
   ```
   Pilih peran (`Admin`, `Dapur`, `Kasir`) lalu isi nama, username, dan password (minimal 8 karakter). Ulangi untuk membuat ketiga akun staf.

5. **Jalankan aplikasi**
   - **Cara cepat (PHP built-in server):**
     ```bash
     php -S localhost:8000 -t public
     ```
     Lalu buka `http://localhost:8000/health` untuk memverifikasi `mysql_connected: true`.
   - **Cara Apache Laragon (opsional):**
     Arahkan *DocumentRoot* Virtual Host ke folder `php-app/public` (`public/.htaccess` sudah tersedia untuk rewrite route dan blokir akses sensitif), lalu sesuaikan `APP_URL` di `.env` agar URL QR meja cocok.

6. **URL Halaman Utama**
   - Cek koneksi: `http://localhost:8000/health`
   - Pelanggan (butuh token QR meja dari Admin): `http://localhost:8000/pelanggan?qr=TOKEN_MEJA`
   - Login Staf: `http://localhost:8000/login`
   - Workspace Dapur: `http://localhost:8000/dapur`
   - Workspace Kasir: `http://localhost:8000/kasir`
   - Workspace Admin: `http://localhost:8000/admin`

## Pengujian Lokal
Jalankan dari folder `php-app/`:
```bash
# Cek sintaks PHP
php -l public/index.php
php -l routes/web.php
php -l app/Helpers/OrderRateLimiter.php
php -l app/Services/OrderService.php
php -l app/Services/KitchenService.php
php -l app/Services/CashierService.php
php -l app/Services/ReportService.php

# Unit test alur pesanan, transaksi, rate limit, pembatalan, & laporan
php tests/flow_unit_test.php

# Smoke test modul kasir
php tests/cashier_smoke_test.php
```
*Catatan: `flow_unit_test.php` dan `cashier_smoke_test.php` menggunakan repository in-memory; pengujian transaksi, lock `FOR UPDATE`, `CHECK` constraint, serta pembatasan pesanan paralel tetap wajib diuji langsung terhadap MySQL 8.0+ di Laragon.*

## Catatan Keandalan & Keamanan
- **Transaksi pembuatan pesanan:** Penyimpanan sesi meja, pesanan, item, add-on, perubahan status meja, log status, dan notifikasi dijalankan dalam satu transaksi InnoDB (otomatis rollback jika salah satu gagal).
- **Rate limit pesanan per meja:** Dibatasi maksimal **5 pesanan per menit per meja** (`storage/rate_limits/orders/` dengan `flock(LOCK_EX)`); permintaan melebihi batas mendapat HTTP `429` beserta header `Retry-After`.
- **Pembatalan pesanan oleh Dapur:** Hanya diizinkan selama status `Menunggu` dan `payment_status = 'Belum'`, wajib menyertakan alasan (3–250 karakter). Pesanan berstatus `Dibatalkan` otomatis dikecualikan dari daftar tagihan, tidak bisa dibayar (`409`), tidak dihitung pada KPI belum lunas, dan tidak menghalangi penutupan sesi meja otomatis.
- **Keamanan web:** Prepared statements asli (`ATTR_EMULATE_PREPARES => false`), validasi harga di sisi server, token CSRF pada aksi tulis, pembatasan peran di backend, rendering data memakai `textContent`/escaping aman, serta library QR lokal berlisensi MIT (`public/assets/js/qrcode.js`) tanpa layanan QR online.
- **Produksi:** Set `APP_DEBUG=false` dan `SESSION_SECURE=true` saat berjalan di HTTPS. Jangan pernah meng-commit `.env`.
