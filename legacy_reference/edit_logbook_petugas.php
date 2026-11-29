<?php

session_start();

require_once "koneksi.php";


// =====================================================
// DAFTAR STATUS
// Dibaca dari kolom status di database, sehingga dropdown
// selalu sinkron dengan data (perbedaan huruf besar/kecil
// atau istilah seperti "tertunda" dan "pending" tidak lagi
// membuat pilihan status salah).
// =====================================================

function alias_status()
{
    return [
        'pending' => ['pending', 'tertunda', 'menunggu'],
        'proses'  => ['proses', 'diproses'],
        'selesai' => ['selesai'],
    ];
}

function kunci_status($nilai)
{
    $nilai = strtolower(trim((string) $nilai));

    foreach (alias_status() as $kunci => $daftar) {
        if (in_array($nilai, $daftar, true)) {
            return $kunci;
        }
    }

    return '';
}

function daftar_status(PDO $pdo)
{
    $label = [
        'pending' => 'Pending',
        'proses'  => 'Proses',
        'selesai' => 'Selesai',
    ];

    $hasil = [];

    try {

        $kolom = $pdo->query("SHOW COLUMNS FROM logbook LIKE 'status'")->fetch();
        $tipe  = $kolom['Type'] ?? '';

        if (stripos($tipe, 'enum(') === 0) {

            // Kolom ENUM: pakai nilai yang benar-benar terdaftar di database
            preg_match_all("/'((?:[^']|'')*)'/", $tipe, $cocok);

            foreach ($cocok[1] as $nilai_enum) {

                $nilai_enum = str_replace("''", "'", $nilai_enum);
                $kunci      = kunci_status($nilai_enum);

                if ($kunci !== '' && !isset($hasil[$kunci])) {
                    $hasil[$kunci] = $nilai_enum;
                }

            }

        } else {

            // Kolom teks: ikuti cara penulisan data yang sudah ada
            $kapital = (bool) $pdo->query(
                "SELECT 1 FROM logbook
                 WHERE BINARY LEFT(status, 1) <> BINARY LOWER(LEFT(status, 1))
                 LIMIT 1"
            )->fetchColumn();

            foreach ($label as $kunci => $teks) {
                $hasil[$kunci] = $kapital ? $teks : $kunci;
            }

        }

    } catch (PDOException $e) {

        error_log("Gagal membaca daftar status: " . $e->getMessage());

        foreach ($label as $kunci => $teks) {
            $hasil[$kunci] = $teks;
        }

    }

    $opsi = [];

    foreach ($label as $kunci => $teks) {

        if (isset($hasil[$kunci])) {
            $opsi[$kunci] = [
                'nilai' => $hasil[$kunci],
                'label' => $teks,
            ];
        }

    }

    return $opsi;
}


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

$nama_petugas = trim($_SESSION['nama'] ?? '');


if ($nama_petugas === '') {

    header("Location: login.php");
    exit();

}


/* =====================================================
   AMBIL ID LOGBOOK
   ===================================================== */

$id_logbook = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


if ($id_logbook <= 0) {

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode("ID logbook tidak valid.")
    );

    exit();

}


/* =====================================================
   AMBIL DATA LOGBOOK
   HANYA MILIK PETUGAS YANG LOGIN
   ===================================================== */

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


/* =====================================================
   JIKA DATA TIDAK DITEMUKAN
   ===================================================== */

if (!$logbook) {

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode(
            "Data logbook tidak ditemukan atau bukan milik Anda."
        )
    );

    exit();

}


/* =====================================================
   STATUS (untuk dropdown)
   ===================================================== */

$opsi_status = daftar_status($pdo);

$kunci_status_sekarang = kunci_status($logbook['status']);


/* =====================================================
   AMBIL DOKUMENTASI
   ===================================================== */

$stmt_dokumentasi = $pdo->prepare("
    SELECT
        id_dokumentasi,
        id_logbook,
        nama_file
    FROM dokumentasi
    WHERE id_logbook = ?
    ORDER BY id_dokumentasi ASC
");

$stmt_dokumentasi->execute([
    $id_logbook
]);

$dokumentasi = $stmt_dokumentasi->fetchAll();


/* =====================================================
   PESAN
   ===================================================== */

$pesan = $_GET['pesan'] ?? '';

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Data Logbook - Sistem Manajemen Logbook Deliriport</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Edit Logbook Petugas (Pop Up)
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
            --shadow-md: 0 10px 28px rgba(15, 39, 71, 0.10);
            --shadow-lg: 0 24px 60px rgba(10, 27, 51, 0.35);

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

        body.modal-open { overflow: hidden; }

        h1, h2, h3, p { margin: 0; }

        a { color: var(--green); text-decoration: none; }

        /* ==========================================================
           Sidebar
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

        .app-footer {
            padding: 18px 32px 22px;
            font-size: 12.5px;
            line-height: 1.7;
            text-align: center;
            color: var(--muted);
            border-top: 1px solid var(--border);
        }

        /* ==========================================================
           Tombol
           ========================================================== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
            font-family: var(--font);
            font-size: 14px;
            font-weight: 600;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border: 0;
            border-radius: 10px;
            box-shadow: 0 6px 14px rgba(22, 163, 106, 0.28);
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(22, 163, 106, 0.34);
        }

        .btn svg { width: 17px; height: 17px; }

        .btn-light {
            color: var(--navy);
            background: var(--white);
            border: 1px solid var(--border);
            box-shadow: none;
        }

        .btn-light:hover {
            background: var(--bg);
            box-shadow: none;
        }

        /* ==========================================================
           POP UP (MODAL)
           ========================================================== */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-y: auto;
            background: rgba(10, 27, 51, 0.60);
            backdrop-filter: blur(3px);
        }

        .modal-backdrop.show {
            display: flex;
            animation: fadeIn .18s ease;
        }

        .modal {
            width: 100%;
            max-width: 680px;
            max-height: calc(100vh - 48px);
            display: flex;
            flex-direction: column;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            animation: popIn .22s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        @keyframes popIn {
            from { opacity: 0; transform: translateY(14px) scale(.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 20px 26px;
            border-bottom: 1px solid var(--border);
        }

        .modal-title {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .modal-icon {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            color: var(--green);
            background: rgba(22, 163, 106, 0.12);
            border-radius: 12px;
        }

        .modal-icon svg { width: 22px; height: 22px; }

        .modal-title h2 {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .modal-title p {
            font-size: 13px;
            color: var(--muted);
        }

        .modal-close {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            padding: 0;
            color: var(--muted);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }

        .modal-close:hover {
            color: var(--navy);
            background: #E8EEF6;
        }

        .modal-close svg { width: 18px; height: 18px; }

        .modal-form {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .modal-body {
            padding: 22px 26px;
            overflow-y: auto;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 16px 26px;
            background: #F8FAFC;
            border-top: 1px solid var(--border);
        }

        /* Notifikasi */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 18px;
            margin-bottom: 20px;
            font-size: 14px;
            border-radius: 12px;
            border: 1px solid transparent;
        }

        .alert svg {
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            margin-top: 1px;
        }

        .alert strong { display: block; font-weight: 600; }

        .alert-info {
            color: #B45309;
            background: #FEF3C7;
            border-color: #FDE68A;
        }

        /* Formulir */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }

        .form-group { display: flex; flex-direction: column; }

        .form-group.full { grid-column: 1 / -1; }

        .form-group label {
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .form-group label .req { color: #DC2626; }

        .form-control {
            width: 100%;
            padding: 11px 14px;
            font-family: var(--font);
            font-size: 14.5px;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .form-control::placeholder { color: #94A3B8; }

        .form-control:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.14);
        }

        .form-control[readonly] {
            color: var(--muted);
            background: #F8FAFC;
            cursor: not-allowed;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
            line-height: 1.5;
        }

        select.form-control {
            appearance: none;
            padding-right: 40px;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }

        .form-hint {
            margin-top: 6px;
            font-size: 12.5px;
            color: var(--muted);
        }

        input[type="file"].form-control {
            padding: 8px 10px;
            cursor: pointer;
        }

        input[type="file"]::file-selector-button {
            padding: 7px 14px;
            margin-right: 12px;
            font-family: var(--font);
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            transition: background .15s ease;
        }

        input[type="file"]::file-selector-button:hover { background: #E8EEF6; }

        /* Dokumentasi saat ini */
        .doc-title {
            margin-bottom: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }

        .doc-item {
            overflow: hidden;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        .doc-item img {
            display: block;
            width: 100%;
            height: 110px;
            object-fit: cover;
            background: var(--bg);
        }

        .doc-item span {
            display: block;
            padding: 8px 10px;
            font-size: 12px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            border-top: 1px solid var(--border);
        }

        .doc-empty {
            padding: 18px;
            font-size: 13.5px;
            text-align: center;
            color: var(--muted);
            background: #F8FAFC;
            border: 1px dashed var(--border);
            border-radius: 12px;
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
        }

        @media (max-width: 600px) {
            .user-meta { display: none; }
            .user-chip { padding: 4px; }

            .topbar h1 { font-size: 18px; }

            .modal-backdrop { padding: 12px; align-items: flex-end; }
            .modal { max-height: calc(100vh - 24px); border-radius: 18px; }

            .modal-header,
            .modal-body,
            .modal-footer { padding-left: 18px; padding-right: 18px; }

            .form-grid { grid-template-columns: 1fr; }

            .modal-footer { flex-direction: column-reverse; }
            .modal-footer .btn { width: 100%; }
        }
    </style>

</head>

<body class="modal-open">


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
            Kelola Data Logbook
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
                <h1>Kelola Data Logbook</h1>
                <p class="topbar-sub">Edit data logbook</p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?php echo htmlspecialchars(strtoupper(substr($nama_petugas, 0, 1))); ?>
            </div>

            <div class="user-meta">
                <strong><?php echo htmlspecialchars($nama_petugas); ?></strong>
                <span>Petugas</span>
            </div>

        </div>

    </header>


    <main class="content">

    </main>


    <footer class="app-footer">

        <p>Sistem Manajemen Logbook Deliriport</p>

        <p>Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>

    </footer>

</div>


<!-- =====================================================
     POP UP EDIT LOGBOOK
===================================================== -->

<div class="modal-backdrop show" id="modalBackdrop">

    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">

        <div class="modal-header">

            <div class="modal-title">

                <div class="modal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                </div>

                <div>
                    <h2 id="modalTitle">Edit Data Logbook</h2>
                    <p>Ubah data logbook kegiatan Anda.</p>
                </div>

            </div>

            <button type="button" class="modal-close" id="closeModal" aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </button>

        </div>


        <form
            class="modal-form"
            action="proses_edit_logbook_petugas.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="id_logbook"
                value="<?php echo htmlspecialchars($logbook['id_logbook']); ?>"
            >

            <div class="modal-body">

                <?php if ($pesan !== ''): ?>

                    <div class="alert alert-info" role="alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                        <div>
                            <strong><?php echo htmlspecialchars($pesan); ?></strong>
                        </div>
                    </div>

                <?php endif; ?>


                <div class="form-grid">

                    <div class="form-group">
                        <label for="tanggal">Tanggal <span class="req">*</span></label>
                        <input
                            class="form-control"
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="<?php echo htmlspecialchars($logbook['tanggal']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="status">Status <span class="req">*</span></label>
                        <select class="form-control" id="status" name="status" required>

                            <?php if ($kunci_status_sekarang === '' && trim((string) $logbook['status']) !== ''): ?>
                                <!-- Status tersimpan tidak dikenal: tampilkan apa adanya agar tidak salah pilih -->
                                <option value="<?php echo htmlspecialchars($logbook['status']); ?>" selected>
                                    <?php echo htmlspecialchars($logbook['status']); ?>
                                </option>
                            <?php endif; ?>

                            <?php foreach ($opsi_status as $kunci => $opsi): ?>
                                <option
                                    value="<?php echo htmlspecialchars($opsi['nilai']); ?>"
                                    <?php echo ($kunci === $kunci_status_sekarang) ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($opsi['label']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group full">
                        <label for="aktivitas">Aktivitas <span class="req">*</span></label>
                        <textarea
                            class="form-control"
                            id="aktivitas"
                            name="aktivitas"
                            rows="5"
                            placeholder="Masukkan aktivitas yang dilakukan..."
                            required
                        ><?php echo htmlspecialchars($logbook['aktivitas']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="lokasi">Lokasi <span class="req">*</span></label>
                        <input
                            class="form-control"
                            type="text"
                            id="lokasi"
                            name="lokasi"
                            value="<?php echo htmlspecialchars($logbook['lokasi']); ?>"
                            placeholder="Contoh: Runway 11"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="petugas">Petugas</label>
                        <input
                            class="form-control"
                            type="text"
                            id="petugas"
                            value="<?php echo htmlspecialchars($logbook['petugas']); ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group full">

                        <p class="doc-title">Dokumentasi Saat Ini</p>

                        <?php if (empty($dokumentasi)): ?>

                            <div class="doc-empty">Belum ada dokumentasi.</div>

                        <?php else: ?>

                            <div class="doc-grid">

                                <?php foreach ($dokumentasi as $foto): ?>

                                    <div class="doc-item">
                                        <img
                                            src="uploads/dokumentasi/<?php echo htmlspecialchars($foto['nama_file']); ?>"
                                            alt="Dokumentasi Logbook"
                                        >
                                        <span><?php echo htmlspecialchars($foto['nama_file']); ?></span>
                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="form-group full">
                        <label for="dokumentasi">Tambah Dokumentasi</label>
                        <input
                            class="form-control"
                            type="file"
                            id="dokumentasi"
                            name="dokumentasi[]"
                            accept="image/jpeg,image/png"
                            multiple
                        >
                        <small class="form-hint">Kosongkan jika tidak ingin menambahkan foto baru.</small>
                    </div>

                </div>

            </div>


            <div class="modal-footer">

                <a class="btn btn-light" href="data_logbook_petugas.php">Batal</a>

                <button type="submit" class="btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <path d="M17 21v-8H7v8"/>
                        <path d="M7 3v5h8"/>
                    </svg>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>


<script>
    (function () {

        /* Sidebar layar kecil */
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        var menuBtn = document.getElementById('menuBtn');

        function toggleSidebar(buka) {
            sidebar.classList.toggle('open', buka);
            overlay.classList.toggle('show', buka);
        }

        menuBtn.addEventListener('click', function () {
            toggleSidebar(!sidebar.classList.contains('open'));
        });

        overlay.addEventListener('click', function () {
            toggleSidebar(false);
        });


        /* Pop up */
        var backdrop = document.getElementById('modalBackdrop');
        var closeBtn = document.getElementById('closeModal');

        /* Menutup pop up = kembali ke Kelola Data Logbook */
        function tutupModal() {
            window.location.href = 'data_logbook_petugas.php';
        }

        closeBtn.addEventListener('click', tutupModal);

        backdrop.addEventListener('mousedown', function (e) {
            if (e.target === backdrop) { tutupModal(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { tutupModal(); }
        });

    })();
</script>

</body>

</html>