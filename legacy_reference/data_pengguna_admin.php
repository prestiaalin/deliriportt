<?php
session_start();
require_once 'koneksi.php';

/* =====================================================
   CEK LOGIN
   ===================================================== */

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

/* Cek role admin */
if (strtolower(trim($_SESSION['role'])) !== 'admin') {
    header("Location: login.php");
    exit();
}

$id_admin = (int) $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'] ?? 'Administrator';


/* =====================================================
   PROSES AKSI USER
   ===================================================== */

if (isset($_GET['aksi']) && isset($_GET['id'])) {

    $aksi = $_GET['aksi'];
    $id_user = (int) $_GET['id'];

    /* Jangan izinkan admin menghapus dirinya sendiri */
    if ($id_user == $id_admin && $aksi == 'hapus') {
        header("Location: data_pengguna_admin.php?pesan=tidak_boleh");
        exit();
    }

    /* Ambil data user */
    $stmt = $pdo->prepare("
        SELECT id_user, nama, username, role, status
        FROM users
        WHERE id_user = ?
    ");

    $stmt->execute([$id_user]);

    $user = $stmt->fetch();

    if ($user) {

        /* AKTIFKAN */

        if ($aksi == 'aktifkan') {

            $stmt = $pdo->prepare("
                UPDATE users
                SET status = 'aktif'
                WHERE id_user = ?
            ");

            $stmt->execute([$id_user]);

            catat_aktivitas(
                $pdo,
                $id_admin,
                "Mengaktifkan pengguna " . $user['username']
            );

            header("Location: data_pengguna_admin.php?pesan=aktif");
            exit();
        }


        /* NONAKTIFKAN */

        elseif ($aksi == 'nonaktifkan') {

            if ($id_user != $id_admin) {

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET status = 'nonaktif'
                    WHERE id_user = ?
                ");

                $stmt->execute([$id_user]);

                catat_aktivitas(
                    $pdo,
                    $id_admin,
                    "Menonaktifkan pengguna " . $user['username']
                );
            }

            header("Location: data_pengguna_admin.php?pesan=nonaktif");
            exit();
        }


        /* SETUJUI PENDAFTARAN */

        elseif ($aksi == 'setujui') {

            $stmt = $pdo->prepare("
                UPDATE users
                SET status = 'aktif'
                WHERE id_user = ?
            ");

            $stmt->execute([$id_user]);

            catat_aktivitas(
                $pdo,
                $id_admin,
                "Menyetujui pengguna " . $user['username']
            );

            header("Location: data_pengguna_admin.php?pesan=setujui");
            exit();
        }


        /* HAPUS USER */

        elseif ($aksi == 'hapus') {

            try {

                $stmt = $pdo->prepare("
                    DELETE FROM users
                    WHERE id_user = ?
                ");

                $stmt->execute([$id_user]);

                catat_aktivitas(
                    $pdo,
                    $id_admin,
                    "Menghapus pengguna " . $user['username']
                );

                header("Location: data_pengguna_admin.php?pesan=hapus");
                exit();

            } catch (PDOException $e) {

                header("Location: data_pengguna_admin.php?pesan=gagal_hapus");
                exit();
            }
        }
    }
}


/* =====================================================
   PENCARIAN
   ===================================================== */

$cari = trim($_GET['cari'] ?? '');


/* =====================================================
   AMBIL DATA USER
   ===================================================== */

$sql = "
    SELECT
        id_user,
        nama,
        username,
        role,
        status,
        email,
        no_hp,
        unit_kerja,
        created_at
    FROM users
    WHERE 1=1
";

$params = [];

if ($cari !== '') {

    $sql .= "
        AND (
            nama LIKE ?
            OR username LIKE ?
        )
    ";

    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

$sql .= " ORDER BY id_user ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();


/* =====================================================
   PESAN NOTIFIKASI (tampilan)
   ===================================================== */

$daftar_pesan = [
    'aktif'       => ['success', 'Pengguna berhasil diaktifkan.'],
    'nonaktif'    => ['success', 'Pengguna berhasil dinonaktifkan.'],
    'setujui'     => ['success', 'Pengguna berhasil disetujui.'],
    'hapus'       => ['success', 'Pengguna berhasil dihapus.'],
    'gagal_hapus' => ['danger',  'Pengguna tidak dapat dihapus karena masih memiliki relasi data.'],
    'tidak_boleh' => ['danger',  'Admin yang sedang login tidak dapat dihapus.'],
];

$pesan_key = $_GET['pesan'] ?? '';
$pesan_tampil = $daftar_pesan[$pesan_key] ?? null;


/* =====================================================
   FUNGSI TAMPILAN
   ===================================================== */

function tanggal_indonesia($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return $tanggal;
    }

    return date('d', $timestamp) . ' ' . $bulan[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function kelas_status($status)
{
    $s = strtolower(trim((string) $status));

    if (in_array($s, ['aktif', 'selesai', 'disetujui', 'approved'], true)) {
        return 'badge-success';
    }

    if (in_array($s, ['menunggu', 'proses', 'pending'], true)) {
        return 'badge-warning';
    }

    if (in_array($s, ['nonaktif', 'ditolak', 'batal', 'rejected'], true)) {
        return 'badge-danger';
    }

    return 'badge-neutral';
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pengguna - Logbook Deliriport</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Data Pengguna Admin
           Gaya sama dengan Dashboard Admin
           ========================================================== */

        :root {
            --navy: #0F2747;
            --navy-700: #16345F;
            --navy-900: #0A1B33;
            --green: #16A36A;
            --green-600: #0E8C5A;
            --green-light: #2ECC8F;
            --white: #FFFFFF;
            --bg: #F4F7FB;
            --text: #1E293B;
            --muted: #64748B;
            --border: #E2E8F0;

            --sidebar-w: 260px;
            --topbar-h: 72px;
            --radius: 16px;
            --shadow-sm: 0 1px 2px rgba(15, 39, 71, 0.05), 0 4px 14px rgba(15, 39, 71, 0.05);

            --font: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            font-family: var(--font);
            font-size: 15px;
            line-height: 1.6;
            color: var(--text);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, p { margin: 0; }

        a { color: var(--green); text-decoration: none; }

        /* ===== Sidebar ===== */
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 60;
            display: flex;
            flex-direction: column;
            width: var(--sidebar-w);
            padding: 22px 14px 18px;
            color: var(--white);
            overflow-y: auto;
            background:
                radial-gradient(circle at 100% 0%, rgba(22, 163, 106, 0.18), transparent 45%),
                linear-gradient(170deg, var(--navy-700) 0%, var(--navy) 50%, var(--navy-900) 100%);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 4px 10px 22px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.10);
        }

        .sidebar-brand .mark {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border-radius: 12px;
            box-shadow: 0 8px 18px rgba(22, 163, 106, 0.35);
        }

        .sidebar-brand .mark svg { width: 22px; height: 22px; }

        .sidebar-brand strong {
            display: block;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.02em;
        }

        .sidebar-brand strong span { color: var(--green-light); }

        .sidebar-brand small {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.60);
        }

        .nav-label {
            padding: 14px 14px 8px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.40);
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            margin-bottom: 3px;
            font-size: 14px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.72);
            border-radius: 10px;
            transition: background .15s ease, color .15s ease;
        }

        .nav-link svg { width: 19px; height: 19px; flex: 0 0 19px; }

        .nav-link:hover {
            color: var(--white);
            background: rgba(255, 255, 255, 0.07);
        }

        .nav-link.active {
            color: var(--white);
            background: rgba(22, 163, 106, 0.20);
            box-shadow: inset 3px 0 0 var(--green-light);
        }

        .nav-link.active svg { color: var(--green-light); }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.10);
        }

        .nav-link.logout:hover {
            color: #FECACA;
            background: rgba(220, 38, 38, 0.16);
        }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            z-index: 55;
            display: none;
            background: rgba(10, 27, 51, 0.55);
        }

        /* ===== Area utama + navbar atas ===== */
        .main-wrap {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin-left: var(--sidebar-w);
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            height: var(--topbar-h);
            padding: 0 32px;
            background: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(10px);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .menu-btn {
            display: none;
            place-items: center;
            width: 40px;
            height: 40px;
            padding: 0;
            color: var(--navy);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            cursor: pointer;
        }

        .menu-btn svg { width: 20px; height: 20px; }

        .topbar h1 {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .topbar-sub {
            font-size: 13px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px 6px 6px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 999px;
        }

        .avatar {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            font-size: 15px;
            font-weight: 700;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border-radius: 50%;
        }

        .user-meta strong {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.2;
            color: var(--navy);
        }

        .user-meta span {
            display: block;
            font-size: 11.5px;
            color: var(--muted);
        }

        .content {
            flex: 1;
            padding: 28px 32px;
        }

        .page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 20px;
        }

        .page-head h2 {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--navy);
        }

        .page-head p {
            margin-top: 2px;
            font-size: 14px;
            color: var(--muted);
        }

        /* ===== Notifikasi ===== */
        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            border-radius: 12px;
            border: 1px solid transparent;
        }

        .alert svg { width: 18px; height: 18px; flex: 0 0 18px; }

        .alert-success { color: #047857; background: #ECFDF5; border-color: #A7F3D0; }
        .alert-danger  { color: #B91C1C; background: #FEF2F2; border-color: #FECACA; }

        /* ===== Kartu, filter, tabel ===== */
        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
        }

        .card-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        .count-pill {
            padding: 3px 11px;
            font-size: 12px;
            font-weight: 600;
            color: var(--navy);
            background: rgba(15, 39, 71, 0.08);
            border-radius: 999px;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding: 18px 22px;
        }

        .filter-form .field-search {
            position: relative;
            flex: 1 1 280px;
        }

        .filter-form .field-search svg {
            position: absolute;
            top: 50%;
            left: 14px;
            width: 18px;
            height: 18px;
            color: var(--muted);
            transform: translateY(-50%);
            pointer-events: none;
        }

        .filter-form input[type="text"] {
            width: 100%;
            height: 44px;
            padding: 0 14px 0 42px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .filter-form input[type="text"]:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.14);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 44px;
            padding: 0 20px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            border-radius: 10px;
            transition: background .15s ease, transform .15s ease;
        }

        .btn svg { width: 18px; height: 18px; }

        .btn-primary {
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            box-shadow: 0 6px 14px rgba(22, 163, 106, 0.25);
        }

        .btn-primary:hover { transform: translateY(-1px); color: var(--white); }

        .btn-ghost {
            color: var(--muted);
            background: var(--white);
            border-color: var(--border);
        }

        .btn-ghost:hover { color: var(--navy); background: var(--bg); }

        .table-wrap { overflow-x: auto; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .data-table th {
            padding: 12px 18px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-align: left;
            text-transform: uppercase;
            white-space: nowrap;
            color: var(--muted);
            background: #F8FAFC;
            border-bottom: 1px solid var(--border);
        }

        .data-table td {
            padding: 14px 18px;
            vertical-align: middle;
            border-bottom: 1px solid #EEF2F7;
        }

        .data-table tbody tr:last-child td { border-bottom: 0; }
        .data-table tbody tr:hover { background: #F8FAFC; }

        .data-table td.empty {
            padding: 40px 22px;
            text-align: center;
            color: var(--muted);
        }

        .nowrap { white-space: nowrap; }
        .col-id { font-weight: 600; color: var(--navy); white-space: nowrap; }
        .col-name { font-weight: 600; color: var(--navy); }

        /* Lencana */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 11px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            text-transform: capitalize;
            border-radius: 999px;
        }

        .badge-success { color: #047857; background: #D1FAE5; }
        .badge-warning { color: #B45309; background: #FEF3C7; }
        .badge-danger  { color: #B91C1C; background: #FEE2E2; }
        .badge-neutral { color: #475569; background: #E2E8F0; }
        .badge-role    { color: var(--navy); background: rgba(15, 39, 71, 0.08); }

        /* Tombol aksi */
        .actions { display: flex; flex-wrap: wrap; gap: 6px; }

        .action-btn {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            border-radius: 8px;
            transition: background .15s ease;
        }

        .action-edit    { color: var(--navy);      background: rgba(15, 39, 71, 0.07); }
        .action-edit:hover { background: rgba(15, 39, 71, 0.13); }

        .action-success { color: var(--green-600); background: rgba(22, 163, 106, 0.12); }
        .action-success:hover { background: rgba(22, 163, 106, 0.22); }

        .action-warning { color: #B45309; background: rgba(245, 158, 11, 0.16); }
        .action-warning:hover { background: rgba(245, 158, 11, 0.28); }

        .action-danger  { color: #B91C1C; background: rgba(220, 38, 38, 0.10); }
        .action-danger:hover { background: rgba(220, 38, 38, 0.18); }

        /* Footer */
        .app-footer {
            padding: 18px 32px 22px;
            font-size: 12.5px;
            line-height: 1.7;
            text-align: center;
            color: var(--muted);
            border-top: 1px solid var(--border);
        }

        /* ===== Responsif ===== */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease;
            }

            .sidebar.open {
                transform: translateX(0);
                box-shadow: 0 0 40px rgba(5, 14, 30, 0.45);
            }

            .sidebar-overlay.show { display: block; }

            .main-wrap { margin-left: 0; }

            .menu-btn { display: grid; }

            .topbar { padding: 0 20px; }
            .content { padding: 22px 20px; }
            .app-footer { padding: 16px 20px 20px; }
        }

        @media (max-width: 600px) {
            .user-meta { display: none; }
            .user-chip { padding: 4px; }

            .topbar h1 { font-size: 18px; }

            .filter-form { padding: 16px 14px; }
            .filter-form .btn { flex: 1 1 auto; }

            .data-table th,
            .data-table td { padding: 12px 14px; }

            .card-header { padding: 16px 14px; }
        }
    </style>

</head>

<body>


<!-- =====================================================
     SIDEBAR
     ===================================================== -->

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">

        <div class="mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>
            </svg>
        </div>

        <div>
            <strong>Deli<span>Track</span></strong>
            <small>Sistem Manajemen Logbook</small>
        </div>

    </div>

    <nav>

        <div class="nav-label">Menu Utama</div>

        <a class="nav-link" href="dashboard_admin.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <a class="nav-link" href="data_logbook_admin.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            Data Logbook
        </a>

        <a class="nav-link active" href="data_pengguna_admin.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            Data Pengguna
        </a>

        <div class="nav-label">Akun</div>

        <a class="nav-link" href="profil_admin.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            Profil
        </a>

    </nav>

    <div class="sidebar-footer">

        <a class="nav-link logout" href="logout.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <path d="M16 17l5-5-5-5"/>
                <path d="M21 12H9"/>
            </svg>
            Logout
        </a>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>


<!-- =====================================================
     KONTEN UTAMA
     ===================================================== -->

<div class="main-wrap">

    <!-- NAVBAR ATAS -->

    <header class="topbar">

        <div class="topbar-left">

            <button type="button" class="menu-btn" id="menuBtn" aria-label="Buka menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12h18"/>
                    <path d="M3 6h18"/>
                    <path d="M3 18h18"/>
                </svg>
            </button>

            <div>
                <h1>Data Pengguna</h1>
                <p class="topbar-sub">
                    Login sebagai: <?php echo htmlspecialchars($nama_admin); ?>
                </p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?php echo htmlspecialchars(strtoupper(substr($nama_admin, 0, 1))); ?>
            </div>

            <div class="user-meta">
                <strong><?php echo htmlspecialchars($nama_admin); ?></strong>
                <span>Admin</span>
            </div>

        </div>

    </header>


    <main class="content">

        <!-- JUDUL HALAMAN + TOMBOL TAMBAH -->

        <section class="page-head">

            <div>
                <h2>Data Pengguna</h2>
                <p>Kelola pengguna sistem Logbook Deliriport.</p>
            </div>

            <a class="btn btn-primary" href="tambah_pengguna_admin.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                </svg>
                Tambah User
            </a>

        </section>


        <!-- PESAN -->

        <?php if ($pesan_tampil): ?>

            <div class="alert alert-<?php echo $pesan_tampil[0]; ?>" role="alert">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($pesan_tampil[0] === 'success'): ?>
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M8 12l3 3 5-6"/>
                    <?php else: ?>
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 8v4"/>
                        <path d="M12 16h.01"/>
                    <?php endif; ?>
                </svg>

                <?php echo htmlspecialchars($pesan_tampil[1]); ?>

            </div>

        <?php endif; ?>


        <!-- PENCARIAN -->

        <section class="card">

            <form class="filter-form" method="GET" action="data_pengguna_admin.php">

                <div class="field-search">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="M21 21l-4.3-4.3"/>
                    </svg>

                    <input
                        type="text"
                        name="cari"
                        value="<?php echo htmlspecialchars($cari); ?>"
                        placeholder="Cari nama / username"
                    >

                </div>

                <button type="submit" class="btn btn-primary">
                    Cari
                </button>

                <?php if ($cari !== ''): ?>

                    <a class="btn btn-ghost" href="data_pengguna_admin.php">
                        Reset
                    </a>

                <?php endif; ?>

            </form>

        </section>


        <!-- TABEL DATA PENGGUNA -->

        <section class="card">

            <div class="card-header">

                <h2>Daftar Pengguna</h2>

                <span class="count-pill">
                    <?php echo number_format(count($users)); ?> pengguna
                </span>

            </div>

            <div class="table-wrap">

                <table class="data-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <th>Unit Kerja</th>
                            <th>Status</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($users) > 0): ?>

                            <?php foreach ($users as $user): ?>

                                <tr>

                                    <td class="col-id">
                                        <?php echo htmlspecialchars($user['id_user']); ?>
                                    </td>

                                    <td class="col-name">
                                        <?php echo htmlspecialchars($user['nama']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </td>

                                    <td>
                                        <span class="badge badge-role">
                                            <?php echo htmlspecialchars($user['role']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['email'] ?? '-'); ?>
                                    </td>

                                    <td class="nowrap">
                                        <?php echo htmlspecialchars($user['no_hp'] ?? '-'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['unit_kerja'] ?? '-'); ?>
                                    </td>

                                    <td>
                                        <span class="badge <?php echo kelas_status($user['status']); ?>">
                                            <?php echo htmlspecialchars($user['status']); ?>
                                        </span>
                                    </td>

                                    <td class="nowrap">
                                        <?php echo htmlspecialchars(tanggal_indonesia($user['created_at'])); ?>
                                    </td>

                                    <td>

                                        <div class="actions">

                                            <a
                                                class="action-btn action-edit"
                                                href="edit_pengguna_admin.php?id=<?php echo $user['id_user']; ?>"
                                            >
                                                Edit
                                            </a>

                                            <?php if ($user['status'] == 'aktif'): ?>

                                                <a
                                                    class="action-btn action-warning"
                                                    href="data_pengguna_admin.php?aksi=nonaktifkan&id=<?php echo $user['id_user']; ?>"
                                                    onclick="return confirm('Yakin ingin menonaktifkan pengguna ini?');"
                                                >
                                                    Nonaktifkan
                                                </a>

                                            <?php elseif ($user['status'] == 'nonaktif'): ?>

                                                <a
                                                    class="action-btn action-success"
                                                    href="data_pengguna_admin.php?aksi=aktifkan&id=<?php echo $user['id_user']; ?>"
                                                >
                                                    Aktifkan
                                                </a>

                                            <?php elseif ($user['status'] == 'menunggu'): ?>

                                                <a
                                                    class="action-btn action-success"
                                                    href="data_pengguna_admin.php?aksi=setujui&id=<?php echo $user['id_user']; ?>"
                                                >
                                                    Setujui
                                                </a>

                                            <?php endif; ?>

                                            <?php if ($user['id_user'] != $id_admin): ?>

                                                <a
                                                    class="action-btn action-danger"
                                                    href="data_pengguna_admin.php?aksi=hapus&id=<?php echo $user['id_user']; ?>"
                                                    onclick="return confirm('Yakin ingin menghapus pengguna ini?');"
                                                >
                                                    Hapus
                                                </a>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td class="empty" colspan="10">
                                    Tidak ada data pengguna.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>


    <footer class="app-footer">

        <p>
            Sistem Manajemen Logbook Deliriport
        </p>

        <p>
            Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang
        </p>

    </footer>

</div>


<script>
    // Buka/tutup sidebar pada layar kecil (hanya tampilan)
    (function () {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        var btn     = document.getElementById('menuBtn');

        function toggle(buka) {
            sidebar.classList.toggle('open', buka);
            overlay.classList.toggle('show', buka);
        }

        btn.addEventListener('click', function () {
            toggle(!sidebar.classList.contains('open'));
        });

        overlay.addEventListener('click', function () {
            toggle(false);
        });
    })();
</script>

</body>

</html>