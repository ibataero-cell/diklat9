# Diklat 9 PASSMEKSA

Aplikasi pemilihan Ketua & Wakil Diklat 9 PASSMEKSA. Dibangun dengan PHP prosedural dan MariaDB/MySQL, tanpa framework. Pemilih mendaftar, admin menyetujui pendaftaran dan mengirim token WhatsApp, lalu pemilih masuk dengan token untuk memberikan satu suara.

## Fitur

- Registrasi pemilih dengan validasi email dan nomor WhatsApp.
- Approval admin dan pengiriman token akses otomatis melalui WhatsApp (Fonnte).
- Login pemilih memakai token sekali pakai.
- Satu token hanya dapat menghasilkan satu suara, dijaga oleh transaksi database dan unique index.
- Dashboard admin: statistik suara, grafik per kandidat dan per generasi, log suara terbaru.
- CRUD kandidat dengan upload foto yang divalidasi; kandidat terkunci saat pemilihan dibuka.
- Siklus status pemilihan draft, dibuka, ditutup, dan final dengan jadwal buka/tutup otomatis di server: Draft ke Dibuka saat `opens_at` tiba (bila minimal satu kandidat), Dibuka ke Ditutup saat `closes_at` lewat, dan Draft langsung ke Ditutup bila kedua waktu sudah lewat.
- Hasil final dapat dibuka kembali ke status ditutup untuk koreksi, atau diganti dengan siklus baru.
- Reset data suara hanya saat draft, dengan arsip otomatis ke `votes_archive`; hapus pendaftar yang sudah memilih ditolak.
- Siklus baru mengarsipkan suara ke `votes_archive` dan data pemilih ke `pendaftar_archive`, lalu mengosongkan data aktif tanpa menghapus kandidat.
- Pendaftaran ulang dengan nomor dan email yang sama saat draft akan memperbarui data dan menonaktifkan token lama.
- Halaman laporan dengan filter generasi, kandidat, dan tanggal; grafik; daftar pemilih; ekspor CSV; serta cetak PDF.
- Rate limit login admin dan pemilih.
- CSRF protection pada seluruh form POST.
- Audit log admin untuk login, logout, CRUD kandidat, approval/hapus pendaftar, reset suara, buka kunci, dan siklus baru.
- Audit suara lengkap: identitas pemilih terhubung dengan pilihan suara dan waktu memilih.
- Tampilan terang premium navy, putih, dan emas yang responsif, dengan komponen bersama, font lokal, dan ikon SVG inline.

## Status Tampilan

Seluruh halaman publik (`index.php`, `daftar.php`, `akses_rahasia.php`, `vote.php`, `terimakasih.php`) dan halaman admin (`admin.php`, `admin_approval.php`, `admin_pemilihan.php`, `admin_laporan.php`, `admin_audit.php`) sudah memakai partial bersama di `includes/partials/` dan komponen di `assets/css/tailwind.input.css`. Tabel admin ditampilkan sebagai card pada layar kecil.

Statistik, grafik, log 5 suara terakhir, dan badge pending diperbarui otomatis lewat polling 4 detik ke `admin_stats.php`. Polling berhenti saat tab tidak aktif, memakai `AbortController`, backoff saat gagal, dan `chart.update('none')` agar animasi chart tidak mengganggu. Daftar approval tetap di-refresh manual supaya modal tidak terganggu. Polling juga tidak memperpanjang sesi admin, sehingga idle timeout tetap berlaku.

`index.php` menampilkan hitung mundur sampai bilik suara dibuka (saat status Draft dan `opens_at` dijadwalkan) atau batas akhir voting (saat status Dibuka dan `closes_at` dijadwalkan). Hitung mundur memakai patokan jam server yang ditanam di halaman, lalu halaman memuat ulang otomatis saat waktunya tiba. `admin_pemilihan.php` juga memuat ulang otomatis pada transisi jadwal berikutnya.

## Jadwal Pemilihan Otomatis

- Server mengevaluasi jadwal pada setiap request melalui `election_sync_schedule()` yang dipanggil dari `includes/init.php`.
- **Draft + `opens_at` tiba + minimal satu pasangan calon** menjadi **Dibuka**. Jika `closes_at` juga sudah lewat, status langsung menjadi **Ditutup**.
- **Dibuka + `closes_at` lewat** menjadi **Ditutup**. Perubahan ke **Final** tetap dilakukan manual oleh admin.
- Transisi otomatis mempertahankan `opens_at`/`closes_at` sesuai jadwal, mengisi `updated_by` dengan `system`, dan mencatat audit `election_auto_open` atau `election_auto_close`.
- Draft yang jadwal bukanya sudah lewat tetapi belum memiliki kandidat tetap Draft dan diberi peringatan di halaman admin.
- Validasi jadwal: `closes_at` harus setelah `opens_at`; saat Draft, `opens_at` harus di masa depan; saat Draft atau Dibuka, `closes_at` harus di masa depan.
- Tidak memerlukan cron: transisi diterapkan pada request pertama setelah waktunya tiba, dan halaman publik/admin terkait memuat ulang otomatis di waktu transisi.

## Teknologi

- PHP 8.0+ (diuji pada PHP 8.2 XAMPP)
- MariaDB / MySQL
- Tailwind CSS 3 (dibangun lokal, tanpa CDN saat runtime)
- Plus Jakarta Sans (font lokal di `assets/fonts/`)
- Chart.js 4 dan FingerprintJS 3 (disalin lokal ke `assets/js/vendor/`)
- JavaScript vanilla

## Struktur Direktori

```text
pemiliihan/
├── admin.php                  # Dashboard admin
├── admin_approval.php         # Approval pendaftar dan token
├── admin_pemilihan.php        # Status dan jadwal pemilihan
├── admin_laporan.php          # Laporan, ekspor CSV, dan cetak PDF
├── admin_audit.php            # Audit log aksi admin
├── admin_stats.php            # Endpoint JSON statistik admin (polling)
├── akses_rahasia.php          # Login admin
├── daftar.php                 # Registrasi pemilih
├── index.php                  # Login pemilih dengan token
├── vote.php                   # Bilik suara
├── terimakasih.php            # Konfirmasi setelah memilih
├── logout.php                 # Logout admin
├── logout_voter.php           # Logout pemilih
├── buat_admin.php             # Pembuat admin (khusus CLI)
├── buat_admin.bat             # Launcher Windows untuk buat_admin.php
├── includes/
│   ├── init.php               # Bootstrap session, config, DB, auth
│   ├── config.php             # Kredensial lokal (tidak ikut version control)
│   ├── config.example.php     # Contoh konfigurasi
│   ├── db.php                 # Koneksi mysqli
│   ├── functions.php          # Helper DB, CSRF, upload, token, log
│   ├── audit.php              # Helper audit log admin
│   ├── auth.php               # Autentikasi dan rate limit
│   ├── election.php           # Status, sinkronisasi jadwal otomatis, dan guard pemilihan
│   ├── report.php             # Data laporan dan ekspor CSV
│   ├── partials/              # Komponen tampilan bersama (head, nav, modal)
│   └── handlers/              # Handler aksi per halaman
├── migrations/
│   ├── 001_security.sql
│   ├── 002_vote_integrity.sql
│   ├── 003_admin_audit.sql
│   ├── 004_realtime_indexes.sql
│   └── 005_election_integrity.sql
├── assets/
│   ├── css/
│   │   ├── tailwind.input.css # Sumber build Tailwind + komponen bersama
│   │   ├── tailwind.css       # Hasil build (dipakai halaman)
│   │   └── style.css          # Font lokal, animasi, dan gaya kustom
│   ├── fonts/                 # Plus Jakarta Sans (woff2)
│   ├── img/                   # Logo dan favicon teroptimasi
│   ├── js/
│   │   ├── script.js          # Modal konfirmasi generik
│   │   ├── lentera.js         # Interaksi halaman publik (token dan maskot)
│   │   ├── election_countdown.js # Hitung mundur jadwal dan auto-refresh halaman
│   │   ├── admin.js           # Chart dan modal edit kandidat
│   │   ├── admin_realtime.js  # Polling statistik admin 4 detik
│   │   ├── admin_report.js    # Grafik laporan (layar dan cetak)
│   │   ├── vote.js            # Fingerprint dan modal voting
│   │   └── vendor/            # Chart.js dan FingerprintJS lokal
│   └── uploads/               # Foto kandidat
├── logs/                      # app.log dan php-error.log (tidak dapat diakses web)
├── package.json               # Build tooling Tailwind
└── tailwind.config.js
```

Dump database **tidak disimpan di webroot**. Lokasi privat yang dipakai saat ini:

```text
C:\xampp\pemiliihan-private\db_passmeksa_fix.sql
```

## Instalasi

### 1. Salin proyek

Letakkan folder proyek di `C:\xampp\htdocs\pemiliihan` (Windows/XAMPP) atau direktori web server Anda.

### 2. Konfigurasi

```bash
copy includes\config.example.php includes\config.php
```

Edit `includes/config.php`:

- `db.host`, `db.user`, `db.pass`, `db.name` sesuai database lokal.
- `fonnte_api_key` dengan API key Fonnte milik Anda.
- `app.timezone` (default `Asia/Jakarta`).
- `app.debug` (`true` hanya untuk pengembangan; produksi `false`).
- `app.force_https` dan `app.hsts` (aktifkan setelah HTTPS produksi siap).
- `app.upload_dir`, `app.upload_url`, dan `app.max_upload_size` bila perlu.

Jangan pernah commit `includes/config.php`. File ini sudah masuk `.gitignore`.

### 3. Database

Pilihan termudah, impor dump lengkap. Salin dump dari folder privat/backup ke lokasi privat di luar webroot, misalnya `C:\xampp\pemiliihan-private\db_passmeksa_fix.sql`:

```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE db_passmeksa_fix CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/pemiliihan-private/db_passmeksa_fix.sql"
```

Jika memakai database lama yang belum memiliki index dan audit log, jalankan migrasi:

```bash
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/001_security.sql"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/002_vote_integrity.sql"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/003_admin_audit.sql"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/004_realtime_indexes.sql"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/005_election_integrity.sql"
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/htdocs/pemiliihan/migrations/006_cycle_reuse.sql"
```

Semua migrasi idempoten dan aman dijalankan ulang. Jalankan migrasi 005 dan 006 saat aplikasi tidak sedang melayani voting.

### 4. Build CSS Tailwind

CSS hasil build sudah disertakan di `assets/css/tailwind.css`, jadi aplikasi bisa langsung dipakai. Build ulang hanya diperlukan setelah mengubah class Tailwind pada PHP/JS:

```bash
npm install
npm run build:css
```

Untuk pengembangan:

```bash
npm run watch:css
```

### 5. Membuat akun admin

Jalankan dari terminal (bukan dari browser):

```bash
C:\xampp\php\php.exe buat_admin.php
```

Di Windows dapat juga menjalankan `buat_admin.bat`. Password minimal 8 karakter dan disimpan sebagai bcrypt. Akses web ke file ini diblokir dengan `403`.

### 6. Jalankan aplikasi

Buka `http://localhost/pemiliihan/`.

## Alur Penggunaan

### Pemilih

1. Buka `daftar.php`, isi nama, email, nomor WhatsApp, dan generasi.
2. Tunggu admin menyetujui pendaftaran.
3. Token dikirim melalui WhatsApp. Jika pengiriman gagal, admin dapat menyalin token dari tabel User Aktif.
4. Login di `index.php` memakai token.
5. Pilih kandidat di `vote.php`, konfirmasi, lalu suara tersimpan.
6. Satu token hanya bisa memilih satu kali.
7. Jika pernah mendaftar dan belum memilih, nomor serta email yang sama dapat didaftarkan ulang saat status Draft. Data diperbarui, token lama dinonaktifkan, dan pendaftaran menunggu approval admin.

### Admin

1. Login di `akses_rahasia.php`.
2. Setujui atau tolak pendaftar di `admin_approval.php`.
3. Atur status dan jadwal pemilihan di `admin_pemilihan.php`. Saat jadwal buka/tutup tiba, server mengubah status otomatis; halaman admin akan memuat ulang sendiri pada waktu transisi.
4. Setelah hasil final, buka kunci ke status Ditutup untuk koreksi, atau gunakan **Kembalikan ke Draft / Siklus Baru**. Jika belum ada suara, Draft bisa dipilih langsung dari Ditutup atau Final. Jika sudah ada suara, siklus baru mengarsipkan suara dan data pemilih, lalu mengembalikan status ke Draft tanpa menghapus kandidat.
5. Kelola kandidat, lihat grafik, dan reset suara di `admin.php`.
6. Lihat laporan, unduh CSV, atau cetak PDF di `admin_laporan.php`.
7. Log suara terbaru menampilkan identitas pemilih, pilihan, dan waktu.
8. Lihat riwayat aksi admin di `admin_audit.php` (maksimal 200 aktivitas terakhir).

## Keamanan yang Diterapkan

- Seluruh query memakai mysqli prepared statements.
- Password admin memakai `password_hash` (bcrypt), dengan upgrade otomatis dari password lama.
- CSRF token pada semua form POST.
- Session hardening: `HttpOnly`, `SameSite=Lax`, `Secure` otomatis saat HTTPS, regenerasi ID, dan timeout.
- Rate limit login admin (5 percobaan/10 menit) dan pemilih (15 percobaan/10 menit).
- Upload foto divalidasi MIME asli, `getimagesize`, ukuran maksimum, dan nama file acak.
- Output di-escape dengan helper `e()`.
- `.htaccess` memblokir akses langsung ke `includes/`, `logs/`, `migrations/`, file `.sql`, `buat_admin.php`, dan `.bat`.
- Folder `assets/uploads/` memblokir eksekusi script.
- Anti double-vote: transaksi `SELECT ... FOR UPDATE` + unique index `votes.token_used`.
- Unique index pada `pendaftar.no_hp` dan `pendaftar.token`.
- Security header: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy`.
- Audit log admin tersimpan di tabel `admin_audit_log` dan dapat dilihat di `admin_audit.php`.
- `display_errors` dimatikan secara default; error PHP dicatat ke `logs/php-error.log`.
- Dukungan HTTPS: cookie otomatis `Secure`, opsi redirect paksa HTTPS dan HSTS.

## Audit Log Admin

Aksi berikut dicatat otomatis:

- Login dan logout admin.
- Tambah, edit, dan hapus kandidat.
- Approve dan hapus pendaftar.
- Perubahan status dan jadwal pemilihan.
- Transisi otomatis jadwal buka/tutup (`election_auto_open` / `election_auto_close`) dengan username `system`.
- Buka kunci hasil final dan permulaan siklus pemilihan baru.
- Reset suara (beserta jumlah suara yang dihapus).
- Ekspor laporan (jenis, filter, dan status pemilihan).

Log menyimpan admin, aksi, target, detail, IP, dan user agent. Token pemilih dan password tidak pernah dimasukkan ke log. Log tidak memiliki penghapusan otomatis, jadi lakukan pembersihan/arsip berkala jika diperlukan.

## Privasi dan Audit

Model suara bersifat audit penuh: nama, nomor WhatsApp, email, generasi, pilihan, waktu, dan `device_id` tersimpan di tabel `votes`. Data ini hanya boleh diakses admin berwenang. Saat siklus baru dimulai, suara disalin ke `votes_archive` dan data pemilih disalin ke `pendaftar_archive` sebelum tabel aktif dikosongkan.

Fingerprint perangkat (FingerprintJS) hanya dicatat sebagai `device_id` untuk log keamanan dan tidak memblokir hak pilih. Notice privasi ditampilkan di halaman bilik suara.

Laporan dan file CSV tidak pernah memuat token akses, alamat IP, atau `device_id`. Data pemilih di layar laporan admin hanya dapat diakses admin. Hasil Cetak / PDF hanya memuat ringkasan partisipasi, suara terbanyak, perolehan suara kandidat, rekap generasi, dan grafik, tanpa daftar pemilih.

## Backup dan Restore

Backup sebelum perubahan skema:

```bash
C:\xampp\mysql\bin\mysqldump.exe -u root --result-file="C:\xampp\pemiliihan-private\backup.sql" db_passmeksa_fix
```

Restore:

```bash
C:\xampp\mysql\bin\mysql.exe -u root db_passmeksa_fix -e "source C:/xampp/pemiliihan-private/backup.sql"
```

Simpan backup di luar webroot dan jangan membagikannya karena berisi data pemilih.

## Catatan Produksi

- Gunakan HTTPS agar cookie sesi otomatis bertanda `Secure`. Setelah HTTPS stabil, aktifkan `app.force_https` dan `app.hsts` di `config.php`.
- Ganti API key Fonnte yang pernah terekspos dan simpan hanya di `includes/config.php`.
- Gunakan user database khusus dengan hak minimum, bukan `root`.
- Dump database sudah dipindahkan ke `C:\xampp\pemiliihan-private` (di luar webroot). Jangan mengembalikannya ke folder proyek.
- `display_errors` sudah dimatikan oleh `includes/init.php`. Untuk pengembangan lokal, set `app.debug` ke `true` sementara.
- Pantau `logs/php-error.log` dan `logs/app.log`; pastikan folder `logs/` tidak dapat diakses lewat web.
- Batasi akses panel admin, arsipkan audit log secara berkala, dan lakukan backup rutin.
- Folder `logs/` dan `assets/uploads/` harus tetap dapat ditulis oleh web server, tetapi tidak boleh mengeksekusi script.
