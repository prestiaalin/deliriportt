<?php

session_start();
require_once "koneksi.php";

/* =====================================================
   CEK LOGIN
   ===================================================== */

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {

    header("Location: login.php");
    exit();

}


/* =====================================================
   CEK ROLE PETUGAS
   ===================================================== */

$role = strtolower(trim($_SESSION['role']));

if ($role !== 'petugas') {

    header("Location: login.php");
    exit();

}


/* =====================================================
   DATA PETUGAS
   ===================================================== */

$id_user = (int) $_SESSION['id_user'];

$nama_petugas = $_SESSION['nama'] ?? '';

$username_petugas = $_SESSION['username'] ?? '';


/* =====================================================
   SEARCH
   ===================================================== */

$keyword = trim($_GET['keyword'] ?? '');

$status = trim($_GET['status'] ?? '');


/* =====================================================
   QUERY DATA LOGBOOK
   ===================================================== */

$sql = "
    SELECT
        id_logbook,
        tanggal,
        aktivitas,
        lokasi,
        petugas,
        status
    FROM logbook
    WHERE petugas = ?
";

$params = [$nama_petugas];


/* =====================================================
   FILTER PENCARIAN
   ===================================================== */

if ($keyword !== '') {

    $sql .= "
        AND (
            aktivitas LIKE ?
            OR lokasi LIKE ?
        )
    ";

    $search = '%' . $keyword . '%';

    $params[] = $search;
    $params[] = $search;

}


/* =====================================================
   FILTER STATUS
   ===================================================== */

if ($status !== '') {

    $sql .= "
        AND status = ?
    ";

    $params[] = $status;

}


/* =====================================================
   URUTKAN DATA
   ===================================================== */

$sql .= "
    ORDER BY tanggal DESC, id_logbook DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$data_logbook = $stmt->fetchAll();


/* =====================================================
   FUNGSI FORMAT TANGGAL
   ===================================================== */

function formatTanggalIndonesia($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $timestamp = strtotime($tanggal);

    if ($timestamp === false) {
        return $tanggal;
    }

    $hari = date('d', $timestamp);
    $bulanAngka = (int) date('m', $timestamp);
    $tahun = date('Y', $timestamp);

    return $hari . ' ' . $bulan[$bulanAngka] . ' ' . $tahun;
}


/* =====================================================
   FUNGSI FORMAT ID LOGBOOK
   Contoh:
   id_logbook 182 + tanggal 2026
   menjadi LB-2026-0182
   ===================================================== */

function formatIdLogbook($id_logbook, $tanggal)
{
    $tahun = date('Y', strtotime($tanggal));

    return 'LB-' . $tahun . '-' . str_pad(
        $id_logbook,
        4,
        '0',
        STR_PAD_LEFT
    );
}


/* =====================================================
   FUNGSI STATUS
   ===================================================== */

function tampilStatus($status)
{
    $status = strtolower(trim($status));

    if ($status === 'selesai') {
        return 'Selesai';
    }

    if ($status === 'proses') {
        return 'Proses';
    }

    if ($status === 'pending') {
        return 'Pending';
    }

    return ucfirst($status);
}


/* =====================================================
   TAMBAHAN TAMPILAN: WARNA LENCANA STATUS
   (tidak memengaruhi data)
   ===================================================== */

function kelasStatus($status)
{
    $s = strtolower(trim((string) $status));

    if (in_array($s, ['selesai', 'disetujui', 'approved', 'done', 'valid'], true)) {
        return 'badge-success';
    }

    if (in_array($s, ['proses', 'diproses', 'pending', 'menunggu', 'draft', 'dikerjakan'], true)) {
        return 'badge-warning';
    }

    if (in_array($s, ['ditolak', 'batal', 'dibatalkan', 'rejected'], true)) {
        return 'badge-danger';
    }

    return 'badge-neutral';
}


/* =====================================================
   TAMBAHAN TAMPILAN: INISIAL NAMA
   ===================================================== */

function getInitials($nama)
{
    $nama = trim($nama);

    if ($nama === '') {
        return 'P';
    }

    $kata = preg_split('/\s+/', $nama);

    if (count($kata) >= 2) {

        return strtoupper(
            substr($kata[0], 0, 1) .
            substr($kata[1], 0, 1)
        );
    }

    return strtoupper(
        substr($nama, 0, 1)
    );
}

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
        Data Logbook Petugas - Logbook Deliriport
    </title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Data Logbook Petugas
           Sidebar tetap, navbar atas, filter, tabel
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
            flex: 0 0 36px;
            font-size: 14px;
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

        /* ==========================================================
           Kepala halaman
           ========================================================== */
        .page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 20px;
        }

        .page-head h2 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .page-head p {
            margin-top: 2px;
            font-size: 14px;
            color: var(--muted);
        }

        .page-head p b {
            font-weight: 600;
            color: var(--text);
        }

        /* ==========================================================
           Tombol
           ========================================================== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            height: 44px;
            padding: 0 20px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            border: 1px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            transition: background .15s ease, box-shadow .15s ease, border-color .15s ease;
        }

        .btn svg { width: 18px; height: 18px; }

        .btn-primary {
            color: var(--white);
            background: linear-gradient(135deg, #16A36A 0%, #0E8C5A 100%);
            box-shadow: 0 6px 14px rgba(22, 163, 106, 0.25);
        }

        .btn-primary:hover {
            color: var(--white);
            box-shadow: 0 9px 20px rgba(22, 163, 106, 0.35);
            filter: brightness(0.95);
        }

        .btn-outline {
            color: var(--navy);
            background: var(--white);
            border-color: var(--border);
        }

        .btn-outline:hover {
            color: var(--navy);
            background: var(--bg);
            border-color: #CBD5E1;
        }

        .btn-sm {
            height: 32px;
            padding: 0 13px;
            font-size: 12.5px;
            border-radius: 8px;
        }

        .btn-edit {
            color: #0E8C5A;
            background: rgba(22, 163, 106, 0.10);
        }

        .btn-edit:hover { background: rgba(22, 163, 106, 0.18); }

        .btn-delete {
            color: #B91C1C;
            background: rgba(220, 38, 38, 0.09);
        }

        .btn-delete:hover { background: rgba(220, 38, 38, 0.17); }

        /* ==========================================================
           Alert pesan
           ========================================================== */
        .alert {
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
            color: #065F46;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            border-radius: 10px;
        }

        /* ==========================================================
           Kartu, filter, tabel
           ========================================================== */
        .card {
            margin-bottom: 24px;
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

        .count-pill {
            padding: 3px 12px;
            font-size: 12px;
            font-weight: 600;
            color: var(--green-600);
            background: rgba(22, 163, 106, 0.10);
            border-radius: 999px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 220px auto;
            align-items: end;
            gap: 14px;
            padding: 20px 22px;
        }

        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }

        .input-icon { position: relative; }

        .input-icon svg {
            position: absolute;
            top: 50%;
            left: 14px;
            width: 18px;
            height: 18px;
            transform: translateY(-50%);
            color: var(--muted);
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text);
            background: var(--white);
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .input-icon .form-control { padding-left: 42px; }

        .form-control::placeholder { color: #94A3B8; }

        .form-control:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.15);
        }

        select.form-control {
            padding-right: 38px;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            cursor: pointer;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        .table-wrap { overflow-x: auto; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .data-table th {
            padding: 12px 20px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-align: left;
            text-transform: uppercase;
            white-space: nowrap;
            color: var(--muted);
            background: #F8FAFC;
            border-bottom: 1px solid var(--border);
            border-top: 1px solid var(--border);
        }

        .data-table td {
            padding: 14px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #EEF2F7;
        }

        .data-table tbody tr:last-child td { border-bottom: 0; }
        .data-table tbody tr:hover { background: #F8FAFC; }

        .kode-link {
            font-weight: 700;
            white-space: nowrap;
            color: var(--navy);
        }

        .kode-link:hover { color: var(--green); text-decoration: underline; }

        .col-tanggal { white-space: nowrap; }

        .col-aksi {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .empty-text {
            padding: 44px 22px !important;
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

            .filter-form { grid-template-columns: 1fr 1fr; }
            .filter-form .field:first-child { grid-column: 1 / -1; }
            .filter-actions { grid-column: 1 / -1; }
            .filter-actions .btn { flex: 1; }
        }

        @media (max-width: 600px) {
            .user-meta { display: none; }
            .user-chip { padding: 4px; }

            .topbar h1 { font-size: 18px; }

            .page-head .btn { width: 100%; }

            .filter-form {
                grid-template-columns: 1fr;
                padding: 16px 14px;
            }

            .card-header { padding: 16px 14px; }

            .data-table th,
            .data-table td { padding: 12px 14px; }
        }
    </style>

</head>


<body>


<!-- =====================================================
     SIDEBAR - MENU PETUGAS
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
            <small>Airport Technical</small>
        </div>

    </div>

    <nav>

        <div class="nav-label">Menu Utama</div>

        <a class="nav-link" href="dashboard_petugas.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <a class="nav-link active" href="data_logbook_petugas.php">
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


<!-- =====================================================
     KONTEN UTAMA
     ===================================================== -->

<div class="main-wrap">


    <!-- =====================================================
         NAVBAR ATAS
         ===================================================== -->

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
                <h1>
                    Sistem Manajemen Logbook Deliriport
                </h1>

                <p class="topbar-sub">
                    Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang
                </p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?php echo htmlspecialchars(
                    getInitials($nama_petugas)
                ); ?>
            </div>

            <div class="user-meta">
                <strong><?php echo htmlspecialchars($nama_petugas); ?></strong>
                <span>Petugas</span>
            </div>

        </div>

    </header>


    <main class="content">


        <!-- =====================================================
             JUDUL HALAMAN + TAMBAH DATA
             ===================================================== -->

        <div class="page-head">

            <div>

                <h2>
                    Data Logbook
                </h2>

                

                <p>

                    <strong>
                        Petugas:
                    </strong>

                    <b><?php echo htmlspecialchars($nama_petugas); ?></b>

                </p>

            </div>

            <a class="btn btn-primary" href="tambah_logbook.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                </svg>
                Tambah Data Logbook
            </a>

        </div>


        <!-- =====================================================
             PESAN
             ===================================================== -->

        <?php if (isset($_GET['pesan'])): ?>

            <div class="alert" role="alert">
                <?= htmlspecialchars($_GET['pesan']) ?>
            </div>

        <?php endif; ?>


        <!-- =====================================================
             FORM PENCARIAN
             ===================================================== -->

        <section class="card">

            <form
                class="filter-form"
                method="GET"
                action="data_logbook_petugas.php"
            >

                <div class="field">

                    <label for="keyword">
                        Cari Aktivitas / Lokasi:
                    </label>

                    <div class="input-icon">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="M21 21l-4.3-4.3"/>
                        </svg>

                        <input
                            class="form-control"
                            type="text"
                            id="keyword"
                            name="keyword"
                            value="<?php echo htmlspecialchars($keyword); ?>"
                            placeholder="Cari aktivitas / lokasi..."
                        >

                    </div>

                </div>


                <div class="field">

                    <label for="status">
                        Status:
                    </label>

                    <select
                        class="form-control"
                        id="status"
                        name="status"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <option
                            value="Pending"
                            <?php echo ($status === 'Pending') ? 'selected' : ''; ?>
                        >
                            Pending
                        </option>

                        <option
                            value="Proses"
                            <?php echo ($status === 'Proses') ? 'selected' : ''; ?>
                        >
                            Proses
                        </option>

                        <option
                            value="Selesai"
                            <?php echo ($status === 'Selesai') ? 'selected' : ''; ?>
                        >
                            Selesai
                        </option>

                    </select>

                </div>


                <div class="filter-actions">

                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    <a class="btn btn-outline" href="data_logbook_petugas.php">
                        Reset
                    </a>

                </div>

            </form>

        </section>


        <!-- =====================================================
             TABEL DATA LOGBOOK
             ===================================================== -->

        <section class="card">

            <div class="card-header">

                <h2>
                    Daftar Logbook
                </h2>

                <span class="count-pill">
                    <?php echo count($data_logbook); ?> data
                </span>

            </div>


            <div class="table-wrap">

                <table class="data-table">

                    <thead>

                        <tr>

                            <th>
                                ID Logbook
                            </th>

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

                            <th>
                                Aksi
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php if (empty($data_logbook)): ?>

                            <tr>

                                <td
                                    class="empty-text"
                                    colspan="7"
                                >

                                    Belum ada data logbook.

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach ($data_logbook as $logbook): ?>

                                <?php

                                $kode_logbook = formatIdLogbook(
                                    $logbook['id_logbook'],
                                    $logbook['tanggal']
                                );

                                ?>


                                <tr>


                                    <!-- ID LOGBOOK -->

                                    <td>

                                        <a
                                            class="kode-link"
                                            href="detail_logbook_petugas.php?id=<?= urlencode($logbook['id_logbook']) ?>"
                                        >
                                            <?= htmlspecialchars($kode_logbook) ?>
                                        </a>

                                    </td>


                                    <!-- TANGGAL -->

                                    <td class="col-tanggal">

                                        <?php

                                        echo htmlspecialchars(
                                            formatTanggalIndonesia(
                                                $logbook['tanggal']
                                            )
                                        );

                                        ?>

                                    </td>


                                    <!-- AKTIVITAS -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $logbook['aktivitas']
                                        );

                                        ?>

                                    </td>


                                    <!-- LOKASI -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $logbook['lokasi']
                                        );

                                        ?>

                                    </td>


                                    <!-- PETUGAS -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $logbook['petugas']
                                        );

                                        ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <span class="badge <?php echo kelasStatus($logbook['status']); ?>">

                                            <?php

                                            echo htmlspecialchars(
                                                tampilStatus(
                                                    $logbook['status']
                                                )
                                            );

                                            ?>

                                        </span>

                                    </td>


                                    <!-- AKSI -->

                                    <td>

                                        <div class="col-aksi">


                                            <!-- EDIT -->

                                            <a
                                                class="btn btn-sm btn-edit"
                                                href="edit_logbook_petugas.php?id=<?= urlencode($logbook['id_logbook']) ?>"
                                            >
                                                Edit
                                            </a>


                                            <!-- HAPUS -->

                                            <a
                                                class="btn btn-sm btn-delete"
                                                href="hapus_logbook.php?id=<?= urlencode($logbook['id_logbook']) ?>"
                                                onclick="return confirm('Apakah Anda yakin ingin menghapus data logbook ini?');"
                                            >
                                                Hapus
                                            </a>


                                        </div>

                                    </td>

                                </tr>


                            <?php endforeach; ?>


                        <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </section>

    </main>


    <!-- =====================================================
         FOOTER
         ===================================================== -->

    <footer class="app-footer">

        <p>
            Sistem Manajemen Logbook Deliriport
        </p>

        <p>
            Unit Airport Technical
            Bandar Udara Sultan Mahmud Badaruddin II Palembang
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