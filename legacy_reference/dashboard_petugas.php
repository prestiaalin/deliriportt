<?php

session_start();

require_once "koneksi.php";


/* =====================================================
   CEK LOGIN & ROLE
   ===================================================== */

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$role = strtolower(trim($_SESSION['role']));

if ($role !== 'petugas') {
    header("Location: login.php");
    exit();
}


/* =====================================================
   DATA PETUGAS
   ===================================================== */

$id_petugas       = (int) $_SESSION['id_user'];
$nama_petugas     = $_SESSION['nama'] ?? '';
$username_petugas = $_SESSION['username'] ?? '';
$foto_petugas     = $_SESSION['foto'] ?? '';


/* =====================================================
   STATISTIK LOGBOOK
   ===================================================== */

// Total logbook saya
$stmt = $pdo->prepare("SELECT COUNT(*) FROM logbook WHERE petugas = ?");
$stmt->execute([$nama_petugas]);
$total_logbook = (int) $stmt->fetchColumn();

// Aktivitas hari ini
$stmt = $pdo->prepare("SELECT COUNT(*) FROM logbook WHERE petugas = ? AND tanggal = CURDATE()");
$stmt->execute([$nama_petugas]);
$logbook_hari_ini = (int) $stmt->fetchColumn();

// Selesai
$stmt = $pdo->prepare("SELECT COUNT(*) FROM logbook WHERE petugas = ? AND LOWER(TRIM(status)) = 'selesai'");
$stmt->execute([$nama_petugas]);
$total_selesai = (int) $stmt->fetchColumn();

// Dalam proses
$stmt = $pdo->prepare("SELECT COUNT(*) FROM logbook WHERE petugas = ? AND LOWER(TRIM(status)) = 'proses'");
$stmt->execute([$nama_petugas]);
$total_proses = (int) $stmt->fetchColumn();


/* =====================================================
   LOGBOOK TERBARU
   ===================================================== */

$stmt = $pdo->prepare("
    SELECT id_logbook, tanggal, aktivitas, lokasi, petugas, status
    FROM logbook
    WHERE petugas = ?
    ORDER BY tanggal DESC, id_logbook DESC
    LIMIT 5
");
$stmt->execute([$nama_petugas]);
$logbook_terbaru = $stmt->fetchAll();


/* =====================================================
   FUNGSI BANTU
   ===================================================== */

function formatTanggalPendek($tanggal)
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

    if ($timestamp === false) {
        return $tanggal;
    }

    return date('d', $timestamp) . ' ' . $bulan[(int) date('m', $timestamp)] . ' ' . date('Y', $timestamp);
}

function tampilStatus($status)
{
    return ucfirst(strtolower(trim((string) $status)));
}

function kelasStatus($status)
{
    $s = strtolower(trim((string) $status));

    if (in_array($s, ['selesai', 'disetujui', 'approved', 'done', 'valid'], true)) {
        return 'badge-success';
    }

    if (in_array($s, ['proses', 'diproses', 'dikerjakan'], true)) {
        return 'badge-warning';
    }

    if (in_array($s, ['pending', 'menunggu', 'draft', 'ditolak', 'batal', 'dibatalkan', 'rejected'], true)) {
        return 'badge-danger';
    }

    return 'badge-neutral';
}

function getInitials($nama)
{
    $nama = trim($nama);

    if ($nama === '') {
        return 'P';
    }

    $kata = preg_split('/\s+/', $nama);

    if (count($kata) >= 2) {
        return strtoupper(substr($kata[0], 0, 1) . substr($kata[1], 0, 1));
    }

    return strtoupper(substr($nama, 0, 1));
}

// "Siti Maimunah" -> "Siti M."
function singkatNama($nama)
{
    $nama = trim((string) $nama);
    $kata = preg_split('/\s+/', $nama);

    if (count($kata) >= 2) {
        return $kata[0] . ' ' . strtoupper(substr($kata[1], 0, 1)) . '.';
    }

    return $nama;
}

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Petugas - Logbook Deliriport</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #0F2747;
            --navy-700: #16345F;
            --navy-900: #0A1B33;
            --green: #16A36A;
            --green-light: #2ECC8F;
            --blue: #1D4ED8;
            --blue-soft: #E0EDFF;
            --white: #FFFFFF;
            --bg: #F1F5F9;
            --text: #1E293B;
            --muted: #64748B;
            --border: #E2E8F0;

            --sidebar-w: 260px;
            --topbar-h: 72px;
            --shadow: 0 1px 2px rgba(15, 39, 71, .04), 0 4px 16px rgba(15, 39, 71, .06);

            --font: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: var(--font);
            font-size: 14px;
            line-height: 1.6;
            color: var(--text);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, p { margin: 0; }
        a { color: inherit; text-decoration: none; }

        /* ---------- Sidebar ---------- */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 60;
            display: flex;
            flex-direction: column;
            width: var(--sidebar-w);
            padding: 22px 14px 18px;
            color: var(--white);
            overflow-y: auto;
            background: linear-gradient(170deg, var(--navy-700) 0%, var(--navy) 50%, var(--navy-900) 100%);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 4px 10px 22px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, .10);
        }

        .sidebar-brand .mark {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            background: linear-gradient(145deg, #1FBF7F, #0E8C5A);
            border-radius: 12px;
        }

        .sidebar-brand .mark svg { width: 22px; height: 22px; }

        .sidebar-brand strong {
            display: block;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -.02em;
        }

        .sidebar-brand strong span { color: var(--green-light); }

        .sidebar-brand small {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: rgba(255, 255, 255, .6);
        }

        .nav-label {
            padding: 14px 14px 8px;
            font-size: 12px;
            font-weight: 600;
            color: rgba(255, 255, 255, .45);
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            margin-bottom: 3px;
            font-size: 14px;
            font-weight: 500;
            color: rgba(255, 255, 255, .72);
            border-radius: 10px;
            transition: background .15s, color .15s;
        }

        .nav-link svg { width: 19px; height: 19px; flex: 0 0 19px; }
        .nav-link:hover { color: var(--white); background: rgba(255, 255, 255, .07); }

        .nav-link.active {
            color: var(--white);
            background: rgba(22, 163, 106, .20);
            box-shadow: inset 3px 0 0 var(--green-light);
        }

        .nav-link.active svg { color: var(--green-light); }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid rgba(255, 255, 255, .10);
        }

        .nav-link.logout:hover { color: #FECACA; background: rgba(220, 38, 38, .16); }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            z-index: 55;
            display: none;
            background: rgba(10, 27, 51, .55);
        }

        /* ---------- Area utama ---------- */
        .main-wrap {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin-left: var(--sidebar-w);
        }

        /* ---------- Topbar ---------- */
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
            background: var(--white);
            border-bottom: 1px solid var(--border);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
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

        .search {
            position: relative;
            width: 100%;
            max-width: 360px;
        }

        .search svg {
            position: absolute;
            top: 50%;
            left: 14px;
            width: 18px;
            height: 18px;
            color: var(--muted);
            transform: translateY(-50%);
            pointer-events: none;
        }

        .search input {
            width: 100%;
            height: 42px;
            padding: 0 14px 0 42px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .search input::placeholder { color: #94A3B8; }

        .search input:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, .12);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .bell {
            position: relative;
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            color: var(--muted);
            background: transparent;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
        }

        .bell:hover { background: var(--bg); }
        .bell svg { width: 20px; height: 20px; }

        .bell .dot {
            position: absolute;
            top: 9px;
            right: 10px;
            width: 8px;
            height: 8px;
            background: #EF4444;
            border: 2px solid var(--white);
            border-radius: 50%;
            box-sizing: content-box;
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            overflow: hidden;
            font-size: 13px;
            font-weight: 700;
            color: var(--blue);
            background: var(--blue-soft);
            border-radius: 50%;
        }

        .avatar img { width: 100%; height: 100%; object-fit: cover; }

        .user-meta strong {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.25;
            color: var(--navy);
        }

        .user-meta span {
            display: block;
            font-size: 11.5px;
            color: var(--muted);
        }

        /* ---------- Konten ---------- */
        .content {
            flex: 1;
            padding: 28px 32px;
        }

        .welcome { margin-bottom: 22px; }

        .welcome h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -.02em;
            color: var(--navy);
        }

        .welcome p {
            margin-top: 2px;
            font-size: 13px;
            color: var(--muted);
        }

        /* ---------- Kartu statistik ---------- */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-card {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 22px;
            background: var(--white);
            border-radius: 14px;
            box-shadow: var(--shadow);
        }

        .stat-card h3 {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
        }

        .stat-value {
            margin-top: 6px;
            font-size: 28px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -.02em;
            color: var(--navy);
        }

        .stat-icon {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            margin-top: 8px;
            color: var(--blue);
            background: var(--blue-soft);
            border-radius: 10px;
        }

        .stat-icon svg { width: 19px; height: 19px; }

        /* ---------- Kartu tabel ---------- */
        .card {
            background: var(--white);
            border-radius: 14px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 24px;
        }

        .card-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        .btn-outline {
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 16px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 8px;
            transition: background .15s, border-color .15s;
        }

        .btn-outline:hover { background: var(--bg); border-color: #CBD5E1; }

        .table-wrap {
            padding: 0 24px 12px;
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .data-table th {
            padding: 12px 14px;
            font-size: 12px;
            font-weight: 500;
            text-align: left;
            white-space: nowrap;
            color: var(--muted);
            background: #F8FAFC;
        }

        .data-table th:first-child { border-radius: 8px 0 0 8px; }
        .data-table th:last-child  { border-radius: 0 8px 8px 0; }

        .data-table td {
            padding: 15px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #EEF2F7;
        }

        .data-table tbody tr:last-child td { border-bottom: 0; }
        .data-table tbody tr:hover { background: #FAFBFD; }

        .data-table .aktivitas {
            font-weight: 600;
            color: var(--navy);
        }

        .empty-text {
            padding: 36px 24px 44px;
            text-align: center;
            color: var(--muted);
        }

        .badge {
            display: inline-block;
            padding: 3px 12px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            border-radius: 999px;
        }

        .badge-success { color: #047857; background: #D1FAE5; }
        .badge-warning { color: #B45309; background: #FEF3C7; }
        .badge-danger  { color: #B91C1C; background: #FEE2E2; }
        .badge-neutral { color: #475569; background: #E2E8F0; }

        .app-footer {
            padding: 18px 32px 22px;
            font-size: 12.5px;
            line-height: 1.7;
            text-align: center;
            color: var(--muted);
        }

        /* ---------- Responsif ---------- */
        @media (max-width: 1280px) {
            .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease;
            }

            .sidebar.open {
                transform: translateX(0);
                box-shadow: 0 0 40px rgba(5, 14, 30, .45);
            }

            .sidebar-overlay.show { display: block; }

            .main-wrap { margin-left: 0; }
            .menu-btn { display: grid; }

            .topbar { padding: 0 20px; }
            .content { padding: 22px 20px; }
            .app-footer { padding: 16px 20px 20px; }
        }

        @media (max-width: 600px) {
            .stat-grid { grid-template-columns: 1fr; gap: 14px; }
            .user-meta { display: none; }
            .topbar-right { gap: 8px; }
            .welcome h1 { font-size: 20px; }
            .card-header { padding: 16px; }
            .table-wrap { padding: 0 12px 8px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>

</head>

<body>


<!-- ================= SIDEBAR ================= -->

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">

        <div class="mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>
            </svg>
        </div>

        <div>
            <strong>Deli<span>Track</span></strong>
            <small>Airport Technical</small>
        </div>

    </div>

    <nav>

        <div class="nav-label">Menu utama</div>

        <a class="nav-link active" href="dashboard_petugas.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <a class="nav-link" href="data_logbook_petugas.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            Data Logbook
        </a>

        <div class="nav-label">Akun</div>

        <a class="nav-link" href="profil_petugas.php">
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


<!-- ================= KONTEN UTAMA ================= -->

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

            <div class="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input
                    type="search"
                    id="searchInput"
                    placeholder="Cari aktivitas, lokasi, petugas..."
                    aria-label="Cari logbook terbaru"
                    autocomplete="off"
                >
            </div>

        </div>

        <div class="topbar-right">

            <button type="button" class="bell" aria-label="Notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                <span class="dot"></span>
            </button>

            <div class="user-chip">

                <div class="avatar">
                    <?php if (!empty($foto_petugas)): ?>
                        <img src="uploads/profil/<?php echo htmlspecialchars($foto_petugas); ?>" alt="">
                    <?php else: ?>
                        <?php echo htmlspecialchars(getInitials($nama_petugas)); ?>
                    <?php endif; ?>
                </div>

                <div class="user-meta">
                    <strong><?php echo htmlspecialchars($nama_petugas); ?></strong>
                    <span>Petugas</span>
                </div>

            </div>

        </div>

    </header>


    <main class="content">

        <!-- SAMBUTAN -->

        <div class="welcome">
            <h1>Selamat datang, <?php echo htmlspecialchars($nama_petugas); ?> &#128075;</h1>
           
        </div>


        <!-- RINGKASAN -->

        <section class="stat-grid" aria-label="Ringkasan logbook">

            <div class="stat-card">
                <div>
                    <h3>Logbook Saya</h3>
                    <p class="stat-value"><?php echo $total_logbook; ?></p>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3>Selesai</h3>
                    <p class="stat-value"><?php echo $total_selesai; ?></p>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3>Dalam Proses</h3>
                    <p class="stat-value"><?php echo $total_proses; ?></p>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v4"/>
                        <path d="m16.2 7.8 2.9-2.9"/>
                        <path d="M18 12h4"/>
                        <path d="m16.2 16.2 2.9 2.9"/>
                        <path d="M12 18v4"/>
                        <path d="m4.9 19.1 2.9-2.9"/>
                        <path d="M2 12h4"/>
                        <path d="m4.9 4.9 2.9 2.9"/>
                    </svg>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3>Aktivitas Hari Ini</h3>
                    <p class="stat-value"><?php echo $logbook_hari_ini; ?></p>
                </div>
                <div class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <path d="M16 2v4"/>
                        <path d="M8 2v4"/>
                        <path d="M3 10h18"/>
                    </svg>
                </div>
            </div>

        </section>


        <!-- AKTIVITAS LOGBOOK TERBARU -->

        <section class="card">

            <div class="card-header">
                <h2>Aktivitas Logbook Terbaru</h2>
                <a class="btn-outline" href="data_logbook_petugas.php">Lihat Semua</a>
            </div>

            <?php if (empty($logbook_terbaru)): ?>

                <p class="empty-text">Belum ada data logbook. Tambahkan logbook pertama Anda.</p>

            <?php else: ?>

                <div class="table-wrap">

                    <table class="data-table" id="logbookTable">

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Aktivitas</th>
                                <th>Lokasi</th>
                                <th>Petugas</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($logbook_terbaru as $logbook): ?>

                                <tr>

                                    <td><?php echo htmlspecialchars(formatTanggalPendek($logbook['tanggal'])); ?></td>

                                    <td class="aktivitas"><?php echo htmlspecialchars($logbook['aktivitas']); ?></td>

                                    <td><?php echo htmlspecialchars($logbook['lokasi']); ?></td>

                                    <td><?php echo htmlspecialchars(singkatNama($logbook['petugas'])); ?></td>

                                    <td>
                                        <span class="badge <?php echo kelasStatus($logbook['status']); ?>">
                                            <?php echo htmlspecialchars(tampilStatus($logbook['status'])); ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <p class="empty-text" id="noResult" hidden>Tidak ada logbook yang cocok dengan pencarian.</p>

                </div>

            <?php endif; ?>

        </section>

    </main>


    <footer class="app-footer">
        <p>Sistem Manajemen Logbook Deliriport</p>
        <p>Unit Airport Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>
    </footer>

</div>


<script>
    (function () {

        // Buka/tutup sidebar di layar kecil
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

        // Pencarian pada tabel logbook terbaru
        var input   = document.getElementById('searchInput');
        var table   = document.getElementById('logbookTable');
        var noMatch = document.getElementById('noResult');

        if (input && table) {
            input.addEventListener('input', function () {
                var q = input.value.toLowerCase().trim();
                var rows = table.querySelectorAll('tbody tr');
                var tampil = 0;

                rows.forEach(function (row) {
                    var cocok = row.textContent.toLowerCase().indexOf(q) !== -1;
                    row.style.display = cocok ? '' : 'none';
                    if (cocok) { tampil++; }
                });

                noMatch.hidden = tampil !== 0;
            });
        }

    })();
</script>

</body>

</html>