<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi khusus sistem Deliriport
|--------------------------------------------------------------------------
*/

return [

    // Identitas instansi untuk kop laporan PDF dan tampilan.
    'instansi' => [
        'nama' => env('INSTANSI_NAMA', 'PT ANGKASA PURA INDONESIA'),
        'unit' => env('INSTANSI_UNIT', 'UNIT AIRPORT TECHNICAL'),
        'bandara' => env('INSTANSI_BANDARA', 'BANDAR UDARA SULTAN MAHMUD BADARUDDIN II PALEMBANG'),
        'kota' => env('INSTANSI_KOTA', 'Palembang'),
        'sistem' => 'SISTEM MANAJEMEN LOGBOOK DELIRIPORT',
    ],

    // Logo resmi (folder public/assets).
    'logo' => 'assets/logo-bandara.jpeg',

    // Folder upload di dalam public/ (sama dengan versi PHP Native,
    // sehingga file lama tetap tampil tanpa dipindahkan).
    'upload' => [
        'dokumentasi' => 'uploads/dokumentasi',
        'profil' => 'uploads/profil',
        'maks_dokumentasi_kb' => 5120,  // 5 MB per foto
        'maks_profil_kb' => 2048,       // 2 MB
        'maks_jumlah_foto' => 10,       // per sekali unggah
    ],

    // Lokasi mysqldump untuk perintah backup.
    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
];
