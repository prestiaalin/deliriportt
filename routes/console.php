<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;

Artisan::command('about-deliriport', function () {
    $this->comment('Deliriport (DeliTrack) Laravel siap digunakan.');
})->purpose('Informasi singkat aplikasi');

/*
| Memeriksa struktur database lama terhadap kolom yang dipakai aplikasi.
| Jalankan SEBELUM migrate: php artisan deliriport:cek-database
*/
Artisan::command('deliriport:cek-database', function () {
    $harus = [
        'users' => ['id_user', 'nama', 'username', 'password', 'role', 'status', 'email', 'no_hp', 'unit_kerja', 'foto', 'remember_token'],
        'logbook' => ['id_logbook', 'tanggal', 'aktivitas', 'lokasi', 'petugas', 'status'],
        'dokumentasi' => ['id_dokumentasi', 'id_logbook', 'nama_file'],
        'activity_logs' => ['id_activity', 'id_user', 'aktivitas', 'waktu'],
    ];

    try {
        DB::connection()->getPdo();
        $this->info('Terhubung ke database: '.DB::connection()->getDatabaseName());
    } catch (\Throwable $e) {
        $this->error('Gagal terhubung ke database: '.$e->getMessage());

        return 1;
    }

    $baris = [];
    foreach ($harus as $tabel => $kolom) {
        if (! Schema::hasTable($tabel)) {
            $baris[] = [$tabel, '-', 'TABEL BELUM ADA (akan dibuat oleh migrate)'];
            continue;
        }
        $ada = Schema::getColumnListing($tabel);
        foreach ($kolom as $k) {
            $baris[] = [$tabel, $k, in_array($k, $ada, true) ? 'OK' : 'BELUM ADA'];
        }
        $baris[] = [$tabel, '(jumlah data)', DB::table($tabel)->count().' baris'];
    }
    $this->table(['Tabel', 'Kolom', 'Keterangan'], $baris);

    if (Schema::hasTable('logbook')) {
        $status = DB::table('logbook')->select('status', DB::raw('COUNT(*) as jml'))->groupBy('status')->get();
        $this->line('Nilai status logbook di database:');
        foreach ($status as $s) {
            $this->line('  - '.var_export($s->status, true).' : '.$s->jml);
        }
    }
    if (Schema::hasTable('users')) {
        $this->line('Nilai role pengguna: '.DB::table('users')->distinct()->pluck('role')->implode(', '));
    }

    return 0;
})->purpose('Periksa struktur database db_deliriport');

/*
| Backup database ke storage/app/backup menggunakan mysqldump XAMPP.
| Jalankan: php artisan deliriport:backup
*/
Artisan::command('deliriport:backup', function () {
    $c = config('database.connections.'.config('database.default'));
    $folder = storage_path('app/backup');
    if (! is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $file = $folder.DIRECTORY_SEPARATOR.$c['database'].'_'.now()->format('Ymd_His').'.sql';

    $perintah = [
        config('deliriport.mysqldump'),
        '--host='.$c['host'],
        '--port='.$c['port'],
        '--user='.$c['username'],
        '--routines', '--single-transaction', '--default-character-set=utf8mb4',
        '--result-file='.$file,
        $c['database'],
    ];
    if (($c['password'] ?? '') !== '') {
        array_splice($perintah, 4, 0, ['--password='.$c['password']]);
    }

    $hasil = Process::timeout(300)->run($perintah);

    if ($hasil->failed()) {
        $this->error('Backup gagal: '.trim($hasil->errorOutput()));
        $this->line('Periksa MYSQLDUMP_PATH di file .env, atau backup melalui phpMyAdmin > Export.');

        return 1;
    }

    $this->info('Backup berhasil: '.$file);

    return 0;
})->purpose('Backup database ke storage/app/backup');
