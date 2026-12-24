# Aplikasi PHP Native — Pemesanan Menu Restoran via QR Code

Folder ini berisi implementasi **PHP Native** terpisah dari file prototype asli (`../Prototype pemesanan menu resto via QR Code-project (3)/`) agar desain dan preview awal tetap utuh 100%.

> **Status saat ini**: **Tahap 1 selesai (Fondasi Arsitektur & Skema Database)**.
> Modul Autentikasi, Admin, Pelanggan, Dapur, Kasir, dan Laporan akan dikerjakan bertahap setelah persetujuan masing-masing modul.
> Lingkungan preview Google AI Studio tidak memasang PHP dan belum terhubung ke Supabase, sehingga eksekusi PHP dan koneksi database **belum diuji di lingkungan ini**.

## Struktur Folder
- `app/Helpers/` — `Env`, `Logger` (menyensor secret/password), `Security` (escape XSS, CSRF, session aman, `password_hash`/`password_verify`), `Response`.
- `app/Repositories/Supabase/` — `SupabaseClient` (akses REST API sisi server; key tidak pernah dikirim ke browser).
- `config/` — `app.php`, `supabase.php`.
- `database/schema/` — skema PostgreSQL Supabase, seed awal (6 menu sesuai `Main.dc.html`), dan panduan migrasi MySQL.
- `routes/web.php` — kerangka routing awal.
- `public/index.php` — entry point aplikasi.
- `storage/logs/` — lokasi log aplikasi (`app.log`).

## Persiapan Menjalankan Secara Lokal (PHP 8.1+)
1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. Isi `SUPABASE_URL` dan `SUPABASE_SERVICE_ROLE_KEY` di `.env` (khusus server lokal, **jangan commit** file `.env` dan jangan kirim key lewat chat).
3. Jalankan SQL berikut di **Supabase SQL Editor**:
   - `database/schema/001_schema_postgresql.sql`
   - `database/schema/002_seed_postgresql.sql`
4. Buat hash password akun Admin awal (minimal 8 karakter) menggunakan PHP CLI:
   ```bash
   php -r "echo password_hash('GantiPasswordKuat123', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
   Masukkan hasil hash ke tabel `users` (jangan pernah simpan password plaintext).
5. Jalankan server lokal PHP:
   ```bash
   php -S localhost:8000 -t public
   ```
6. Buka `http://localhost:8000/health` untuk memeriksa status fondasi aplikasi (tanpa menampilkan kredensial).

## Catatan Keamanan
- Pastikan `APP_DEBUG=false` di produksi.
- Gunakan `SESSION_SECURE=true` saat berjalan di HTTPS.
- `SUPABASE_SERVICE_ROLE_KEY` hanya boleh dibaca oleh backend PHP, tidak pernah dikirim ke JavaScript/HTML.
- Migrasi target akhir ke **MySQL** dijelaskan pada `database/schema/README_mysql_migration.md`.
