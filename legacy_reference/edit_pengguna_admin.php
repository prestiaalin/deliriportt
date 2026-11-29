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
   AMBIL ID USER
   ===================================================== */

$id_user = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_user <= 0) {
    header("Location: data_pengguna_admin.php");
    exit();
}


/* =====================================================
   AMBIL DATA USER
   ===================================================== */

$stmt = $pdo->prepare("
    SELECT
        id_user,
        nama,
        username,
        role,
        status,
        email,
        no_hp,
        unit_kerja
    FROM users
    WHERE id_user = ?
");

$stmt->execute([$id_user]);

$user = $stmt->fetch();


/* Jika user tidak ditemukan */
if (!$user) {
    header("Location: data_pengguna_admin.php?pesan=user_tidak_ditemukan");
    exit();
}


/* =====================================================
   VARIABEL FORM
   ===================================================== */

$nama       = $user['nama'];
$username   = $user['username'];
$role       = strtolower(trim($user['role']));
$status     = strtolower(trim($user['status']));
$email      = $user['email'] ?? '';
$no_hp      = $user['no_hp'] ?? '';
$unit_kerja = $user['unit_kerja'] ?? '';

$errors = [];


/* =====================================================
   PROSES UPDATE
   ===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama       = trim($_POST['nama'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $role       = strtolower(trim($_POST['role'] ?? ''));
    $status     = strtolower(trim($_POST['status'] ?? ''));
    $email      = trim($_POST['email'] ?? '');
    $no_hp      = trim($_POST['no_hp'] ?? '');
    $unit_kerja = trim($_POST['unit_kerja'] ?? '');


    /* =================================================
       VALIDASI NAMA
       ================================================= */

    if ($nama === '') {
        $errors[] = 'Nama pengguna wajib diisi.';
    }


    /* =================================================
       VALIDASI USERNAME
       ================================================= */

    if ($username === '') {

        $errors[] = 'Username wajib diisi.';

    } else {

        /*
         * Cek apakah username sudah digunakan
         * oleh user lain.
         */
        $stmt = $pdo->prepare("
            SELECT id_user
            FROM users
            WHERE username = ?
            AND id_user != ?
            LIMIT 1
        ");

        $stmt->execute([
            $username,
            $id_user
        ]);

        if ($stmt->fetch()) {
            $errors[] = 'Username sudah digunakan oleh pengguna lain.';
        }
    }


    /* =================================================
       VALIDASI ROLE
       ================================================= */

    $role_valid = [
        'admin',
        'petugas',
        'supervisor'
    ];

    if (!in_array($role, $role_valid, true)) {
        $errors[] = 'Role pengguna tidak valid.';
    }


    /* =================================================
       VALIDASI STATUS
       ================================================= */

    $status_valid = [
        'aktif',
        'nonaktif',
        'menunggu'
    ];

    if (!in_array($status, $status_valid, true)) {
        $errors[] = 'Status pengguna tidak valid.';
    }


    /* =================================================
       ADMIN YANG SEDANG LOGIN
       ================================================= */

    /*
     * Admin tidak boleh mengubah dirinya sendiri
     * menjadi nonaktif.
     */
    if ($id_user == $id_admin && $status !== 'aktif') {

        $errors[] = 'Akun Admin yang sedang login harus tetap aktif.';
    }


    /*
     * Admin yang sedang login tidak boleh mengubah
     * role dirinya sendiri menjadi Petugas/Supervisor.
     */
    if ($id_user == $id_admin && $role !== 'admin') {

        $errors[] = 'Role Admin yang sedang login tidak dapat diubah.';
    }


    /* =================================================
       VALIDASI EMAIL
       ================================================= */

    if (
        $email !== '' &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $errors[] = 'Format email tidak valid.';
    }


    /* =================================================
       VALIDASI PASSWORD
       ================================================= */

    /*
     * Password boleh dikosongkan.
     * Jika kosong berarti password lama tetap digunakan.
     */
    if ($password !== '') {

        if ($konfirmasi === '') {

            $errors[] = 'Konfirmasi password wajib diisi.';

        } elseif ($password !== $konfirmasi) {

            $errors[] = 'Konfirmasi password tidak sesuai.';
        }
    }


    /* =================================================
       UPDATE DATABASE
       ================================================= */

    if (empty($errors)) {

        try {

            /*
             * Jika password diisi,
             * password akan diperbarui.
             */
            if ($password !== '') {

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET
                        nama = ?,
                        username = ?,
                        password = ?,
                        role = ?,
                        status = ?,
                        email = ?,
                        no_hp = ?,
                        unit_kerja = ?
                    WHERE id_user = ?
                ");

                $stmt->execute([
                    $nama,
                    $username,
                    $password_hash,
                    $role,
                    $status,
                    $email !== '' ? $email : null,
                    $no_hp !== '' ? $no_hp : null,
                    $unit_kerja !== '' ? $unit_kerja : null,
                    $id_user
                ]);

            } else {

                /*
                 * Jika password kosong,
                 * password lama tetap digunakan.
                 */
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET
                        nama = ?,
                        username = ?,
                        role = ?,
                        status = ?,
                        email = ?,
                        no_hp = ?,
                        unit_kerja = ?
                    WHERE id_user = ?
                ");

                $stmt->execute([
                    $nama,
                    $username,
                    $role,
                    $status,
                    $email !== '' ? $email : null,
                    $no_hp !== '' ? $no_hp : null,
                    $unit_kerja !== '' ? $unit_kerja : null,
                    $id_user
                ]);
            }


            /* =================================================
               CATAT AKTIVITAS
               ================================================= */

            catat_aktivitas(
                $pdo,
                $id_admin,
                "Mengubah data pengguna: " . $username
            );


            /* =================================================
               KEMBALI KE DATA PENGGUNA
               ================================================= */

            header(
                "Location: data_pengguna_admin.php?pesan=edit"
            );

            exit();


        } catch (PDOException $e) {

            $errors[] = 'Data pengguna gagal diperbarui.';

            error_log(
                'Gagal edit pengguna: ' . $e->getMessage()
            );
        }
    }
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
        Edit Pengguna - Logbook Deliriport
    </title>

</head>


<body>


<!-- =====================================================
     HEADER
     ===================================================== -->

<header>

    <h1>Logbook Deliriport</h1>

    <p>Airport Technical</p>

    <p>
        Login sebagai:
        <strong>
            <?php echo htmlspecialchars($nama_admin); ?>
        </strong>
    </p>

</header>


<hr>


<!-- =====================================================
     MENU ADMIN
     ===================================================== -->

<nav>

    <a href="dashboard_admin.php">
        Dashboard
    </a>

    |

    <a href="data_logbook_admin.php">
        Data Logbook
    </a>

    |

    <a href="data_pengguna_admin.php">
        Data Pengguna
    </a>

    |

    <a href="laporan_admin.php">
        Laporan
    </a>

    |

    <a href="profil_admin.php">
        Profil
    </a>

    |

    <a href="logout.php">
        Logout
    </a>

</nav>


<hr>


<!-- =====================================================
     JUDUL
     ===================================================== -->

<h2>Edit Pengguna</h2>

<p>
    Ubah data pengguna sistem.
</p>


<!-- =====================================================
     ERROR
     ===================================================== -->

<?php if (!empty($errors)): ?>

    <div>

        <strong>
            Data belum dapat diperbarui:
        </strong>

        <ul>

            <?php foreach ($errors as $error): ?>

                <li>
                    <?php echo htmlspecialchars($error); ?>
                </li>

            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>


<!-- =====================================================
     FORM EDIT
     ===================================================== -->

<form
    method="POST"
    action="edit_pengguna_admin.php?id=<?php echo $id_user; ?>"
>


    <!-- =================================================
         NAMA
         ================================================= -->

    <p>

        <label for="nama">
            Nama Lengkap
        </label>

        <br>

        <input
            type="text"
            id="nama"
            name="nama"
            value="<?php echo htmlspecialchars($nama); ?>"
            required
        >

    </p>


    <!-- =================================================
         USERNAME
         ================================================= -->

    <p>

        <label for="username">
            Username
        </label>

        <br>

        <input
            type="text"
            id="username"
            name="username"
            value="<?php echo htmlspecialchars($username); ?>"
            required
        >

    </p>


    <!-- =================================================
         PASSWORD
         ================================================= -->

    <p>

        <label for="password">
            Password Baru
        </label>

        <br>

        <input
            type="password"
            id="password"
            name="password"
        >

        <br>

        <small>
            Kosongkan jika password tidak ingin diubah.
        </small>

    </p>


    <!-- =================================================
         KONFIRMASI PASSWORD
         ================================================= -->

    <p>

        <label for="konfirmasi_password">
            Konfirmasi Password Baru
        </label>

        <br>

        <input
            type="password"
            id="konfirmasi_password"
            name="konfirmasi_password"
        >

    </p>


    <!-- =================================================
         ROLE
         ================================================= -->

    <p>

        <label for="role">
            Role
        </label>

        <br>

        <select
            id="role"
            name="role"
            required
        >

            <option
                value="admin"
                <?php echo ($role === 'admin') ? 'selected' : ''; ?>
            >
                Admin
            </option>

            <option
                value="petugas"
                <?php echo ($role === 'petugas') ? 'selected' : ''; ?>
            >
                Petugas
            </option>

            <option
                value="supervisor"
                <?php echo ($role === 'supervisor') ? 'selected' : ''; ?>
            >
                Supervisor
            </option>

        </select>

    </p>


    <!-- =================================================
         STATUS
         ================================================= -->

    <p>

        <label for="status">
            Status
        </label>

        <br>

        <select
            id="status"
            name="status"
            required
        >

            <option
                value="aktif"
                <?php echo ($status === 'aktif') ? 'selected' : ''; ?>
            >
                Aktif
            </option>

            <option
                value="nonaktif"
                <?php echo ($status === 'nonaktif') ? 'selected' : ''; ?>
            >
                Nonaktif
            </option>

            <option
                value="menunggu"
                <?php echo ($status === 'menunggu') ? 'selected' : ''; ?>
            >
                Menunggu
            </option>

        </select>

    </p>


    <!-- =================================================
         EMAIL
         ================================================= -->

    <p>

        <label for="email">
            Email
        </label>

        <br>

        <input
            type="email"
            id="email"
            name="email"
            value="<?php echo htmlspecialchars($email); ?>"
        >

    </p>


    <!-- =================================================
         NO HP
         ================================================= -->

    <p>

        <label for="no_hp">
            Nomor HP
        </label>

        <br>

        <input
            type="text"
            id="no_hp"
            name="no_hp"
            value="<?php echo htmlspecialchars($no_hp); ?>"
        >

    </p>


    <!-- =================================================
         UNIT KERJA
         ================================================= -->

    <p>

        <label for="unit_kerja">
            Unit Kerja
        </label>

        <br>

        <input
            type="text"
            id="unit_kerja"
            name="unit_kerja"
            value="<?php echo htmlspecialchars($unit_kerja); ?>"
        >

    </p>


    <!-- =================================================
         TOMBOL
         ================================================= -->

    <p>

        <button type="submit">
            Simpan Perubahan
        </button>

        <a href="data_pengguna_admin.php">
            Kembali
        </a>

    </p>


</form>


</body>

</html>