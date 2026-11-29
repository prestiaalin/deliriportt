<?php

session_start();

require_once "koneksi.php";


if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
    header("Location: login.php?pesan=" . urlencode("Silakan login terlebih dahulu."));
    exit();
}

// Role dibuat tidak sensitif terhadap huruf besar/kecil
$role = strtolower(trim($_SESSION['role']));

if ($role !== 'admin') {
    header("Location: login.php?pesan=" . urlencode("Anda tidak memiliki akses ke halaman Admin."));
    exit();
}


$nama_admin = $_SESSION['nama'] ?? 'Administrator';



$total_logbook = 0;

try {

    $stmt = $pdo->query("
        SELECT COUNT(*) 
        FROM logbook
    ");

    $total_logbook = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log("Gagal mengambil total logbook: " . $e->getMessage());

}



$total_petugas = 0;

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE LOWER(role) = 'petugas'
        AND LOWER(status) = 'aktif'
    ");

    $stmt->execute();

    $total_petugas = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log("Gagal mengambil total petugas: " . $e->getMessage());

}


// =====================================================
// TOTAL AKUN MENUNGGU PERSETUJUAN
// =====================================================

$total_menunggu = 0;

try {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM users
        WHERE LOWER(status) = 'menunggu'
    ");

    $stmt->execute();

    $total_menunggu = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log("Gagal mengambil jumlah akun menunggu: " . $e->getMessage());

}




$logbook_terbaru = [];

try {

    $stmt = $pdo->query("
        SELECT
            id_logbook,
            tanggal,
            aktivitas,
            lokasi,
            petugas,
            status
        FROM logbook
        ORDER BY tanggal DESC, id_logbook DESC
        LIMIT 5
    ");

    $logbook_terbaru = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Gagal mengambil aktivitas logbook: " . $e->getMessage());

}



$aktivitas_sistem = [];

try {

    $stmt = $pdo->query("
        SELECT
            activity_logs.id_activity,
            activity_logs.id_user,
            activity_logs.aktivitas,
            activity_logs.waktu,
            users.nama
        FROM activity_logs
        LEFT JOIN users
            ON activity_logs.id_user = users.id_user
        ORDER BY activity_logs.waktu DESC
        LIMIT 5
    ");

    $aktivitas_sistem = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log("Gagal mengambil aktivitas sistem: " . $e->getMessage());

}




function waktu_terakhir($waktu)
{
    if (!$waktu) {
        return '-';
    }

    $timestamp = strtotime($waktu);

    if (!$timestamp) {
        return $waktu;
    }

    $selisih = time() - $timestamp;

    if ($selisih < 60) {
        return "Baru saja";
    }

    if ($selisih < 3600) {
        $menit = floor($selisih / 60);
        return $menit . " menit yang lalu";
    }

    if ($selisih < 86400) {
        $jam = floor($selisih / 3600);
        return $jam . " jam yang lalu";
    }

    if ($selisih < 604800) {
        $hari = floor($selisih / 86400);
        return $hari . " hari yang lalu";
    }

    return date("d M Y H:i", $timestamp);
}





function tanggal_indonesia($tanggal)
{
    if (!$tanggal) {
        return '-';
    }

    $bulan = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des'
    ];

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return $tanggal;
    }

    $hari = date('d', $timestamp);
    $bulan_angka = date('n', $timestamp);
    $tahun = date('Y', $timestamp);

    return $hari . ' ' . $bulan[$bulan_angka] . ' ' . $tahun;
}


// Tambahan tampilan: memilih warna lencana status (tidak memengaruhi data)
function kelas_status($status)
{
    $s = strtolower(trim((string) $status));

    if (in_array($s, ['selesai', 'disetujui', 'approved', 'aktif', 'done', 'valid'], true)) {
        return 'badge-success';
    }

    if (in_array($s, ['menunggu', 'proses', 'diproses', 'pending', 'draft', 'dikerjakan'], true)) {
        return 'badge-warning';
    }

    if (in_array($s, ['ditolak', 'batal', 'dibatalkan', 'rejected'], true)) {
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

    <title>
        Dashboard Admin - Sistem Manajemen Logbook Deliriport
    </title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Dashboard Admin
           Sidebar tetap, navbar atas, kartu, tabel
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
            --shadow-md: 0 10px 28px rgba(15, 39, 71, 0.10);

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

        /* ==========================================================
           Sidebar (tetap di kiri)
           ========================================================== */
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

        .nav-link svg {
            width: 19px;
            height: 19px;
            flex: 0 0 19px;
        }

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

        /* ==========================================================
           Area utama + navbar atas
           ========================================================== */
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

        .section-title {
            margin-bottom: 14px;
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        /* ==========================================================
           Kartu statistik (3 kartu)
           ========================================================== */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            display: flex;
            flex-direction: column;
            padding: 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            margin-bottom: 16px;
            border-radius: 12px;
        }

        .stat-icon svg { width: 22px; height: 22px; }

        .stat-navy  { color: var(--navy);  background: rgba(15, 39, 71, 0.08); }
        .stat-green { color: var(--green); background: rgba(22, 163, 106, 0.12); }
        .stat-amber { color: #B45309;      background: rgba(245, 158, 11, 0.16); }

        .stat-card h3 {
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
        }

        .stat-value {
            margin: 2px 0 14px;
            font-size: 32px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: var(--navy);
        }

        .stat-link {
            margin-top: auto;
            font-size: 13px;
            font-weight: 600;
            color: var(--green);
        }

        .stat-link::after {
            content: " \2192";
            transition: margin-left .15s ease;
        }

        .stat-link:hover { color: var(--green-600); }
        .stat-link:hover::after { margin-left: 4px; }

        /* ==========================================================
           Kartu umum, tabel, aktivitas
           ========================================================== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.8fr) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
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

        .card-link {
            font-size: 13px;
            font-weight: 600;
            color: var(--green);
        }

        .card-link:hover { color: var(--green-600); text-decoration: underline; }

        .table-wrap { overflow-x: auto; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .data-table th {
            padding: 12px 22px;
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
            padding: 14px 22px;
            vertical-align: middle;
            border-bottom: 1px solid #EEF2F7;
        }

        .data-table tbody tr:last-child td { border-bottom: 0; }
        .data-table tbody tr:hover { background: #F8FAFC; }

        .data-table td.empty {
            padding: 36px 22px;
            text-align: center;
            color: var(--muted);
        }

        /* Lencana status */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 11px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            border-radius: 999px;
        }

        .badge-success { color: #047857; background: #D1FAE5; }
        .badge-warning { color: #B45309; background: #FEF3C7; }
        .badge-danger  { color: #B91C1C; background: #FEE2E2; }
        .badge-neutral { color: #475569; background: #E2E8F0; }

        /* Aktivitas sistem */
        .activity-list { padding: 6px 22px 10px; }

        .activity-item {
            position: relative;
            padding: 14px 0 14px 22px;
            border-bottom: 1px solid #EEF2F7;
        }

        .activity-item:last-child { border-bottom: 0; }

        .activity-item::before {
            content: "";
            position: absolute;
            top: 21px;
            left: 0;
            width: 9px;
            height: 9px;
            background: var(--green);
            border-radius: 50%;
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.15);
        }

        .activity-item strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.45;
            color: var(--navy);
        }

        .activity-item small {
            display: block;
            margin-top: 3px;
            font-size: 12.5px;
            color: var(--muted);
        }

        .empty-text {
            padding: 28px 22px;
            text-align: center;
            color: var(--muted);
        }

        /* Footer */
        .app-footer {
            padding: 18px 32px 22px;
            font-size: 12.5px;
            line-height: 1.7;
            text-align: center;
            color: var(--muted);
            border-top: 1px solid var(--border);
        }

        /* ==========================================================
           Responsif
           ========================================================== */
        @media (max-width: 1280px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease;
                box-shadow: none;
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

        @media (max-width: 768px) {
            .stat-grid { grid-template-columns: 1fr; gap: 14px; }
        }

        @media (max-width: 600px) {
            .user-meta { display: none; }
            .user-chip { padding: 4px; }

            .topbar h1 { font-size: 18px; }

            .data-table th,
            .data-table td { padding: 12px 14px; }

            .card-header { padding: 16px 14px; }
            .activity-list { padding: 4px 14px 8px; }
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

        <a class="nav-link active" href="dashboard_admin.php">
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

        <a class="nav-link" href="data_pengguna_admin.php">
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
                <h1>Dashboard</h1>
                <p class="topbar-sub">
                    Selamat datang, <?php echo htmlspecialchars($nama_admin); ?>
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

        <!-- RINGKASAN SISTEM -->

        <section>

            <h2 class="section-title">
                Ringkasan Sistem
            </h2>

            <div class="stat-grid">


                <div class="stat-card">

                    <div class="stat-icon stat-navy" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        </svg>
                    </div>

                    <h3>
                        Total Logbook
                    </h3>

                    <p class="stat-value">
                        <?php echo number_format($total_logbook); ?>
                    </p>

                    <a class="stat-link" href="data_logbook_admin.php">
                        Lihat Data Logbook
                    </a>

                </div>


                <div class="stat-card">

                    <div class="stat-icon stat-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>

                    <h3>
                        Total Petugas
                    </h3>

                    <p class="stat-value">
                        <?php echo number_format($total_petugas); ?>
                    </p>

                    <a class="stat-link" href="data_pengguna_admin.php">
                        Lihat Pengguna
                    </a>

                </div>


                <div class="stat-card">

                    <div class="stat-icon stat-amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                    </div>

                    <h3>
                        Menunggu Persetujuan
                    </h3>

                    <p class="stat-value">
                        <?php echo number_format($total_menunggu); ?>
                    </p>

                    <a class="stat-link" href="data_pengguna_admin.php">
                        Lihat Pendaftar
                    </a>

                </div>

            </div>

        </section>


        <!-- LOGBOOK TERBARU & AKTIVITAS SISTEM -->

        <section class="dashboard-grid">


            <div class="card">

                <div class="card-header">

                    <h2>
                        Aktivitas Logbook Terbaru
                    </h2>

                    <a class="card-link" href="data_logbook_admin.php">
                        Lihat Semua
                    </a>

                </div>

                <div class="table-wrap">

                    <table class="data-table">

                        <thead>

                            <tr>

                                <th>
                                    Tanggal
                                </th>

                                <th>
                                    Aktivitas
                                </th>

                                <th>
                                    Lokasi
                                </th>

                                <th>
                                    Petugas
                                </th>

                                <th>
                                    Status
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (empty($logbook_terbaru)): ?>

                                <tr>

                                    <td class="empty" colspan="5">
                                        Belum ada data logbook.
                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($logbook_terbaru as $logbook): ?>

                                    <tr>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                tanggal_indonesia($logbook['tanggal'])
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $logbook['aktivitas']
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $logbook['lokasi']
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo htmlspecialchars(
                                                $logbook['petugas']
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <span class="badge <?php echo kelas_status($logbook['status']); ?>">
                                                <?php
                                                echo htmlspecialchars(
                                                    $logbook['status']
                                                );
                                                ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <div class="card">

                <div class="card-header">

                    <h2>
                        Aktivitas Sistem
                    </h2>

                </div>

                <?php if (empty($aktivitas_sistem)): ?>

                    <p class="empty-text">
                        Belum ada aktivitas sistem.
                    </p>

                <?php else: ?>

                    <div class="activity-list">

                        <?php foreach ($aktivitas_sistem as $aktivitas): ?>

                            <div class="activity-item">

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $aktivitas['aktivitas']
                                    );
                                    ?>
                                </strong>

                                <small>

                                    <?php
                                    echo htmlspecialchars(
                                        waktu_terakhir(
                                            $aktivitas['waktu']
                                        )
                                    );
                                    ?>

                                    <?php if (!empty($aktivitas['nama'])): ?>

                                        -
                                        <?php
                                        echo htmlspecialchars(
                                            $aktivitas['nama']
                                        );
                                        ?>

                                    <?php endif; ?>

                                </small>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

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