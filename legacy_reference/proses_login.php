<?php

session_start();

require_once "koneksi.php";


/* =====================================================
   CEK REQUEST
   ===================================================== */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: login.php");
    exit();

}


/* =====================================================
   AMBIL DATA LOGIN
   ===================================================== */

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';


/* =====================================================
   VALIDASI INPUT
   ===================================================== */

if ($username === '' || $password === '') {

    header(
        "Location: login.php?pesan=" .
        urlencode("Username dan password wajib diisi.")
    );

    exit();

}


try {


    /* =================================================
       CARI USER BERDASARKAN USERNAME
       ================================================= */

    $stmt = $pdo->prepare("
        SELECT
            id_user,
            nama,
            username,
            password,
            role,
            status,
            email,
            no_hp,
            unit_kerja,
            foto
        FROM users
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->execute([$username]);

    $user = $stmt->fetch();


    /* =================================================
       CEK USERNAME
       ================================================= */

    if (!$user) {

        header(
            "Location: login.php?pesan=" .
            urlencode("Username atau password salah.")
        );

        exit();

    }


    /* =================================================
       CEK PASSWORD
       ================================================= */

    if (!password_verify($password, $user['password'])) {

        header(
            "Location: login.php?pesan=" .
            urlencode("Username atau password salah.")
        );

        exit();

    }


    /* =================================================
       NORMALISASI STATUS
       ================================================= */

    $status = strtolower(trim($user['status']));


    /* =================================================
       CEK STATUS MENUNGGU
       ================================================= */

    if ($status === 'menunggu') {

        header(
            "Location: login.php?pesan=" .
            urlencode(
                "Akun Anda masih menunggu persetujuan Admin."
            )
        );

        exit();

    }


    /* =================================================
       CEK STATUS NONAKTIF
       ================================================= */

    if ($status === 'nonaktif') {

        header(
            "Location: login.php?pesan=" .
            urlencode(
                "Akun Anda tidak aktif. Silakan hubungi Admin."
            )
        );

        exit();

    }


    /* =================================================
       CEK STATUS HARUS AKTIF
       ================================================= */

    if ($status !== 'aktif') {

        header(
            "Location: login.php?pesan=" .
            urlencode(
                "Status akun tidak valid."
            )
        );

        exit();

    }


    /* =================================================
       NORMALISASI ROLE
       ================================================= */

    /*
     * Database kamu menggunakan:
     *
     * admin
     * petugas
     * supervisor
     *
     * strtolower() digunakan agar:
     *
     * Admin
     * ADMIN
     * admin
     *
     * tetap dibaca sebagai:
     *
     * admin
     */

    $role = strtolower(trim($user['role']));


    /* =================================================
       CEK ROLE
       ================================================= */

    $role_valid = [
        'admin',
        'petugas',
        'supervisor'
    ];


    if (!in_array($role, $role_valid, true)) {

        header(
            "Location: login.php?pesan=" .
            urlencode(
                "Role pengguna tidak dikenali."
            )
        );

        exit();

    }


    /* =================================================
       REGENERASI SESSION
       ================================================= */

    session_regenerate_id(true);


    /* =================================================
       SIMPAN DATA USER KE SESSION
       ================================================= */

    $_SESSION['id_user'] = (int) $user['id_user'];

    $_SESSION['nama'] = $user['nama'];

    $_SESSION['username'] = $user['username'];

    $_SESSION['role'] = $role;

    $_SESSION['status'] = $status;

    $_SESSION['email'] = $user['email'];

    $_SESSION['no_hp'] = $user['no_hp'];

    $_SESSION['unit_kerja'] = $user['unit_kerja'];

    $_SESSION['foto'] = $user['foto'] ?? '';


    /* =================================================
       CATAT AKTIVITAS LOGIN
       ================================================= */

    catat_aktivitas(
        $pdo,
        (int) $user['id_user'],
        "Login ke sistem sebagai " . $role
    );


    /* =================================================
       REDIRECT BERDASARKAN ROLE
       ================================================= */

    switch ($role) {


        /* =============================================
           ADMIN
           ============================================= */

        case 'admin':

            header(
                "Location: dashboard_admin.php"
            );

            exit();


        /* =============================================
           PETUGAS
           ============================================= */

        case 'petugas':

            header(
                "Location: dashboard_petugas.php"
            );

            exit();


        /* =============================================
           SUPERVISOR
           ============================================= */

        case 'supervisor':

            header(
                "Location: dashboard_supervisor.php"
            );

            exit();


        /* =============================================
           ROLE TIDAK DIKENALI
           ============================================= */

        default:

            session_unset();

            session_destroy();

            header(
                "Location: login.php?pesan=" .
                urlencode(
                    "Role pengguna tidak dikenali."
                )
            );

            exit();

    }


} catch (PDOException $ex) {


    /* =================================================
       ERROR DATABASE
       ================================================= */

    error_log(
        "Gagal melakukan login: " .
        $ex->getMessage()
    );


    header(
        "Location: login.php?pesan=" .
        urlencode(
            "Terjadi kesalahan pada sistem."
        )
    );

    exit();

}

?>