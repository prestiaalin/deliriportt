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
   DATA PETUGAS YANG LOGIN
   ===================================================== */

$id_user          = (int) $_SESSION['id_user'];
$nama_petugas     = $_SESSION['nama'] ?? '';
$username_petugas = $_SESSION['username'] ?? '';

if ($nama_petugas === '') {
    die("Data nama petugas tidak ditemukan.");
}

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Data Logbook - Logbook Deliriport</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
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
            --shadow-lg: 0 24px 60px rgba(10, 27, 51, 0.35);
            --font: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: var(--font);
            font-size: 15px;
            line-height: 1.6;
            color: var(--text);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, p { margin: 0; }
        a { color: var(--green); text-decoration: none; }

        /* ---------- Header + navigasi ---------- */
        .topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px 24px;
            padding: 16px 32px;
            color: var(--white);
            background: linear-gradient(170deg, var(--navy-700), var(--navy) 55%, var(--navy-900));
        }

        .topbar h1 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        .topbar p {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.65);
        }

        .topbar nav { display: flex; flex-wrap: wrap; gap: 4px; }

        .topbar nav a {
            padding: 8px 14px;
            font-size: 14px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.78);
            border-radius: 10px;
            transition: background .15s ease, color .15s ease;
        }

        .topbar nav a:hover { color: var(--white); background: rgba(255, 255, 255, 0.10); }
        .topbar nav a.active { color: var(--white); background: rgba(22, 163, 106, 0.28); }

        /* ---------- Pop up ---------- */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-y: auto;
            background: rgba(10, 27, 51, 0.60);
            backdrop-filter: blur(3px);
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

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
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

        .modal-title { display: flex; align-items: center; gap: 14px; min-width: 0; }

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

        .modal-title h2 { font-size: 18px; font-weight: 700; letter-spacing: -0.01em; color: var(--navy); }
        .modal-title p { font-size: 13px; color: var(--muted); }

        .modal-close {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            color: var(--muted);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            transition: background .15s ease, color .15s ease;
        }

        .modal-close:hover { color: var(--navy); background: #E8EEF6; }
        .modal-close svg { width: 18px; height: 18px; }

        .modal-form { display: flex; flex-direction: column; min-height: 0; }
        .modal-body { padding: 22px 26px; overflow-y: auto; }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 16px 26px;
            background: #F8FAFC;
            border-top: 1px solid var(--border);
        }

        /* ---------- Formulir ---------- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }

        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: 1 / -1; }

        .form-group > label {
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .req { color: #DC2626; }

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

        .form-control[readonly] { color: var(--muted); background: #F8FAFC; cursor: not-allowed; }

        textarea.form-control { min-height: 120px; resize: vertical; line-height: 1.55; }

        select.form-control {
            appearance: none;
            padding-right: 40px;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }

        input[type="file"].form-control { padding: 9px 12px; cursor: pointer; }

        input[type="file"]::file-selector-button {
            margin-right: 12px;
            padding: 7px 14px;
            font-family: var(--font);
            font-size: 13px;
            font-weight: 600;
            color: var(--green-600);
            background: rgba(22, 163, 106, 0.10);
            border: 0;
            border-radius: 8px;
            cursor: pointer;
        }

        .form-hint { margin-top: 6px; font-size: 12.5px; color: var(--muted); }

        /* ---------- Tombol ---------- */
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

        .btn:hover { transform: translateY(-1px); box-shadow: 0 10px 20px rgba(22, 163, 106, 0.34); }

        .btn-light {
            color: var(--navy);
            background: var(--white);
            border: 1px solid var(--border);
            box-shadow: none;
        }

        .btn-light:hover { background: var(--bg); box-shadow: none; }

        /* ---------- Footer ---------- */
        .app-footer {
            margin-top: auto;
            padding: 18px 32px 22px;
            font-size: 12.5px;
            text-align: center;
            color: var(--muted);
        }

        .modal-open-footer { position: relative; z-index: 1; }

        /* ---------- Responsif ---------- */
        @media (max-width: 600px) {
            .topbar { padding: 14px 18px; }

            .modal-backdrop { padding: 12px; align-items: flex-end; }
            .modal { max-height: calc(100vh - 24px); border-radius: 18px; }

            .modal-header, .modal-body, .modal-footer { padding-left: 18px; padding-right: 18px; }

            .form-grid { grid-template-columns: 1fr; }

            .modal-footer { flex-direction: column-reverse; }
            .modal-footer .btn { width: 100%; }
        }
    </style>

</head>

<body>

<!-- HEADER + NAVIGASI -->
<header class="topbar">

    <div>
        <h1>Sistem Manajemen Logbook Deliriport</h1>
        <p>Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>
    </div>

    <nav>
        <a href="dashboard_petugas.php">Dashboard</a>
        <a href="data_logbook_petugas.php" class="active">Kelola Data Logbook</a>
        <a href="profil_petugas.php">Profil</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>


<!-- POP UP TAMBAH LOGBOOK -->
<div class="modal-backdrop" id="modalBackdrop">

    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">

        <div class="modal-header">

            <div class="modal-title">
                <div class="modal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        <path d="M12 7v6"/>
                        <path d="M9 10h6"/>
                    </svg>
                </div>
                <div>
                    <h2 id="modalTitle">Tambah Data Logbook</h2>
                    <p>Silakan masukkan data kegiatan yang telah dilakukan.</p>
                </div>
            </div>

            <a class="modal-close" href="data_logbook_petugas.php" aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </a>

        </div>

        <form class="modal-form" action="proses_tambah_logbook.php" method="POST" enctype="multipart/form-data">

            <div class="modal-body">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="tanggal">Tanggal <span class="req">*</span></label>
                        <input class="form-control" type="date" id="tanggal" name="tanggal" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Status <span class="req">*</span></label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Pending">Pending</option>
                            <option value="Proses">Proses</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="lokasi">Lokasi <span class="req">*</span></label>
                        <input class="form-control" type="text" id="lokasi" name="lokasi" placeholder="Masukkan lokasi kegiatan" required>
                    </div>

                    <div class="form-group">
                        <label for="petugas">Petugas</label>
                        <input class="form-control" type="text" id="petugas" value="<?php echo htmlspecialchars($nama_petugas); ?>" readonly>
                        <!-- Nama petugas diambil dari session saat proses penyimpanan -->
                    </div>

                    <div class="form-group full">
                        <label for="aktivitas">Aktivitas <span class="req">*</span></label>
                        <textarea class="form-control" id="aktivitas" name="aktivitas" rows="5" placeholder="Masukkan aktivitas yang dilakukan..." required></textarea>
                    </div>

                    <div class="form-group full">
                        <label for="dokumentasi">Dokumentasi Kegiatan</label>
                        <input class="form-control" type="file" id="dokumentasi" name="dokumentasi[]" accept="image/*" multiple>
                        <small class="form-hint">Format yang diperbolehkan: JPG, JPEG, PNG.</small>
                    </div>

                </div>

            </div>

            <div class="modal-footer">
                <a class="btn btn-light" href="data_logbook_petugas.php">Batal</a>
                <button type="submit" class="btn">Simpan Logbook</button>
            </div>

        </form>

    </div>

</div>


<!-- FOOTER -->
<footer class="app-footer">
    <p>Sistem Manajemen Logbook Deliriport</p>
    <p>Unit Airport Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>
</footer>


<script>
    (function () {
        var backdrop = document.getElementById('modalBackdrop');

        function tutupModal() { window.location.href = 'data_logbook_petugas.php'; }

        backdrop.addEventListener('mousedown', function (e) {
            if (e.target === backdrop) { tutupModal(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { tutupModal(); }
        });

        document.getElementById('tanggal').focus();
    })();
</script>

</body>

</html>