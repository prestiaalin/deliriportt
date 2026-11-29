<?php
// koneksi.php - koneksi database memakai PDO ($pdo)
$db_host = 'localhost';
$db_name = 'db_deliriport';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    error_log('Koneksi database gagal: ' . $ex->getMessage());
    die('Koneksi database gagal. Periksa pengaturan di koneksi.php.');
}

// Catat aktivitas ke activity_logs (id_activity, id_user, aktivitas, waktu).
// Jika gagal, proses utama tetap berjalan.
function catat_aktivitas(PDO $pdo, int $id_user, string $aktivitas): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO activity_logs (id_user, aktivitas, waktu) VALUES (?, ?, NOW())');
        $stmt->execute([$id_user, $aktivitas]);
    } catch (PDOException $ex) {
        error_log('Gagal mencatat aktivitas: ' . $ex->getMessage());
    }
}