<?php
session_start();
require_once __DIR__ . '/koneksi.php';

/* =====================================================
   CEK LOGIN
   ===================================================== */

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

if (strtolower(trim($_SESSION['role'])) !== 'supervisor') {
    header("Location: login.php");
    exit();
}

$id_supervisor = (int) $_SESSION['id_user'];


/* =====================================================
   AMBIL DATA SUPERVISOR
   ===================================================== */

try {

    $stmt = $pdo->prepare("
        SELECT
            id_user,
            nama,
            username,
            role,
            status,
            email,
            no_hp,
            unit_kerja,
            foto,
            created_at
        FROM users
        WHERE id_user = ?
        LIMIT 1
    ");

    $stmt->execute([$id_supervisor]);
    $supervisor = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Gagal mengambil data profil supervisor: ' . $e->getMessage());
    die('Terjadi kesalahan saat mengambil data profil.');
}

if (!$supervisor || strtolower(trim($supervisor['role'])) !== 'supervisor') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}


/* =====================================================
   VARIABEL DATA
   ===================================================== */

$nama       = $supervisor['nama'];
$username   = $supervisor['username'];
$role       = $supervisor['role'];
$status     = $supervisor['status'];
$email      = $supervisor['email'] ?? '';
$no_hp      = $supervisor['no_hp'] ?? '';
$unit_kerja = $supervisor['unit_kerja'] ?? '';
$foto       = $supervisor['foto'] ?? '';

// Data tampilan (tidak ikut berubah saat form gagal divalidasi)
$nama_tampil = $supervisor['nama'];
$foto_tampil = $supervisor['foto'] ?? '';

$errors = [];
$pesan  = '';


/* =====================================================
   PROSES UPDATE PROFIL
   ===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama  = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');

    /* VALIDASI */

    if ($nama === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    /* PROSES FOTO */

    $foto_baru = $foto;

    if (
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Foto gagal diupload.';

        } else {

            $nama_file = $_FILES['foto']['name'];
            $tmp_file  = $_FILES['foto']['tmp_name'];
            $ukuran    = $_FILES['foto']['size'];

            $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensi_valid, true)) {
                $errors[] = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
            }

            if ($ukuran > 2 * 1024 * 1024) {
                $errors[] = 'Ukuran foto maksimal 2 MB.';
            }

            if ($ukuran > 0) {
                $cek_gambar = @getimagesize($tmp_file);

                if ($cek_gambar === false) {
                    $errors[] = 'File yang dipilih bukan gambar yang valid.';
                }
            }

            /* SIMPAN FILE FOTO */

            if (empty($errors)) {

                $folder_upload = 'uploads/profil/';

                if (!is_dir($folder_upload)) {
                    mkdir($folder_upload, 0755, true);
                }

                $nama_file_baru = 'profil_' . $id_supervisor . '_' . time() . '.' . $ekstensi;
                $path_file_baru = $folder_upload . $nama_file_baru;

                if (move_uploaded_file($tmp_file, $path_file_baru)) {

                    $foto_baru = $nama_file_baru;

                    if (!empty($foto) && file_exists($folder_upload . $foto)) {
                        unlink($folder_upload . $foto);
                    }

                } else {
                    $errors[] = 'Foto gagal disimpan ke folder upload.';
                }
            }
        }
    }

    /* UPDATE DATABASE */

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare("
                UPDATE users
                SET
                    nama = ?,
                    email = ?,
                    no_hp = ?,
                    foto = ?
                WHERE id_user = ?
            ");

            $stmt->execute([
                $nama,
                $email !== '' ? $email : null,
                $no_hp !== '' ? $no_hp : null,
                $foto_baru !== '' ? $foto_baru : null,
                $id_supervisor
            ]);

            $_SESSION['nama'] = $nama;

            catat_aktivitas(
                $pdo,
                $id_supervisor,
                "Memperbarui profil Supervisor"
            );

            header("Location: profil_supervisor.php?pesan=berhasil");
            exit();

        } catch (PDOException $e) {

            $errors[] = 'Profil gagal diperbarui.';

            error_log('Gagal update profil supervisor: ' . $e->getMessage());
        }
    }
}


/* =====================================================
   AMBIL PESAN
   ===================================================== */

if (isset($_GET['pesan']) && $_GET['pesan'] === 'berhasil') {
    $pesan = 'Profil berhasil diperbarui.';
}


/* =====================================================
   INISIAL NAMA
   ===================================================== */

function getInitials($nama)
{
    $nama = trim((string) $nama);

    if ($nama === '') {
        return 'S';
    }

    $kata = preg_split('/\s+/', $nama);

    if (count($kata) >= 2) {
        return strtoupper(substr($kata[0], 0, 1) . substr($kata[1], 0, 1));
    }

    return strtoupper(substr($nama, 0, 1));
}


/* Lencana status (tampilan saja) */
function kelas_status($status)
{
    $s = strtolower(trim((string) $status));

    if (in_array($s, ['aktif', 'active', 'disetujui', 'approved', 'valid'], true)) {
        return 'badge-success';
    }

    if (in_array($s, ['menunggu', 'pending', 'proses'], true)) {
        return 'badge-warning';
    }

    if (in_array($s, ['ditolak', 'nonaktif', 'diblokir', 'blokir', 'rejected'], true)) {
        return 'badge-danger';
    }

    return 'badge-neutral';
}


/* Tampilan saja: formulir edit langsung terbuka bila ada error validasi */
$mode_edit = !empty($errors);

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Supervisor - Sistem Manajemen Logbook Deliriport</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           Deliriport / DeliTrack - Profil Supervisor
           Kartu profil + tombol Edit Profil (formulir tampil di kartu yang sama)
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
            --topbar-h: clamp(58px, 9vh, 72px);
            --radius: 16px;
            --shadow-sm: 0 1px 2px rgba(15, 39, 71, 0.05), 0 4px 14px rgba(15, 39, 71, 0.05);
            --shadow-md: 0 10px 28px rgba(15, 39, 71, 0.10);

            --font: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        [hidden] { display: none !important; }

        html {
            height: 100%;
            -webkit-text-size-adjust: 100%;
        }

        body {
            height: 100%;
            margin: 0;
            overflow: hidden;
            font-family: var(--font);
            font-size: 15px;
            line-height: 1.5;
            color: var(--text);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, p { margin: 0; }

        a { color: var(--green); text-decoration: none; }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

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
           Area utama (setinggi layar) + navbar atas
           ========================================================== */
        .main-wrap {
            display: flex;
            flex-direction: column;
            height: 100vh;
            height: 100dvh;
            margin-left: var(--sidebar-w);
        }

        .topbar {
            position: relative;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex: 0 0 var(--topbar-h);
            height: var(--topbar-h);
            padding: 0 32px;
            background: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid var(--border);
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
            padding: 5px 14px 5px 5px;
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
            overflow: hidden;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        /* Hanya area ini yang bergulir bila isinya lebih tinggi dari layar */
        .content {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: clamp(14px, 2.6vh, 28px) 32px;
        }

        /* ==========================================================
           Notifikasi
           ========================================================== */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            max-width: 1100px;
            padding: 12px 16px;
            margin-bottom: 16px;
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

        .alert ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }

        .alert-success {
            color: #047857;
            background: #D1FAE5;
            border-color: #A7F3D0;
        }

        .alert-error {
            color: #B91C1C;
            background: #FEE2E2;
            border-color: #FECACA;
        }

        /* ==========================================================
           Kartu profil
           ========================================================== */
        .profile-card {
            max-width: 1100px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .profile-head {
            display: flex;
            align-items: center;
            gap: 24px;
            padding: clamp(16px, 3.4vh, 32px) 34px;
            border-bottom: 1px solid var(--border);
        }

        .profile-photo {
            display: grid;
            place-items: center;
            width: clamp(72px, 12vh, 104px);
            height: clamp(72px, 12vh, 104px);
            flex: 0 0 auto;
            font-size: clamp(24px, 4.4vh, 36px);
            font-weight: 800;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border-radius: 50%;
            box-shadow: 0 10px 22px rgba(22, 163, 106, 0.28);
            overflow: hidden;
        }

        .profile-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-name {
            font-size: clamp(20px, 3.4vh, 26px);
            font-weight: 700;
            letter-spacing: -0.015em;
            color: var(--navy);
            overflow-wrap: anywhere;
        }

        .profile-sub {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 12px;
            margin-top: 8px;
        }

        .profile-unit {
            font-size: 14.5px;
            color: var(--muted);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            border-radius: 999px;
        }

        .badge-role    { color: var(--green-600); background: rgba(22, 163, 106, 0.12); }
        .badge-success { color: #047857; background: #D1FAE5; }
        .badge-warning { color: #B45309; background: #FEF3C7; }
        .badge-danger  { color: #B91C1C; background: #FEE2E2; }
        .badge-neutral { color: #475569; background: #E2E8F0; }

        /* Tampilan data (mode lihat) */
        .profile-body { padding: clamp(14px, 3vh, 28px) 34px; }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: clamp(14px, 3vh, 26px) 40px;
        }

        .detail-item small {
            display: block;
            margin-bottom: 3px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .detail-item span {
            display: block;
            font-size: 16px;
            font-weight: 500;
            color: var(--navy);
            overflow-wrap: anywhere;
        }

        .profile-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding-top: clamp(14px, 2.6vh, 24px);
            margin-top: clamp(14px, 3vh, 26px);
            border-top: 1px solid var(--border);
        }

        /* ==========================================================
           Formulir edit (mode edit)
           ========================================================== */
        .photo-row {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: clamp(12px, 2.4vh, 20px);
            margin-bottom: clamp(12px, 2.4vh, 20px);
            border-bottom: 1px solid var(--border);
        }

        .photo-preview {
            display: grid;
            place-items: center;
            width: clamp(56px, 9vh, 72px);
            height: clamp(56px, 9vh, 72px);
            flex: 0 0 auto;
            font-size: clamp(18px, 3vh, 24px);
            font-weight: 800;
            color: var(--white);
            background: linear-gradient(145deg, #1FBF7F, var(--green-600));
            border-radius: 50%;
            overflow: hidden;
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-tools {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
            min-width: 0;
        }

        .photo-file {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--green-600);
            overflow-wrap: anywhere;
        }

        .photo-file.warn { color: #B45309; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: clamp(10px, 1.8vh, 16px) 20px;
        }

        .form-group { display: flex; flex-direction: column; min-width: 0; }

        .form-group label {
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }

        .form-control {
            width: 100%;
            height: clamp(38px, 5.6vh, 44px);
            padding: 0 14px;
            font-family: var(--font);
            font-size: 14.5px;
            color: var(--text);
            background: var(--white);
            border: 1px solid #CBD5E1;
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
            background: #F1F5F9;
            border-color: var(--border);
            cursor: not-allowed;
        }

        .form-control[readonly]:focus {
            border-color: var(--border);
            box-shadow: none;
        }

        .form-hint {
            margin-top: 12px;
            font-size: 12.5px;
            color: var(--muted);
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding-top: clamp(12px, 2.2vh, 20px);
            margin-top: clamp(12px, 2.2vh, 20px);
            border-top: 1px solid var(--border);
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
            font-family: var(--font);
            font-size: 14.5px;
            font-weight: 600;
            white-space: nowrap;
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
            border-color: #CBD5E1;
        }

        .btn-outline:hover {
            color: var(--navy);
            background: var(--bg);
            border-color: #94A3B8;
        }

        .btn-sm {
            height: 36px;
            padding: 0 14px;
            font-size: 13px;
        }

        input.sr-only:focus-visible + .btn {
            outline: 3px solid rgba(22, 163, 106, 0.35);
            outline-offset: 2px;
        }

        /* Footer */
        .app-footer {
            flex: 0 0 auto;
            padding: 10px 32px 12px;
            font-size: 12px;
            line-height: 1.5;
            text-align: center;
            color: var(--muted);
            background: var(--white);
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
            .content { padding-left: 20px; padding-right: 20px; }
            .app-footer { padding-left: 20px; padding-right: 20px; }
        }

        /* Layar pendek: ringkas elemen pendukung */
        @media (max-height: 760px) {
            .app-footer p + p { display: none; }
        }

        @media (max-height: 640px) {
            .app-footer { display: none; }
        }

        /* Ponsel / layar sangat pendek: halaman boleh bergulir normal */
        @media (max-width: 700px), (max-height: 520px) {
            body { overflow: auto; height: auto; }

            .main-wrap {
                height: auto;
                min-height: 100vh;
            }

            .content {
                overflow: visible;
                flex: 1 0 auto;
            }

            .app-footer { display: block; }
            .app-footer p + p { display: block; }

            .user-meta { display: none; }
            .user-chip { padding: 4px; }

            .topbar h1 { font-size: 18px; }

            .profile-head {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
                padding: 20px 18px;
            }

            .profile-body { padding: 18px; }

            .detail-grid,
            .form-grid { grid-template-columns: 1fr; }

            .photo-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .profile-actions .btn,
            .form-actions .btn { flex: 1; }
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

        <a class="nav-link" href="dashboard_supervisor.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <a class="nav-link" href="data_logbook_supervisor.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            Data Logbook
        </a>

        <a class="nav-link" href="laporan_supervisor.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <path d="M14 2v6h6"/>
                <path d="M16 13H8"/>
                <path d="M16 17H8"/>
                <path d="M10 9H8"/>
            </svg>
            Laporan
        </a>

        <div class="nav-label">Akun</div>

        <a class="nav-link active" href="profil_supervisor.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            Profil
        </a>

    </nav>

    <div class="sidebar-footer">

        <a class="nav-link logout" href="logout.php"
           onclick="return confirm('Apakah Anda yakin ingin logout?');">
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
                <h1>Profil</h1>
                <p class="topbar-sub">Informasi akun pengguna</p>
            </div>

        </div>

        <div class="user-chip">

            <div class="avatar" aria-hidden="true">
                <?php if (!empty($foto_tampil)): ?>
                    <img src="uploads/profil/<?php echo htmlspecialchars($foto_tampil); ?>" alt="">
                <?php else: ?>
                    <?php echo htmlspecialchars(getInitials($nama_tampil)); ?>
                <?php endif; ?>
            </div>

            <div class="user-meta">
                <strong><?php echo htmlspecialchars($nama_tampil); ?></strong>
                <span>Supervisor</span>
            </div>

        </div>

    </header>


    <main class="content">

        <!-- PESAN BERHASIL -->

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <path d="M22 4 12 14.01l-3-3"/>
                </svg>
                <div>
                    <strong><?php echo htmlspecialchars($pesan); ?></strong>
                </div>
            </div>

        <?php endif; ?>


        <!-- PESAN ERROR -->

        <?php if (!empty($errors)): ?>

            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <div>
                    <strong>Data belum dapat disimpan:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

        <?php endif; ?>


        <section class="profile-card">

            <!-- ================= KEPALA KARTU ================= -->

            <div class="profile-head">

                <div class="profile-photo">
                    <?php if (!empty($foto_tampil)): ?>
                        <img src="uploads/profil/<?php echo htmlspecialchars($foto_tampil); ?>" alt="Foto Profil">
                    <?php else: ?>
                        <?php echo htmlspecialchars(getInitials($nama_tampil)); ?>
                    <?php endif; ?>
                </div>

                <div>

                    <h2 class="profile-name"><?php echo htmlspecialchars($nama_tampil); ?></h2>

                    <div class="profile-sub">

                        <span class="badge badge-role">Supervisor</span>

                        <span class="badge <?php echo kelas_status($status); ?>">
                            <?php echo htmlspecialchars($status); ?>
                        </span>

                        <?php if ($unit_kerja !== ''): ?>
                            <span class="profile-unit"><?php echo htmlspecialchars($unit_kerja); ?></span>
                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <!-- ================= MODE LIHAT ================= -->

            <div class="profile-body" id="viewPanel" <?php echo $mode_edit ? 'hidden' : ''; ?>>

                <div class="detail-grid">

                    <div class="detail-item">
                        <small>Nama Lengkap</small>
                        <span><?php echo htmlspecialchars($supervisor['nama']); ?></span>
                    </div>

                    <div class="detail-item">
                        <small>Username</small>
                        <span><?php echo htmlspecialchars($username); ?></span>
                    </div>

                    <div class="detail-item">
                        <small>Role</small>
                        <span>Supervisor</span>
                    </div>

                    <div class="detail-item">
                        <small>Email</small>
                        <span><?php echo !empty($supervisor['email']) ? htmlspecialchars($supervisor['email']) : '-'; ?></span>
                    </div>

                    <div class="detail-item">
                        <small>Nomor HP</small>
                        <span><?php echo !empty($supervisor['no_hp']) ? htmlspecialchars($supervisor['no_hp']) : '-'; ?></span>
                    </div>

                    <div class="detail-item">
                        <small>Unit Kerja</small>
                        <span><?php echo $unit_kerja !== '' ? htmlspecialchars($unit_kerja) : '-'; ?></span>
                    </div>

                </div>

                <div class="profile-actions">

                    <button type="button" class="btn btn-primary" id="btnEdit" aria-expanded="false" aria-controls="editPanel">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        Edit Profil
                    </button>

                </div>

            </div>


            <!-- ================= MODE EDIT ================= -->

            <div class="profile-body" id="editPanel" <?php echo $mode_edit ? '' : 'hidden'; ?>>

                <form method="POST" action="profil_supervisor.php" enctype="multipart/form-data">

                    <!-- Foto profil -->

                    <div class="photo-row">

                        <div class="photo-preview" id="photoBox">
                            <?php if (!empty($foto_tampil)): ?>
                                <img src="uploads/profil/<?php echo htmlspecialchars($foto_tampil); ?>" alt="Foto Profil">
                            <?php else: ?>
                                <?php echo htmlspecialchars(getInitials($nama_tampil)); ?>
                            <?php endif; ?>
                        </div>

                        <div class="photo-tools">

                            <input
                                class="sr-only"
                                type="file"
                                id="foto"
                                name="foto"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <label class="btn btn-outline btn-sm" for="foto">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <path d="M17 8l-5-5-5 5"/>
                                    <path d="M12 3v12"/>
                                </svg>
                                Unggah Foto Baru
                            </label>

                            <span class="photo-file" id="photoFile" aria-live="polite"></span>

                            <small class="form-hint" style="margin-top:0;">
                                Format: JPG, JPEG, PNG, WEBP. Maksimal 2 MB.
                            </small>

                        </div>

                    </div>


                    <!-- Isian profil -->

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input
                                class="form-control"
                                type="text"
                                id="nama"
                                name="nama"
                                value="<?php echo htmlspecialchars($nama); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="username">Username</label>
                            <input
                                class="form-control"
                                type="text"
                                id="username"
                                value="<?php echo htmlspecialchars($username); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                value="<?php echo htmlspecialchars($email); ?>"
                                placeholder="Masukkan email"
                            >
                        </div>

                        <div class="form-group">
                            <label for="no_hp">Nomor HP</label>
                            <input
                                class="form-control"
                                type="text"
                                id="no_hp"
                                name="no_hp"
                                value="<?php echo htmlspecialchars($no_hp); ?>"
                                placeholder="Masukkan nomor telepon"
                            >
                        </div>

                        <div class="form-group">
                            <label for="unit_kerja">Unit Kerja</label>
                            <input
                                class="form-control"
                                type="text"
                                id="unit_kerja"
                                value="<?php echo htmlspecialchars($unit_kerja); ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <input
                                class="form-control"
                                type="text"
                                id="role"
                                value="Supervisor"
                                readonly
                            >
                        </div>

                    </div>

                    <p class="form-hint">
                     
                    </p>


                    <!-- Tombol tindakan -->

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <path d="M17 21v-8H7v8"/>
                                <path d="M7 3v5h8"/>
                            </svg>
                            Simpan Perubahan
                        </button>

                        <a class="btn btn-outline" href="profil_supervisor.php">Batal</a>

                    </div>

                </form>

            </div>

        </section>

    </main>


    <footer class="app-footer">

        <p>Sistem Manajemen Logbook Deliriport</p>

        <p>Unit Technical Bandar Udara Sultan Mahmud Badaruddin II Palembang</p>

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

    // Tombol Edit Profil: tampilkan formulir edit di kartu yang sama
    (function () {
        var btn   = document.getElementById('btnEdit');
        var lihat = document.getElementById('viewPanel');
        var edit  = document.getElementById('editPanel');

        if (!btn || !lihat || !edit) return;

        btn.addEventListener('click', function () {
            lihat.hidden = true;
            edit.hidden  = false;
            btn.setAttribute('aria-expanded', 'true');

            var nama = document.getElementById('nama');
            if (nama) nama.focus();
        });
    })();

    // Pratinjau foto yang dipilih (hanya tampilan; foto baru disimpan
    // oleh proses POST yang sama saat tombol Simpan Perubahan ditekan)
    (function () {
        var input = document.getElementById('foto');
        var box   = document.getElementById('photoBox');
        var info  = document.getElementById('photoFile');

        if (!input || !box || !info) return;

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];

            if (!file) {
                info.textContent = '';
                info.classList.remove('warn');
                return;
            }

            if (file.type && file.type.indexOf('image/') === 0) {
                var img = document.createElement('img');
                img.alt = 'Pratinjau foto baru';
                img.src = URL.createObjectURL(file);

                box.innerHTML = '';
                box.appendChild(img);
            }

            var tooBig = file.size > 2 * 1024 * 1024;

            info.textContent = file.name + (tooBig ? ' (lebih dari 2 MB, akan ditolak)' : ' (belum disimpan)');
            info.classList.toggle('warn', tooBig);
        });
    })();
</script>

</body>

</html>