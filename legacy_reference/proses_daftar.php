<?php

require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: daftar.php");
    exit();
}

// Ambil data dari form
$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
$email = trim($_POST['email'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$unit_kerja = trim($_POST['unit_kerja'] ?? '');

// Validasi data kosong
if (
    $nama === '' ||
    $username === '' ||
    $password === '' ||
    $konfirmasi_password === '' ||
    $email === '' ||
    $no_hp === '' ||
    $unit_kerja === ''
) {
    header("Location: daftar.php?pesan=" . urlencode("Semua data wajib diisi."));
    exit();
}

// Validasi panjang password
if (strlen($password) < 8) {
    header("Location: daftar.php?pesan=" . urlencode("Password minimal 8 karakter."));
    exit();
}

// Validasi konfirmasi password
if ($password !== $konfirmasi_password) {
    header("Location: daftar.php?pesan=" . urlencode("Konfirmasi password tidak sesuai."));
    exit();
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: daftar.php?pesan=" . urlencode("Format email tidak valid."));
    exit();
}

try {

    // Cek username
    $stmt = $pdo->prepare("
        SELECT id_user 
        FROM users 
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->execute([$username]);

    if ($stmt->fetch()) {
        header("Location: daftar.php?pesan=" . urlencode("Username sudah digunakan."));
        exit();
    }

    // Cek email
    $stmt = $pdo->prepare("
        SELECT id_user 
        FROM users 
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        header("Location: daftar.php?pesan=" . urlencode("Email sudah digunakan."));
        exit();
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Role dan status otomatis
    $role = "Petugas";
    $status = "menunggu";

    // Simpan data pengguna
    $stmt = $pdo->prepare("
        INSERT INTO users
        (
            nama,
            username,
            password,
            role,
            status,
            email,
            no_hp,
            unit_kerja,
            created_at
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");

    $stmt->execute([
        $nama,
        $username,
        $password_hash,
        $role,
        $status,
        $email,
        $no_hp,
        $unit_kerja
    ]);

    // Kembali ke halaman login
    header(
        "Location: login.php?pesan=" .
        urlencode("Pendaftaran berhasil. Akun Anda menunggu persetujuan Admin.")
    );
    exit();

} catch (PDOException $ex) {

    error_log("Gagal melakukan pendaftaran: " . $ex->getMessage());

    header(
        "Location: daftar.php?pesan=" .
        urlencode("Pendaftaran gagal. Silakan coba lagi.")
    );
    exit();
}
?>