<?php
session_start();
include "koneksi.php";

// Proteksi: harus login dan role Petugas
if (!isset($_SESSION['id_user']) || strtolower(trim($_SESSION['role'])) !== 'petugas') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Ambil data pengguna
$stmt = $pdo->prepare("
    SELECT id_user, nama, username
    FROM users
    WHERE id_user = ?
    LIMIT 1
");
$stmt->execute([$id_user]);
$user = $stmt->fetch();

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

// Pesan dari proses
$pesan = $_GET['pesan'] ?? '';

// Tampilan: popup hijau jika pesan berisi kata "berhasil", selain itu merah
$pesan_sukses = ($pesan !== '' && stripos($pesan, 'berhasil') !== false);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password Petugas</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Ubah Password Petugas
           Gaya sama dengan Dashboard + popup (modal)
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

        .page-head { margin-bottom: 20px; }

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

        /* ===== Kartu + form ===== */
        .card {
            max-width: 640px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
        }

        .card-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        .account-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            padding: 18px 22px;
            background: #F8FAFC;
            border-bottom: 1px solid var(--border);
        }

        .account-box dt {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .account-box dd {
            margin: 2px 0 0;
            font-size: 14.5px;
            font-weight: 600;
            color: var(--navy);
            word-break: break-word;
        }

        .form-body { padding: 22px; }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--navy);
        }

        .field input[type="password"],
        .field input[type="text"] {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 14.5px;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .field input:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.14);
        }

        .show-pass {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
            font-size: 13.5px;
            color: var(--muted);
            cursor: pointer;
            user-select: none;
        }

        .show-pass input { accent-color: var(--green); }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 22px;
            border-top: 1px solid var(--border);
            background: #F8FAFC;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 44px;
            padding: 0 22px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            border-radius: 10px;
            transition: background .15s ease, transform .15s ease;
        }

        .btn-primary {
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            box-shadow: 0 6px 14px rgba(22, 163, 106, 0.25);
        }

        .btn-primary:hover { transform: translateY(-1px); color: var(--white); }

        .btn-ghost {
            color: var(--navy);
            background: var(--white);
            border-color: var(--border);
        }

        .btn-ghost:hover { background: var(--bg); }

        /* ===== POPUP (MODAL) ===== */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(10, 27, 51, 0.55);
            backdrop-filter: blur(3px);
        }

        .modal-backdrop.show {
            display: flex;
            animation: fadeIn .18s ease;
        }

        .modal {
            width: 100%;
            max-width: 400px;
            padding: 30px 26px 24px;
            text-align: center;
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(10, 27, 51, 0.35);
            animation: popIn .22s ease;
        }

        .modal-icon {
            display: grid;
            place-items: center;
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            border-radius: 50%;
        }

        .modal-icon svg { width: 30px; height: 30px; }

        .modal-success .modal-icon { color: var(--green);  background: rgba(22, 163, 106, 0.14); }
        .modal-danger  .modal-icon { color: #DC2626;       background: rgba(220, 38, 38, 0.12); }
        .modal-confirm .modal-icon { color: #B45309;       background: rgba(245, 158, 11, 0.18); }

        .modal h3 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .modal p {
            margin-top: 6px;
            font-size: 14px;
            color: var(--muted);
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
        }

        .modal-actions .btn { flex: 1; padding: 0 12px; }

        .btn-danger-solid {
            color: var(--white);
            background: #DC2626;
        }

        .btn-danger-solid:hover { background: #B91C1C; }

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        @keyframes popIn {
            from { opacity: 0; transform: translateY(12px) scale(.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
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

            .account-box { grid-template-columns: 1fr; gap: 12px; padding: 16px 14px; }
            .card-header { padding: 16px 14px; }
            .form-body { padding: 18px 14px; }
            .form-actions { padding: 16px 14px; }
            .form-actions .btn { flex: 1 1 100%; }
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

        <a class="nav-link" href="dashboard_petugas.php">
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
            Kelola Data Logbook
        </a>

        <div class="nav-label">Akun</div>

        <a class="nav-link active" href="profil_petugas.php">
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
                <h1>Ubah Password</h1>
                <p class="topbar-sub">Amankan akun Anda dengan password baru</p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?= htmlspecialchars(strtoupper(substr($user['nama'], 0, 1))) ?>
            </div>

            <div class="user-meta">
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                <span>Petugas</span>
            </div>

        </div>

    </header>


    <main class="content">

        <section class="page-head">
            <h2>Ubah Password</h2>
            <p>Masukkan password lama, lalu tentukan password baru Anda.</p>
        </section>


        <form id="formPassword" class="card" action="proses_ubah_password_petugas.php" method="POST" novalidate>

            <input type="hidden" name="id_user" value="<?= htmlspecialchars($user['id_user']) ?>">

            <div class="card-header">
                <h3>Informasi Akun</h3>
            </div>

            <dl class="account-box">
                <div>
                    <dt>Nama</dt>
                    <dd><?= htmlspecialchars($user['nama']) ?></dd>
                </div>
                <div>
                    <dt>Username</dt>
                    <dd><?= htmlspecialchars($user['username']) ?></dd>
                </div>
            </dl>

            <div class="form-body">

                <div class="field">
                    <label for="password_lama">Password Lama</label>
                    <input
                        type="password"
                        id="password_lama"
                        name="password_lama"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password_baru">Password Baru</label>
                    <input
                        type="password"
                        id="password_baru"
                        name="password_baru"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <label class="show-pass">
                    <input type="checkbox" id="tampilPassword">
                    Tampilkan password
                </label>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Password</button>
                <a class="btn btn-ghost" href="profil_petugas.php">Batal</a>
            </div>

        </form>

    </main>


    <footer class="app-footer">
        <p>Sistem Manajemen Logbook Deliriport</p>
        <p>Unit Airport Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>
    </footer>

</div>


<!-- =====================================================
     POPUP (MODAL)
     ===================================================== -->

<div class="modal-backdrop" id="modalBackdrop" aria-hidden="true">

    <div class="modal" id="modalBox" role="dialog" aria-modal="true" aria-labelledby="modalJudul" aria-describedby="modalIsi">

        <div class="modal-icon" id="modalIkon"></div>

        <h3 id="modalJudul"></h3>

        <p id="modalIsi"></p>

        <div class="modal-actions" id="modalAksi"></div>

    </div>

</div>


<script>
    (function () {

        // ---------- Sidebar (layar kecil) ----------
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        var btn     = document.getElementById('menuBtn');

        function toggle(buka) {
            sidebar.classList.toggle('open', buka);
            overlay.classList.toggle('show', buka);
        }

        btn.addEventListener('click', function () { toggle(!sidebar.classList.contains('open')); });
        overlay.addEventListener('click', function () { toggle(false); });


        // ---------- Popup ----------
        var backdrop = document.getElementById('modalBackdrop');
        var box      = document.getElementById('modalBox');
        var ikon     = document.getElementById('modalIkon');
        var judul    = document.getElementById('modalJudul');
        var isi      = document.getElementById('modalIsi');
        var aksi     = document.getElementById('modalAksi');

        var ICONS = {
            success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-6"/></svg>',
            danger:  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>',
            confirm: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'
        };

        var lastFocus = null;

        function tutup() {
            backdrop.classList.remove('show');
            backdrop.setAttribute('aria-hidden', 'true');
            if (lastFocus) { lastFocus.focus(); }
        }

        // tombol: [{teks, kelas, klik}]
        function popup(tipe, judulTeks, isiTeks, tombol) {
            lastFocus = document.activeElement;

            box.className = 'modal modal-' + tipe;
            ikon.innerHTML = ICONS[tipe];
            judul.textContent = judulTeks;
            isi.textContent = isiTeks;
            aksi.innerHTML = '';

            tombol.forEach(function (t) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn ' + t.kelas;
                b.textContent = t.teks;
                b.addEventListener('click', function () {
                    tutup();
                    if (t.klik) { t.klik(); }
                });
                aksi.appendChild(b);
            });

            backdrop.classList.add('show');
            backdrop.setAttribute('aria-hidden', 'false');

            var pertama = aksi.querySelector('button:last-child');
            if (pertama) { pertama.focus(); }
        }

        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) { tutup(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && backdrop.classList.contains('show')) { tutup(); }
        });


        // ---------- Tampilkan password ----------
        var ids = ['password_lama', 'password_baru', 'konfirmasi_password'];

        document.getElementById('tampilPassword').addEventListener('change', function () {
            ids.forEach(function (id) {
                document.getElementById(id).type = this.checked ? 'text' : 'password';
            }, this);
        });


        // ---------- Validasi + konfirmasi sebelum kirim ----------
        var form = document.getElementById('formPassword');
        var sudahKonfirmasi = false;

        form.addEventListener('submit', function (e) {

            if (sudahKonfirmasi) { return; }

            e.preventDefault();

            var lama   = document.getElementById('password_lama').value;
            var baru   = document.getElementById('password_baru').value;
            var konfir = document.getElementById('konfirmasi_password').value;

            var tutupSaja = [{ teks: 'Mengerti', kelas: 'btn-primary' }];

            if (lama === '' || baru === '' || konfir === '') {
                popup('danger', 'Data belum lengkap', 'Semua kolom password wajib diisi.', tutupSaja);
                return;
            }

            if (baru !== konfir) {
                popup('danger', 'Password tidak cocok', 'Password baru dan konfirmasi password harus sama.', tutupSaja);
                return;
            }

            if (baru === lama) {
                popup('danger', 'Password sama', 'Password baru tidak boleh sama dengan password lama.', tutupSaja);
                return;
            }

            popup('confirm', 'Simpan password baru?', 'Password akun Anda akan diganti dengan password yang baru.', [
                { teks: 'Batal', kelas: 'btn-ghost' },
                {
                    teks: 'Ya, Simpan',
                    kelas: 'btn-primary',
                    klik: function () {
                        sudahKonfirmasi = true;
                        form.submit();
                    }
                }
            ]);
        });


        // ---------- Popup hasil proses (dari ?pesan=) ----------
        <?php if ($pesan !== ''): ?>
        popup(
            <?= $pesan_sukses ? "'success'" : "'danger'" ?>,
            <?= $pesan_sukses ? "'Berhasil'" : "'Terjadi kesalahan'" ?>,
            <?= json_encode($pesan, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
            [{ teks: 'Tutup', kelas: 'btn-primary' }]
        );
        <?php endif; ?>

    })();
</script>

</body>
</html>