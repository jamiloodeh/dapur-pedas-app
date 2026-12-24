# MASTER INSTRUCTIONS --- Pengembangan Prototype Pemesanan Menu Restoran via QR Code

Dokumen ini adalah aturan kerja utama untuk Google AI Studio. Gunakan
dokumen ini bersama seluruh file prototype yang diberikan dalam ZIP.

## 1. Tujuan proyek

Kembangkan prototype pemesanan menu restoran melalui QR Code yang sudah
tersedia menjadi aplikasi web yang berfungsi.

**Ini bukan permintaan untuk membuat desain atau aplikasi baru dari
nol.** Prototype di dalam ZIP adalah sumber utama untuk desain, halaman,
komponen, alur pengguna, dan fitur yang harus dipertahankan.

Tugas utama: - memahami dan mengaudit seluruh isi proyek terlebih
dahulu; - mempertahankan desain dan pengalaman pengguna yang sudah
ada; - memperbaiki serta melengkapi implementasi teknis; - menghubungkan
halaman dengan backend dan database secara bertahap; - menguji setiap
modul sebelum melanjutkan.

## 2. Teknologi dan target implementasi

  Bagian               Ketentuan
  -------------------- --------------------------------------------
  Frontend             HTML, CSS, JavaScript, Bootstrap 5
  Backend akhir        PHP Native
  Database sementara   Supabase PostgreSQL
  Akses Supabase       Melalui REST API dari backend PHP
  Database tujuan      MySQL
  Pola akses data      Repository Pattern
  Framework backend    Tidak menggunakan Laravel atau CodeIgniter

### Ketentuan lingkungan Google AI Studio

Jika lingkungan preview Google AI Studio tidak dapat menjalankan PHP: -
gunakan simulasi sementara hanya untuk keperluan preview dan
pengembangan tampilan/alur; - tandai dengan jelas bagian yang masih
berupa simulasi; - jangan menyatakan fitur simulasi sebagai backend atau
integrasi database yang sudah selesai; - jangan membuat frontend
bergantung secara permanen pada simulasi; - siapkan implementasi akhir
menggunakan PHP Native dan Supabase; - jelaskan cara menjalankan dan
menguji versi PHP melalui lingkungan PHP lokal ketika diperlukan.

Jangan mengganti target akhir menjadi Node.js, Firebase, atau backend
lain tanpa persetujuan pengguna.

## 3. Aturan mutlak untuk desain dan prototype

**Desain yang ada di ZIP wajib dipertahankan 100%.**

Dilarang: - membuat ulang desain dari awal; - mengganti layout, susunan
elemen, warna, tipografi, ukuran, jarak, atau proporsi; - mengganti
ikon, ilustrasi, gambar, komponen, navigasi, sidebar, header, atau pola
interaksi; - menghapus halaman, komponen, animasi, atau interaksi yang
sudah tersedia; - mengubah perilaku responsif yang sudah dirancang; -
mengganti desain dengan template Bootstrap generik.

Bootstrap 5 hanya boleh digunakan sebagai teknologi pendukung
implementasi. Jangan biarkan penggunaan Bootstrap mengubah tampilan
prototype.

Jika ditemukan bug visual atau desain yang tampak tidak konsisten,
jangan memperbaikinya dengan mengubah desain secara sepihak. Laporkan
terlebih dahulu dan minta persetujuan.

## 4. Audit wajib sebelum melakukan perubahan

Pada tahap pertama, **jangan langsung mengedit kode**.

Baca dan periksa semua file dalam ZIP, termasuk: - `Main.dc.html` -
`Admin.dc.html` - `Kasir.dc.html` - `Dapur.dc.html` -
`DesignSystem.dc.html` - `README.md` - file pendukung lain yang
tersedia.

Buat laporan audit yang menjelaskan: 1. daftar file dan fungsi
masing-masing; 2. halaman, komponen, dan fitur yang ditemukan; 3. alur
penggunaan setiap bagian aplikasi; 4. interaksi yang sudah berfungsi; 5.
interaksi yang masih berupa simulasi; 6. data yang masih statis atau
belum tersimpan; 7. bagian yang belum selesai atau bermasalah; 8.
kebutuhan backend dan database; 9. risiko perubahan atau ketergantungan
antarfile.

Jangan mengarang fitur atau alur yang tidak ditemukan dalam prototype.
Jika ada hal yang belum jelas, tandai sebagai pertanyaan untuk pengguna.

## 5. Sistem persetujuan dan kontrol perubahan

Gunakan alur **audit → rencana → persetujuan → implementasi → pengujian
→ persetujuan berikutnya**.

Setelah audit, berikan rencana implementasi untuk satu modul yang akan
dikerjakan. Sebelum mengubah file, wajib jelaskan:

-   tujuan perubahan;
-   nama file yang akan dibuat;
-   nama file yang akan diubah;
-   alasan perubahan setiap file;
-   gambaran perubahan yang akan dilakukan;
-   dampak terhadap halaman atau modul lain;
-   cara pengujian.

Kemudian berhenti dan tunggu persetujuan pengguna.

Ketentuan: - jangan mulai implementasi sebelum rencana disetujui; -
jangan mengerjakan modul berikutnya tanpa persetujuan; - jangan
menghapus file tanpa persetujuan khusus; - jangan mengganti atau menimpa
file penting tanpa persetujuan; - jangan mengubah file yang tidak
berkaitan dengan modul aktif; - jangan melakukan perubahan besar
tersembunyi; - jika saat pengerjaan ditemukan kebutuhan perubahan di
luar rencana, berhenti dan minta persetujuan.

Persetujuan untuk satu modul tidak otomatis menjadi persetujuan untuk
modul lain.

## 6. Arsitektur PHP Native

Gunakan struktur PHP Native yang terorganisasi dan mudah dipelihara.
Struktur final dapat disesuaikan setelah audit, tetapi pisahkan tanggung
jawab minimal seperti berikut:

``` text
project/
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Repositories/
│   │   ├── Contracts/
│   │   └── Supabase/
│   ├── Services/
│   ├── Middleware/
│   └── Helpers/
├── config/
├── routes/
├── database/
│   ├── schema/
│   └── migrations/
├── resources/
│   └── views/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── icons/
│   └── index.php
├── storage/
│   └── logs/
├── .env.example
└── README.md
```

Aturan arsitektur: - gunakan PHP Native tanpa framework backend; -
pisahkan controller, service, repository, model, view, konfigurasi, dan
route; - hindari file PHP yang berisi seluruh logika aplikasi
sekaligus; - gunakan penamaan file, class, method, dan variabel secara
konsisten; - hindari duplikasi fungsi dan kode; - jangan menaruh
kredensial atau rahasia di file publik; - jangan menaruh logika bisnis
penting hanya di JavaScript.

Struktur akhir harus mengikuti hasil audit dan rencana yang disetujui,
bukan memindahkan file secara membabi buta.

## 7. Aturan database dan Repository Pattern

Supabase PostgreSQL digunakan sebagai database sementara. Database
tujuan akhir adalah MySQL.

Semua akses data harus melalui Repository Pattern: - Controller tidak
boleh memanggil Supabase secara langsung. - Service menjalankan aturan
dan proses bisnis. - Repository menangani operasi baca/tulis data. -
Kontrak/interface repository memisahkan logika aplikasi dari penyedia
database. - Implementasi Supabase ditempatkan terpisah. - Format data
yang digunakan aplikasi harus konsisten dan tidak bergantung pada
respons mentah Supabase.

Rancang skema tabel dengan tipe data, primary key, foreign key, relasi,
indeks, dan aturan integritas yang jelas.

Agar migrasi ke MySQL lebih mudah: - utamakan tipe data dan relasi yang
umum; - hindari ketergantungan yang tidak perlu pada fitur khusus
PostgreSQL; - dokumentasikan asumsi skema di dalam kode atau catatan
teknis seperlunya; - jangan menaruh query atau pemanggilan API Supabase
tersebar di controller dan view; - jangan menganggap migrasi otomatis
sudah tersedia.

Jika ada perbedaan perilaku PostgreSQL dan MySQL, jelaskan sebelum
menerapkan solusi yang memengaruhi struktur data.

## 8. Keamanan wajib

Terapkan keamanan di sisi server, bukan hanya di tampilan frontend.

Minimal: - simpan password menggunakan `password_hash()` dan verifikasi
dengan `password_verify()`; - validasi dan sanitasi input di backend; -
gunakan prepared statements jika ada koneksi SQL langsung; - lakukan
escaping output untuk mencegah XSS; - lindungi proses yang mengubah data
dari CSRF; - kelola session dengan aman dan regenerasi session ID
setelah login; - periksa autentikasi dan otorisasi di backend pada
setiap endpoint terlindungi; - terapkan pembatasan akses berdasarkan
peran; - simpan secret dan API key di environment variables; - jangan
pernah menaruh service-role key atau secret Supabase di frontend; -
validasi harga, total, status pesanan, dan pembayaran di server; -
jangan mempercayai nilai total atau status transaksi yang dikirim
browser; - catat kesalahan tanpa membocorkan password, token, atau
kredensial.

Jangan menonaktifkan pemeriksaan keamanan hanya agar fitur terlihat
berjalan.

## 9. Aturan alur pesanan dan pembayaran

Ikuti alur dan perilaku yang benar-benar tersedia dalam prototype.
Jangan menambahkan alur baru tanpa persetujuan.

Ketentuan pembayaran yang sudah dipilih: - pembayaran dilakukan secara
manual melalui kasir; - tidak perlu integrasi payment gateway; - jangan
membuat pembayaran otomatis atau QRIS seolah-olah sudah terintegrasi; -
status pembayaran hanya berubah setelah dikonfirmasi melalui proses
kasir yang sah; - simpan catatan transaksi dan status pembayaran secara
konsisten; - validasi total transaksi di backend.

Pastikan perubahan status pesanan dan pembayaran mengikuti alur yang ada
di prototype dan dapat dilacak.

## 10. Pengembangan full-stack per modul

Kerjakan satu modul secara menyeluruh sebelum pindah ke modul
berikutnya.

Untuk setiap modul: 1. pelajari halaman dan alur prototype terkait; 2.
jelaskan kebutuhan data dan relasinya; 3. ajukan rencana file yang akan
dibuat/diubah; 4. tunggu persetujuan; 5. implementasikan backend PHP; 6.
implementasikan repository dan akses Supabase; 7. hubungkan frontend
yang sudah ada tanpa mengubah desain; 8. validasi autentikasi dan hak
akses; 9. uji alur normal dan kondisi gagal; 10. laporkan hasil dan
masalah yang ditemukan; 11. tunggu persetujuan sebelum modul berikutnya.

Jangan meninggalkan fungsi yang seharusnya sudah terhubung ke backend
dalam keadaan menggunakan data dummy tanpa penjelasan.

## 11. Pengujian wajib

### Pengujian setiap modul

Uji setidaknya: - halaman dapat dibuka; - navigasi dan tombol bekerja; -
formulir memiliki validasi; - data berhasil dibaca dan disimpan; -
perubahan data tampil konsisten; - kondisi kosong dan kesalahan
ditangani; - akses tanpa izin ditolak; - tampilan tetap sesuai prototype
pada desktop, tablet, dan mobile.

### Pengujian integrasi akhir

Setelah seluruh modul disetujui dan selesai, uji hubungan antarmodul dan
alur aplikasi secara menyeluruh, termasuk alur pemesanan QR Code hingga
pembayaran manual di kasir serta pembaruan status yang terkait.

Jangan menyatakan pengujian berhasil jika belum benar-benar dijalankan.
Bedakan dengan jelas: - berhasil diuji; - belum diuji; - terhambat oleh
lingkungan; - masih menggunakan simulasi.

## 12. Format laporan setiap tahap

Gunakan format laporan ringkas berikut:

``` text
MODUL:
STATUS: Audit / Menunggu Persetujuan / Dikerjakan / Pengujian / Selesai

TEMUAN:
- ...

RENCANA PERUBAHAN:
- File dibuat:
- File diubah:
- File dihapus: Tidak ada, kecuali disetujui khusus.
- Alasan:

PENGUJIAN:
- Berhasil:
- Gagal:
- Belum diuji:

KETERBATASAN:
- ...

MENUNGGU PERSETUJUAN:
- Ya / Tidak
```

## 13. Larangan utama

Jangan: - membuat ulang proyek dari nol; - mengubah desain prototype; -
menghapus halaman atau fitur; - mengganti teknologi target; - mengubah
file tanpa rencana dan persetujuan; - mengerjakan beberapa modul besar
sekaligus; - mengarang data atau hasil pengujian; - mengklaim simulasi
sebagai integrasi nyata; - menaruh secret di frontend; - melewati
validasi atau hak akses; - melanjutkan ke tahap berikutnya tanpa
persetujuan pengguna.

## 14. Instruksi awal yang harus dilakukan sekarang

Mulai dengan **AUDIT SAJA**.

1.  Baca semua file prototype yang diberikan.
2.  Pahami desain system, halaman, komponen, fitur, dan alur yang
    tersedia.
3.  Jangan mengedit, menghapus, memindahkan, atau membuat ulang file
    proyek.
4.  Sajikan laporan audit dan daftar kekurangan/pekerjaan yang
    diperlukan.
5.  Usulkan urutan implementasi modul berdasarkan ketergantungan nyata
    dalam proyek.
6.  Jelaskan file yang kemungkinan perlu dibuat atau diubah pada tahap
    pertama.
7.  Berhenti dan tunggu persetujuan pengguna.

**Jangan mulai menulis atau mengubah kode sebelum pengguna menyetujui
rencana tahap pertama.**
