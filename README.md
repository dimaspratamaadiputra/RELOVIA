# Temuvaro — Pusat Barang Hilang & Temuan Kampus
Stack: PHP 8+, MySQL/MariaDB, PDO, HTML, CSS, JavaScript, Bootstrap 5.3 (di-host lokal).
Status: Tahap 1 (database) - 2 (frontend) - 3 (akun & role) - 4 (sistem laporan) - 5 (notifikasi & smart matching) - 6 (admin dashboard & management) - **7 (testing, security audit, optimasi & deployment)** selesai.

Lihat panduan deployment lengkap (XAMPP, cPanel, MySQL hosting, domain, SSL/HTTPS, `.env`, backup) di [DEPLOYMENT.md](DEPLOYMENT.md).

## Struktur folder
```
campus-lost-found/
├── index.php, browse.php, item.php      beranda, jelajah (filter kategori/lokasi/status), detail laporan
├── account/     my-reports, matches, notifications, profile, profile-edit, profile-security, profile-activity [wajib login]
├── robots.txt, sitemap.php              SEO dasar (crawler rules & XML sitemap dinamis)
├── .env.example                         template konfigurasi environment production
├── DEPLOYMENT.md                        panduan deployment lengkap (XAMPP, cPanel, SSL, backup)
├── pages/
│   ├── report-lost.php / report-found.php   formulir laporan baru
│   ├── report-edit.php                      edit laporan (pemilik/admin)
│   ├── report-action.php                    ubah status, verifikasi, hapus & hapus laporan palsu (POST + CSRF)
│   ├── contact.php                          perantara "Hubungi via WhatsApp"
│   ├── match-action.php                     "Bukan ini" (pemilik/admin) & konfirmasi (admin)
│   └── track.php                            lacak status laporan berdasarkan kode pelacakan
├── auth/        login.php, register.php, logout.php
├── admin/       index.php, reports.php, categories.php, users.php, matches.php, logs.php [hanya role admin]
├── api/         search.php, notifications.php (Fetch API: summary/count/list/read/read_all)
├── includes/    init, functions, layout, admin_layout, auth, admin, reports, report_form,
│                notifications (simpan/baca notifikasi), matching (mesin skor), match_ui (kartu rekomendasi)
├── config/      config.php (loader .env), database.php, security.php (diblokir dari web)
├── database/    campus_lost_found.sql, create_admin.php, run_matching.php, backup.php
├── assets/      css/ (style.css, admin.css), js/ (app.js, admin.js), vendor/
└── uploads/     lost/, found/, avatars/   (eksekusi script dimatikan)
```

## Instalasi di XAMPP
- **Instalasi baru:** letakkan di `htdocs/campus-lost-found` (atau root domain), import `database/campus_lost_found.sql` (sudah memuat skema terbaru beserta data awal contoh Temuvaro sehingga situs langsung siap tampil). Buat admin pertama dengan `php database/create_admin.php`.

**Sudah punya database lama:** cadangkan dulu datanya (file utama menghapus tabel lama saat diimport), lalu import ulang `database/campus_lost_found.sql`.

Setelah import, hitung rekomendasi untuk laporan yang sudah ada: `php database/run_matching.php` (tambahkan `--silent` agar tidak mengirim notifikasi), atau tombol "Jalankan ulang pencocokan" di Admin > Pencocokan.

Cek `config/config.php` (BASE_URL, DB, identitas kampus, batas foto/laporan), pastikan ekstensi `gd` aktif (bawaan XAMPP), lalu buka situs dan coba login.
Admin pertama: `php database/create_admin.php "Nama" email "PasswordKuat123"`.

## Aturan hak akses laporan
| Aksi | Pemilik laporan | Admin | Pengguna lain / tamu |
|---|---|---|---|
| Membuat laporan | login | login | tamu harus login |
| Melihat detail | ya (termasuk CLOSED) | ya | ya, kecuali CLOSED (404) |
| Edit | ya, kecuali COMPLETED | ya | tidak (403) |
| Ubah status | LOST/FOUND, COMPLETED, CLOSED | semua, termasuk MATCHED | tidak |
| Hapus | hanya saat LOST/FOUND atau CLOSED | kapan saja | tidak |
| Tombol WhatsApp | - | ya | hanya yang login, maks 15 kali/jam |

Status: `open` tampil sebagai **LOST** (laporan hilang) atau **FOUND** (laporan temuan); `matched` = **MATCHED**; `reunited` = **COMPLETED**; `closed` = **CLOSED** (disembunyikan dari publik).
Semua aturan ditegakkan di server (`includes/reports.php`) dan SQL (`WHERE ... AND user_id = ?` untuk non-admin); tombol di tampilan hanya mengikuti aturan itu.

## Privasi & keamanan laporan
- Pelapor wajib login (agar ada pemilik yang jelas). Nomor WhatsApp disimpan ternormalisasi (62...), **tidak pernah tampil di halaman publik**; tombol WhatsApp membuka `pages/contact.php` (login, dibatasi per jam, tercatat di riwayat aktivitas) yang menampilkan tautan `wa.me` dengan pesan awal dan tips keamanan.
- Kode pelacakan hanya terlihat oleh pemilik dan admin.
- Foto: maks 5 MB, JPG/PNG/WEBP, dicek MIME + isi gambar + resolusi, orientasi EXIF dikoreksi, diperkecil (sisi terpanjang 1280 px) dan di-encode ulang JPEG (metadata hilang); nama file acak; file dihapus saat diganti/dihapus.
- Validasi server: nama, kategori, deskripsi, lokasi, tanggal (tidak di masa depan, maks 1 tahun), jam, kontak. Batas 10 laporan/jam/pengguna. Semua query prepared statement, semua output di-escape, semua POST ber-CSRF.
- Admin yang mengubah/menghapus laporan orang lain dicatat di `admin_logs` dan pemilik menerima notifikasi (tabel `notifications`; tampilannya menyusul).

## Smart Matching (Tahap 5)
Setiap laporan baru/diubah dinilai terhadap laporan lawan jenis yang **aktif** (LOST/FOUND/MATCHED), lalu hasilnya disimpan di `report_matches`. Skor 0-100:

| Komponen | Bobot | Cara menilai |
|---|---|---|
| Nama barang | 30 | token judul (stopword dibuang, sinonim hp=ponsel=smartphone, jaket=hoodie, dst.), kemiripan Jaccard/containment, toleransi salah ketik |
| Kategori | 20 | sama = penuh; salah satunya "Lainnya" = 40%; beda = 0 |
| Deskripsi | 20 | token judul+deskripsi+warna+merek; bonus merek/warna sama, penalti warna berbeda |
| Lokasi | 15 | token lokasi (FE=Ekonomi, parkiran=parkir, kata umum "gedung/lantai" diabaikan) |
| Tanggal | 15 | temuan 0-1 hari setelah kehilangan = penuh, makin lama makin kecil |

Aturan penyaring (agar efisien dan tidak berisik): temuan harus berada 0..90 hari setelah kehilangan (toleransi 1 hari), kategori sama atau "Lainnya", bukan milik pengguna yang sama, maksimal 300 kandidat dinilai dan 10 rekomendasi disimpan per laporan; pasangan hanya dicatat bila ada bukti dari **isi** laporan (nama/deskripsi), bukan sekadar kategori + tanggal. Skor minimal 40; notifikasi hanya untuk skor >= 55; label: >= 75 "Sangat mirip", >= 55 "Mirip", lainnya "Mungkin cocok". Semua angka ada di `config/config.php` (`MATCH_*`).

**Hanya rekomendasi.** Skor mengukur kemiripan teks, bukan kepemilikan. Rekomendasi hanya tampil untuk pemilik laporan dan admin, selalu disertai peringatan verifikasi. Pemilik/admin dapat menolak ("Bukan ini", tidak akan muncul atau dinotifikasi lagi); hanya admin yang dapat mengonfirmasi (kedua laporan menjadi MATCHED) atau membatalkannya.

## Notifikasi (Tahap 5)
| Kejadian | Penerima | Jenis |
|---|---|---|
| Laporan dibuat | pemilik; semua admin lain | Laporan |
| Ada barang yang mungkin cocok (skor >= 55) | pemilik kedua laporan (dikelompokkan: 1 notifikasi ringkas per pemilik) | Kecocokan |
| Admin mengonfirmasi kecocokan | kedua pemilik | Kecocokan |
| Status berubah | pemilik (bila diubah admin) dan pemilik laporan pasangan | Status |
| Seseorang membuka kontak WhatsApp | pemilik laporan (tanpa identitas pembuka) | Laporan |
| Admin menghapus laporan | pemilik | Sistem |

**Anti-duplikat berlapis:** (1) tiap pasangan rekomendasi hanya dinotifikasi sekali (`report_matches.notified_at`, diklaim atomik lewat UPDATE ... WHERE notified_at IS NULL); (2) setiap notifikasi punya `dedupe_key` dan UNIQUE (user_id, dedupe_key) di database; (3) rekomendasi yang ditolak tidak dihidupkan atau dinotifikasi ulang; (4) bolak-balik status dalam satu jam tidak menghasilkan notifikasi berulang; (5) pencocokan ulang/edit laporan tidak mengirim apa pun untuk pasangan lama.

**Tanpa reload:** lonceng di navbar diperbarui lewat Fetch API (`api/notifications.php`) setiap 45 detik (dijeda saat tab tidak terlihat, disegarkan saat tab aktif lagi), saat dropdown dibuka, dan setelah aksi; notifikasi baru memunculkan toast. "Tandai dibaca"/"Tandai semua dibaca" juga via Fetch dengan token CSRF di header `X-CSRF-Token`. Tanpa JavaScript, tautan notifikasi (`account/notifications.php?open=ID`) dan formulir tetap berfungsi. Notifikasi yang sudah dibaca dibersihkan otomatis setelah 180 hari.

## Cara menguji (manual)
**Tahap 5 (cepat):** login sebagai pengguna biasa, buat laporan hilang "Kunci motor Honda gantungan kucing" kategori Kunci, lokasi "Parkiran Fakultas Ekonomi", tanggal 2 hari lalu -> lonceng berbunyi/badge bertambah, halaman detail menampilkan "Rekomendasi barang yang mungkin cocok" beserta rincian skor. Di browser lain login sebagai pengguna lain, buat laporan temuan serupa (lokasi "Parkiran FE") -> kedua pemilik mendapat notifikasi (tanpa reload di tab yang sedang terbuka, maks 45 detik). Edit laporan atau jalankan ulang pencocokan: tidak ada notifikasi ganda. Admin: Admin > Pencocokan > Konfirmasi -> kedua laporan MATCHED, kedua pemilik diberi tahu.

**Tahap 4:**
1. Login sebagai pengguna biasa -> menu "Lapor Hilang": isi form, unggah foto (lihat pratinjau), kirim. Anda diarahkan ke halaman detail; laporan muncul di beranda dan Jelajahi.
2. Coba input salah: tanggal besok, nomor WA "12", file `.php` diganti nama `.png` -> ditolak dengan pesan jelas.
3. Detail laporan sendiri: panel "Kelola Laporan Anda" (ubah status, edit, hapus, kode pelacakan). Ubah ke COMPLETED -> edit terkunci; MATCHED tidak ada di pilihan pemilik.
4. Login sebagai admin di browser lain: buka laporan tadi -> bisa edit/ubah status/hapus; coba MATCHED. `admin/reports.php` menampilkan semua laporan termasuk CLOSED.
5. Sebagai pengguna lain (daftar akun baru): detail laporan menampilkan tombol WhatsApp -> halaman kontak -> `wa.me`. Buka `pages/report-edit.php?type=lost&id=<id orang lain>` -> 403. Nomor tidak ada di source halaman detail.
6. Jelajahi: filter Lokasi ("Kantin"), Kategori, Status, kombinasinya.
7. Laporan CLOSED: pemilik masih bisa membuka; tamu/pengguna lain mendapat 404 dan tidak muncul di daftar.

## Masalah umum
- "Unknown column 'time_lost'" / "'avatar'" -> migrasi belum dijalankan.
- Foto gagal diunggah -> `upload_max_filesize` / `post_max_size` di php.ini (naikkan ke minimal 6M), hak tulis `uploads/lost`, `uploads/found`.
- Rekomendasi kosong untuk data lama -> jalankan `php database/run_matching.php`.
- Lonceng tidak berubah -> pastikan `api/notifications.php` terbuka (JSON) saat login dan tidak diblokir antivirus/ekstensi.
- Foto dari ponsel tampil terputar -> aktifkan `extension=exif` di php.ini.
- Nginx: `.htaccess` tidak berlaku; blokir `config/`, `includes/`, `database/`, `logs/` di konfigurasi server.
