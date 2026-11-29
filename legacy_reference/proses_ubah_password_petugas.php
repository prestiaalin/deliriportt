<?php
session_start();
include "koneksi.php";

// Proteksi: harus login dan role Petugas
if (!isset($_SESSION['id_user']) || strtolower(trim($_SESSION['role'])) !== 'petugas') {
    header("Location: login.php");
    exit();
}

// Pastikan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ubah_password_petugas.php");
    exit();
}

$id_user = $_SESSION['id_user'];

$password_lama = $_POST['password_lama'] ?? '';
$password_baru = $_POST['password_baru'] ?? '';
$konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

// Validasi
if ($password_lama === '' || $password_baru === '' || $konfirmasi_password === '') {
    header("Location: ubah_password_petugas.php?pesan=Semua password wajib diisi");
    exit();
}

// Minimal password 6 karakter
if (strlen($password_baru) < 6) {
    header("Location: ubah_password_petugas.php?pesan=Password baru minimal 6 karakter");
    exit();
}

// Cek konfirmasi password
if ($password_baru !== $konfirmasi_password) {
    header("Location: ubah_password_petugas.php?pesan=Konfirmasi password tidak cocok");
    exit();
}

try {

    // Ambil password lama dari database
    $stmt = $pdo->prepare("
        SELECT password
        FROM users
        WHERE id_user = ?
        LIMIT 1
    ");

    $stmt->execute([$id_user]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: ubah_password_petugas.php?pesan=Data pengguna tidak ditemukan");
        exit();
    }

    // Verifikasi password lama
    if (!password_verify($password_lama, $user['password'])) {
        header("Location: ubah_password_petugas.php?pesan=Password lama salah");
        exit();
    }

    // Password baru tidak boleh sama dengan password lama
    if (password_verify($password_baru, $user['password'])) {
        header("Location: ubah_password_petugas.php?pesan=Password baru tidak boleh sama dengan password lama");
        exit();
    }

    // Hash password baru
    $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

    // Update password
    $stmt = $pdo->prepare("
        UPDATE users
        SET password = ?
        WHERE id_user = ?
    ");

    $stmt->execute([
        $password_hash,
        $id_user
    ]);

    // Catat aktivitas
    catat_aktivitas(
        $pdo,
        (int)$id_user,
        "Mengubah password akun"
    );

    header("Location: profil_petugas.php?pesan=Password berhasil diubah");
    exit();

} catch (PDOException $e) {

    error_log("Gagal mengubah password petugas: " . $e->getMessage());

    header("Location: ubah_password_petugas.php?pesan=Gagal mengubah password");
    exit();
}
?>