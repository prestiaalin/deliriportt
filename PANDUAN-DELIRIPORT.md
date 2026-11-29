# DELIRIPORT (DeliTrack) — Laporan Audit, Daftar Perubahan & Panduan Instalasi

Sistem Informasi Manajemen Logbook · Unit Airport Technical · Bandar Udara Sultan Mahmud Badaruddin II Palembang
Laravel 12 · PHP 8.2+ · Bootstrap 5 · MySQL/MariaDB (XAMPP) · Database: `db_deliriport`

---

## TAHAP 1 — HASIL AUDIT PROYEK AWAL

### A. Fitur yang sudah berfungsi (dipertahankan)
| Fitur | Keterangan |
|---|---|
| Konfigurasi `.env` ke `db_deliriport` | Dipertahankan, ditambah konfigurasi instansi & mysqldump |
| Login dengan `Hash::check` | Logika dipertahankan, dipindah ke Laravel Auth |
| Pendaftaran petugas (status `menunggu`) | Dipertahankan + validasi diperketat |
| Tabel lama `users`, `logbook`, `dokumentasi`, `activity_logs` | Nama tabel & kolom TIDAK diubah |
| Pencatatan `activity_logs` | Dipertahankan (sekarang melalui `App\Support\Activity`) |
| Logo `public/assets/logo-bandara.jpeg`, foto lama di `public/uploads` | Tidak dihapus, tetap dipakai |
| Folder `legacy_reference` | Tidak dihapus, hanya diberi pengaman akses web |

### B. Error / masalah kritis yang ditemukan
| No | Masalah | Dampak | Perbaikan |
|---|---|---|---|
| 1 | `public/index.php` tidak ada | Aplikasi tidak bisa dibuka sama sekali | Dibuat (front controller Laravel 12) |
| 2 | File `artisan` berisi `Symfony\\Component\\...` (backslash ganda) | **Syntax error**, semua perintah `php artisan` gagal | Diperbaiki |
| 3 | `public/.htaccess` meneruskan SEMUA request ke index.php | Logo, CSS, foto dokumentasi **tidak tampil** | Diganti .htaccess standar Laravel |
| 4 | Folder `storage/` & `bootstrap/cache` tidak ada | Error session/cache/view | Dibuat lengkap |
| 5 | Migration `Schema::create` tanpa pengecekan | `php artisan migrate` **gagal** "table already exists" pada database lama | Diberi `Schema::hasTable` (aman untuk data lama) |
| 6 | Migration `down()` menghapus semua tabel | `migrate:rollback` dapat **menghapus seluruh data** | `down()` dikosongkan |
| 7 | Kolom `users.foto` tidak ada di migration | Fitur foto profil PHP Native hilang | Ditambahkan (migration tambahan, hanya jika belum ada) |
| 8 | Upload disimpan ke `storage/app/public/dokumentasi` | Foto baru & lama berada di folder berbeda, foto lama tidak tampil | Disimpan ke `public/uploads/dokumentasi` (sama dengan PHP Native) |
| 9 | Status akun `nonaktif` tidak dicek saat login | Akun nonaktif tetap bisa login | Dicek saat login + setiap request |
| 10 | Status logbook `Pending` tidak ada (hanya Proses/Selesai) | Data lama "Pending/tertunda" tidak terbaca | Normalisasi `pending/proses/selesai` + dukungan ENUM |
| 11 | Supervisor bisa tambah/edit/hapus logbook & kelola pengguna | Hak akses salah | Hak akses dipisah per role |
| 12 | Laporan hanya redirect ke data logbook, tanpa PDF | Fitur laporan belum ada | Halaman laporan + PDF (Dompdf) |
| 13 | Tidak ada Model, profil, ubah password, edit/hapus pengguna | Fitur belum selesai | Dibuat lengkap |
| 14 | Tidak ada pencarian & filter logbook | Fitur belum ada | Dibuat |
| 15 | Paginasi bawaan memakai Tailwind | Tampilan paginasi rusak | `Paginator::useBootstrapFive()` |
| 16 | Login tanpa pembatas percobaan | Rentan brute-force | Rate limit 5x/menit |
| 17 | Validasi upload hanya mengandalkan form | Rentan upload file berbahaya | Validasi MIME + `getimagesize` + nama acak + .htaccess anti-eksekusi |
| 18 | CSS inline tanpa Bootstrap, menu tanpa ikon | Tidak sesuai standar desain | Bootstrap 5 + Bootstrap Icons, tema Navy/Gold |

### C. Perbandingan fitur PHP Native vs Laravel (setelah pengembangan)
| Fitur PHP Native | Laravel sekarang |
|---|---|
| login.php, proses_login.php, logout.php | `AuthController` (login, logout, rate-limit, ingat saya) |
| daftar.php, proses_daftar.php | `AuthController@register/storeRegister` |
| dashboard_admin/petugas/supervisor.php | `DashboardController` (1 controller, tampilan per role) |
| data_logbook_admin/petugas/supervisor.php | `LogbookController@index` (+ cari & filter) |
| detail_logbook_*.php | `LogbookController@show` (+ galeri & preview foto) |
| tambah_logbook.php, proses_tambah_logbook.php | `LogbookController@create/store` (transaksi + rollback file) |
| edit_logbook_admin/petugas.php | `LogbookController@edit/update` (+ hapus foto per item) |
| data_pengguna_admin.php (setujui/aktif/nonaktif/hapus) | `UserController` |
| tambah_pengguna_admin.php, edit_pengguna_admin.php | `UserController@create/store/edit/update` |
| profil_*.php, edit_profil_petugas.php | `ProfileController@show/edit/update` (semua role) |
| ubah_password_petugas.php | `ProfileController@editPassword/updatePassword` (semua role) |
| laporan_supervisor.php, cetak_laporan.php | `ReportController` (Admin & Supervisor, cetak & unduh PDF) |
| — (baru) | `MonitoringController` — pemantauan aktivitas petugas |
| — (baru) | `DokumentasiController` — galeri dokumentasi kegiatan |

---

## TAHAP 2 — DATABASE

Struktur yang dipakai (diambil dari query PHP Native, **tidak dikarang**):

```
users         (id_user, nama, username, password, role, status, email, no_hp, unit_kerja, foto, created_at)
logbook       (id_logbook, tanggal, aktivitas, lokasi, petugas, status)
dokumentasi   (id_dokumentasi, id_logbook, nama_file)
activity_logs (id_activity, id_user, aktivitas, waktu)
```

Relasi:
- `logbook.petugas` menyimpan **nama** petugas (desain lama). Relasi `User::logbooks()` memakai kolom nama.
  Karena itu nama pengguna sekarang divalidasi **unik**, dan saat nama diubah (profil/admin) kolom `logbook.petugas` ikut diperbarui otomatis.
- `dokumentasi.id_logbook` → `logbook.id_logbook`
- `activity_logs.id_user` → `users.id_user`

Perubahan struktur (hanya MENAMBAH, tidak mengubah/menghapus):
- `users.foto` (jika belum ada) — foto profil
- `users.remember_token` (jika belum ada) — fitur "Ingat saya"
- `users.created_at` (jika belum ada)

Status logbook: sistem membaca `Pending / Proses / Selesai` termasuk variasi huruf dan alias (`tertunda`, `diproses`). Jika kolom `status` bertipe ENUM, nilai ENUM yang ada di database yang dipakai saat menyimpan.

Role disimpan huruf kecil (`admin`, `petugas`, `supervisor`) seperti PHP Native; pembacaan tidak peka huruf besar/kecil.

---

## DAFTAR FILE YANG DIUBAH / DIBUAT

Semua kode lengkap ada di dalam ZIP. Salin seluruh folder `Deliriport-Laravel` (menimpa versi lama).

### Root proyek
| File | Fungsi |
|---|---|
| `artisan` | **Diperbaiki** (syntax error backslash ganda) |
| `composer.json` | + `dompdf/dompdf` untuk PDF, autoload-dev |
| `.env.example` | Konfigurasi db_deliriport, session file, identitas instansi, MYSQLDUMP_PATH |
| `.htaccess`, `index.php` | Pengaman & pengarah ke `public/` bila diletakkan di htdocs |
| `README-INSTALASI.txt` | Ringkasan instalasi |
| `PANDUAN-DELIRIPORT.md` | Dokumen ini |

### `public/`
| File | Fungsi |
|---|---|
| `index.php` | **Baru** — front controller Laravel (sebelumnya tidak ada) |
| `.htaccess` | **Diperbaiki** — file statis (logo/CSS/foto) dilayani langsung |
| `assets/css/deliriport.css` | Tema Bootstrap 5 Navy/Gold, sidebar, kartu, tabel, login |
| `assets/js/deliriport.js` | Sidebar mobile, konfirmasi hapus, preview foto, drag & drop, show password |
| `uploads/.htaccess` | Melarang eksekusi skrip di folder upload |

### `config/`, `bootstrap/`
| File | Fungsi |
|---|---|
| `config/app.php` | Konfigurasi aplikasi standar Laravel 12, zona waktu Asia/Jakarta, locale id |
| `config/deliriport.php` | **Baru** — identitas instansi, lokasi logo, folder & batas upload |
| `bootstrap/app.php` | Alias middleware `auth.custom` & `role`, redirect tamu/pengguna |
| `bootstrap/providers.php` | Mendaftarkan `AppServiceProvider` |

### `app/`
| File | Fungsi |
|---|---|
| `Models/User.php` | Model users (PK id_user), helper role/status, foto, relasi |
| `Models/Logbook.php` | Model logbook, kode `LB-YYYY-0001`, scope filter & hak akses |
| `Models/Dokumentasi.php` | Model foto dokumentasi, URL & path file |
| `Models/ActivityLog.php` | Model riwayat aktivitas |
| `Support/LogbookStatus.php` | Normalisasi status Pending/Proses/Selesai (+ENUM) |
| `Support/Activity.php` | Pencatat aktivitas ke `activity_logs` |
| `Support/ImageUploader.php` | Upload gambar aman + konversi base64 & perkecil untuk PDF |
| `Support/Tanggal.php` | Format tanggal Indonesia |
| `Providers/AppServiceProvider.php` | Paginasi Bootstrap 5, locale Carbon Indonesia |
| `Http/Middleware/EnsureUserIsLoggedIn.php` | Wajib login + akun harus aktif |
| `Http/Middleware/CheckRole.php` | Batasi halaman per role |
| `Http/Controllers/AuthController.php` | Login, daftar, logout |
| `Http/Controllers/DashboardController.php` | Dashboard per role + grafik |
| `Http/Controllers/LogbookController.php` | CRUD logbook, cari, filter, upload |
| `Http/Controllers/DokumentasiController.php` | Galeri & hapus foto |
| `Http/Controllers/UserController.php` | Kelola pengguna (Admin) |
| `Http/Controllers/ProfileController.php` | Profil, foto profil, ubah password |
| `Http/Controllers/ReportController.php` | Laporan & PDF |
| `Http/Controllers/MonitoringController.php` | Monitoring aktivitas petugas |

### `routes/`
| File | Fungsi |
|---|---|
| `web.php` | Semua rute + pembatasan role |
| `console.php` | Perintah `deliriport:cek-database` dan `deliriport:backup` |

### `database/`
| File | Fungsi |
|---|---|
| `migrations/2026_01_01_000000_create_deliriport_tables.php` | **Diperbaiki** — aman untuk tabel lama |
| `migrations/2026_11_26_000001_add_missing_columns_to_deliriport_tables.php` | **Baru** — tambah kolom yang belum ada |
| `seeders/DatabaseSeeder.php` | Buat admin HANYA jika belum ada admin |
| `seeders/DemoSeeder.php` | Akun uji supervisor & petugas (manual) |

### `resources/views/`
| File | Fungsi |
|---|---|
| `layouts/app.blade.php` | Layout utama (sidebar, navbar, footer, modal foto) |
| `layouts/guest.blade.php` | Layout login/daftar (desain split navy) |
| `partials/head-assets, sidebar, topbar, alerts` | Bagian layout |
| `components/avatar, stat-card, status-badge, user-status-badge, empty-state` | Komponen Blade |
| `auth/login, register` | Halaman login & pendaftaran |
| `dashboard/index` | Dashboard per role |
| `logbook/index, form, show` | Data, tambah/edit, detail logbook |
| `users/index, form, show` | Kelola pengguna |
| `profile/show, edit, password` | Profil & password |
| `reports/index, pdf` | Laporan & template PDF |
| `dokumentasi/index` | Galeri dokumentasi |
| `monitoring/index` | Monitoring petugas |
| `errors/403, 404, 419, 500` | Halaman error |

File lama `resources/views/dashboard.blade.php` digantikan `dashboard/index.blade.php`.

---

## HAK AKSES PER ROLE

| Fitur | Admin | Petugas | Supervisor |
|---|:-:|:-:|:-:|
| Dashboard | ✔ | ✔ (data sendiri) | ✔ |
| Lihat logbook | semua | milik sendiri | semua |
| Tambah logbook | – | ✔ | – |
| Edit logbook | semua | milik sendiri | – |
| Hapus logbook | ✔ | – | – |
| Upload / hapus foto dokumentasi | ✔ | milik sendiri | – |
| Galeri dokumentasi | ✔ | – | ✔ |
| Monitoring petugas | ✔ | – | ✔ |
| Laporan & PDF | ✔ | – | ✔ |
| Kelola pengguna | ✔ | – | – |
| Profil & ubah password | ✔ | ✔ | ✔ |

Membuka URL yang bukan haknya menghasilkan halaman **403 Akses Ditolak**.

---

## TAHAP 10 — INSTALASI DENGAN XAMPP (WINDOWS)

### Persyaratan
- XAMPP dengan PHP **8.2 atau lebih baru** (cek: `php -v`)
- Composer 2 (https://getcomposer.org)
- Ekstensi PHP aktif di `C:\xampp\php\php.ini` (hapus tanda `;`): `extension=fileinfo`, `extension=gd`, `extension=mbstring`, `extension=openssl`, `extension=pdo_mysql`, `extension=zip`
- Koneksi internet saat membuka aplikasi (Bootstrap, ikon, font & Chart.js dimuat dari CDN)

### Langkah
1. **Backup database lama dulu** — phpMyAdmin → pilih `db_deliriport` → *Export* → *Go*.
2. Ekstrak ZIP ke `C:\xampp\htdocs\Deliriport-Laravel`
3. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
4. Buka CMD:
   ```cmd
   cd C:\xampp\htdocs\Deliriport-Laravel
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
5. Pastikan database `db_deliriport` ada (jika belum, buat lewat phpMyAdmin → *New*, collation `utf8mb4_unicode_ci`, atau import file SQL lama).
6. Periksa struktur database (tidak mengubah apa pun):
   ```cmd
   php artisan deliriport:cek-database
   ```
7. (Opsional, disarankan) backup otomatis:
   ```cmd
   php artisan deliriport:backup
   ```
   File tersimpan di `storage\app\backup\`.
8. Jalankan migration (aman — hanya menambah tabel/kolom yang belum ada):
   ```cmd
   php artisan migrate
   php artisan db:seed
   ```
   `db:seed` hanya membuat akun admin jika **belum ada admin**: username `admin`, password `Admin12345` (segera ganti).
   Akun uji (opsional): `php artisan db:seed --class=DemoSeeder` → `supervisor` / `petugas`, password `Password123`.
9. Bersihkan cache konfigurasi:
   ```cmd
   php artisan optimize:clear
   ```
10. Jalankan aplikasi, pilih salah satu:
    - **Cara A (disarankan):** `php artisan serve` → buka http://127.0.0.1:8000
    - **Cara B (Apache XAMPP):** buka http://localhost/Deliriport-Laravel/public
      (ubah `APP_URL=http://localhost/Deliriport-Laravel/public` di `.env`)

### Jika akun lama tidak bisa login
Password PHP Native dibuat dengan `password_hash()` (bcrypt) sehingga **tetap bisa dipakai** di Laravel. Jika ada akun yang statusnya bukan `aktif`, aktifkan lewat menu *Data Pengguna*.

---

## TAHAP 9 — CARA PENGUJIAN

### Autentikasi & hak akses
1. Login dengan password salah 6x → muncul pesan tunggu (rate limit).
2. Daftar akun petugas baru → login → muncul "menunggu persetujuan Admin".
3. Login Admin → *Data Pengguna* → klik **Setujui** → petugas bisa login.
4. Nonaktifkan petugas saat ia sedang login → klik menu apa pun di akun petugas → otomatis keluar.
5. Login sebagai Petugas, buka `/pengguna` atau `/laporan` → harus **403**.
6. Login sebagai Supervisor, buka `/logbook/tambah` atau `/pengguna` → harus **403**.

### Logbook & dokumentasi (Petugas)
1. *Tambah Logbook* → isi data → seret 2–3 foto JPG/PNG → preview muncul → Simpan.
2. Coba unggah file PDF/EXE yang diganti nama `.jpg` → ditolak.
3. Coba foto > 5 MB → ditolak.
4. Detail logbook → klik foto → muncul preview besar + tombol unduh.
5. Edit logbook → centang "Hapus" pada foto → Simpan → foto hilang dari folder `public/uploads/dokumentasi`.
6. Ganti ID di URL `/logbook/{id}/edit` ke logbook milik petugas lain → **403**.
7. Uji pencarian (kata kunci, `LB-2026-0001`), filter tanggal & status.

### Admin
1. Tambah, edit (termasuk reset password), nonaktifkan, aktifkan, hapus pengguna.
2. Admin tidak bisa menghapus / menonaktifkan diri sendiri; admin terakhir tidak bisa dihapus.
3. Edit logbook petugas mana pun dan pindahkan ke petugas lain; hapus logbook.

### Laporan PDF (Admin/Supervisor)
1. *Laporan* → pilih rentang tanggal, petugas, status → **Tampilkan**.
2. **Cetak PDF** → terbuka di tab baru; periksa: logo di kop, nama instansi, judul di tengah, periode, header tabel biru tua, garis tabel, foto pada baris terkait, tanggal cetak dan "Halaman x dari y" di setiap halaman.
3. **Unduh PDF** → file `Laporan_Logbook_YYYY-MM-DD_sd_YYYY-MM-DD.pdf` terunduh.
4. Matikan "Sertakan foto di PDF" untuk laporan ringkas.

### Profil
1. Edit profil + unggah foto → foto tampil di navbar.
2. Ubah password: password lama salah → ditolak; konfirmasi tidak cocok → ditolak; sama dengan lama → ditolak; benar → berhasil.
3. Petugas mengganti nama → logbook lamanya tetap muncul di *Logbook Saya*.

### Tampilan responsif
Perkecil jendela browser / buka di HP → sidebar berubah menjadi menu tombol ☰, tabel dapat digeser horizontal.

---

## PEMECAHAN MASALAH

| Gejala | Penyebab | Solusi |
|---|---|---|
| `could not find driver` | pdo_mysql belum aktif | Aktifkan `extension=pdo_mysql` di php.ini, restart Apache |
| `No application encryption key` | APP_KEY kosong | `php artisan key:generate` |
| `SQLSTATE[HY000] [1049] Unknown database` | db_deliriport belum dibuat | Buat lewat phpMyAdmin |
| `Table 'users' already exists` | Memakai migration lama | Pakai migration baru dari ZIP ini |
| Halaman 404 di `http://localhost/Deliriport-Laravel/login` | URL tanpa `/public` | Gunakan `.../public/login` atau `php artisan serve` |
| Logo/foto tidak tampil | `.htaccess` lama | Pakai `public/.htaccess` dari ZIP ini |
| `Class "Dompdf\Dompdf" not found` | Library PDF belum terpasang | `composer require dompdf/dompdf` |
| PDF lambat / kehabisan memori | Banyak foto besar | Aktifkan `extension=gd` (foto otomatis diperkecil) atau matikan opsi foto |
| Upload gagal "format tidak diizinkan" | `fileinfo` nonaktif | Aktifkan `extension=fileinfo` |
| 419 Page Expired | Sesi/CSRF kedaluwarsa | Muat ulang halaman lalu kirim ulang |
| Tampilan berantakan (tanpa gaya) | Tidak ada internet (CDN) | Sambungkan internet |

Log error: `storage\logs\laravel.log`
