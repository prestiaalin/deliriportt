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
    SELECT id_user, nama, username, role, status, email, no_hp, unit_kerja
    FROM users
    WHERE id_user = ?
    LIMIT 1
");
$stmt->execute([$id_user]);
$user = $stmt->fetch();

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}


/* =====================================================
   TAMBAHAN TAMPILAN: INISIAL NAMA
   ===================================================== */

function getInitials($nama)
{
    $nama = trim((string) $nama);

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Petugas</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Edit Profil Petugas
           Sidebar tetap, navbar atas, formulir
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

        .page-head {
            margin-bottom: 20px;
        }

        .page-head h2 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--navy);
        }

        .page-head p {
            margin-top: 8px;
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
            padding: 0 22px;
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
            height: 36px;
            padding: 0 16px;
            font-size: 13px;
            border-radius: 9px;
        }

        /* ==========================================================
           Kartu profil + formulir
           ========================================================== */
        .profile-banner {
            display: flex;
            align-items: center;
            gap: 20px;
            max-width: 860px;
            padding: 22px 24px;
            margin-bottom: 20px;
            color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            background:
                radial-gradient(circle at 100% 0%, rgba(22, 163, 106, 0.30), transparent 45%),
                linear-gradient(135deg, var(--navy-700) 0%, var(--navy) 60%, var(--navy-900) 100%);
        }

        .avatar-lg {
            display: grid;
            place-items: center;
            width: 72px;
            height: 72px;
            flex: 0 0 72px;
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border: 3px solid rgba(255, 255, 255, 0.85);
            border-radius: 50%;
        }

        .profile-banner h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--white);
        }

        .profile-banner span {
            display: block;
            margin-top: 2px;
            font-size: 13.5px;
            color: rgba(255, 255, 255, 0.75);
        }

        .card {
            max-width: 860px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
        }

        .card-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }

        .card-header p {
            margin-top: 2px;
            font-size: 13px;
            color: var(--muted);
        }

        .form-body { padding: 24px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }

        .field { min-width: 0; }

        .field.full { grid-column: 1 / -1; }

        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .form-control {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 14.5px;
            color: var(--text);
            background: var(--white);
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .form-control::placeholder { color: #94A3B8; }

        .form-control:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 4px rgba(22, 163, 106, 0.15);
        }

        .form-control[readonly] {
            color: var(--muted);
            background: #F1F5F9;
            border-color: var(--border);
            cursor: not-allowed;
        }

        .form-control[readonly]:focus {
            border-color: var(--border);
            box-shadow: none;
        }

        .hint {
            display: block;
            margin-top: 6px;
            font-size: 12.5px;
            color: var(--muted);
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 24px;
            background: #F8FAFC;
            border-top: 1px solid var(--border);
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

            .profile-banner {
                padding: 18px;
                gap: 14px;
            }

            .avatar-lg {
                width: 58px;
                height: 58px;
                flex-basis: 58px;
                font-size: 20px;
            }

            .form-body { padding: 18px 16px; }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .form-actions { padding: 16px; }
            .form-actions .btn { flex: 1; }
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

        <a class="nav-link" href="data_logbook_petugas.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            Data Logbook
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
                <h1>Edit Profil Petugas</h1>
                <p class="topbar-sub">
                    Perbarui data akun Anda.
                </p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?= htmlspecialchars(getInitials($user['nama'])) ?>
            </div>

            <div class="user-meta">
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                <span>Petugas</span>
            </div>

        </div>

    </header>


    <main class="content">

        <div class="page-head">

            <h2>Edit Profil Petugas</h2>

            <p>
                <a class="btn btn-outline btn-sm" href="profil_petugas.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5"/>
                        <path d="M12 19l-7-7 7-7"/>
                    </svg>
                    Kembali ke Profil
                </a>
            </p>

        </div>


        <!-- Ringkasan akun -->

        <section class="profile-banner">

            <div class="avatar-lg" aria-hidden="true">
                <?= htmlspecialchars(getInitials($user['nama'])) ?>
            </div>

            <div>
                <h3><?= htmlspecialchars($user['nama']) ?></h3>
                <span>@<?= htmlspecialchars($user['username']) ?></span>
            </div>

        </section>


        <!-- Formulir edit profil -->

        <section class="card">

            <div class="card-header">
                <h2>Data Profil</h2>
                <p>Kolom berlatar abu-abu tidak dapat diubah.</p>
            </div>


            <form action="proses_edit_profil_petugas.php" method="POST">

                <input type="hidden" name="id_user" value="<?= htmlspecialchars($user['id_user']) ?>">

                <div class="form-body">

                    <div class="form-grid">

                        <div class="field full">
                            <label for="nama">Nama Lengkap</label>
                            <input
                                class="form-control"
                                type="text"
                                id="nama"
                                name="nama"
                                value="<?= htmlspecialchars($user['nama']) ?>"
                                required
                            >
                        </div>

                        <div class="field full">
                            <label for="username">Username</label>
                            <input
                                class="form-control"
                                type="text"
                                id="username"
                                value="<?= htmlspecialchars($user['username']) ?>"
                                readonly
                            >
                            <small class="hint">Username tidak dapat diubah.</small>
                        </div>

                        <div class="field">
                            <label for="email">Email</label>
                            <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                            >
                        </div>

                        <div class="field">
                            <label for="no_hp">Nomor HP</label>
                            <input
                                class="form-control"
                                type="text"
                                id="no_hp"
                                name="no_hp"
                                value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>"
                            >
                        </div>

                        <div class="field full">
                            <label for="unit_kerja">Unit Kerja</label>
                            <input
                                class="form-control"
                                type="text"
                                id="unit_kerja"
                                name="unit_kerja"
                                value="<?= htmlspecialchars($user['unit_kerja'] ?? '') ?>"
                            >
                        </div>

                        <div class="field">
                            <label for="role">Role</label>
                            <input
                                class="form-control"
                                type="text"
                                id="role"
                                value="<?= htmlspecialchars($user['role']) ?>"
                                readonly
                            >
                        </div>

                        <div class="field">
                            <label for="status">Status</label>
                            <input
                                class="form-control"
                                type="text"
                                id="status"
                                value="<?= htmlspecialchars($user['status']) ?>"
                                readonly
                            >
                        </div>

                    </div>

                </div>


                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                            <path d="M17 21v-8H7v8"/>
                            <path d="M7 3v5h8"/>
                        </svg>
                        Simpan Perubahan
                    </button>

                    <a class="btn btn-outline" href="profil_petugas.php">Batal</a>

                </div>

            </form>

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