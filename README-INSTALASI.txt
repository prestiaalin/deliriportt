DELIRIPORT (DeliTrack) - LARAVEL 12 + BOOTSTRAP 5 + MYSQL
=========================================================
Panduan lengkap, hasil audit, daftar file & cara pengujian: PANDUAN-DELIRIPORT.md

RINGKAS (XAMPP, Windows)
1. Backup db_deliriport lewat phpMyAdmin > Export.
2. Ekstrak ke C:\xampp\htdocs\Deliriport-Laravel, nyalakan Apache & MySQL.
3. CMD di folder proyek:
     composer install
     copy .env.example .env
     php artisan key:generate
     php artisan deliriport:cek-database
     php artisan migrate
     php artisan db:seed
     php artisan optimize:clear
     php artisan serve
4. Buka http://127.0.0.1:8000
   (atau via Apache: http://localhost/Deliriport-Laravel/public)

AKUN ADMIN AWAL (hanya dibuat jika belum ada admin di database)
Username: admin | Password: Admin12345  -> segera ganti.

CATATAN
- Migration aman untuk database lama: tabel yang sudah ada tidak dibuat ulang,
  hanya kolom users.foto / remember_token / created_at yang ditambah bila belum ada.
- Foto dokumentasi & profil tetap di public/uploads (sama seperti PHP Native).
- legacy_reference berisi kode PHP Native asli sebagai pembanding (akses web diblokir).
- Log error: storage/logs/laravel.log
