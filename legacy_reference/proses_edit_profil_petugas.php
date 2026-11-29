<?php
session_start();
include "koneksi.php";

// Proteksi: harus login dan role Petugas
if (!isset($_SESSION['id_user']) || strtolower(trim($_SESSION['role'])) !== 'petugas') {
    header("Location: login.php");
    exit();
}

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profil_petugas.php");
    exit();
}

$id_user   = $_SESSION['id_user'];
$nama      = trim($_POST['nama'] ?? '');
$email     = trim($_POST['email'] ?? '');
$no_hp     = trim($_POST['no_hp'] ?? '');
$unit_kerja = trim($_POST['unit_kerja'] ?? '');

// Validasi nama
if ($nama === '') {
    header("Location: edit_profil_petugas.php?pesan=Nama tidak boleh kosong");
    exit();
}

// Validasi email jika diisi
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: edit_profil_petugas.php?pesan=Format email tidak valid");
    exit();
}

try {

    // Ambil data lama untuk mencatat perubahan
    $stmt = $pdo->prepare("
        SELECT nama, email, no_hp, unit_kerja
        FROM users
        WHERE id_user = ?
        LIMIT 1
    ");
    $stmt->execute([$id_user]);
    $data_lama = $stmt->fetch();

    if (!$data_lama) {
        header("Location: profil_petugas.php?pesan=Data pengguna tidak ditemukan");
        exit();
    }

    // Update profil
    $stmt = $pdo->prepare("
        UPDATE users
        SET
            nama = ?,
            email = ?,
            no_hp = ?,
            unit_kerja = ?
        WHERE id_user = ?
    ");

    $stmt->execute([
        $nama,
        $email !== '' ? $email : null,
        $no_hp !== '' ? $no_hp : null,
        $unit_kerja !== '' ? $unit_kerja : null,
        $id_user
    ]);

    // Update nama di session
    $_SESSION['nama'] = $nama;

    // Catat aktivitas
    catat_aktivitas(
        $pdo,
        (int)$id_user,
        "Mengubah profil pengguna"
    );

    header("Location: profil_petugas.php?pesan=Profil berhasil diperbarui");
    exit();

} catch (PDOException $e) {

    error_log("Gagal mengubah profil petugas: " . $e->getMessage());

    header("Location: edit_profil_petugas.php?pesan=Gagal memperbarui profil");
    exit();
}
?>