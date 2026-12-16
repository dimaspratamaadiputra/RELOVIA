# Panduan Deployment & Operasional — Temuvaro (Pusat Barang Hilang & Temuan)

Dokumen ini mencakup langkah lengkap menjalankan **Temuvaro** di **XAMPP lokal** maupun **Hosting cPanel (Production)**, konfigurasi database, domain, SSL/HTTPS, file environment (`.env`), dan backup database.

---

## 1. Menjalankan di XAMPP Lokal (Windows / macOS / Linux)

1. **Prasyarat XAMPP**
   - PHP 8.1+ dengan ekstensi aktif di `php.ini`: `pdo_mysql`, `mbstring`, `fileinfo`, `gd` (disarankan aktif agar resize & pembersihan metadata EXIF foto laporan/avatar berjalan otomatis), dan `exif` (opsional untuk orientasi foto ponsel).
   - Pastikan `upload_max_filesize = 8M` dan `post_max_size = 10M` di `php.ini`.
2. **Penempatan File**
   - Letakkan folder project di `C:\xampp\htdocs\campus-lost-found\`.
   - Jika folder berada di subfolder `/campus-lost-found`, nilai default `BASE_URL` pada `config/config.php` sudah `/campus-lost-found` sehingga tidak perlu membuat `.env` untuk lokal.
3. **Import Database**
   - Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
   - Buka `http://localhost/phpmyadmin` -> buat database `campus_lost_found` (collation `utf8mb4_unicode_ci`).
   - Import `database/campus_lost_found.sql` (sudah memuat skema lengkap Tahap 1–7).
   - Atau via terminal:
     ```bat
     C:\xampp\mysql\bin\mysql.exe -u root < database\campus_lost_found.sql
     ```
4. **Buat Akun Admin**
   ```bat
   C:\xampp\php\php.exe database\create_admin.php "Admin Kampus" admin@kampus.ac.id "PasswordKuat123"
   ```
5. **Verifikasi & Bersihkan**
   - Buka `http://localhost/campus-lost-found/` dan login di `/auth/login.php`.
   - **Hapus** `database/create_admin.php` sebelum dipublikasikan ke internet.

---

## 2. Deployment ke Hosting cPanel

1. **Siapkan Arsip Project**
   - Kompres isi folder project (`campus-lost-found/`) menjadi `.zip`.
   - Pastikan folder `logs/*.log`, `uploads/lost/*`, `uploads/found/*`, `uploads/avatars/*` (kecuali `index.html` dan `.htaccess`) tidak ikut diunggah.
2. **Upload & Ekstrak**
   - Masuk ke **cPanel -> File Manager**.
   - Jika dipasang di domain utama (`https://lostfound.kampus.ac.id`), ekstrak ke `public_html/`.
   - Jika dipasang di subdomain atau subfolder, ekstrak ke folder root subdomain yang diarahkan.
3. **Hak Akses Folder (Permissions)**
   - Pastikan folder berikut writable oleh PHP (`755` untuk folder, `644` untuk file):
     - `uploads/lost/`
     - `uploads/found/`
     - `uploads/avatars/`
     - `logs/`
4. **Versi & Ekstensi PHP**
   - Buka **cPanel -> Select PHP Version** (atau MultiPHP Manager).
   - Pilih **PHP 8.2** atau **8.3**.
   - Aktifkan ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `exif`.
5. **Verifikasi Proteksi Folder**
   - Pastikan `.htaccess` aktif (bawaan Apache/LiteSpeed cPanel).
   - File `.env`, `.sql`, `.log`, serta direktori `config/`, `includes/`, `database/`, `logs/` otomatis diblokir (`403 Forbidden`) dari akses web langsung.

---

## 3. Konfigurasi Database MySQL Hosting (cPanel)

1. Buka **cPanel -> MySQL® Databases** (atau **MySQL Database Wizard**).
2. **Buat Database**: mis. `u12345_lostfound`.
3. **Buat User MySQL**: mis. `u12345_temuvaro` dengan password acak kuat (minimal 16 karakter).
4. **Add User To Database**: berikan hak **ALL PRIVILEGES** (atau minimal `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX`).
5. **Import Skema**:
   - Buka **cPanel -> phpMyAdmin**.
   - Pilih database `u12345_lostfound` -> tab **Import**.
   - Jika database masih baru, import `database/campus_lost_found.sql`.
   - Jika database sudah berisi data, cadangkan dulu lalu import ulang (file utama menghapus tabel lama).
6. **Buat Admin Awal**:
   - Via **cPanel -> Terminal** (atau SSH):
     ```bash
     php database/create_admin.php "Admin Kampus" admin@kampus.ac.id "PasswordKuat123"
     ```
   - Setelah akun admin dibuat, hapus `database/create_admin.php`.

---

## 4. Konfigurasi Domain & Subdomain

- **Domain Utama / Subdomain (mis. `lostfound.kampus.ac.id`)**:
  1. Di DNS registrar/Cloudflare/cPanel Zone Editor, arahkan **A Record** `lostfound` ke IP server hosting (atau CNAME sesuai panduan provider).
  2. Di **cPanel -> Domains**, buat domain/subdomain `lostfound.kampus.ac.id` dengan Document Root menunjuk ke folder tempat `index.php` berada (mis. `public_html/lostfound`).
  3. Set `BASE_URL=` (kosong) pada file `.env` karena aplikasi berada di root domain tersebut.
- **Subfolder (mis. `https://kampus.ac.id/lostfound`)**:
  - Set `BASE_URL=/lostfound` (tanpa slash di akhir) pada `.env`.
- **Sitemap & Robots**:
  - Sitemap XML tersedia dinamis di `/sitemap.php` dan aturan crawler di `/robots.txt` (memblokir `/admin/`, `/auth/`, `/api/`, `/config/`, `/database/`, `/includes/`, `/logs/`).

---

## 5. Konfigurasi SSL / HTTPS

1. Di **cPanel -> SSL/TLS Status**, klik **Run AutoSSL** untuk menerbitkan sertifikat Let's Encrypt gratis bagi domain/subdomain Anda.
2. Setelah HTTPS aktif dan bisa diakses (`https://domainanda.com`), aktifkan paksa HTTPS di `.env`:
   ```env
   FORCE_HTTPS=true
   ```
   Ketika `FORCE_HTTPS=true`, `config/security.php` otomatis mengalihkan trafik HTTP ke HTTPS (301) dan mengirim header `Strict-Transport-Security` (HSTS) serta cookie sesi bertanda `Secure`.
3. Jangan mengaktifkan `FORCE_HTTPS=true` di XAMPP lokal yang belum memakai SSL.

---

## 6. Konfigurasi File Environment (`.env`)

Aplikasi membaca konfigurasi dari `.env` di root project melalui `config/config.php` (tanpa dependensi Composer). File `.env` diblokir oleh `.htaccess` dan diabaikan oleh `.gitignore`.

1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. Sesuaikan nilai untuk production:
   ```env
   APP_ENV=production
   APP_NAME=Temuvaro
   BASE_URL=
   FORCE_HTTPS=true

   DB_HOST=localhost
   DB_NAME=u12345_lostfound
   DB_USER=u12345_temuvaro
   DB_PASS=PasswordDatabaseSuperKuat
   DB_CHARSET=utf8mb4

   APP_TAGLINE="Pusat Barang Hilang & Temuan Kampus"
   APP_CAMPUS_NAME="Kawasan Kampus Terpadu"
   APP_CONTACT_EMAIL=halo@temuvaro.id
   APP_CONTACT_PHONE="+62 811 2340 5678"
   APP_CONTACT_ADDR="Pusat Layanan Terpadu & Pos Keamanan Kampus"
   ```
3. Pastikan permission `.env` diset `0640` atau `0600`.
4. Di lingkungan `APP_ENV=production`, `display_errors` otomatis dimatikan dan seluruh error PHP dicatat ke `logs/php_error.log`.

---

## 7. Strategi Backup Database

### A. Script Backup Bawaan (CLI PDO, Tanpa `mysqldump`)
Project menyertakan `database/backup.php` (hanya dapat dijalankan via CLI) yang menyimpan file dump SQL lengkap ke `database/backups/` (dilindungi `.htaccess` `Require all denied`):
```bash
php database/backup.php
```
Untuk **Cron Job otomatis di cPanel** (contoh: setiap hari pukul 02:00 WIB):
```bash
0 2 * * * /usr/local/bin/php /home/u12345/public_html/database/backup.php >/dev/null 2>&1
```

### B. Backup via `mysqldump` (Terminal / SSH / XAMPP)
```bash
# XAMPP Windows:
C:\xampp\mysql\bin\mysqldump.exe -u root campus_lost_found > backup_temuvaro.sql

# Server Linux / cPanel SSH:
mysqldump -u u12345_temuvaro -p u12345_lostfound > backup_temuvaro_$(date +%F).sql
```

### C. Backup via phpMyAdmin (cPanel)
1. Buka **phpMyAdmin** -> pilih database.
2. Klik tab **Export** -> metode **Quick** -> format **SQL** -> klik **Go/Export**.
3. Simpan file `.sql` di penyimpanan eksternal/cloud yang aman, serta ikut backup folder `uploads/` secara berkala agar foto laporan dan avatar tetap sinkron dengan database.

### D. Restore Database
```bash
mysql -u u12345_temuvaro -p u12345_lostfound < backup_temuvaro.sql
```
