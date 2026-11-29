<?php
session_start();
include "koneksi.php";

// =====================================================
// CEK LOGIN
// =====================================================

if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role'])
) {
    header("Location: login.php");
    exit();
}

// =====================================================
// CEK ROLE PETUGAS
// =====================================================

$role = strtolower(trim($_SESSION['role']));

if ($role !== 'petugas') {
    header("Location: login.php");
    exit();
}

// =====================================================
// DATA PETUGAS
// =====================================================

$id_user = (int) $_SESSION['id_user'];
$nama_petugas = $_SESSION['nama'] ?? '';


// =====================================================
// AMBIL ID LOGBOOK
// =====================================================

$id_logbook = $_GET['id'] ?? '';

if (!is_numeric($id_logbook)) {
    header("Location: data_logbook_petugas.php?pesan=ID logbook tidak valid");
    exit();
}

$id_logbook = (int) $id_logbook;


// =====================================================
// AMBIL DATA LOGBOOK
// PETUGAS HANYA BISA MELIHAT MILIKNYA SENDIRI
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id_logbook,
        tanggal,
        aktivitas,
        lokasi,
        petugas,
        status
    FROM logbook
    WHERE id_logbook = ?
    AND petugas = ?
    LIMIT 1
");

$stmt->execute([
    $id_logbook,
    $nama_petugas
]);

$logbook = $stmt->fetch();


// =====================================================
// JIKA DATA TIDAK DITEMUKAN
// =====================================================

if (!$logbook) {
    header("Location: data_logbook_petugas.php?pesan=Data logbook tidak ditemukan");
    exit();
}


// =====================================================
// BUAT KODE ID LOGBOOK
// CONTOH: LB-2026-0182
// =====================================================

$tahun_logbook = date('Y', strtotime($logbook['tanggal']));

$kode_logbook =
    'LB-' .
    $tahun_logbook .
    '-' .
    str_pad($logbook['id_logbook'], 4, '0', STR_PAD_LEFT);


// =====================================================
// AMBIL DOKUMENTASI
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id_dokumentasi,
        nama_file
    FROM dokumentasi
    WHERE id_logbook = ?
    ORDER BY id_dokumentasi ASC
");

$stmt->execute([$id_logbook]);

$dokumentasi = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Detail Logbook Petugas - Logbook Deliriport
    </title>

</head>


<body>


<!-- =====================================================
     HEADER
     ===================================================== -->

<header>

    <h1>
        Sistem Manajemen Logbook Deliriport
    </h1>

    <p>
        Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang
    </p>

</header>


<hr>


<!-- =====================================================
     NAVIGASI
     ===================================================== -->

<nav>

    <a href="dashboard_petugas.php">
        Dashboard
    </a>

    |

    <a href="data_logbook_petugas.php">
        Data Logbook
    </a>

    |

    <a href="profil_petugas.php">
        Profil
    </a>

    |

    <a href="logout.php">
        Logout
    </a>

</nav>


<hr>


<!-- =====================================================
     JUDUL HALAMAN
     ===================================================== -->

<h2>
    Detail Logbook
</h2>


<p>
    <a href="data_logbook_petugas.php">
        ← Kembali ke Data Logbook
    </a>
</p>


<hr>


<!-- =====================================================
     INFORMASI LOGBOOK
     ===================================================== -->

<h3>
    Informasi Logbook
</h3>


<table
    border="1"
    cellpadding="8"
    cellspacing="0"
>

    <tr>

        <td>
            <strong>ID Logbook</strong>
        </td>

        <td>
            <?= htmlspecialchars($kode_logbook) ?>
        </td>

    </tr>


    <tr>

        <td>
            <strong>Tanggal</strong>
        </td>

        <td>
            <?= htmlspecialchars($logbook['tanggal']) ?>
        </td>

    </tr>


    <tr>

        <td>
            <strong>Petugas</strong>
        </td>

        <td>
            <?= htmlspecialchars($logbook['petugas']) ?>
        </td>

    </tr>


    <tr>

        <td>
            <strong>Aktivitas</strong>
        </td>

        <td>
            <?= nl2br(htmlspecialchars($logbook['aktivitas'])) ?>
        </td>

    </tr>


    <tr>

        <td>
            <strong>Lokasi</strong>
        </td>

        <td>
            <?= htmlspecialchars($logbook['lokasi']) ?>
        </td>

    </tr>


    <tr>

        <td>
            <strong>Status</strong>
        </td>

        <td>
            <?= htmlspecialchars($logbook['status']) ?>
        </td>

    </tr>

</table>


<br>


<!-- =====================================================
     DOKUMENTASI
     ===================================================== -->

<h3>
    Dokumentasi Kegiatan
</h3>


<?php if (!empty($dokumentasi)): ?>


    <?php foreach ($dokumentasi as $foto): ?>

        <?php

        $nama_file = basename($foto['nama_file']);

        $path_foto = "uploads/dokumentasi/" . $nama_file;

        ?>


        <div style="margin-bottom: 20px;">

            <p>

                <strong>
                    Dokumentasi:
                </strong>

                <?= htmlspecialchars($nama_file) ?>

            </p>


            <img
                src="<?= htmlspecialchars($path_foto) ?>"
                alt="Dokumentasi Logbook"
                width="300"
            >

        </div>


    <?php endforeach; ?>


<?php else: ?>


    <p>
        Belum ada dokumentasi kegiatan.
    </p>


<?php endif; ?>


<hr>


<!-- =====================================================
     AKSI
     ===================================================== -->

<p>

    <a href="edit_logbook_petugas.php?id=<?= urlencode($logbook['id_logbook']) ?>">
        Edit Logbook
    </a>

    |

    <a href="data_logbook_petugas.php">
        Kembali ke Data Logbook
    </a>

</p>


</body>

</html>