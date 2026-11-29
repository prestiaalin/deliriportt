<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumentasiController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Deliriport
|--------------------------------------------------------------------------
| Hak akses (2 role):
|   petugas    : dashboard pribadi, tambah/lihat/edit/hapus logbook MILIK SENDIRI,
|                unggah & lihat dokumentasi sendiri, profil
|   supervisor : dashboard keseluruhan, persetujuan & manajemen akun petugas,
|                monitoring logbook semua petugas (boleh mengoreksi data logbook),
|                monitoring dokumentasi, laporan & PDF, profil
*/

Route::get('/', fn () => redirect()->route('dashboard'));

// ---------------- Tamu (belum login) ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.post');
    Route::get('/daftar', [AuthController::class, 'register'])->name('register');
    Route::post('/daftar', [AuthController::class, 'storeRegister'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---------------- Sudah login & akun aktif ----------------
Route::middleware('auth.custom')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil & password (semua role)
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil/foto', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('/profil/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Logbook: daftar & detail (Petugas hanya miliknya, Supervisor semua)
    Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook.index');

    // Tambah logbook: khusus Petugas
    Route::middleware('role:petugas')->group(function () {
        Route::get('/logbook/tambah', [LogbookController::class, 'create'])->name('logbook.create');
        Route::post('/logbook', [LogbookController::class, 'store'])->name('logbook.store');
    });

    Route::get('/logbook/{logbook}', [LogbookController::class, 'show'])
        ->whereNumber('logbook')->name('logbook.show');

    // Edit logbook: Petugas (milik sendiri) & Supervisor (koreksi data) — dicek di controller
    Route::middleware('role:petugas,supervisor')->group(function () {
        Route::get('/logbook/{logbook}/edit', [LogbookController::class, 'edit'])
            ->whereNumber('logbook')->name('logbook.edit');
        Route::put('/logbook/{logbook}', [LogbookController::class, 'update'])
            ->whereNumber('logbook')->name('logbook.update');
    });

    // Hapus logbook & foto: khusus Petugas (milik sendiri, dicek di controller)
    Route::middleware('role:petugas')->group(function () {
        Route::delete('/logbook/{logbook}', [LogbookController::class, 'destroy'])
            ->whereNumber('logbook')->name('logbook.destroy');
        Route::delete('/dokumentasi/{dokumentasi}', [DokumentasiController::class, 'destroy'])
            ->whereNumber('dokumentasi')->name('dokumentasi.destroy');
    });

    // Dokumentasi: Petugas (miliknya) & Supervisor (semua)
    Route::get('/dokumentasi', [DokumentasiController::class, 'index'])->name('dokumentasi.index');

    // Khusus Supervisor: laporan, monitoring, persetujuan & manajemen akun petugas
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/pratinjau', [ReportController::class, 'preview'])->name('reports.preview');
        Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        Route::prefix('petugas')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/persetujuan', [UserController::class, 'approvals'])->name('approvals');
            Route::get('/{user}', [UserController::class, 'show'])->whereNumber('user')->name('show');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->whereNumber('user')->name('update');
            Route::patch('/{user}/status', [UserController::class, 'updateStatus'])->whereNumber('user')->name('status');
            Route::delete('/{user}/tolak', [UserController::class, 'reject'])->whereNumber('user')->name('reject');
        });
    });
});
